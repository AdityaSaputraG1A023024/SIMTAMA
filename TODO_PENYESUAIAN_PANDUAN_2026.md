# TODO Penyesuaian SIMTAMA terhadap Panduan Skripsi Informatika 2026

Dokumen ini membandingkan panduan yang diberikan dengan implementasi SIMTAMA saat ini. Prioritas **P0** adalah syarat atau tahapan wajib yang berdampak langsung pada izin sidang dan kelulusan. Item **P1** adalah kontrol operasional dan penilaian. Item **P2** adalah kelengkapan administrasi dan penyempurnaan.

## P0 — Selaraskan tahapan wajib dan kelayakan akademik

- [ ] **Pisahkan tahapan jalur Publikasi Ilmiah dengan benar.** Panduan menetapkan urutan Proposal → penelitian/artikel → memperoleh LoA → menunggu minimal 3 bulan setelah Seminar Proposal → Sidang Skripsi. Sistem saat ini menyediakan `evaluasi_publikasi` sebagai tahap penilaian tersendiri dan menu jalur publikasi tidak menampilkan pendaftaran Sidang. Rancang alur menjadi Sidang Publikasi yang memiliki prasyarat LoA dan masa tunggu 3 bulan; pastikan Evaluasi Publikasi tidak menggantikan Sidang Skripsi. Sesuaikan status, periode, menu, jadwal, hasil, retry, dan laporan. Acuan: Panduan §2.1, §2.2, §2.5.2, §2.10.2; implementasi di `Periode`, `PendaftaranEvaluasiPublikasiController`, dan navigasi mahasiswa.
- [ ] **Tambahkan workflow Ujian Komprehensif (Kompre).** Buat pendaftaran, pemeriksaan berkas, jadwal bulanan, dua klaster ujian, hasil per klaster, nilai akhir `50% × Klaster 1 + 50% × Klaster 2`, batas lulus 70, bukti kelulusan, dan pendaftaran perbaikan pada periode berikutnya. Kompre boleh dilakukan sejak MK Skripsi tercantum di KRS; bukan prasyarat Sempro/Semhas, tetapi wajib lulus sebelum Sidang pada kedua jalur. Saat ini tidak ditemukan model, route, controller, ataupun tahap Kompre.
- [ ] **Tegakkan batas SKS dan prasyarat pada server untuk setiap tahap.** Implementasikan pemeriksaan berbasis transkrip/KHS atau verifikasi akademik: Kompre minimal 120 SKS, tidak ada nilai D/E, MK Metodologi Penelitian minimal C, IPK minimal 2,75, dan MK Skripsi tercantum di KRS; Sempro minimal 132 SKS dan minimal 3 MK peminatan/9 SKS; Semhas Reguler minimal 138 SKS dan Sempro lulus; Sidang kedua jalur minimal 138 SKS dengan tahap sebelumnya dan Kompre lulus. Saat ini eligibility berupa jawaban pernyataan; angka SKS, nilai, KRS, dan prasyarat tahap tidak divalidasi oleh data akademik.
- [ ] **Jadikan keputusan seminar sebagai prasyarat eksplisit tahap berikutnya.** Simpan keputusan terstruktur untuk lulus, koreksi minor, koreksi mayor, seminar proposal ulang, dan sidang ulang beserta tanggal batas revisi. Sistem saat ini menggunakan status lulus/gagal dan aturan dua percobaan untuk Sidang/Evaluasi Publikasi; aturan ini tidak menangkap keputusan koreksi dan batas waktu sesuai panduan.

## P1 — Lengkapi proses seminar, sidang, dan penilaian

