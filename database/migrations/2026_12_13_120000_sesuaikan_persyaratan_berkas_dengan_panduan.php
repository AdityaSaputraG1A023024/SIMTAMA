<?php

use Database\Seeders\PersyaratanBerkasSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nama bawaan lama ke kode bawaan; null berarti tidak lagi diminta panduan. */
    private const NAMA_LAMA = [
        'sempro' => [
            'Rekomendasi Koordinator/PU/PP' => 'rekomendasi',
            'Bukti Bayar UKT' => 'bukti_ukt',
            'KRS Terakhir' => 'krs_terakhir',
            'Lembar Menghadiri Sempro (15 tanda tangan)' => 'lembar_hadir',
            'Naskah Proposal Disetujui' => 'naskah_proposal',
        ],
        'semhas' => [
            'Surat Rekomendasi Semhas PU & PP' => 'rekomendasi_semhas',
            'Berita Acara Sempro' => 'berita_acara_sempro',
            'Bukti pembayaran UKT terakhir' => 'bukti_ukt',
            'KRS terakhir' => 'krs_terakhir',
            'Lembar menghadiri Semhas (15 ttd)' => 'lembar_hadir',
            'Naskah Skripsi' => 'naskah_skripsi',
        ],
        'sidang' => [
            'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi' => 'surat_keterangan_syarat',
            'Berita Acara Seminar Hasil (Asli)' => 'berita_acara_semhas',
            'Bukti Pembayaran UKT Terakhir (Asli)' => 'bukti_ukt',
            'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)' => 'surat_rekomendasi_ujian',
            'Surat bebas pinjam alat Lab Komputer Informatika' => 'surat_bebas_pinjam',
            'Transkrip nilai sementara' => null,
            'KRS Terakhir' => 'krs_terakhir',
            'Fotokopi KTM' => 'fotokopi_ktm',
            'Surat pernyataan keorisinalitas Judul Skripsi' => 'surat_keorisinalitas',
            'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris' => 'sertifikat_toefl',
            'Surat pernyataan bebas matakuliah bermaterai' => 'surat_bebas_matkul',
            'Hasil Turnitin dan GKM' => 'hasil_turnitin_gkm',
            'Naskah skripsi' => 'naskah_skripsi',
        ],
        'evaluasi_publikasi' => [
            'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi' => 'surat_keterangan_syarat',
            'LoA (Letter of Acceptance)' => 'loa',
            'Korespondensi Jurnal' => 'korespondensi_jurnal',
            'Bukti Pembayaran UKT Terakhir (Asli)' => 'bukti_ukt',
            'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)' => 'surat_rekomendasi_ujian',
            'Surat bebas pinjam alat Lab Komputer Informatika' => 'surat_bebas_pinjam',
            'Transkrip nilai sementara' => null,
            'KRS Terakhir' => 'krs_terakhir',
            'Fotokopi KTM' => 'fotokopi_ktm',
            'Surat pernyataan keorisinalitas Judul Skripsi' => 'surat_keorisinalitas',
            'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris' => 'sertifikat_toefl',
            'Surat pernyataan bebas matakuliah bermaterai' => 'surat_bebas_matkul',
            'Hasil Turnitin dan GKM' => 'hasil_turnitin_gkm',
            'Naskah' => 'naskah',
        ],
    ];

    public function up(): void
    {
        Schema::table('persyaratan_berkas', function (Blueprint $table) {
            // Null berarti berlaku untuk kedua jalur.
            $table->string('jalur', 20)->nullable()->after('nama');
            $table->boolean('wajib')->default(true)->after('jalur');
        });

        foreach (self::NAMA_LAMA as $tahap => $daftar) {
            foreach ($daftar as $nama => $kode) {
                DB::table('persyaratan_berkas')
                    ->where(['tahap' => $tahap, 'nama' => $nama])
                    ->update($kode ? ['kode' => $kode] : ['is_active' => false]);
            }
        }

        foreach (PersyaratanBerkasSeeder::defaults() as $item) {
            DB::table('persyaratan_berkas')->updateOrInsert(
                ['tahap' => $item['tahap'], 'kode' => $item['kode']],
                [...$item, 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        Schema::table('persyaratan_berkas', function (Blueprint $table) {
            $table->dropColumn(['jalur', 'wajib']);
        });
    }
};
