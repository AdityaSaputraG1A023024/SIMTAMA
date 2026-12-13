<?php

namespace Database\Seeders;

use App\Models\Periode;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class PeriodeSeeder extends Seeder
{
    public function run(): void
    {
        // Data periode FIXED (6 jenis)
        $periodeData = [
            [
                'jenis' => 'pengajuan_usulan',
                'is_open' => true, // Aktif sekarang
                'tanggal_mulai' => Carbon::now()->toDateString(),
                'tanggal_selesai' => Carbon::now()->addMonths(3)->toDateString(),
                'kuota' => 100,
                'catatan' => 'Periode pengajuan usulan judul skripsi',
            ],
            [
                'jenis' => 'pendaftaran_kompre',
                'is_open' => true,
                'tanggal_mulai' => Carbon::now()->subDays(7)->toDateString(),
                'tanggal_selesai' => Carbon::now()->addMonths(2)->toDateString(),
                'kuota' => null,
                'catatan' => 'Periode pendaftaran Ujian Komprehensif',
            ],
            [
                'jenis' => 'pendaftaran_sempro',
                'is_open' => true,
                'tanggal_mulai' => Carbon::now()->subDays(7)->toDateString(),
                'tanggal_selesai' => Carbon::now()->addMonths(2)->toDateString(),
                'kuota' => 50,
                'catatan' => 'Periode pendaftaran seminar proposal',
            ],
            [
                'jenis' => 'pendaftaran_semhas',
                'is_open' => true,
                'tanggal_mulai' => Carbon::now()->subDays(7)->toDateString(),
                'tanggal_selesai' => Carbon::now()->addMonths(2)->toDateString(),
                'kuota' => 40,
                'catatan' => 'Periode pendaftaran seminar hasil',
            ],
            [
                'jenis' => 'pendaftaran_sidang',
                'is_open' => true,
                'tanggal_mulai' => Carbon::now()->subDays(7)->toDateString(),
                'tanggal_selesai' => Carbon::now()->addMonths(2)->toDateString(),
                'kuota' => 30,
                'catatan' => 'Periode pendaftaran sidang skripsi',
            ],
            [
                'jenis' => 'evaluasi_publikasi',
                'is_open' => true,
                'tanggal_mulai' => Carbon::now()->subDays(7)->toDateString(),
                'tanggal_selesai' => Carbon::now()->addMonths(2)->toDateString(),
                'kuota' => 20,
                'catatan' => 'Periode sidang publikasi',
            ],
        ];

        foreach ($periodeData as $data) {
            Periode::updateOrCreate(
                ['jenis' => $data['jenis']],
                $data
            );
        }
    }
}
