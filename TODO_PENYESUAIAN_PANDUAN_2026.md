# TODO Penyesuaian SIMTAMA terhadap Panduan Skripsi Informatika 2026

Daftar ini membandingkan SIMTAMA dengan *Panduan Skripsi Informatika 2026* dan memecah pekerjaannya menjadi task berurutan. Tanda § mengacu ke subbab panduan. Centang task setelah kode dan testnya selesai.

Data masih demo, jadi database boleh dibuat ulang dengan `php artisan migrate:fresh --seed`.

## Catatan atas versi TODO sebelumnya

- **Evaluasi Publikasi tidak perlu diganti tahap baru.** Subbab 2.5.2 menyebut Sidang Skripsi jalur publikasi juga sebagai "Sidang Evaluasi Kemampuan Konsep Teoretis/Publikasi Ilmiah". Kunci `evaluasi_publikasi` tetap dipakai di database dan route; labelnya menjadi "Sidang Skripsi (Publikasi)" dan syaratnya dilengkapi.
- **Belum tercatat di TODO:** batas antartahap (12/3/6 bulan), TOEFL minimal 430 (seeder masih 427), formulir ganti judul (Lampiran 24), dan aturan dosen pengganti.
- **Pertanyaan eligibility sekarang** sebagian besar adalah syarat Kompre, bukan syarat memulai skripsi. "12 SKS konsentrasi" tidak ada di panduan; yang ada 3 MK / 9 SKS untuk Sempro.

## Aturan kerja semua task

- Branch `updet-sistem-malnin`. Satu task selesai beserta testnya sebelum lanjut. Commit hanya bila diminta.
- Angka aturan (SKS, IPK, jumlah bimbingan, bulan) berada di satu file baru `config/skripsi.php`.
- Perubahan enum memakai `Schema::table(...)->change()`, supaya berlaku di SQLite dan MySQL.
- Pola per tahap: controller `Mahasiswa/Pendaftaran*`, `Admin/Pendaftaran*`, `Admin/Penjadwalan*` hampir identik, jadi perubahan diterapkan ke keempatnya.
- Unggahan baru (Kompre, revisi, berkas akhir) disimpan di disk privat dan dibuka lewat controller dengan pemeriksaan akses.
- Setelah tiap task: centang TODO dan perbarui `CLAUDE.md`. README tidak disentuh karena belum final.

## Daftar task

### [x] Task 1. Perbaiki bug yang menghalangi alur
- Tambah relasi `Mahasiswa::jadwalPendaftaran()` (filter tanggal di empat halaman penjadwalan error 500).
- Ganti `havingRaw` dengan filter PHP seperti di `PenjadwalanSidangController::index`: penjadwalan sempro/semhas, filter status `Admin/Pendaftaran*`, dan `Koordinator/MahasiswaController`.
- Tolak kirim ulang eligibility yang sudah disetujui (`EligibilityController`, `EnrollmentProcessController`).
- Penjadwalan sempro/semhas/sidang wajib `BerkasRequirementService::stageIsFullyApproved()`, seperti evaluasi publikasi.

**Selesai bila:** semua halaman dan filter itu 200 di SQLite, dan berkas pending tidak bisa dijadwalkan.

### [x] Task 2. Satu pintu prasyarat tahap (§2.2)
- Service baru `app/Services/PrasyaratTahapService.php`: `unmet($mahasiswa, $usulan, $tahap): array` berisi alasan yang belum terpenuhi.
- Dipakai `canSubmit`/`blockReason` di empat `Mahasiswa/Pendaftaran*`, `ensureJadwalIfApproved` di `Admin/Pendaftaran*`, dan `Admin/Penjadwalan*`.
- `ActiveThesis::hasPassedStage()` baru, hanya bernilai true bila hasil terakhir `lulus`. Gantikan `hasFinalizedStage()`, yang sekarang juga menerima hasil gagal.

**Selesai bila:** tahap tidak bisa dilompati dari route mana pun, dan alasannya tampil ke mahasiswa.

### [x] Task 3. Data akademik terverifikasi (§2.2, §2.3.1, §2.4.1)
- Tabel `data_akademik` (satu per mahasiswa): SKS lulus, IPK, ada nilai D/E, nilai Metodologi Penelitian, MK Skripsi di KRS, jumlah MK dan SKS peminatan, diverifikasi oleh/pada.
- Admin mengisinya dari transkrip/KHS/KRS di `admin/mahasiswa/show`, di samping verifikasi eligibility. Tidak ada integrasi SIAKAD.
- Syarat di `PrasyaratTahapService`: Sempro 132 SKS + 3 MK/9 SKS peminatan; Semhas dan Sidang 138 SKS.
- Pertanyaan eligibility menjadi: mahasiswa aktif, rekomendasi PA (Lampiran 1), MK Skripsi di KRS.
- Daftar mahasiswa admin diberi filter "menunggu verifikasi".

