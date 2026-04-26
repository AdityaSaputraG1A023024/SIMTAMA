<?php

namespace Database\Seeders;

use App\Models\TopikSkripsi;
use App\Models\User;
use App\Models\KBK;
use Illuminate\Database\Seeder;

class TopikSkripsiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get dosen yang ada
        $dosenList = User::where('role', 'dosen')
            ->orWhere('role', 'koordinator')
            ->get();

        // Get KBK yang ada
        $kbkList = KBK::all();

        if ($dosenList->isEmpty() || $kbkList->isEmpty()) {
            $this->command->warn('Tidak ada dosen atau KBK. Skip TopikSkripsiSeeder.');
            return;
        }

        // Sample topik skripsi
        $topikList = [
            [
                'judul' => 'Sistem Informasi Manajemen Perpustakaan Berbasis Web',
                'deskripsi' => 'Membangun sistem informasi untuk mengelola data buku, peminjaman, dan pengembalian di perpustakaan. Sistem akan menggunakan Laravel dan MySQL.',
                'kbk' => 'RPL',
                'kuota' => 2,
            ],
            [
                'judul' => 'Aplikasi Deteksi Penyakit Tanaman Menggunakan CNN',
                'deskripsi' => 'Penelitian tentang deteksi penyakit pada tanaman padi menggunakan Convolutional Neural Network (CNN) dengan dataset gambar daun padi.',
                'kbk' => 'KCDS',
                'kuota' => 1,
            ],
            [
                'judul' => 'Sistem Deteksi Objek Berbasis Pengolahan Citra',
                'deskripsi' => 'Pemanfaatan pengolahan citra digital untuk deteksi objek dan klasifikasi gambar pada skenario monitoring cerdas.',
                'kbk' => 'PCD',
                'kuota' => 2,
            ],
            [
                'judul' => 'Sistem Keamanan Jaringan Berbasis Intrusion Detection',
                'deskripsi' => 'Rancang bangun sistem deteksi intrusi untuk membantu monitoring keamanan jaringan di lingkungan kampus.',
                'kbk' => 'KSJ',
                'kuota' => 1,
            ],
            [
                'judul' => 'Analisis Performa Jaringan SDN dengan Ryu Controller',
                'deskripsi' => 'Penelitian tentang performa Software Defined Networking (SDN) menggunakan Ryu Controller. Melakukan testing QoS, latency, dan throughput.',
                'kbk' => 'KSJ',
                'kuota' => 1,
            ],
            [
                'judul' => 'Chatbot Customer Service Berbasis NLP',
                'deskripsi' => 'Membangun chatbot untuk customer service menggunakan Natural Language Processing (NLP) dengan Python dan Rasa Framework.',
                'kbk' => 'KCDS',
                'kuota' => null, // unlimited
            ],
            [
                'judul' => 'Sistem Monitoring Kualitas Air Berbasis Computer Vision',
                'deskripsi' => 'Sistem monitoring kualitas air menggunakan citra digital dan analisis visual untuk mendukung pengamatan lingkungan.',
                'kbk' => 'PCD',
                'kuota' => 2,
            ],
            [
                'judul' => 'Aplikasi Mobile E-Commerce Produk Lokal',
                'deskripsi' => 'Pengembangan aplikasi mobile untuk penjualan produk UMKM lokal dengan integrasi katalog produk dan pembayaran digital.',
                'kbk' => 'RPL',
                'kuota' => 1,
            ],
        ];

        foreach ($topikList as $topik) {
            // Cari KBK berdasarkan kode
            $kbk = $kbkList->firstWhere('kode', $topik['kbk']);
            
            if (!$kbk) {
                continue; // Skip jika KBK tidak ada
            }

            // Random dosen
            $dosen = $dosenList->random();

            TopikSkripsi::create([
                'judul' => $topik['judul'],
                'deskripsi' => $topik['deskripsi'],
                'kbk_id' => $kbk->id,
                'dosen_id' => $dosen->id,
                'kuota' => $topik['kuota'],
            ]);
        }
    }
}
