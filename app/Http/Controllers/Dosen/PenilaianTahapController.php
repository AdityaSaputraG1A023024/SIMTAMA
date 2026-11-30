<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\PenilaianTahap;
use App\Models\UsulanSkripsi;
use App\Services\PenilaianTahapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenilaianTahapController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $service)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim($request->string('search')->toString());
        $tahap = $request->string('tahap')->toString();

        $jadwalList = JadwalPendaftaran::query()
            ->with([
                'mahasiswa.user',
                'usulanSkripsi.hasilTahap',
                'penilaianTahap.dosen',
            ])
            ->whereIn('jenis', PenilaianTahapService::TAHAP_OPTIONS)
            ->whereIn('status', JadwalPendaftaran::assessableStatuses())
            ->whereNotNull('usulan_skripsi_id')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->whereHas('penilaianTahap', function ($query) use ($user) {
                $query->where('dosen_id', $user->id);
            })
            ->when($tahap !== '' && in_array($tahap, PenilaianTahapService::TAHAP_OPTIONS, true), fn ($query) => $query->where('jenis', $tahap))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->whereHas('mahasiswa.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('mahasiswa', fn ($mahasiswaQuery) => $mahasiswaQuery->where('npm', 'like', "%{$search}%"))
                        ->orWhereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('judul', 'like', "%{$search}%"));
                });
            })
            ->latest('tanggal')
            ->latest('id')
            ->get();

        return view('dosen.penilaian-tahap.index', [
            'jadwalList' => $jadwalList,
            'filters' => [
                'search' => $search,
                'tahap' => in_array($tahap, PenilaianTahapService::TAHAP_OPTIONS, true) ? $tahap : '',
            ],
            'service' => $this->service,
        ]);
    }

    public function edit(Request $request, string $tahap, UsulanSkripsi $usulan): View
    {
        $usulan->assertActive();
        $jadwalId = $this->requestedJadwalId($request);
        $jadwal = $this->service->getAccessibleJadwal($usulan, $tahap, $request->user(), $jadwalId);
        $usulan->load(['mahasiswa.user', 'pembimbingUtama', 'pembimbingPendamping', 'penguji1', 'penguji2']);
        $penilaian = $this->service->getAssignmentsForJadwal($jadwal);
        $myPenilaian = $penilaian->firstWhere('dosen_id', $request->user()->id);

        return view('dosen.penilaian-tahap.edit', [
            'usulan' => $usulan,
            'jadwal' => $jadwal,
            'tahap' => $tahap,
            'penilaianList' => $penilaian,
            'myPenilaian' => $myPenilaian,
            'hasil' => $this->service->resultForJadwal($jadwal),
            'currentAttempt' => $tahap === 'sidang'
                ? $this->service->attemptNumberForJadwal($jadwal)
                : $this->service->currentAttempt($usulan, $tahap),
            'isUtama' => $myPenilaian?->peran === PenilaianTahap::ROLE_PENGUJI_1,
            'stageLabel' => $this->service->stageLabel($tahap),
        ]);
    }

    public function update(Request $request, string $tahap, UsulanSkripsi $usulan): RedirectResponse
    {
        $usulan->assertActive();
        $jadwalId = $this->requestedJadwalId($request);
        $jadwal = $this->service->getAccessibleJadwal($usulan, $tahap, $request->user(), $jadwalId);

        $validated = $request->validate($this->service->validationRulesForPenilai($tahap));

        try {
            $this->service->submitPenilaian($usulan, $tahap, $request->user(), $validated, $jadwal->id);
        } catch (ValidationException $exception) {
            throw $exception;
        }

        $jadwal->refresh();

        return redirect()
            ->route(
                $jadwal && in_array($jadwal->status, JadwalPendaftaran::assessableStatuses(), true)
                    ? 'dosen.penilaian-tahap.edit'
                    : 'dosen.penilaian-tahap.index',
                $jadwal && in_array($jadwal->status, JadwalPendaftaran::assessableStatuses(), true)
                    ? ['tahap' => $tahap, 'usulan' => $usulan, 'jadwal' => $jadwal->id]
                    : []
            )
            ->with('success', 'Penilaian tahap berhasil disimpan.');
    }

    private function requestedJadwalId(Request $request): ?int
    {
        $jadwalId = $request->query('jadwal');

        return is_numeric($jadwalId) ? (int) $jadwalId : null;
    }
}