**Selesai bila:** mahasiswa 131 SKS ditolak mendaftar Sempro dan 132 SKS diterima.

### [x] Task 4. Sidang Publikasi: LoA dan masa 3 bulan (§2.5.2)
- Ubah label `evaluasi_publikasi` di model, service, navigasi, dan view.
- Syarat: lulus Sempro dan minimal 3 bulan sejak **tanggal pelaksanaan** Sempro (`JadwalPendaftaran.tanggal`).
- LoA tetap berkas wajib yang disetujui admin sebelum sidang bisa dijadwalkan.

**Selesai bila:** ditolak sehari sebelum genap 3 bulan, diterima tepat 3 bulan.

### [x] Task 5. Ujian Komprehensif (§2.3)
- Tabel `kompre_pendaftaran`, terikat ke **mahasiswa**, bukan usulan, agar kelulusan bertahan setelah reset atau pindah jalur. Isi: percobaan, judul/tema, KBK, berkas, status pemeriksaan, jadwal, penguji KBK, nilai klaster 1 dan 2, nilai akhir, hasil.
- `Periode` jenis baru `pendaftaran_kompre`.
- Alur: mahasiswa mendaftar → admin memeriksa → admin menjadwalkan dan memilih penguji dari KBK terkait → admin mengisi klaster 1 (tertulis), dosen KBK mengisi klaster 2 (lisan) → sistem menghitung 50:50, lulus bila minimal 70.
- Syarat daftar: 120 SKS, IPK 2,75, tanpa D/E, Metodologi minimal C, MK Skripsi di KRS. Route berada di luar middleware `jalur`.
- Belum lulus: daftar lagi periode berikutnya. Admin memilih mengulang satu klaster (nilai klaster lain dibawa) atau keduanya.
- Lulus Kompre menjadi syarat Sidang **kedua jalur**, tetapi bukan syarat Sempro/Semhas.
- `JadwalConflictService` ikut memeriksa bentrok penguji Kompre dengan jadwal seminar/sidang.

**Selesai bila:** nilai 69,99 belum lulus dan 70 lulus; sidang terkunci tanpa Kompre di kedua jalur; kelulusan tetap ada setelah reset usulan.

### [x] Task 6. Daftar berkas sesuai Tabel 2.4–2.7
- Kolom `jalur` (nullable) di `persyaratan_berkas`, untuk Pernyataan Komitmen (Lampiran 20) yang hanya berlaku di Sempro publikasi. `BerkasRequirementService` menyaring berdasarkan jalur usulan.
- Selaraskan seeder **dan** data yang disisipkan migration `2026_05_09_100000`, karena seeder mencocokkan nama sehingga nama baru akan menggandakan baris lama. TOEFL menjadi 430.
- Bukti lulus Kompre diambil dari data Task 5, tidak diunggah.
- Berkas digital Tabel 2.8 (ZIP/PPT) diperiksa staf di laptop, jadi tampil sebagai daftar periksa di halaman admin, bukan unggahan.

**Selesai bila:** daftar aktif tiap tahap dan jalur cocok dengan tabel panduan, tanpa baris ganda.

### [x] Task 7. Minimal 10 bimbingan per pembimbing (§2.4, §2.5)
- Hitung `Bimbingan` berstatus `approved`, terpisah untuk PU dan PP, per rentang: sampai Sempro; sesudah Sempro; sesudah Semhas. Batas rentang adalah tanggal pelaksanaan tahap sebelumnya.
- Jadi syarat di `PrasyaratTahapService`; halaman bimbingan menampilkan hitungan, misalnya "PU 7/10, PP 10/10".

**Selesai bila:** bimbingan sebelum Sempro tidak ikut terhitung untuk Semhas.

