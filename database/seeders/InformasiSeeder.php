<?php

namespace Database\Seeders;

use App\Models\Informasi;
use App\Models\User;
use Illuminate\Database\Seeder;

class InformasiSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();

        if (!$admin) {
            $this->command?->warn('Admin belum tersedia. Skip InformasiSeeder.');
            return;
        }

        $items = [
            [
                'judul' => 'Syarat Pengajuan Usulan Skripsi',
                'isi' => "Mahasiswa dapat mengajukan usulan skripsi setelah memenuhi syarat akademik yang berlaku.\n\nPastikan transkrip, KRS, dan proposal awal sudah disiapkan sebelum mengajukan melalui sistem.",
                'kategori' => 'syarat',
            ],
            [
                'judul' => 'Alur Seminar Proposal Reguler',
                'isi' => "Alur seminar proposal reguler dimulai dari usulan yang disetujui, pendaftaran sempro, validasi berkas, penjadwalan, hingga pelaksanaan seminar proposal.",
                'kategori' => 'info',
            ],
            [
                'judul' => 'Alur Seminar Hasil dan Sidang',
                'isi' => "Setelah seminar proposal disetujui, mahasiswa dapat melanjutkan ke seminar hasil dan sidang sesuai periode aktif yang ditetapkan program studi.",
                'kategori' => 'info',
            ],
            [
                'judul' => 'Syarat Evaluasi Publikasi',
                'isi' => "Jalur publikasi wajib melengkapi dokumen evaluasi publikasi seperti LoA, korespondensi jurnal, hasil Turnitin, dan naskah akhir.",
                'kategori' => 'syarat',
            ],
        ];

        foreach ($items as $item) {
            Informasi::updateOrCreate(
                ['judul' => $item['judul']],
                $item + ['created_by' => $admin->id]
            );
        }
    }
}
