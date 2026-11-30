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
        ]);

        $stageOptions = $this->stageOptionsForJalur($usulan->jalur);

        $jadwalMap = JadwalPendaftaran::query()
            ->where('usulan_skripsi_id', $usulan->id)
            ->whereIn('jenis', $stageOptions)
            ->get()
            ->keyBy('jenis');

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
