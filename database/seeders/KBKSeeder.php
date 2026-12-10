<?php

namespace Database\Seeders;

use App\Models\KBK;
use Illuminate\Database\Seeder;

class KBKSeeder extends Seeder
{
    public function run(): void
    {
        $kbks = [
            [
                'kode' => 'KCDS',
                'nama' => 'Komputasi Cerdas dan Data Science',
                'deskripsi' => 'Berfokus pada machine learning, deep learning, analisis data besar, serta pemodelan data untuk mendukung pengambilan keputusan berbasis data',
            ],
            [
                'kode' => 'KSJ',
                'nama' => 'Keamanan Siber dan Jaringan',
                'deskripsi' => 'Mengkaji keamanan jaringan komputer, deteksi serangan siber, kriptografi, serta pengembangan sistem keamanan informasi',
            ],
            [
                'kode' => 'RPL',
                'nama' => 'Rekayasa Perangkat Lunak',
                'deskripsi' => 'Berfokus pada pengembangan perangkat lunak modern seperti aplikasi web, mobile, serta penerapan metodologi pengembangan perangkat lunak',
            ],
            [
                'kode' => 'PCD',
                'nama' => 'Pengolahan Citra Digital',
                'deskripsi' => 'Mengkaji teknik pengolahan citra digital, computer vision, pengenalan pola, serta pemanfaatan citra untuk berbagai bidang seperti medis dan lingkungan',
            ],
        ];

        foreach ($kbks as $kbk) {
            KBK::updateOrCreate(
                ['kode' => $kbk['kode']],
                [
                    'nama' => $kbk['nama'],
                    'deskripsi' => $kbk['deskripsi'],
                ]
            );
        }
    }
}
