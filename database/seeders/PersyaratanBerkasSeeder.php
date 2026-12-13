<?php

namespace Database\Seeders;

use App\Models\PersyaratanBerkas;
use Illuminate\Database\Seeder;

class PersyaratanBerkasSeeder extends Seeder
{
    /**
     * Berkas pendaftaran menurut Panduan Tabel 2.4–2.7, ditambah naskah. Bukti lulus Kompre
     * diambil dari data sistem, dan berkas digital Tabel 2.8 diperiksa staf di laptop.
     *
     * @return array<int, array{tahap: string, kode: string, nama: string, jalur: ?string, wajib: bool, urutan: int, is_active: bool}>
     */
    public static function defaults(): array
    {
        $daftar = [
            'sempro' => [
                ['kode' => 'formulir', 'nama' => 'Formulir Pendaftaran Seminar Proposal (Lampiran 2)'],
                ['kode' => 'khs_peminatan', 'nama' => 'KHS kelulusan mata kuliah peminatan (minimal 3 MK / 9 SKS)'],
                ['kode' => 'surat_kbk_pu', 'nama' => 'Surat Kesesuaian KBK Pembimbing Utama dan Daftar Karya Relevan (Lampiran 8 dan 10)'],
                ['kode' => 'verifikasi_kbk_pp', 'nama' => 'Surat Verifikasi Kesesuaian KBK Pembimbing Pendamping (Lampiran 9)'],
                ['kode' => 'surat_visi_misi', 'nama' => 'Surat Keterangan Kesesuaian Judul dengan Visi dan Misi Program Studi (Lampiran 3)'],
                ['kode' => 'rekomendasi', 'nama' => 'Surat Rekomendasi Seminar Proposal dari Koordinator Skripsi, PU, dan PP (Lampiran 11)'],
                ['kode' => 'bukti_ukt', 'nama' => 'Bukti pembayaran UKT semester terakhir'],
                ['kode' => 'krs_terakhir', 'nama' => 'KRS terakhir yang sudah ditandatangani'],
                ['kode' => 'kartu_bimbingan', 'nama' => 'Kartu Bimbingan, minimal 10 tanda tangan PU dan 10 tanda tangan PP (Lampiran 7)'],
                ['kode' => 'lembar_hadir', 'nama' => 'Kartu Menghadiri Seminar Proposal, minimal 15 tanda tangan (Lampiran 5)'],
                ['kode' => 'naskah_proposal', 'nama' => 'Naskah proposal yang disetujui PU dan PP'],
                ['kode' => 'pernyataan_komitmen', 'nama' => 'Pernyataan Komitmen Penyelesaian Skripsi Jalur Publikasi (Lampiran 20)', 'jalur' => 'publikasi'],
            ],
            'semhas' => [
                ['kode' => 'formulir', 'nama' => 'Formulir pendaftaran Seminar Hasil'],
                ['kode' => 'surat_bebas_matkul', 'nama' => 'Surat Pernyataan Bebas Mata Kuliah bermeterai (Lampiran 18)'],
                ['kode' => 'rekomendasi_semhas', 'nama' => 'Surat Rekomendasi Seminar Hasil dari PU dan PP (Lampiran 12)'],
                ['kode' => 'berita_acara_sempro', 'nama' => 'Berita Acara Seminar Proposal'],
                ['kode' => 'bukti_ukt', 'nama' => 'Bukti pembayaran UKT semester terakhir'],
                ['kode' => 'krs_terakhir', 'nama' => 'KRS terakhir yang sudah ditandatangani'],
                ['kode' => 'kartu_bimbingan', 'nama' => 'Kartu Bimbingan, minimal 10 tanda tangan PU dan 10 tanda tangan PP, sejak Seminar Proposal (Lampiran 7)'],
                ['kode' => 'lembar_hadir', 'nama' => 'Kartu Menghadiri Seminar Hasil, minimal 15 tanda tangan (Lampiran 6)'],
                ['kode' => 'naskah_skripsi', 'nama' => 'Naskah laporan hasil yang disetujui PU dan PP'],
            ],
            'sidang' => [
                ['kode' => 'formulir', 'nama' => 'Formulir pendaftaran Sidang Skripsi'],
                ['kode' => 'surat_keterangan_syarat', 'nama' => 'Surat Keterangan Koordinator Prodi bahwa syarat administrasi lengkap (Lampiran 19)'],
                ['kode' => 'berita_acara_semhas', 'nama' => 'Berita Acara Seminar Hasil'],
                ['kode' => 'bukti_ukt', 'nama' => 'Bukti pembayaran UKT semester terakhir (asli)'],
                ['kode' => 'surat_rekomendasi_ujian', 'nama' => 'Surat Rekomendasi Sidang Skripsi dari PU dan PP (Lampiran 12)'],
                ['kode' => 'kartu_bimbingan', 'nama' => 'Kartu Bimbingan, minimal 10 tanda tangan PU dan 10 tanda tangan PP, sejak Seminar Hasil (Lampiran 7)'],
                ['kode' => 'surat_bebas_pinjam', 'nama' => 'Surat Bebas Pinjam Alat Laboratorium Komputer Informatika'],
                ['kode' => 'krs_terakhir', 'nama' => 'KRS terakhir yang sudah ditandatangani'],
                ['kode' => 'fotokopi_ktm', 'nama' => 'Fotokopi Kartu Tanda Mahasiswa (KTM)'],
                ['kode' => 'surat_keorisinalitas', 'nama' => 'Surat Pernyataan Keaslian Skripsi (Lampiran 17)'],
                ['kode' => 'surat_bebas_matkul', 'nama' => 'Surat Pernyataan Bebas Mata Kuliah bermeterai (Lampiran 18)'],
                ['kode' => 'sertifikat_toefl', 'nama' => 'Sertifikat TOEFL asli, skor minimal 430'],
                ['kode' => 'hasil_turnitin_gkm', 'nama' => 'Hasil Turnitin maksimal 20% dan formulir GKM (Lampiran 23)'],
                ['kode' => 'naskah_skripsi', 'nama' => 'Naskah skripsi yang disetujui PU dan PP'],
            ],
            'evaluasi_publikasi' => [
                ['kode' => 'formulir', 'nama' => 'Formulir pendaftaran Sidang Skripsi'],
                ['kode' => 'surat_keterangan_syarat', 'nama' => 'Surat Keterangan Koordinator Prodi bahwa syarat administrasi lengkap (Lampiran 19)'],
                ['kode' => 'berita_acara_sempro', 'nama' => 'Berita Acara Seminar Proposal'],
                ['kode' => 'bukti_ukt', 'nama' => 'Bukti pembayaran UKT semester terakhir (asli)'],
                ['kode' => 'surat_rekomendasi_ujian', 'nama' => 'Surat Rekomendasi Sidang Skripsi dari PU dan PP (Lampiran 12)'],
                ['kode' => 'kartu_bimbingan', 'nama' => 'Kartu Bimbingan, minimal 10 tanda tangan PU dan 10 tanda tangan PP, sejak Seminar Proposal (Lampiran 7)'],
                ['kode' => 'surat_bebas_pinjam', 'nama' => 'Surat Bebas Pinjam Alat Laboratorium Komputer Informatika'],
                ['kode' => 'krs_terakhir', 'nama' => 'KRS terakhir yang sudah ditandatangani'],
                ['kode' => 'fotokopi_ktm', 'nama' => 'Fotokopi Kartu Tanda Mahasiswa (KTM)'],
                ['kode' => 'surat_keorisinalitas', 'nama' => 'Surat Pernyataan Keaslian Skripsi (Lampiran 17)'],
                ['kode' => 'surat_bebas_matkul', 'nama' => 'Surat Pernyataan Bebas Mata Kuliah bermeterai (Lampiran 18)'],
                ['kode' => 'sertifikat_toefl', 'nama' => 'Sertifikat TOEFL asli, skor minimal 430'],
                ['kode' => 'hasil_turnitin_gkm', 'nama' => 'Hasil Turnitin maksimal 20% dan formulir GKM (Lampiran 23)'],
                ['kode' => 'loa', 'nama' => 'Letter of Acceptance (LoA) atau surat keterangan akan diterbitkan'],
                ['kode' => 'korespondensi_jurnal', 'nama' => 'Bukti korespondensi dengan jurnal atau prosiding'],
                ['kode' => 'bukti_apc', 'nama' => 'Bukti pembayaran biaya publikasi (APC), jika ada', 'wajib' => false],
                ['kode' => 'naskah', 'nama' => 'Naskah skripsi yang disetujui PU dan PP'],
            ],
        ];

        return collect($daftar)
            ->flatMap(fn (array $berkas, string $tahap) => collect($berkas)->map(fn (array $item, int $index) => [
                'tahap' => $tahap,
                'jalur' => null,
                'wajib' => true,
                'urutan' => $index + 1,
                'is_active' => true,
                ...$item,
            ]))
            ->values()
            ->all();
    }

    /** @return string[] */
    public static function namesForStage(string $tahap, ?string $jalur = null): array
    {
        return collect(self::defaults())
            ->where('tahap', $tahap)
            ->filter(fn (array $item) => $item['jalur'] === null || $item['jalur'] === $jalur)
            ->pluck('nama')
            ->values()
            ->all();
    }

    public function run(): void
    {
        foreach (self::defaults() as $attributes) {
            // Dicocokkan lewat kode agar perubahan nama tidak menggandakan baris.
            PersyaratanBerkas::query()->updateOrCreate(
                ['tahap' => $attributes['tahap'], 'kode' => $attributes['kode']],
                $attributes,
            );
        }
    }
}
