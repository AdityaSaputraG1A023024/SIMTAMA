<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\UsulanSkripsi;
use App\Services\PenilaianTahapService;
use Illuminate\View\View;

class TahapBimbinganController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $service)
    {
    }

    public function show(UsulanSkripsi $usulan): View
    {
        $userId = auth()->id();

        abort_unless(in_array($userId, [$usulan->pembimbing_utama_id, $usulan->pembimbing_pendamping_id], true), 403);

        $usulan->load([
            'mahasiswa.user',
            'pembimbingUtama',
            'pembimbingPendamping',
            'penguji1',
            'penguji2',
            'penilaianTahap.dosen',
            'hasilTahap.penentu',
            'hasilTahap.revisi.persetujuan',
        ]);
        $stageOptions = $this->stageOptionsForJalur($usulan->jalur);

        $jadwalMap = JadwalPendaftaran::query()
            ->where('usulan_skripsi_id', $usulan->id)
            ->when(
                $stageOptions !== [],
                fn ($query) => $query->whereIn('jenis', $stageOptions),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->orderBy('attempt_ke')
            ->get()
            ->keyBy('jenis'); // Percobaan terbaru menimpa yang lama.

        return view('dosen.tahap-bimbingan.show', [
            'usulan' => $usulan,
            'stageOptions' => $stageOptions,
            'jadwalMap' => $jadwalMap,
            'service' => $this->service,
        ]);
    }

    private function stageOptionsForJalur(?string $jalur): array
    {
        return match ($jalur) {
            'reguler' => ['sempro', 'semhas', 'sidang'],
            'publikasi' => ['sempro', 'evaluasi_publikasi'],
            default => [],
        };
    }
}
