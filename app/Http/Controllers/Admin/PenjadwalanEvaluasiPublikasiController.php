<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\JadwalPemberitahuan;
use App\Models\JadwalPendaftaranLog;
use App\Models\Mahasiswa;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenjadwalanEvaluasiPublikasiController extends Controller
{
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
                    ->whereColumn('berkas_mahasiswa.mahasiswa_id', 'mahasiswa.id')
                    ->where('jenis_berkas', 'evaluasi_publikasi'),
                'latest_evaluasi_uploaded_at'
            )
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->whereHas('berkas', fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi'))
            ->with([
                'user',
                'latestApprovedUsulanWithTeamRelation.pembimbingUtama',
                'latestApprovedUsulanWithTeamRelation.pembimbingPendamping',
                'latestApprovedUsulanWithTeamRelation.penguji1',
                'latestApprovedUsulanWithTeamRelation.penguji2',
            ])
            ->withCount([
                'berkas as evaluasi_total' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi'),
                'berkas as evaluasi_pending' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'pending'),
                'berkas as evaluasi_rejected' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'rejected'),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $query->whereHas('jadwalPendaftaran', function ($jadwalQuery) use ($dateFrom, $dateTo) {
                $jadwalQuery->where('jenis', 'evaluasi_publikasi');
                if ($dateFrom !== '') {
                    $jadwalQuery->whereDate('tanggal', '>=', $dateFrom);
                }
                if ($dateTo !== '') {
                    $jadwalQuery->whereDate('tanggal', '<=', $dateTo);
                }
            });
        }

        $query->havingRaw('evaluasi_pending = 0 AND evaluasi_rejected = 0 AND evaluasi_total > 0');

        $mahasiswaList = $query
            ->orderBy('users.name')
            ->orderBy('mahasiswa.id', 'desc')
            ->get();

        $jadwalMap = JadwalPendaftaran::whereIn('mahasiswa_id', $mahasiswaList->pluck('id'))
            ->where('jenis', 'evaluasi_publikasi')
            ->get()
            ->keyBy('mahasiswa_id');

        return view('admin.penjadwalan.evaluasi-publikasi.index', [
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

        return view('admin.penjadwalan.evaluasi-publikasi.edit', [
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
        $oldStatus = $jadwal->status;
        $oldTanggal = $jadwal->tanggal;
        $oldJamMulai = $jadwal->jam_mulai;
        $oldJamSelesai = $jadwal->jam_selesai;
        $oldRuang = $jadwal->ruang;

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
            'status' => ['required', 'in:pending,done,rescheduled,cancelled,scheduled'],
        ]);

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        $nextStatus = $validated['status'];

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
            ->route('admin.penjadwalan.evaluasi-publikasi.index')
            ->with('success', 'Jadwal evaluasi publikasi berhasil disimpan.');
    }

    private function getOrCreateJadwal(Mahasiswa $mahasiswa): JadwalPendaftaran
    {
        $latestBerkas = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis_berkas', 'evaluasi_publikasi')
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->first();

        abort_if(!$latestBerkas, 404);

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        return JadwalPendaftaran::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $latestBerkas->usulan_skripsi_id,
                'jenis' => 'evaluasi_publikasi',
            ],
            [
                'status' => 'pending',
                'scheduled_at' => null,
                'pembimbing_utama' => $usulan?->pembimbingUtama?->name,
                'pembimbing_pendamping' => $usulan?->pembimbingPendamping?->name,
                'penguji_1' => $usulan?->penguji1?->name,
                'penguji_2' => $usulan?->penguji2?->name,
            ]
        );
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
            JadwalPendaftaran::STATUS_RESCHEDULED,
            JadwalPendaftaran::STATUS_SCHEDULED,
        ], true)) {
            return $jadwal->scheduled_at ?? now();
        }

        return $jadwal->scheduled_at;
    }
}
