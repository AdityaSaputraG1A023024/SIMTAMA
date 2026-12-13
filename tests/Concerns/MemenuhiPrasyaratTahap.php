<?php

namespace Tests\Concerns;

use App\Models\BerkasMahasiswa;
use App\Models\Bimbingan;
use App\Models\DataAkademik;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\PersyaratanBerkas;
use App\Models\UsulanSkripsi;
use App\Services\BerkasRequirementService;
use Carbon\CarbonInterface;

/**
 * Menyiapkan usulan sehingga sebuah tahap siap didaftarkan atau dijadwalkan.
 */
trait MemenuhiPrasyaratTahap
{
    protected function penuhiPrasyarat(UsulanSkripsi $usulan, string $tahap, bool $denganBerkas = true): void
    {
        $this->isiDataAkademik($usulan->mahasiswa);

        $sebelumnya = match ($tahap) {
            'semhas', 'evaluasi_publikasi' => ['sempro'],
            'sidang' => ['sempro', 'semhas'],
            default => [],
        };

        foreach ($sebelumnya as $urutan => $item) {
            $this->luluskanTahap($usulan, $item, now()->subMonths(8 - $urutan * 2));
        }

        $this->isiBimbingan($usulan, 'PU');
        $this->isiBimbingan($usulan, 'PP');

        if (in_array($tahap, ['sidang', 'evaluasi_publikasi'], true)) {
            $this->luluskanKompre($usulan->mahasiswa, $usulan->kbk_id);
        }

        if ($denganBerkas) {
            $this->setujuiSemuaBerkas($usulan, $tahap);
        }
    }

    protected function isiDataAkademik(Mahasiswa $mahasiswa, array $ubahan = []): DataAkademik
    {
        $data = $mahasiswa->dataAkademik()->updateOrCreate([], [
            'sks_lulus' => 140,
            'ipk' => 3.25,
            'ada_nilai_d_e' => false,
            'nilai_metodologi' => 'B',
            'mk_skripsi_di_krs' => true,
            'mk_peminatan' => 4,
            'sks_peminatan' => 12,
            'diverifikasi_at' => now(),
            ...$ubahan,
        ]);
        $mahasiswa->setRelation('dataAkademik', $data);

        return $data;
    }

    protected function isiBimbingan(UsulanSkripsi $usulan, string $jenis, int $jumlah = 10, ?CarbonInterface $tanggal = null): void
    {
        foreach (range(1, $jumlah) as $ke) {
            Bimbingan::create([
                'usulan_skripsi_id' => $usulan->id,
                'mahasiswa_id' => $usulan->mahasiswa_id,
                'dosen_id' => $jenis === 'PU' ? $usulan->pembimbing_utama_id : $usulan->pembimbing_pendamping_id,
                'jenis_pembimbing' => $jenis,
                'tanggal_bimbingan' => ($tanggal ?? now())->toDateString(),
                'topik' => "Bimbingan {$ke}",
                'hasil_bimbingan' => 'Hasil bimbingan',
                'status' => 'approved',
            ]);
        }
    }

    protected function luluskanKompre(Mahasiswa $mahasiswa, int $kbkId): KomprePendaftaran
    {
        return $mahasiswa->kompre()->create([
            'percobaan' => 1,
            'judul' => 'Tema Kompre',
            'kbk_id' => $kbkId,
            'file_formulir' => 'kompre/formulir.pdf',
            'file_transkrip' => 'kompre/transkrip.pdf',
            'status' => KomprePendaftaran::STATUS_SELESAI,
            'nilai_klaster_1' => 80,
            'nilai_klaster_2' => 80,
            'nilai_akhir' => 80,
            'hasil' => KomprePendaftaran::HASIL_LULUS,
        ]);
    }

    protected function luluskanTahap(UsulanSkripsi $usulan, string $tahap, ?CarbonInterface $tanggal = null): HasilTahap
    {
        JadwalPendaftaran::create([
            'mahasiswa_id' => $usulan->mahasiswa_id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => $tahap,
            'attempt_ke' => 1,
            'status' => JadwalPendaftaran::STATUS_SCHEDULED,
            'tanggal' => ($tanggal ?? now()->subMonths(4))->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]);

        return HasilTahap::create([
            'usulan_skripsi_id' => $usulan->id,
            'tahap' => $tahap,
            'status' => 'lulus',
            'percobaan_ke' => 1,
            'ditentukan_oleh' => $usulan->penguji_1_id,
        ]);
    }

    protected function setujuiSemuaBerkas(UsulanSkripsi $usulan, string $tahap, string $status = 'approved'): void
    {
        app(BerkasRequirementService::class)->resolveStageData($usulan, $tahap)['requirements']
            ->each(fn (PersyaratanBerkas $requirement) => BerkasMahasiswa::updateOrCreate([
                'mahasiswa_id' => $usulan->mahasiswa_id,
                'usulan_skripsi_id' => $usulan->id,
                'persyaratan_berkas_id' => $requirement->id,
                'jenis_berkas' => $tahap,
            ], [
                'nama_berkas' => $requirement->nama,
                'file_path' => "{$tahap}/{$requirement->kode}.pdf",
                'file_name' => "{$requirement->kode}.pdf",
                'file_size' => 512,
                'status' => $status,
                'uploaded_at' => now(),
            ]));
    }
}
