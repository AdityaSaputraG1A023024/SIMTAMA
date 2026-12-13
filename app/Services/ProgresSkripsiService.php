<?php

namespace App\Services;

use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;

/**
 * Ringkasan posisi mahasiswa pada alur resmi, dipakai dashboard mahasiswa dan progres koordinator.
 *
 * Setiap butir berisi: title, description, state (done|current|warning|blocked|upcoming), syarat (daftar yang belum terpenuhi).
 */
class ProgresSkripsiService
{
    public function __construct(
        private readonly PrasyaratTahapService $prasyarat,
        private readonly KompreService $kompre,
        private readonly AdministrasiAkhirService $administrasiAkhir,
    ) {}

    /** @return array<string, array{title: string, description: string, state: string, syarat: list<string>}> per kunci tahap */
    public function tahap(Mahasiswa $mahasiswa, ?UsulanSkripsi $usulan): array
    {
        if (! $mahasiswa->hasSelectedJalur()) {
            return [];
        }

        $berikutnya = $usulan ? $this->prasyarat->tahapBerikutnya($usulan) : null;

        return collect(PrasyaratTahapService::urutanTahap($mahasiswa->jalur))
            ->mapWithKeys(fn (string $tahap) => [$tahap => [
                'title' => $this->prasyarat->label($tahap),
                'syarat' => [],
                ...$this->kondisiTahap($mahasiswa, $usulan, $tahap, $berikutnya),
            ]])
            ->all();
    }

    /** Kompre berjalan paralel dengan tahap lain. */
    public function kompre(Mahasiswa $mahasiswa): array
    {
        $terakhir = $this->kompre->terakhir($mahasiswa);
        $syarat = $this->kompre->unmet($mahasiswa);

        [$state, $description] = match (true) {
            $mahasiswa->hasPassedKompre() => ['done', 'Lulus. Berlaku sebagai syarat sidang.'],
            (bool) $terakhir?->hasil => ['warning', 'Belum lulus. Ikuti ujian perbaikan pada periode berikutnya.'],
            $terakhir !== null => ['current', $terakhir->statusLabel().'.'],
            $syarat !== [] => ['blocked', 'Belum dapat mendaftar.'],
            default => ['current', 'Syarat terpenuhi. Daftar saat periode dibuka.'],
        };

        return [
            'title' => 'Ujian Komprehensif',
            'description' => $description,
            'state' => $state,
            'syarat' => $state === 'blocked' ? $syarat : [],
        ];
    }

    public function administrasiAkhir(?UsulanSkripsi $usulan): array
    {
        $selesai = $usulan?->selesai_at;
        $terbuka = $usulan && ! $selesai && $this->administrasiAkhir->alasanTerkunci($usulan) === null;

        return [
            'title' => 'Administrasi Akhir',
            'description' => match (true) {
                (bool) $selesai => 'Skripsi dinyatakan selesai pada '.$selesai->locale('id')->translatedFormat('d F Y').'.',
                $terbuka => 'Berkas akhir perlu dilengkapi.',
                default => 'Dibuka setelah lulus sidang dan revisi disetujui.',
            },
            'state' => $selesai ? 'done' : ($terbuka ? 'current' : 'upcoming'),
            'syarat' => $terbuka ? $this->administrasiAkhir->kekurangan($usulan) : [],
        ];
    }

    /** @return array{description: string, state: string, syarat?: list<string>} */
    private function kondisiTahap(Mahasiswa $mahasiswa, ?UsulanSkripsi $usulan, string $tahap, ?string $berikutnya): array
    {
        if (! $usulan || ! $usulan->isApproved()) {
            return ['description' => 'Menunggu usulan disetujui.', 'state' => 'upcoming'];
        }

        $hasil = ActiveThesis::latestStageResult($usulan, $tahap);

        if ($hasil?->status === 'lulus') {
            return $hasil->revisiTuntas()
                ? ['description' => 'Lulus.', 'state' => 'done']
                : ['description' => "Lulus dengan {$hasil->keputusanLabel()}. Revisi belum disetujui semua dosen{$this->batas($hasil)}.", 'state' => 'warning'];
        }

        if ($tahap !== $berikutnya) {
            return ['description' => "Dibuka setelah lulus {$this->prasyarat->label($berikutnya)}.", 'state' => 'upcoming'];
        }

        $jadwal = $usulan->jadwalPendaftaran()
            ->where('jenis', $tahap)
            ->when($hasil, fn ($query) => $query->where('attempt_ke', '>', $hasil->percobaan_ke))
            ->whereIn('status', JadwalPendaftaran::assessableStatuses())
            ->latest('attempt_ke')
            ->first();

        if ($jadwal?->tanggal) {
            return ['description' => 'Dijadwalkan '.$jadwal->tanggal->locale('id')->translatedFormat('l, d F Y').'.', 'state' => 'current'];
        }

        $syarat = $this->prasyarat->unmet($mahasiswa, $usulan, $tahap);
        $awalan = $hasil?->keputusan === HasilTahap::ULANG ? "Perlu diulang{$this->batas($hasil)}. " : '';

        return [
            'description' => $awalan.match (true) {
                $syarat !== [] => 'Belum dapat mendaftar.',
                default => match (ActiveThesis::stageBerkasStatus($usulan, $tahap)) {
                    'pending' => 'Berkas menunggu validasi admin.',
                    'rejected' => 'Ada berkas yang perlu diunggah ulang.',
                    'approved' => 'Berkas disetujui, menunggu jadwal.',
                    default => 'Syarat terpenuhi. Daftar saat periode dibuka.',
                },
            },
            'state' => $awalan !== '' ? 'warning' : 'current',
            'syarat' => $syarat,
        ];
    }

    private function batas(HasilTahap $hasil): string
    {
        return $hasil->batas_waktu ? ', paling lambat '.$hasil->batas_waktu->locale('id')->translatedFormat('d F Y') : '';
    }
}
