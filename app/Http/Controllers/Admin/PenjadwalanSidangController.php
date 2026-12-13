<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\JadwalPemberitahuan;
use App\Models\JadwalPendaftaranLog;
use App\Models\Mahasiswa;
use App\Models\UsulanSkripsi;
use App\Services\JadwalConflictService;
use App\Services\PenilaianTahapService;
use App\Support\ActiveThesis;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenjadwalanSidangController extends Controller
{
    public function __construct(
        private readonly PenilaianTahapService $penilaianTahapService,
        private readonly JadwalConflictService $jadwalConflictService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';

        $query = Mahasiswa::query()
            ->select('mahasiswa.*')
            ->selectSub(
                BerkasMahasiswa::query()
                    ->selectRaw('MAX(berkas_mahasiswa.uploaded_at)')
                    ->join('usulan_skripsi', 'usulan_skripsi.id', '=', 'berkas_mahasiswa.usulan_skripsi_id')
                    ->whereColumn('usulan_skripsi.mahasiswa_id', 'mahasiswa.id')
                    ->where('usulan_skripsi.is_active', true)
                    ->where('berkas_mahasiswa.jenis_berkas', 'sidang'),
                'latest_sidang_uploaded_at'
            )
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->whereHas('berkas', fn ($q) => $q->where('berkas_mahasiswa.jenis_berkas', 'sidang')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('usulan_skripsi.is_active', true)))
            ->with([
                'user',
                'latestApprovedUsulanWithTeamRelation.pembimbingUtama',
                'latestApprovedUsulanWithTeamRelation.pembimbingPendamping',
                'latestApprovedUsulanWithTeamRelation.penguji1',
                'latestApprovedUsulanWithTeamRelation.penguji2',
            ])
            ->withCount([
                'berkas as sidang_total' => fn ($q) => $q->where('berkas_mahasiswa.jenis_berkas', 'sidang')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('usulan_skripsi.is_active', true)),
                'berkas as sidang_pending' => fn ($q) => $q->where('berkas_mahasiswa.jenis_berkas', 'sidang')->where('berkas_mahasiswa.status', 'pending')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('usulan_skripsi.is_active', true)),
                'berkas as sidang_rejected' => fn ($q) => $q->where('berkas_mahasiswa.jenis_berkas', 'sidang')->where('berkas_mahasiswa.status', 'rejected')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('usulan_skripsi.is_active', true)),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $query->whereHas('jadwalPendaftaran', function ($jadwalQuery) use ($dateFrom, $dateTo) {
                $jadwalQuery->where('jenis', 'sidang')
                    ->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('usulan_skripsi.is_active', true));
                if ($dateFrom !== '') {
                    $jadwalQuery->whereDate('jadwal_pendaftaran.tanggal', '>=', $dateFrom);
                }
                if ($dateTo !== '') {
                    $jadwalQuery->whereDate('jadwal_pendaftaran.tanggal', '<=', $dateTo);
                }
            });
        }

        $mahasiswaList = $query
            ->orderBy('users.name')
            ->orderBy('mahasiswa.id', 'desc')
            ->get()
            ->filter(fn (Mahasiswa $item) => (int) $item->sidang_pending === 0 && (int) $item->sidang_rejected === 0 && (int) $item->sidang_total > 0)
            ->values();

        $jadwalList = JadwalPendaftaran::whereIn('mahasiswa_id', $mahasiswaList->pluck('id'))
            ->where('jenis', 'sidang')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->get()
            ->groupBy('mahasiswa_id');

        $jadwalMap = $jadwalList->map(fn (Collection $items) => $items
            ->sortByDesc(fn (JadwalPendaftaran $jadwal) => sprintf('%010d-%010d', $jadwal->attempt_ke ?? 0, $jadwal->id))
            ->first());

        $latestResultMap = $mahasiswaList->mapWithKeys(function (Mahasiswa $mahasiswa) {
            $usulan = $mahasiswa->latestActiveUsulan();

            if (!$usulan) {
                return [$mahasiswa->id => null];
            }

            return [$mahasiswa->id => $this->penilaianTahapService->finalResult($usulan, 'sidang')];
        });

        $canRescheduleMap = $mahasiswaList->mapWithKeys(function (Mahasiswa $mahasiswa) use ($jadwalMap, $latestResultMap) {
            $jadwal = $jadwalMap->get($mahasiswa->id);
            $hasil = $latestResultMap->get($mahasiswa->id);

            return [$mahasiswa->id => $this->canCreateRetakeJadwal($jadwal, $hasil)];
        });

        return view('admin.penjadwalan.sidang.index', [
            'mahasiswaList' => $mahasiswaList,
            'jadwalMap' => $jadwalMap,
            'latestResultMap' => $latestResultMap,
            'canRescheduleMap' => $canRescheduleMap,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        [$jadwal, $isRetakeDraft] = $this->resolveEditableJadwal($mahasiswa);
        if ($jadwal->exists) {
            abort_if($jadwal->status === JadwalPendaftaran::STATUS_SCHEDULED, 403, 'Jadwal yang sudah selesai tidak dapat diubah admin.');
            $this->syncDosenFields($jadwal, $mahasiswa);
        }

        return view('admin.penjadwalan.sidang.edit', [
            'mahasiswa' => $mahasiswa->load([
                'user',
                'latestApprovedUsulanWithTeamRelation.pembimbingUtama',
                'latestApprovedUsulanWithTeamRelation.pembimbingPendamping',
                'latestApprovedUsulanWithTeamRelation.penguji1',
                'latestApprovedUsulanWithTeamRelation.penguji2',
            ]),
            'jadwal' => $jadwal,
            'isRetakeDraft' => $isRetakeDraft,
        ]);
    }

    public function update(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        [$jadwal, $isRetakeDraft] = $this->resolveEditableJadwal($mahasiswa);
        abort_if($jadwal->exists && $jadwal->status === JadwalPendaftaran::STATUS_SCHEDULED, 403, 'Jadwal yang sudah selesai tidak dapat diubah admin.');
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

                    if (!is_string($jamMulai) || $jamMulai === '') {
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

        return $this->jadwalConflictService->withSchedulingLock(function () use ($jadwal, $mahasiswa, $usulan, $validated, $nextStatus, $isRetakeDraft): RedirectResponse {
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

            if (!$jadwal->exists) {
                $jadwal = $this->createJadwalAttempt($mahasiswa, $jadwal->attempt_ke ?? 1);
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

            if (in_array($nextStatus, JadwalPendaftaran::assessableStatuses(), true) && $usulan?->hasCompleteTeam()) {
                $this->penilaianTahapService->createAssignmentsFromJadwal($jadwal->fresh());
            }

            $this->logAndNotify($jadwal, $mahasiswa, $oldStatus, $oldTanggal, $oldJamMulai, $oldJamSelesai, $oldRuang);

            return redirect()
                ->route('admin.penjadwalan.sidang.index')
                ->with('success', $isRetakeDraft ? 'Jadwal ulang sidang berhasil disimpan.' : 'Jadwal sidang berhasil disimpan.');
        });
    }

    private function resolveEditableJadwal(Mahasiswa $mahasiswa): array
    {
        $usulan = $this->activeUsulanOrFail($mahasiswa);
        $this->latestBerkasOrFail($usulan);
        ActiveThesis::guardActive($usulan);

        $latestJadwal = $this->latestSidangJadwal($mahasiswa);
        $latestResult = $this->penilaianTahapService->finalResult($usulan, 'sidang');

        if (!$latestJadwal) {
            return [$this->makeDraftJadwal($mahasiswa, $usulan, 1), false];
        }

        if ($this->canCreateRetakeJadwal($latestJadwal, $latestResult)) {
            return [$this->makeDraftJadwal($mahasiswa, $usulan, ($latestJadwal->attempt_ke ?? 1) + 1), true];
        }

        return [$latestJadwal, false];
    }

    private function syncDosenFields(JadwalPendaftaran $jadwal, Mahasiswa $mahasiswa): void
    {
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        if (!$usulan) {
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

        if (!$changed) {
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

        if (!in_array($jadwal->status, JadwalPendaftaran::userVisibleStatuses(), true)) {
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
        abort_unless($usulan !== null, 404);

        return $usulan;
    }

    private function latestSidangJadwal(Mahasiswa $mahasiswa): ?JadwalPendaftaran
    {
        return JadwalPendaftaran::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis', 'sidang')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('attempt_ke')
            ->orderByDesc('id')
            ->first();
    }

    private function latestBerkasOrFail(UsulanSkripsi $usulan): BerkasMahasiswa
    {
        $latestBerkas = ActiveThesis::stageBerkasQuery($usulan, 'sidang')
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->first();

        abort_if(!$latestBerkas, 404);

        return $latestBerkas;
    }

    private function makeDraftJadwal(Mahasiswa $mahasiswa, UsulanSkripsi $usulan, int $attemptKe): JadwalPendaftaran
    {
        return new JadwalPendaftaran([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => 'sidang',
            'attempt_ke' => $attemptKe,
            'status' => JadwalPendaftaran::STATUS_PENDING,
            'scheduled_at' => null,
            'pembimbing_utama' => $usulan?->pembimbingUtama?->name,
            'pembimbing_pendamping' => $usulan?->pembimbingPendamping?->name,
            'penguji_1' => $usulan?->penguji1?->name,
            'penguji_2' => $usulan?->penguji2?->name,
        ]);
    }

    private function createJadwalAttempt(Mahasiswa $mahasiswa, int $attemptKe): JadwalPendaftaran
    {
        $usulan = $this->activeUsulanOrFail($mahasiswa);
        $this->latestBerkasOrFail($usulan);

        $jadwal = JadwalPendaftaran::query()->firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => 'sidang',
                'attempt_ke' => $attemptKe,
            ],
            $this->makeDraftJadwal($mahasiswa, $usulan, $attemptKe)->getAttributes()
        );

        if ($usulan->hasCompleteTeam()) {
            $this->penilaianTahapService->createAssignmentsFromJadwal($jadwal);
        }

        return $jadwal;
    }

    private function canCreateRetakeJadwal(?JadwalPendaftaran $jadwal, $hasil): bool
    {
        return $jadwal
            && $jadwal->jenis === 'sidang'
            && $jadwal->status === JadwalPendaftaran::STATUS_SCHEDULED
            && ($jadwal->attempt_ke ?? 1) === 1
            && $hasil
            && $hasil->status === 'gagal'
            && (int) $hasil->percobaan_ke === 1;
    }
}
