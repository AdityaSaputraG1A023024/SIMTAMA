<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use App\Models\ReviewUsulanSkripsi;
use App\Models\TopikSkripsi;
use App\Models\UsulanSkripsi;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = auth()->user();

        $stats = $this->buildDashboardStats();
        $latestQueue = $this->buildLatestQueue();
        $dosenWorkload = $this->buildDosenWorkload();
        $dashboardCards = $this->buildDashboardCards($stats);
        $quickActions = $this->buildQuickActions();
        $personalDosenSummary = $this->buildPersonalDosenSummary($user);
        $personalDosenActions = $this->buildPersonalDosenActions();

        return view('koordinator.dashboard', [
            'user' => $user,
            'dashboardCards' => $dashboardCards,
            'quickActions' => $quickActions,
            'latestQueue' => $latestQueue,
            'dosenWorkload' => $dosenWorkload,
            'personalDosenSummary' => $personalDosenSummary,
            'personalDosenActions' => $personalDosenActions,
        ]);
    }

    /**
     * @return array{
     *   pendingCount:int,
     *   underReviewCount:int,
     *   reassignCount:int,
     *   approvedCount:int,
     *   activeDosenCount:int,
     *   activeMahasiswaCount:int,
     *   activeUsulanCount:int
     * }
     */
    private function buildDashboardStats(): array
    {
        $pendingCount = UsulanSkripsi::query()->where('status', 'submitted')->count();
        $underReviewCount = UsulanSkripsi::query()
            ->where('status', 'under_review')
            ->whereHas('reviews', fn($query) => $query->where('status_review', 'assigned'))
            ->count();

        $reassignCount = UsulanSkripsi::query()
            ->where('status', 'under_review')
            ->with('reviews')
            ->get()
            ->filter(fn($usulan) => $usulan->needsReassign())
            ->count();

        return [
            'pendingCount' => $pendingCount,
            'underReviewCount' => $underReviewCount,
            'reassignCount' => $reassignCount,
            'approvedCount' => UsulanSkripsi::query()->where('status', 'approved')->count(),
            'activeDosenCount' => User::query()->dosenOnly()->where('is_active', true)->count(),
            'activeMahasiswaCount' => Mahasiswa::query()->count(),
            'activeUsulanCount' => UsulanSkripsi::query()->whereIn('status', ['submitted', 'under_review', 'approved'])->count(),
        ];
    }

    /**
     * @return Collection<int, UsulanSkripsi>
     */
    private function buildLatestQueue(): Collection
    {
        return UsulanSkripsi::query()
            ->with(['mahasiswa.user', 'kbk'])
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function buildDosenWorkload(): Collection
    {
        /** @var Collection<int, User> $dosenWorkload */
        $dosenWorkload = User::query()
            ->dosenDanKoordinator()
            ->with('kbk')
            ->withCount([
                'assignedUsulanReviews as reviewer_aktif' => fn($query) => $query->where('status_review', 'assigned')->whereHas('usulanSkripsi', fn($q) => $q->where('is_active', true)),
                'assignedUsulanReviews as reviewer_selesai' => fn($query) => $query->whereIn('status_review', ['approved', 'rejected'])->whereHas('usulanSkripsi', fn($q) => $q->where('is_active', true)),
                'pembimbingUtamaUsulan as pembimbing_utama_count' => fn($query) => $query->where('is_active', true),
                'pembimbingPendampingUsulan as pembimbing_pendamping_count' => fn($query) => $query->where('is_active', true),
                'pengujiSatuUsulan as penguji_satu_count' => fn($query) => $query->where('is_active', true),
                'pengujiDuaUsulan as penguji_dua_count' => fn($query) => $query->where('is_active', true),
            ])
            ->get()
            ->map(function (User $dosen): User {
                $reviewerAktif = (int) $dosen->reviewer_aktif;
                $reviewerSelesai = (int) $dosen->reviewer_selesai;
                $pembimbingUtama = (int) $dosen->pembimbing_utama_count;
                $pembimbingPendamping = (int) $dosen->pembimbing_pendamping_count;
                $pengujiSatu = (int) $dosen->penguji_satu_count;
                $pengujiDua = (int) $dosen->penguji_dua_count;

                $dosen->total_beban = $reviewerAktif
                    + $reviewerSelesai
                    + $pembimbingUtama
                    + $pembimbingPendamping
                    + $pengujiSatu
                    + $pengujiDua;

                return $dosen;
            })
            ->sortBy('total_beban')
            ->take(5)
            ->values();

        return $dosenWorkload;
    }

    /**
     * @param array{
     *   pendingCount:int,
     *   underReviewCount:int,
     *   reassignCount:int,
     *   approvedCount:int,
     *   activeDosenCount:int,
     *   activeMahasiswaCount:int,
     *   activeUsulanCount:int
     * } $stats
     * @return array<int, array{label:string, value:string, helper:string, tone:string}>
     */
    private function buildDashboardCards(array $stats): array
    {
        return [
            ['label' => 'Pending', 'value' => (string) $stats['pendingCount'], 'helper' => 'Menunggu reviewer', 'tone' => 'pending'],
            ['label' => 'Under Review', 'value' => (string) $stats['underReviewCount'], 'helper' => 'Review berjalan', 'tone' => 'under_review'],
            ['label' => 'Reassign', 'value' => (string) $stats['reassignCount'], 'helper' => 'Butuh reviewer baru', 'tone' => 'danger'],
            ['label' => 'Approved', 'value' => (string) $stats['approvedCount'], 'helper' => 'Sudah final', 'tone' => 'approved'],
            ['label' => 'Dosen Aktif', 'value' => (string) $stats['activeDosenCount'], 'helper' => 'Siap diassign', 'tone' => 'info'],
            ['label' => 'Mahasiswa Aktif', 'value' => (string) $stats['activeMahasiswaCount'], 'helper' => "{$stats['activeUsulanCount']} usulan aktif", 'tone' => 'draft'],
        ];
    }

    /**
     * @return array<int, array{label:string, route:string, helper:string}>
     */
    private function buildQuickActions(): array
    {
        return [
            ['label' => 'Pending Review', 'route' => route('koordinator.usulan.pending'), 'helper' => 'Assign reviewer'],
            ['label' => 'Reassign Reviewer', 'route' => route('koordinator.usulan.reassign'), 'helper' => 'Ganti reviewer'],
            ['label' => 'Approved & Tim Dosen', 'route' => route('koordinator.usulan.approved'), 'helper' => 'Tetapkan tim'],
            ['label' => 'Daftar Mahasiswa', 'route' => route('koordinator.mahasiswa.index'), 'helper' => 'Lihat progres'],
            ['label' => 'Daftar Dosen', 'route' => route('koordinator.dosen.index'), 'helper' => 'Lihat beban'],
        ];
    }

    /**
     * @return array{
     *   cards: array<int, array{label:string, value:string, helper:string, tone:string}>,
     *   activeReviews: Collection<int, ReviewUsulanSkripsi>,
     *   upcomingJadwal: Collection<int, JadwalPendaftaran>
     * }
     */
    private function buildPersonalDosenSummary(User $user): array
    {
        $activeReviews = ReviewUsulanSkripsi::query()
            ->with(['usulanSkripsi.mahasiswa.user', 'usulanSkripsi.kbk'])
            ->where('reviewer_id', $user->id)
            ->where('status_review', 'assigned')
            ->latest('assigned_at')
            ->limit(4)
            ->get();

        $upcomingJadwal = JadwalPendaftaran::query()
            ->with(['mahasiswa.user', 'usulanSkripsi'])
            ->where('status', JadwalPendaftaran::STATUS_DONE)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(function ($query) use ($user) {
                $query->whereHas('usulanSkripsi', function ($subQuery) use ($user) {
                    $subQuery
                        ->where('pembimbing_utama_id', $user->id)
                        ->orWhere('pembimbing_pendamping_id', $user->id)
                        ->orWhere('penguji_1_id', $user->id)
                        ->orWhere('penguji_2_id', $user->id);
                })
                    ->orWhere('pembimbing_utama', $user->name)
                    ->orWhere('pembimbing_pendamping', $user->name)
                    ->orWhere('penguji_1', $user->name)
                    ->orWhere('penguji_2', $user->name);
            })
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(4)
            ->get();

        $mahasiswaBimbinganAktif = UsulanSkripsi::query()
            ->active()
            ->where(function ($query) use ($user) {
                $query->where('pembimbing_utama_id', $user->id)
                    ->orWhere('pembimbing_pendamping_id', $user->id);
            })
            ->distinct('mahasiswa_id')
            ->count('mahasiswa_id');

        $topikAktif = TopikSkripsi::query()
            ->where('dosen_id', $user->id)
            ->count();

        return [
            'cards' => [
                ['label' => 'Review Aktif', 'value' => (string) $activeReviews->count(), 'helper' => 'Assignment reviewer pribadi', 'tone' => 'under_review'],
                ['label' => 'Agenda Terdekat', 'value' => (string) $upcomingJadwal->count(), 'helper' => $upcomingJadwal->isNotEmpty() ? $upcomingJadwal->first()->tanggal->locale('id')->translatedFormat('d M Y') : 'Belum ada jadwal', 'tone' => $upcomingJadwal->isNotEmpty() ? 'info' : 'draft'],
                ['label' => 'Mahasiswa Bimbingan', 'value' => (string) $mahasiswaBimbinganAktif, 'helper' => 'Assignment pembimbing aktif', 'tone' => $mahasiswaBimbinganAktif > 0 ? 'approved' : 'draft'],
                ['label' => 'Topik Tawaran', 'value' => (string) $topikAktif, 'helper' => 'Topik skripsi milik Anda', 'tone' => $topikAktif > 0 ? 'info' : 'draft'],
            ],
            'activeReviews' => $activeReviews,
            'upcomingJadwal' => $upcomingJadwal,
        ];
    }

    /**
     * @return array<int, array{label:string, route:string, helper:string}>
     */
    private function buildPersonalDosenActions(): array
    {
        return [
            ['label' => 'Review Usulan', 'route' => route('dosen.review.index'), 'helper' => 'Lihat assignment reviewer'],
            ['label' => 'Riwayat Review', 'route' => route('dosen.review.history'), 'helper' => 'Pantau hasil review'],
            ['label' => 'Jadwal', 'route' => route('dosen.jadwal.index'), 'helper' => 'Cek agenda pribadi'],
            ['label' => 'Validasi Bimbingan', 'route' => route('dosen.bimbingan.index'), 'helper' => 'Proses bimbingan mahasiswa'],
            ['label' => 'Manajemen Topik', 'route' => route('dosen.topik-skripsi.index'), 'helper' => 'Kelola topik skripsi'],
        ];
    }
}
