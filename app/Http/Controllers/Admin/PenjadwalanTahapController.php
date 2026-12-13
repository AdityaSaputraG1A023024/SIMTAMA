<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPemberitahuan;
use App\Models\JadwalPendaftaran;
use App\Models\JadwalPendaftaranLog;
use App\Models\Mahasiswa;
use App\Models\UsulanSkripsi;
use App\Services\JadwalConflictService;
use App\Services\PenilaianTahapService;
use App\Services\PrasyaratTahapService;
use App\Support\ActiveThesis;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penjadwalan satu tahap. Keempat tahap memakai alur yang sama dan hanya berbeda pada konstanta di kelas turunannya.
 */
abstract class PenjadwalanTahapController extends Controller
{
    protected const TAHAP = '';

    /** Segmen nama route: admin.penjadwalan.{SLUG}.* */
    protected const SLUG = '';

    public function __construct(
        private readonly PenilaianTahapService $penilaianTahapService,
        private readonly JadwalConflictService $jadwalConflictService,
        private readonly PrasyaratTahapService $prasyaratTahapService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());

        $query = Mahasiswa::query()
            ->select('mahasiswa.*')
            ->selectSub(
                BerkasMahasiswa::query()
                    ->selectRaw('MAX(uploaded_at)')
                    ->join('usulan_skripsi', 'usulan_skripsi.id', '=', 'berkas_mahasiswa.usulan_skripsi_id')
                    ->whereColumn('usulan_skripsi.mahasiswa_id', 'mahasiswa.id')
                    ->where('usulan_skripsi.is_active', true)
                    ->where('jenis_berkas', static::TAHAP),
                'latest_uploaded_at'
            )
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->whereHas('berkas', fn ($q) => $q->where('jenis_berkas', static::TAHAP)->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)))
            ->with([
                'user',
                'latestApprovedUsulanWithTeamRelation.pembimbingUtama',
                'latestApprovedUsulanWithTeamRelation.pembimbingPendamping',
                'latestApprovedUsulanWithTeamRelation.penguji1',
                'latestApprovedUsulanWithTeamRelation.penguji2',
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $query->whereHas('jadwalPendaftaran', function ($jadwalQuery) use ($dateFrom, $dateTo) {
                $jadwalQuery->where('jenis', static::TAHAP)
                    ->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true));
                if ($dateFrom !== '') {
                    $jadwalQuery->whereDate('tanggal', '>=', $dateFrom);
                }
                if ($dateTo !== '') {
                    $jadwalQuery->whereDate('tanggal', '<=', $dateTo);
                }
            });
        }

        $mahasiswaList = $query
            ->orderBy('users.name')
            ->orderBy('mahasiswa.id', 'desc')
            ->get()
            ->filter(fn (Mahasiswa $mahasiswa) => $this->prasyaratTahapService->siapDijadwalkan($mahasiswa, $mahasiswa->latestActiveUsulan(), static::TAHAP))
            ->values();

        $jadwalMap = JadwalPendaftaran::whereIn('mahasiswa_id', $mahasiswaList->pluck('id'))
            ->where('jenis', static::TAHAP)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->orderBy('attempt_ke')
            ->get()
            ->keyBy('mahasiswa_id'); // Percobaan terbaru menimpa yang lama.

        return view('admin.penjadwalan.tahap.index', [
            ...$this->konteks(),
            'mahasiswaList' => $mahasiswaList,
            'jadwalMap' => $jadwalMap,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        $jadwal = $this->getOrCreateJadwal($mahasiswa);
        $this->syncDosenFields($jadwal, $mahasiswa);

        return view('admin.penjadwalan.tahap.edit', [
            ...$this->konteks(),
            'mahasiswa' => $mahasiswa->load([
                'user',
                'latestApprovedUsulanWithTeamRelation.pembimbingUtama',
                'latestApprovedUsulanWithTeamRelation.pembimbingPendamping',
                'latestApprovedUsulanWithTeamRelation.penguji1',
                'latestApprovedUsulanWithTeamRelation.penguji2',
            ]),
            'jadwal' => $jadwal,
        ]);
    }

    public function update(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $jadwal = $this->getOrCreateJadwal($mahasiswa);
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => [
                'nullable',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $jamMulai = $request->input('jam_mulai');

                    if (! is_string($jamMulai) || $jamMulai === '') {
                        return;
                    }

                    try {
                        $mulai = Carbon::createFromFormat('H:i', $jamMulai);
                        $selesai = Carbon::createFromFormat('H:i', (string) $value);
                    } catch (\Throwable) {
                        return;
                    }

                    if ($selesai->lessThanOrEqualTo($mulai)) {
                        $fail('Jam selesai harus setelah jam mulai.');
                    }
                },
            ],
            'ruang' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:pending,done,cancelled,scheduled'],
        ]);

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        $nextStatus = $validated['status'];

        return $this->jadwalConflictService->withSchedulingLock(function () use ($jadwal, $mahasiswa, $usulan, $validated, $nextStatus): RedirectResponse {
            if ($jadwal->exists) {
                $jadwal->refresh();
            }
            abort_if($jadwal->status === JadwalPendaftaran::STATUS_SCHEDULED, 403, 'Jadwal yang sudah selesai tidak dapat diubah admin.');

            $oldStatus = $jadwal->status;
            $oldTanggal = $jadwal->tanggal;
            $oldJamMulai = $jadwal->jam_mulai;
            $oldJamSelesai = $jadwal->jam_selesai;
            $oldRuang = $jadwal->ruang;

            $this->jadwalConflictService->assertScheduleTimeIsComplete($nextStatus, $validated['tanggal'] ?? null, $validated['jam_mulai'] ?? null, $validated['jam_selesai'] ?? null);
            if ($nextStatus !== JadwalPendaftaran::STATUS_CANCELLED && $usulan && filled($validated['tanggal'] ?? null) && filled($validated['jam_mulai'] ?? null) && filled($validated['jam_selesai'] ?? null)) {
                $this->jadwalConflictService->assertNoConflict($jadwal, $usulan, $validated['tanggal'], $validated['jam_mulai'], $validated['jam_selesai']);
            }

            $jadwal->update([
                'tanggal' => $validated['tanggal'] ?? null,
                'jam_mulai' => $validated['jam_mulai'] ?? null,
                'jam_selesai' => $validated['jam_selesai'] ?? null,
                'ruang' => $validated['ruang'] ?? null,
                'pembimbing_utama' => $usulan?->pembimbingUtama?->name,
                'pembimbing_pendamping' => $usulan?->pembimbingPendamping?->name,
                'penguji_1' => $usulan?->penguji1?->name,
                'penguji_2' => $usulan?->penguji2?->name,
                'status' => $nextStatus,
                'scheduled_at' => $this->resolveScheduledAt($jadwal, $nextStatus),
            ]);

            $this->logAndNotify($jadwal, $mahasiswa, $oldStatus, $oldTanggal, $oldJamMulai, $oldJamSelesai, $oldRuang);

            return redirect()
                ->route('admin.penjadwalan.'.static::SLUG.'.index')
                ->with('success', 'Jadwal '.strtolower($this->konteks()['label']).' berhasil disimpan.');
        });
    }

    private function getOrCreateJadwal(Mahasiswa $mahasiswa): JadwalPendaftaran
    {
        $usulan = $this->activeUsulanOrFail($mahasiswa);
        $latestBerkas = ActiveThesis::stageBerkasQuery($usulan, static::TAHAP)
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->first();

        abort_if(! $latestBerkas, 404);
        ActiveThesis::guardActive($usulan);
        $this->pastikanSiapDijadwalkan($mahasiswa, $usulan);

        $jadwal = $this->penilaianTahapService->jadwalPercobaan($usulan, static::TAHAP);
        abort_if($jadwal->status === JadwalPendaftaran::STATUS_SCHEDULED, 403, 'Jadwal yang sudah selesai tidak dapat diubah admin.');

        if ($usulan->hasCompleteTeam()) {
            $this->penilaianTahapService->createAssignmentsFromJadwal($jadwal);
        }

        return $jadwal;
    }

    /** @return array{tahap: string, slug: string, label: string} */
    private function konteks(): array
    {
        return [
            'tahap' => static::TAHAP,
            'slug' => static::SLUG,
            'label' => $this->prasyaratTahapService->label(static::TAHAP),
        ];
    }

    private function pastikanSiapDijadwalkan(Mahasiswa $mahasiswa, UsulanSkripsi $usulan): void
    {
        $alasan = $this->prasyaratTahapService->alasanBelumSiapDijadwalkan($mahasiswa, $usulan, static::TAHAP);
        abort_if($alasan !== null, 403, (string) $alasan);
    }

    private function syncDosenFields(JadwalPendaftaran $jadwal, Mahasiswa $mahasiswa): void
    {
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        if (! $usulan) {
            return;
        }

        $jadwal->update([
            'pembimbing_utama' => $usulan->pembimbingUtama?->name,
            'pembimbing_pendamping' => $usulan->pembimbingPendamping?->name,
            'penguji_1' => $usulan->penguji1?->name,
            'penguji_2' => $usulan->penguji2?->name,
        ]);
    }

    private function logAndNotify(
        JadwalPendaftaran $jadwal,
        Mahasiswa $mahasiswa,
        string $oldStatus,
        $oldTanggal,
        $oldJamMulai,
        $oldJamSelesai,
        $oldRuang
    ): void {
        $changed = $oldTanggal != $jadwal->tanggal
            || $oldJamMulai != $jadwal->jam_mulai
            || $oldJamSelesai != $jadwal->jam_selesai
            || $oldRuang != $jadwal->ruang
            || $oldStatus !== $jadwal->status;

        if (! $changed) {
            return;
        }

        JadwalPendaftaranLog::create([
            'jadwal_pendaftaran_id' => $jadwal->id,
            'changed_by' => auth()->id(),
            'old_status' => $oldStatus,
            'new_status' => $jadwal->status,
            'old_tanggal' => $oldTanggal,
            'old_jam_mulai' => $oldJamMulai,
            'old_jam_selesai' => $oldJamSelesai,
            'old_ruang' => $oldRuang,
            'new_tanggal' => $jadwal->tanggal,
            'new_jam_mulai' => $jadwal->jam_mulai,
            'new_jam_selesai' => $jadwal->jam_selesai,
            'new_ruang' => $jadwal->ruang,
        ]);

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        $recipientIds = collect([
            $mahasiswa->user_id,
            $usulan?->pembimbing_utama_id,
            $usulan?->pembimbing_pendamping_id,
            $usulan?->penguji_1_id,
            $usulan?->penguji_2_id,
        ])->filter()->unique()->values();

        $notificationType = $oldStatus === JadwalPendaftaran::STATUS_PENDING
            ? 'new'
            : 'update';

        if (! in_array($jadwal->status, JadwalPendaftaran::userVisibleStatuses(), true)) {
            return;
        }

        foreach ($recipientIds as $userId) {
            JadwalPemberitahuan::create([
                'user_id' => $userId,
                'jadwal_pendaftaran_id' => $jadwal->id,
                'jenis' => $notificationType,
                'read_at' => null,
            ]);
        }
    }

    private function resolveScheduledAt(JadwalPendaftaran $jadwal, string $nextStatus)
    {
        if ($nextStatus === JadwalPendaftaran::STATUS_PENDING) {
            return null;
        }

        if (in_array($nextStatus, [
            JadwalPendaftaran::STATUS_DONE,
            JadwalPendaftaran::STATUS_SCHEDULED,
        ], true)) {
            return $jadwal->scheduled_at ?? now();
        }

        return $jadwal->scheduled_at;
    }

    private function activeUsulanOrFail(Mahasiswa $mahasiswa): UsulanSkripsi
    {
        $usulan = $mahasiswa->latestActiveUsulan();
        abort_unless($usulan, 404);

        return $usulan;
    }
}
