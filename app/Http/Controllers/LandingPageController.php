<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use App\Models\JadwalPendaftaran;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(): View
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        return view('welcome', [
            'informasiList' => Informasi::query()
                ->with('creator')
                ->latest()
                ->take(3)
                ->get(),
            'pengumumanList' => Pengumuman::query()
                ->with('creator')
                ->where('is_public', true)
                ->latest()
                ->take(3)
                ->get(),
            'bulanJadwal' => $monthStart->locale('id')->translatedFormat('F Y'),
            'jadwalBulanan' => JadwalPendaftaran::query()
                ->whereIn('jenis', ['sempro', 'semhas', 'sidang'])
                ->where('status', JadwalPendaftaran::STATUS_DONE)
                ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->with([
                    'mahasiswa.user',
                    'usulanSkripsi.pembimbingUtama',
                    'usulanSkripsi.pembimbingPendamping',
                    'usulanSkripsi.penguji1',
                    'usulanSkripsi.penguji2',
                ])
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->orderBy('id')
                ->get()
                ->groupBy('jenis'),
            'bebanPembimbing' => User::query()
                ->whereIn('role', ['dosen', 'koordinator'])
                ->withCount([
                    'pembimbingUtamaUsulan as pembimbing_utama_count' => fn ($query) => $query->where('is_active', true),
                    'pembimbingPendampingUsulan as pembimbing_pendamping_count' => fn ($query) => $query->where('is_active', true),
                ])
                ->orderBy('name')
                ->get()
                ->sortByDesc(fn (User $dosen) => (int) $dosen->pembimbing_utama_count + (int) $dosen->pembimbing_pendamping_count)
                ->values(),
        ]);
    }
}
