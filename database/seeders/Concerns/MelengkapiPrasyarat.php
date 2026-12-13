<?php

namespace Database\Seeders\Concerns;

use App\Models\Bimbingan;
use App\Models\Mahasiswa;
use App\Models\UsulanSkripsi;
use Carbon\CarbonInterface;

/** Data contoh agar mahasiswa memenuhi syarat SKS dan bimbingan di PrasyaratTahapService. */
trait MelengkapiPrasyarat
{
    /** Usulan hanya bisa dibuat setelah eligibility disetujui dan jalur dipilih. */
    private function pilihJalur(Mahasiswa $mahasiswa, string $jalur): void
    {
        $mahasiswa->forceFill([
            'is_eligible_ta' => true,
            'eligible_checked_at' => now()->subMonths(9),
            'eligibility_verified_at' => now()->subMonths(9),
            'jalur' => $jalur,
            'jalur_selected_at' => now()->subMonths(9),
        ])->save();
    }

    private function lengkapiDataAkademik(Mahasiswa $mahasiswa): void
    {
        $mahasiswa->dataAkademik()->updateOrCreate([], [
            'sks_lulus' => 140,
            'ipk' => 3.4,
            'ada_nilai_d_e' => false,
            'nilai_metodologi' => 'B',
            'mk_skripsi_di_krs' => true,
            'mk_peminatan' => 4,
            'sks_peminatan' => 12,
            'diverifikasi_at' => now(),
        ]);
    }

    /** Satu bimbingan disetujui per hari dari PU dan PP, sebanyak jumlah minimal, berakhir pada $sampai. */
    private function lengkapiBimbingan(UsulanSkripsi $usulan, CarbonInterface $sampai): void
    {
        foreach (['PU' => $usulan->pembimbing_utama_id, 'PP' => $usulan->pembimbing_pendamping_id] as $jenis => $dosenId) {
            foreach (range(1, config('skripsi.bimbingan_minimal')) as $ke) {
                Bimbingan::updateOrCreate(
                    [
                        'usulan_skripsi_id' => $usulan->id,
                        'jenis_pembimbing' => $jenis,
                        'topik' => "Bimbingan rutin {$ke} ({$sampai->format('m/Y')})",
                    ],
                    [
                        'mahasiswa_id' => $usulan->mahasiswa_id,
                        'dosen_id' => $dosenId,
                        'tanggal_bimbingan' => $sampai->copy()->subDays($ke)->toDateString(),
                        'hasil_bimbingan' => 'Lanjutkan sesuai rencana.',
                        'status' => 'approved',
                        'verified_at' => $sampai,
                    ],
                );
            }
        }
    }
}
