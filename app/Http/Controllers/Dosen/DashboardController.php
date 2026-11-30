<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Models\JadwalPendaftaran;
use App\Models\ReviewUsulanSkripsi;
use App\Models\TopikSkripsi;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $reviewStats = ReviewUsulanSkripsi::query()
            ->where('reviewer_id', $user->id)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->selectRaw("SUM(CASE WHEN status_review = 'assigned' THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status_review IN ('approved', 'rejected') THEN 1 ELSE 0 END) as completed")
            ->selectRaw("SUM(CASE WHEN status_review = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->first();

        $bimbinganStats = Bimbingan::query()
            ->where('dosen_id', $user->id)
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved")
            ->first();

        $topikAktif = TopikSkripsi::query()
            ->where('dosen_id', $user->id)
            ->count();

        $upcomingJadwal = JadwalPendaftaran::query()
            ->with(['mahasiswa.user', 'usulanSkripsi'])
            ->where('status', JadwalPendaftaran::STATUS_DONE)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->whereHas('usulanSkripsi', function ($subQuery) use ($user) {
                $subQuery
                    ->where('is_active', true)
                    ->where(function ($assignedQuery) use ($user) {
                        $assignedQuery
                            ->where('pembimbing_utama_id', $user->id)
                            ->orWhere('pembimbing_pendamping_id', $user->id)
                            ->orWhere('penguji_1_id', $user->id)
                            ->orWhere('penguji_2_id', $user->id);
                    });
            })
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(5)
            ->get();

        $activeReviews = ReviewUsulanSkripsi::query()
            ->with(['usulanSkripsi.mahasiswa.user', 'usulanSkripsi.kbk'])
            ->where('reviewer_id', $user->id)
            ->where('status_review', 'assigned')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->latest('assigned_at')
            ->limit(4)
            ->get();

        $dashboardCards = [
            ['label' => 'Review Aktif', 'value' => (string) ($reviewStats->active ?? 0), 'helper' => 'Perlu ditindaklanjuti', 'tone' => 'under_review'],
            ['label' => 'Review Selesai', 'value' => (string) ($reviewStats->completed ?? 0), 'helper' => 'Sudah dikirim', 'tone' => 'approved'],
            ['label' => 'Assignment Dibatalkan', 'value' => (string) ($reviewStats->cancelled ?? 0), 'helper' => 'Riwayat cancel', 'tone' => 'danger'],
            ['label' => 'Jadwal Terdekat', 'value' => (string) $upcomingJadwal->count(), 'helper' => $upcomingJadwal->isNotEmpty() ? $upcomingJadwal->first()->tanggal->locale('id')->translatedFormat('d M Y') : 'Belum tersedia', 'tone' => $upcomingJadwal->isNotEmpty() ? 'info' : 'draft'],
        ];

        $quickActions = [
            ['label' => 'Review Usulan', 'route' => route('dosen.review.index'), 'helper' => 'Buka antrean'],
            ['label' => 'Validasi Bimbingan', 'route' => route('dosen.bimbingan.index'), 'helper' => 'Cek catatan'],
            ['label' => 'Jadwal', 'route' => route('dosen.jadwal.index'), 'helper' => 'Lihat agenda'],
            ['label' => 'Topik Tawaran', 'route' => route('dosen.topik-skripsi.index'), 'helper' => 'Kelola topik'],
        ];

        return view('dosen.dashboard', [
            'user' => $user,
            'dashboardCards' => $dashboardCards,
            'quickActions' => $quickActions,
            'activeReviews' => $activeReviews,
            'upcomingJadwal' => $upcomingJadwal,
            'pendingBimbingan' => (int) ($bimbinganStats->pending ?? 0),
            'approvedBimbingan' => (int) ($bimbinganStats->approved ?? 0),
            'topikAktif' => $topikAktif,
        ]);
    }
}
