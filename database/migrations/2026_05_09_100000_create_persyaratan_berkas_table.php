<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persyaratan_berkas', function (Blueprint $table) {
            $table->id();
            $table->enum('tahap', ['sempro', 'semhas', 'sidang', 'evaluasi_publikasi']);
            $table->string('kode');
            $table->string('nama');
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tahap', 'kode']);
        });

        $now = now();

        DB::table('persyaratan_berkas')->insert([
            ['tahap' => 'sempro', 'kode' => 'rekomendasi', 'nama' => 'Rekomendasi Koordinator/PU/PP', 'urutan' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sempro', 'kode' => 'bukti_ukt', 'nama' => 'Bukti Bayar UKT', 'urutan' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sempro', 'kode' => 'krs_terakhir', 'nama' => 'KRS Terakhir', 'urutan' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sempro', 'kode' => 'lembar_hadir', 'nama' => 'Lembar Menghadiri Sempro (15 tanda tangan)', 'urutan' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sempro', 'kode' => 'naskah_proposal', 'nama' => 'Naskah Proposal Disetujui', 'urutan' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['tahap' => 'semhas', 'kode' => 'rekomendasi_semhas', 'nama' => 'Surat Rekomendasi Semhas PU & PP', 'urutan' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'semhas', 'kode' => 'berita_acara_sempro', 'nama' => 'Berita Acara Sempro', 'urutan' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'semhas', 'kode' => 'bukti_ukt', 'nama' => 'Bukti pembayaran UKT terakhir', 'urutan' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'semhas', 'kode' => 'krs_terakhir', 'nama' => 'KRS terakhir', 'urutan' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'semhas', 'kode' => 'lembar_hadir', 'nama' => 'Lembar menghadiri Semhas (15 ttd)', 'urutan' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'semhas', 'kode' => 'naskah_skripsi', 'nama' => 'Naskah Skripsi', 'urutan' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['tahap' => 'sidang', 'kode' => 'surat_keterangan_syarat', 'nama' => 'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi', 'urutan' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'berita_acara_semhas', 'nama' => 'Berita Acara Seminar Hasil (Asli)', 'urutan' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'bukti_ukt', 'nama' => 'Bukti Pembayaran UKT Terakhir (Asli)', 'urutan' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'surat_rekomendasi_ujian', 'nama' => 'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)', 'urutan' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'surat_bebas_pinjam', 'nama' => 'Surat bebas pinjam alat Lab Komputer Informatika', 'urutan' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'transkrip_sementara', 'nama' => 'Transkrip nilai sementara', 'urutan' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'krs_terakhir', 'nama' => 'KRS Terakhir', 'urutan' => 7, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'fotokopi_ktm', 'nama' => 'Fotokopi KTM', 'urutan' => 8, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'surat_keorisinalitas', 'nama' => 'Surat pernyataan keorisinalitas Judul Skripsi', 'urutan' => 9, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'sertifikat_toefl', 'nama' => 'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris', 'urutan' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'surat_bebas_matkul', 'nama' => 'Surat pernyataan bebas matakuliah bermaterai', 'urutan' => 11, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'hasil_turnitin_gkm', 'nama' => 'Hasil Turnitin dan GKM', 'urutan' => 12, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'sidang', 'kode' => 'naskah_skripsi', 'nama' => 'Naskah skripsi', 'urutan' => 13, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['tahap' => 'evaluasi_publikasi', 'kode' => 'surat_keterangan_syarat', 'nama' => 'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi', 'urutan' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'loa', 'nama' => 'LoA (Letter of Acceptance)', 'urutan' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'korespondensi_jurnal', 'nama' => 'Korespondensi Jurnal', 'urutan' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'bukti_ukt', 'nama' => 'Bukti Pembayaran UKT Terakhir (Asli)', 'urutan' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'surat_rekomendasi_ujian', 'nama' => 'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)', 'urutan' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'surat_bebas_pinjam', 'nama' => 'Surat bebas pinjam alat Lab Komputer Informatika', 'urutan' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'transkrip_sementara', 'nama' => 'Transkrip nilai sementara', 'urutan' => 7, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'krs_terakhir', 'nama' => 'KRS Terakhir', 'urutan' => 8, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'fotokopi_ktm', 'nama' => 'Fotokopi KTM', 'urutan' => 9, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'surat_keorisinalitas', 'nama' => 'Surat pernyataan keorisinalitas Judul Skripsi', 'urutan' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'sertifikat_toefl', 'nama' => 'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris', 'urutan' => 11, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'surat_bebas_matkul', 'nama' => 'Surat pernyataan bebas matakuliah bermaterai', 'urutan' => 12, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'hasil_turnitin_gkm', 'nama' => 'Hasil Turnitin dan GKM', 'urutan' => 13, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'naskah', 'nama' => 'Naskah', 'urutan' => 14, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('persyaratan_berkas');
    }
};