### [x] Task 8. Keputusan Minor, Major, Ulang, dan revisi (§2.9.3, §2.6.6)
- Kolom di `hasil_tahap`: `keputusan` (`minor`, `major`, `ulang`) dan `batas_waktu`. `status` tetap ada dan diturunkan: minor/major = lulus, ulang = gagal.
- Batas waktu dihitung dan ditampilkan (1, 2, atau 6 bulan), **tanpa sanksi otomatis**.
- Penguji 1 tetap yang menetapkan. Semhas tidak lagi lulus otomatis: wajib minor atau major, tanpa pilihan ulang.
- Keputusan ulang membuat percobaan baru dengan pola jadwal ulang sidang (`canCreateRetakeJadwal`), berlaku untuk Sempro dan Sidang Publikasi juga. Sesuai Lampiran 34, 36, dan 37, mahasiswa harus mendaftar kembali dan berkasnya divalidasi ulang sebelum percobaan baru dijadwalkan. Pembatalan otomatis usulan dan batas dua percobaan dihapus karena tidak ada di panduan.
- Tabel `revisi_tahap` dan persetujuannya: mahasiswa mengunggah revisi, lalu PU, PP, dan kedua penguji menyetujui. Revisi yang disetujui menjadi syarat tahap berikutnya.
- File utama: `PenilaianTahapService`, `ResetUsulanWorkflow`, `Dosen/HasilTahapController`, dan test `PenilaianTahap*Test` (ekspektasi lama berubah).

**Selesai bila:** Sempro ulang tidak membatalkan usulan, dan Semhas terkunci sampai revisi Sempro disetujui keempat dosen.

### [x] Task 9. Kalender pendaftaran (§2.6.1, §2.6.5)
- Opsi di `Periode`: "otomatis 5 hari kerja pertama tiap bulan" untuk Sempro, Semhas, dan Sidang. Hari kerja = Senin–Jumat; libur nasional ditangani admin lewat tanggal manual.
- Kompre memakai rentang manual, karena panduan hanya menulis "awal bulan".
- Halaman jadwal menampilkan batas naskah cetak 4 rangkap (H-3); halaman sidang menampilkan pengingat surat Koordinator Prodi (H-5 sebelum mendaftar).

**Selesai bila:** bulan yang dimulai pada akhir pekan dihitung dengan benar.

### [x] Task 10. Judul dan kualifikasi tim (§2.7, Lampiran 3, 4, 24)
- Kolom dosen: jabatan akademik, pendidikan terakhir, homebase Informatika. Diisi admin; seeder dilengkapi.
- `UsulanReviewWorkflow::validateTeamMembers()`: PU dan Penguji 1 homebase serta minimal Lektor, atau Asisten Ahli S3; PP dan Penguji 2 minimal Asisten Ahli. KBK yang berbeda hanya memunculkan peringatan.
- Koordinator mengonfirmasi kesesuaian KBK dan visi-misi saat menyetujui usulan.
- Pengajuan ganti judul: alasan dan judul baru, disetujui PU dan PP, riwayat judul lama tersimpan.

### [x] Task 11. Catatan pelaksanaan seminar (§2.6.2, §2.6.3)
Admin mencatat jumlah dan komposisi audiens, kehadiran luring dosen, serta foto depan/belakang untuk Sempro dan Semhas. Sistem menandai yang belum memenuhi 15 audiens, salah satu dari dua ketentuan komposisi, atau 3 dari 4 dosen luring; penilaian tidak diblokir.

### [x] Task 12. Administrasi akhir (Tabel 2.15–2.16, Tabel 3.6)
Setelah lulus sidang dan revisi disetujui, mahasiswa mengunggah naskah akhir dan halaman pengesahan; jalur publikasi menambah lampiran Tabel 3.6. Admin memeriksa, lalu menandai skripsi selesai (`usulan_skripsi.selesai_at`).

### [x] Task 13. Dashboard progres
Dashboard mahasiswa dan progres koordinator menampilkan tahap resmi tiap jalur, Kompre sebagai kegiatan paralel, dan syarat yang belum terpenuhi dari `PrasyaratTahapService`.

## Ditunda sampai ada keputusan Prodi

| Hal | Yang perlu diputuskan |
|---|---|
| Rubrik berbobot | Bobot Semhas (Lampiran 26) dan Sidang (Lampiran 27, 31) hanya berjumlah 95% |
| Nilai akhir skripsi | Durasi lebih dari 18 bulan dan angka untuk Sinta 4 ("Cukup") tidak ditentukan |
| Sanksi batas waktu | Terlambat antartahap, revisi, atau ulang: diblokir atau hanya diperingatkan |
| Dosen pengganti | Apakah pengganti ikut menilai dan menetapkan hasil |

Sampai diputuskan, formulir penilaian dosen tetap lulus/gagal dan catatan seperti sekarang.

Penilai sudah pasti: Lampiran 34 dan 35 menyebut dosen penguji **dan** pembimbing sama-sama menilai.
