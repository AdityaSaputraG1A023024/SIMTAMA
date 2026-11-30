<?php

namespace Database\Seeders;

use App\Models\PersyaratanBerkas;
use Illuminate\Database\Seeder;

class PersyaratanBerkasSeeder extends Seeder
{
    /**
     * @return array<int, array{tahap: string, kode: string, nama: string, urutan: int, is_active: bool}>
     */
    public static function defaults(): array
    {
        return [
            ['tahap' => 'sempro', 'kode' => 'sempro_rekomendasi_koordinator', 'nama' => 'Rekomendasi Koordinator/PU/PP', 'urutan' => 1, 'is_active' => true],
            ['tahap' => 'sempro', 'kode' => 'sempro_bukti_bayar_ukt', 'nama' => 'Bukti Bayar UKT', 'urutan' => 2, 'is_active' => true],
            ['tahap' => 'sempro', 'kode' => 'sempro_krs_terakhir', 'nama' => 'KRS Terakhir', 'urutan' => 3, 'is_active' => true],
            ['tahap' => 'sempro', 'kode' => 'sempro_lembar_menghadiri', 'nama' => 'Lembar Menghadiri Sempro (15 tanda tangan)', 'urutan' => 4, 'is_active' => true],
            ['tahap' => 'sempro', 'kode' => 'sempro_naskah_proposal', 'nama' => 'Naskah Proposal Disetujui', 'urutan' => 5, 'is_active' => true],

            ['tahap' => 'semhas', 'kode' => 'semhas_surat_rekomendasi', 'nama' => 'Surat Rekomendasi Semhas PU & PP', 'urutan' => 1, 'is_active' => true],
            ['tahap' => 'semhas', 'kode' => 'semhas_berita_acara_sempro', 'nama' => 'Berita Acara Sempro', 'urutan' => 2, 'is_active' => true],
            ['tahap' => 'semhas', 'kode' => 'semhas_bukti_bayar_ukt', 'nama' => 'Bukti pembayaran UKT terakhir', 'urutan' => 3, 'is_active' => true],
            ['tahap' => 'semhas', 'kode' => 'semhas_krs_terakhir', 'nama' => 'KRS terakhir', 'urutan' => 4, 'is_active' => true],
            ['tahap' => 'semhas', 'kode' => 'semhas_lembar_menghadiri', 'nama' => 'Lembar menghadiri Semhas (15 ttd)', 'urutan' => 5, 'is_active' => true],
            ['tahap' => 'semhas', 'kode' => 'semhas_naskah_skripsi', 'nama' => 'Naskah Skripsi', 'urutan' => 6, 'is_active' => true],

            ['tahap' => 'sidang', 'kode' => 'sidang_surat_keterangan_koorprodi', 'nama' => 'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi', 'urutan' => 1, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_berita_acara_semhas', 'nama' => 'Berita Acara Seminar Hasil (Asli)', 'urutan' => 2, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_bukti_bayar_ukt', 'nama' => 'Bukti Pembayaran UKT Terakhir (Asli)', 'urutan' => 3, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_surat_rekomendasi_pu_pp', 'nama' => 'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)', 'urutan' => 4, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_surat_bebas_lab', 'nama' => 'Surat bebas pinjam alat Lab Komputer Informatika', 'urutan' => 5, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_transkrip_nilai', 'nama' => 'Transkrip nilai sementara', 'urutan' => 6, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_krs_terakhir', 'nama' => 'KRS Terakhir', 'urutan' => 7, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_fotokopi_ktm', 'nama' => 'Fotokopi KTM', 'urutan' => 8, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_surat_keorisinalitas', 'nama' => 'Surat pernyataan keorisinalitas Judul Skripsi', 'urutan' => 9, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_sertifikat_toefl', 'nama' => 'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris', 'urutan' => 10, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_surat_bebas_matakuliah', 'nama' => 'Surat pernyataan bebas matakuliah bermaterai', 'urutan' => 11, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_hasil_turnitin_gkm', 'nama' => 'Hasil Turnitin dan GKM', 'urutan' => 12, 'is_active' => true],
            ['tahap' => 'sidang', 'kode' => 'sidang_naskah_skripsi', 'nama' => 'Naskah skripsi', 'urutan' => 13, 'is_active' => true],

            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_surat_keterangan_koorprodi', 'nama' => 'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi', 'urutan' => 1, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_loa', 'nama' => 'LoA (Letter of Acceptance)', 'urutan' => 2, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_korespondensi_jurnal', 'nama' => 'Korespondensi Jurnal', 'urutan' => 3, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_bukti_bayar_ukt', 'nama' => 'Bukti Pembayaran UKT Terakhir (Asli)', 'urutan' => 4, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_surat_rekomendasi_pu_pp', 'nama' => 'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)', 'urutan' => 5, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_surat_bebas_lab', 'nama' => 'Surat bebas pinjam alat Lab Komputer Informatika', 'urutan' => 6, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_transkrip_nilai', 'nama' => 'Transkrip nilai sementara', 'urutan' => 7, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_krs_terakhir', 'nama' => 'KRS Terakhir', 'urutan' => 8, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_fotokopi_ktm', 'nama' => 'Fotokopi KTM', 'urutan' => 9, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_surat_keorisinalitas', 'nama' => 'Surat pernyataan keorisinalitas Judul Skripsi', 'urutan' => 10, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_sertifikat_toefl', 'nama' => 'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris', 'urutan' => 11, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_surat_bebas_matakuliah', 'nama' => 'Surat pernyataan bebas matakuliah bermaterai', 'urutan' => 12, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_hasil_turnitin_gkm', 'nama' => 'Hasil Turnitin dan GKM', 'urutan' => 13, 'is_active' => true],
            ['tahap' => 'evaluasi_publikasi', 'kode' => 'eval_naskah', 'nama' => 'Naskah', 'urutan' => 14, 'is_active' => true],
        ];
    }

    /**
     * @return string[]
     */
    public static function namesForStage(string $tahap): array
    {
        return collect(self::defaults())
            ->where('tahap', $tahap)
            ->sortBy('urutan')
            ->pluck('nama')
            ->values()
            ->all();
    }

    public function run(): void
    {
        foreach (self::defaults() as $attributes) {
            PersyaratanBerkas::query()->updateOrCreate(
                [
                    'tahap' => $attributes['tahap'],
                    'nama' => $attributes['nama'],
                ],
                [
                    'kode' => $attributes['kode'],
                    'urutan' => $attributes['urutan'],
                    'is_active' => $attributes['is_active'],
                ]
            );
        }
    }
}
