<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\JadwalPemberitahuan;
use App\Models\JadwalPendaftaran;
use App\Models\PenilaianTahap;
use App\Services\PenilaianTahapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $penilaianTahapService)
    {
    }

    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $filters = [
            'search' => trim((string) $request->get('search', '')),
            'jenis' => (string) $request->get('jenis', 'all'),
            'status' => (string) $request->get('status', 'all'),
            'date_from' => (string) $request->get('date_from', ''),
            'date_to' => (string) $request->get('date_to', ''),
        ];

        $allowedStatuses = JadwalPendaftaran::userVisibleStatuses();
        if ($filters['status'] !== 'all' && !in_array($filters['status'], $allowedStatuses, true)) {
            $filters['status'] = 'all';
        }

        $allowedJenis = ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi'];
        if ($filters['jenis'] !== 'all' && !in_array($filters['jenis'], $allowedJenis, true)) {
            $filters['jenis'] = 'all';
        }

        $query = JadwalPendaftaran::query()
            ->whereIn('status', JadwalPendaftaran::userVisibleStatuses())
            ->whereHas('usulanSkripsi', function ($q) use ($userId) {
                $q->where('is_active', true)
                    ->where(function ($assignedQuery) use ($userId) {
                        $assignedQuery->where('pembimbing_utama_id', $userId)
                            ->orWhere('pembimbing_pendamping_id', $userId)
                            ->orWhere('penguji_1_id', $userId)
                            ->orWhere('penguji_2_id', $userId);
                    });
            })
            ->with(['mahasiswa.user', 'usulanSkripsi']);

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('ruang', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function ($mahasiswaQuery) use ($search) {
                        $mahasiswaQuery->where('npm', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($userQuery) use ($search) {
                                $userQuery->where('name', 'like', "%{$search}%");
                            });
                    })
                    ->orWhereHas('usulanSkripsi', function ($usulanQuery) use ($search) {
                        $usulanQuery->where('judul', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['jenis'] !== 'all') {
            $query->where('jenis', $filters['jenis']);
        }

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('tanggal', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('tanggal', '<=', $filters['date_to']);
        }

        $jadwalList = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->paginate(10)
            ->appends($filters);

        $unreadIds = JadwalPemberitahuan::where('user_id', $userId)
            ->whereIn('jadwal_pendaftaran_id', $jadwalList->pluck('id'))
            ->whereNull('read_at')
            ->pluck('jadwal_pendaftaran_id')
            ->all();

        return view('dosen.jadwal.index', [
            'jadwalList' => $jadwalList,
            'unreadIds' => $unreadIds,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, JadwalPendaftaran $jadwal): View
    {
        $userId = $request->user()->id;

        abort_if(!in_array($jadwal->status, JadwalPendaftaran::userVisibleStatuses(), true), 403);

        $allowed = $jadwal->usulanSkripsi()
            ->where(function ($q) use ($userId) {
                $q->where('pembimbing_utama_id', $userId)
                    ->orWhere('pembimbing_pendamping_id', $userId)
                    ->orWhere('penguji_1_id', $userId)
                    ->orWhere('penguji_2_id', $userId);
            })
            ->where('is_active', true)
            ->exists();

        abort_if(!$allowed, 403);

        JadwalPemberitahuan::where('user_id', $userId)
            ->where('jadwal_pendaftaran_id', $jadwal->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $jadwal->load([
            'mahasiswa.user',
            'usulanSkripsi.hasilTahap',
            'logs',
            'penilaianTahap.dosen',
        ]);

        $penilaianList = $jadwal->penilaianTahap->sortBy(
            fn (PenilaianTahap $item) => PenilaianTahap::roleOrder()[$item->peran] ?? 999
        )->values();
        $myPenilaian = $penilaianList->firstWhere('dosen_id', $userId);
        $hasil = $this->penilaianTahapService->resultForJadwal($jadwal);
        $isUtama = $myPenilaian?->peran === PenilaianTahap::ROLE_PENGUJI_1;
        $canOpenResult = $jadwal->jenis === 'semhas'
            ? $hasil !== null
            : $isUtama;

        return view('dosen.jadwal.show', [
            'jadwal' => $jadwal,
            'penilaianList' => $penilaianList,
            'myPenilaian' => $myPenilaian,
            'hasil' => $hasil,
            'canAssess' => in_array($jadwal->status, JadwalPendaftaran::assessableStatuses(), true),
            'canOpenResult' => $canOpenResult,
            'currentAttempt' => $jadwal->jenis === 'sidang'
                ? $this->penilaianTahapService->attemptNumberForJadwal($jadwal)
                : $this->penilaianTahapService->currentAttempt($jadwal->usulanSkripsi, $jadwal->jenis),
            'stageLabel' => $this->penilaianTahapService->stageLabel($jadwal->jenis),
        ]);
    }
}