- [ ] **Cocokkan daftar berkas per jalur dan tahap dengan tabel panduan.** Tinjau requirement seed awal serta data requirement aktif untuk Sempro, Semhas, Sidang Reguler, dan Sidang Publikasi. Panduan memuat dokumen seperti KHS 3 MK peminatan, verifikasi kompetensi KBK PU/PP, kesesuaian visi-misi, surat rekomendasi, surat bebas mata kuliah, transkrip, Kompre, LoA, korespondensi publikasi, dan hasil Turnitin/GKM. Seed sekarang hanya memuat sebagian dan beberapa berkas antarjalur masih memakai requirement generik. Buat daftar resmi per jalur; jangan mengandalkan konfigurasi database yang belum diselaraskan.
- [ ] **Validasi jumlah dan bukti bimbingan.** Panduan meminta minimal 10 tanda tangan dari masing-masing pembimbing pada tahap yang ditentukan. Sistem mencatat catatan bimbingan dan status persetujuan, tetapi belum tampak penghitung/validasi jumlah minimum per pembimbing atau pemisahan periode hitung setelah Sempro/Semhas.
- [ ] **Validasi bukti kehadiran audiens dan ketentuan pelaksanaan.** Untuk seminar, panduan meminta minimal 15 audiens dengan komposisi tertentu serta bukti tanda tangan pada hari pelaksanaan; minimal 3 dari 4 penguji hadir luring. Sistem menyimpan berkas persyaratan, tetapi belum menegakkan hitungan, komposisi, kehadiran luring, atau bukti tanggal seminar.
- [ ] **Terapkan kalender pendaftaran dan batas waktu operasional.** Panduan menetapkan pendaftaran pada 5 hari kerja pertama setiap bulan, koordinasi jadwal dengan tim dosen, pendaftaran ulang bila dijadwal ulang, dokumen lengkap untuk pemeriksaan H-5, serta naskah cetak paling lambat H-3. Periode SIMTAMA saat ini hanya memakai rentang tanggal buka/tutup; belum memodelkan kalender bulanan, H-5/H-3, atau persyaratan cetak.
- [ ] **Buat rubrik dan nilai berbobot sesuai jalur.** Panduan menetapkan komponen berbobot untuk Sempro, Semhas, Sidang, Publikasi, dan durasi pengerjaan; publikasi juga menilai status LoA/peringkat jurnal atau prosiding. Sistem saat ini menyimpan status lulus/gagal dan catatan penilai, bukan skor indikator/rubrik dan rekap nilai akhir berbobot.
- [ ] **Terapkan aturan revisi dan pengulangan sesuai panduan.** Dukung minor correction maksimal 1 bulan, major correction maksimal 2 bulan, proposal/sidang ulang maksimal 6 bulan, serta alur persetujuan revisi oleh pembimbing/penguji. Pastikan Semhas tidak memiliki keputusan ulang jika panduan menyatakan demikian. Tinjau ulang perilaku gagal yang saat ini membatalkan usulan atau membatasi jumlah percobaan.
- [ ] **Lengkapi administrasi akhir skripsi.** Tambahkan penyelesaian revisi, persetujuan akhir, dokumen pengesahan, hasil Turnitin/GKM maksimal 20%, berkas final, dan status selesai. Saat ini hasil tahap dan berkas pendaftaran tersedia, tetapi alur akhir hingga administrasi kelulusan belum terlihat sebagai workflow tersendiri.

## P2 — Selaraskan pengelolaan dan jejak administrasi

- [ ] **Terapkan kriteria penetapan pembimbing dan penguji.** Panduan menetapkan kualifikasi PU, PP, Ketua Penguji, Anggota Penguji, serta kesesuaian kompetensi/KBK. Sistem saat ini memvalidasi anggota sebagai dosen dan mensyaratkan empat orang berbeda, tetapi belum tampak validasi jabatan akademik, pendidikan, homebase, atau kompetensi yang ditentukan panduan.
- [ ] **Lengkapi pengajuan topik dan persetujuan judul.** Panduan mengawali proses dengan konsultasi PA, pengajuan tema/judul ke Koordinator Skripsi, pemeriksaan KBK dan kesesuaian visi-misi, revisi bila tidak sesuai, lalu penetapan pembimbing. Bandingkan proses review usulan saat ini dengan urutan dan keluaran administratif tersebut, termasuk formulir perubahan judul.
- [ ] **Simpan artefak dan audit setiap persetujuan.** Catat siapa memeriksa setiap syarat akademik/dokumen, keputusan, catatan, waktu pemeriksaan, perubahan jadwal, pengganti dosen, dan persetujuan revisi. Beberapa status audit sudah ada, tetapi belum mencakup seluruh keputusan yang diwajibkan panduan.
- [ ] **Tambahkan dasbor progres yang mengikuti tahapan resmi setiap jalur.** Tampilkan Kompre sebagai kegiatan yang dapat berjalan paralel sejak MK Skripsi diambil, dan bedakan alur Reguler dari Publikasi sampai Sidang. Jangan menampilkan Semhas pada jalur Publikasi atau menjadikan Evaluasi Publikasi sebagai tahap akhir jika Sidang belum selesai.

## Urutan implementasi yang disarankan

1. Tetapkan alur final untuk kedua jalur bersama Koordinator Skripsi, terutama definisi `Evaluasi Publikasi` dan hubungannya dengan Sidang.
2. Buat Kompre dan validasi prasyarat akademik yang dapat diaudit.
3. Tegakkan prasyarat Sidang Reguler dan Sidang Publikasi, termasuk LoA dan masa 3 bulan untuk jalur Publikasi.
4. Selaraskan keputusan penilaian, rubrik, koreksi, serta batas waktu ulang.
5. Cocokkan checklist dokumen, jadwal, kehadiran, bimbingan, dan proses administrasi akhir.

## Catatan implementasi

- Berkas persyaratan SIMTAMA dibuat dinamis oleh admin. Karena itu, perbandingan daftar berkas harus mencakup **seed default dan data requirement aktif pada database**, bukan hanya kode seeder.
- Perubahan eligibility yang baru ditambahkan memerlukan migration sebelum digunakan. Walaupun ada verifikasi admin atas deklarasi, pemeriksaan angka SKS/IPK/nilai/KRS yang andal tetap memerlukan integrasi atau sumber data akademik yang bisa diperiksa.
- Item-item di atas merupakan rencana tindak lanjut, bukan klaim bahwa implementasi tersebut sudah dikerjakan.
