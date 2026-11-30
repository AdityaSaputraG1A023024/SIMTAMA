<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\UsulanSkripsi;
use App\Services\PenilaianTahapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HasilTahapController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $service)
    {
    }

    public function show(Request $request, string $tahap, UsulanSkripsi $usulan): View
    {
        $usulan->assertActive();
        $this->authorizeStageAccess($request->user()->id, $usulan, $tahap);

        $jadwalId = $this->requestedJadwalId($request);
        $jadwal = $this->service->getAccessibleJadwal($usulan, $tahap, $request->user(), $jadwalId);
        $usulan->load(['mahasiswa.user', 'pembimbingUtama', 'pembimbingPendamping', 'penguji1', 'penguji2']);
        $penilaian = $this->service->getAssignmentsForJadwal($jadwal);

        return view('dosen.hasil-tahap.show', [
            'usulan' => $usulan,
            'jadwal' => $jadwal,
            'tahap' => $tahap,
            'penilaianList' => $penilaian,
            'hasil' => $this->service->resultForJadwal($jadwal),
            'currentAttempt' => $tahap === 'sidang'
                ? $this->service->attemptNumberForJadwal($jadwal)
                : $this->service->currentAttempt($usulan, $tahap),
            'hasConflict' => $this->service->hasConflict($penilaian, $tahap),
            'stageLabel' => $this->service->stageLabel($tahap),
        ]);
    }

    public function store(Request $request, string $tahap, UsulanSkripsi $usulan): RedirectResponse
    {
        $usulan->assertActive();
        abort_if($tahap === 'semhas', 403, 'Semhas diselesaikan otomatis setelah semua evaluator mengirim catatan.');
        $this->authorizeStageAccess($request->user()->id, $usulan, $tahap);
        $jadwalId = $this->requestedJadwalId($request);
        $jadwal = $this->service->getAccessibleJadwal($usulan, $tahap, $request->user(), $jadwalId);

        $validated = $request->validate($this->service->validationRulesForFinalisasi($tahap));

        $this->service->finalize($usulan, $tahap, $request->user(), $validated, $jadwal->id);

        return redirect()
            ->route('dosen.penilaian-tahap.index')
            ->with('success', 'Hasil akhir tahap berhasil disimpan.');
    }

    private function requestedJadwalId(Request $request): ?int
    {
        $jadwalId = $request->query('jadwal');

        return is_numeric($jadwalId) ? (int) $jadwalId : null;
    }

    private function authorizeStageAccess(int $userId, UsulanSkripsi $usulan, string $tahap): void
    {
        if (!in_array($tahap, PenilaianTahapService::TAHAP_OPTIONS, true)) {
            abort(404);
        }

        if ($tahap === 'semhas') {
            $assignedIds = [
                (int) $usulan->pembimbing_utama_id,
                (int) $usulan->pembimbing_pendamping_id,
                (int) $usulan->penguji_1_id,
                (int) $usulan->penguji_2_id,
            ];

            abort_unless(in_array($userId, $assignedIds, true), 403);

            return;
        }

        abort_unless((int) $usulan->penguji_1_id === $userId, 403);
    }
}
