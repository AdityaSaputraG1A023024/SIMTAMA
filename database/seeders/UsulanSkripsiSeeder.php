<?php

namespace Database\Seeders;

use App\Models\UsulanSkripsi;
use App\Models\Mahasiswa;
use App\Models\KBK;
use Illuminate\Database\Seeder;

class UsulanSkripsiSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil mahasiswa pertama (Budi Santoso)
        $mahasiswa1 = Mahasiswa::where('npm', 'C1A021001')->first();
        $kbkRPL = KBK::where('kode', 'RPL')->first();

        // Usulan 1 - Status: Approved (sudah punya pembimbing)
        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa1->id,
            'judul' => 'Sistem Informasi Manajemen Perpustakaan Berbasis Web dengan Fitur Rekomendasi Buku',
            'deskripsi' => 'Penelitian ini bertujuan untuk mengembangkan sistem informasi perpustakaan yang dilengkapi dengan fitur rekomendasi buku menggunakan algoritma collaborative filtering. Sistem akan membantu pengguna menemukan buku yang sesuai dengan minat mereka berdasarkan riwayat peminjaman.',
            'kbk_id' => $kbkRPL->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'pembimbing_utama_id' => 3, // Dr. Ahmad Fauzi
            'pembimbing_pendamping_id' => 4, // Ir. Budi Hartono
            'penguji_1_id' => 5, // Drs. Eko Prasetyo
            'penguji_2_id' => 6, // Dr. Rina Kartika
            'submitted_at' => now()->subDays(10),
            'approved_at' => now()->subDays(3),
        ]);

        // Ambil mahasiswa ketiga (Citra Dewi)
        $mahasiswa3 = Mahasiswa::where('npm', 'C1A021003')->first();
        $kbkAI = KBK::where('kode', 'AI')->first();

        // Usulan 2 - Status: Submitted (menunggu review koordinator)
        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa3->id,
            'judul' => 'Implementasi Machine Learning untuk Prediksi Cuaca di Provinsi Bengkulu',
            'deskripsi' => 'Penelitian ini menggunakan algoritma Random Forest untuk memprediksi cuaca berdasarkan data historis dari BMKG. Sistem akan memberikan prediksi cuaca harian dengan akurasi tinggi.',
            'kbk_id' => $kbkAI->id,
            'jalur' => 'reguler',
            'status' => 'submitted',
            'submitted_at' => now()->subDays(2),
        ]);

        // Ambil mahasiswa keempat (Dedi Kurnia)
        $mahasiswa4 = Mahasiswa::where('npm', 'C1A021004')->first();
        $kbkIoT = KBK::where('kode', 'IoT')->first();

        // Usulan 3 - Status: Draft (belum disubmit)
        UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa4->id,
            'judul' => 'Smart Home Security System Berbasis IoT dengan Notifikasi Real-time',
            'deskripsi' => 'Sistem keamanan rumah pintar yang menggunakan sensor gerak, kamera, dan notifikasi ke smartphone pemilik rumah secara real-time.',
            'kbk_id' => $kbkIoT->id,
            'jalur' => 'reguler',
            'status' => 'draft',
        ]);
    }
}
