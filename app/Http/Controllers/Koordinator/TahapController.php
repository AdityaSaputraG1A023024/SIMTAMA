<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\UsulanSkripsi;
use App\Services\PenilaianTahapService;
use Illuminate\View\View;

class TahapController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $service)
    {
    }

    public function show(UsulanSkripsi $usulan): View
    {
        $usulan->load([
            'mahasiswa.user',
            'penguji1',
            'penguji2',
            'penilaianTahap.dosen',
            'hasilTahap.penentu',
            'hasilTahap.revisi.persetujuan',
        ]);

        $stageOptions = $this->stageOptionsForJalur($usulan->jalur);

        $jadwalMap = JadwalPendaftaran::query()
            ->where('usulan_skripsi_id', $usulan->id)
            ->whereIn('jenis', $stageOptions)
            ->orderBy('attempt_ke')
            ->get()
            ->keyBy('jenis'); // Percobaan terbaru menimpa yang lama.

        return view('koordinator.tahap.show', [
            'usulan' => $usulan,
            'stageOptions' => $stageOptions,
            'jadwalMap' => $jadwalMap,
            'service' => $this->service,
        ]);
    }

    private function stageOptionsForJalur(?string $jalur): array
    {
        return match ($jalur) {
            'publikasi' => ['sempro', 'evaluasi_publikasi'],
            'reguler' => ['sempro', 'semhas', 'sidang'],
            default => PenilaianTahapService::TAHAP_OPTIONS,
        };
    }
}
