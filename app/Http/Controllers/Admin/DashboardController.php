<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use App\Models\Pengumuman;
use App\Models\Periode;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $totalMahasiswa = Mahasiswa::count();
        $totalDosenKoordinator = User::query()->dosenDanKoordinator()->count();
        $berkasPending = BerkasMahasiswa::query()->where('status', 'pending')->count();
        $periodeAktif = Periode::query()->where('is_open', true)->count();
        $jadwalPending = JadwalPendaftaran::query()->where('status', 'pending')->count();
        $jadwalDone = JadwalPendaftaran::query()->where('status', 'done')->count();
        $jadwalScheduled = JadwalPendaftaran::query()->where('status', 'scheduled')->count();
        $jadwalCancelled = JadwalPendaftaran::query()->where('status', 'cancelled')->count();
        $pengumumanPublik = Pengumuman::query()->where('is_public', true)->count();
        $pengumumanInternal = Pengumuman::query()->where('is_public', false)->count();

        $dashboardCards = [
            ['label' => 'Mahasiswa', 'value' => (string) $totalMahasiswa, 'helper' => 'Total data', 'tone' => 'info'],
            ['label' => 'Dosen & Koordinator', 'value' => (string) $totalDosenKoordinator, 'helper' => 'Aktor akademik', 'tone' => 'approved'],
            ['label' => 'Berkas Pending', 'value' => (string) $berkasPending, 'helper' => 'Perlu validasi', 'tone' => 'pending'],
            ['label' => 'Periode Aktif', 'value' => (string) $periodeAktif, 'helper' => 'Sedang dibuka', 'tone' => 'draft'],
            ['label' => 'Jadwal Pending', 'value' => (string) $jadwalPending, 'helper' => 'Belum dijadwalkan', 'tone' => 'pending'],
            ['label' => 'Jadwal Dijadwalkan', 'value' => (string) $jadwalDone, 'helper' => 'Sudah diumumkan', 'tone' => 'approved'],
            ['label' => 'Jadwal Selesai', 'value' => (string) $jadwalScheduled, 'helper' => 'Acara terlaksana', 'tone' => 'info'],
            ['label' => 'Jadwal Dibatalkan', 'value' => (string) $jadwalCancelled, 'helper' => 'Perlu tindak lanjut', 'tone' => 'danger'],
            ['label' => 'Pengumuman Publik', 'value' => (string) $pengumumanPublik, 'helper' => 'Untuk umum', 'tone' => 'public'],
            ['label' => 'Pengumuman Internal', 'value' => (string) $pengumumanInternal, 'helper' => 'Internal', 'tone' => 'draft'],
        ];

        $quickActions = [
            ['label' => 'Kelola Periode', 'route' => route('admin.periode.index'), 'helper' => 'Atur fase'],
            ['label' => 'Validasi Sempro', 'route' => route('admin.pendaftaran.sempro.index'), 'helper' => 'Cek berkas'],
            ['label' => 'Lihat Jadwal', 'route' => route('admin.penjadwalan.index'), 'helper' => 'Cek jadwal'],
            ['label' => 'Kelola Pengumuman', 'route' => route('admin.pengumuman.index'), 'helper' => 'Kelola info'],
            ['label' => 'Mahasiswa', 'route' => route('admin.mahasiswa.index'), 'helper' => 'Kelola data'],
            ['label' => 'Koordinator dan Dosen', 'route' => route('admin.dosen.index'), 'helper' => 'Kelola akun'],
        ];

        $recentPendingBerkas = BerkasMahasiswa::query()
            ->with(['mahasiswa.user'])
            ->where('status', 'pending')
            ->latest('uploaded_at')
            ->limit(5)
            ->get();

        $recentSchedules = JadwalPendaftaran::query()
            ->with(['mahasiswa.user'])
            ->where('status', 'done')
            ->latest('tanggal')
            ->latest('jam_mulai')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'user' => $user,
            'dashboardCards' => $dashboardCards,
            'quickActions' => $quickActions,
            'recentPendingBerkas' => $recentPendingBerkas,
            'recentSchedules' => $recentSchedules,
        ]);
    }
}
