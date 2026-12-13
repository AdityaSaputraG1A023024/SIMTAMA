# SIMTAMA

SIMTAMA adalah aplikasi pengelolaan proses Tugas Akhir/skripsi. README ini menjelaskan workflow yang tersedia pada implementasi saat ini, berdasarkan route, controller, service, dan model aplikasi.

## Alur utama skripsi

```mermaid
flowchart TD
    A[Mahasiswa login] --> B[Kirim pernyataan kelayakan]
    B --> C[Admin memeriksa data akademik]
    C -->|Disetujui| D[Pilih jalur Reguler atau Publikasi]
    C -->|Ditolak| B
    D --> E[Ajukan usulan: judul, KBK/topik, proposal]
    E --> F[Koordinator menugaskan reviewer]
    F --> G[Dosen reviewer menilai usulan]
    G -->|Perlu reviewer lain| F
    G -->|Setuju| H[Koordinator menetapkan keputusan dan tim dosen]
    G -->|Ditolak final| X[Usulan berakhir]
    H --> I[Bimbingan dan validasi catatan bimbingan]
    I --> J[Pendaftaran Sempro]
    J --> K[Admin memeriksa berkas dan menjadwalkan]
    K --> L[Evaluator memberi penilaian Sempro]
    L --> M{Jalur skripsi?}
    M -->|Reguler| N[Semhas lalu Sidang]
    M -->|Publikasi| O[Evaluasi Publikasi]
    N --> P[Selesai]
    O --> P
```

## Workflow menurut peran

### 1. Mahasiswa

1. **Mengajukan pernyataan kelayakan.** Mahasiswa menjawab lima pertanyaan terkait status aktif, Metodologi Penelitian minimal C, IPK minimal 2,75, minimal 120 SKS, dan minimal 12 SKS konsentrasi. Pernyataan menunggu pemeriksaan admin; mahasiswa tidak dapat memilih jalur sebelum disetujui. Jawaban yang menyatakan salah satu syarat belum terpenuhi tidak dapat disetujui.
2. **Memilih jalur.** Setelah admin memverifikasi kelayakan, mahasiswa memilih `reguler` atau `publikasi`. Pilihan tidak dapat diubah langsung; perubahan diajukan sebagai permintaan pindah jalur kepada koordinator.
3. **Mengajukan usulan.** Mahasiswa mengirim judul, deskripsi, KBK, dan dokumen proposal. Status usulan masuk ke proses review. Mahasiswa dapat memantau status dan riwayatnya.
4. **Menjalani review dan penetapan tim.** Usulan yang mendapat persetujuan reviewer dilanjutkan ke keputusan koordinator. Setelah usulan disetujui dan tim lengkap, sistem menautkan pembimbing utama, pembimbing pendamping, penguji 1, dan penguji 2.
5. **Mencatat bimbingan.** Mahasiswa mencatat kegiatan bimbingan; dosen memvalidasi dengan menyetujui atau menolak catatan.
6. **Mendaftar setiap tahap.** Semua mahasiswa mendaftar Sempro. Jalur Reguler berlanjut ke Semhas dan Sidang; jalur Publikasi berlanjut ke Evaluasi Publikasi setelah hasil Sempro difinalisasi. Mahasiswa mengunggah berkas sesuai daftar aktif; berkas menunggu pemeriksaan admin dan yang ditolak dapat diajukan kembali.
7. **Melihat jadwal dan hasil.** Jadwal, status pendaftaran, serta hasil tahap dapat dilihat melalui halaman mahasiswa.

### 2. Dosen

- Dosen yang ditugaskan reviewer dapat membuka usulan dan mengirim keputusan review beserta catatan. Koordinator dapat membatalkan penugasan dan menunjuk reviewer lain bila diperlukan.
- Pembimbing meninjau dan memvalidasi catatan bimbingan mahasiswa.
- Dosen yang masuk tim evaluator mengisi penilaian tahap sesuai penugasannya. Untuk semua tahap, penugasan evaluator berasal dari tim pembimbing/penguji pada usulan.
- Pada Sempro, Semhas, Sidang, dan Evaluasi Publikasi sistem menyiapkan empat penilai (dua pembimbing dan dua penguji). Untuk tahap yang memerlukan keputusan lulus/gagal, penguji utama menentukan hasil akhir. Semhas difinalisasi otomatis sebagai lulus setelah seluruh penilaian wajib dikirim.

### 3. Koordinator

- Mengelola review usulan: menugaskan atau mengganti reviewer, melihat usulan yang menunggu review, serta memutuskan persetujuan akhir atau penolakan final.
- Setelah review dosen disetujui, menetapkan empat anggota tim dosen. Anggota tim harus dosen yang berbeda.
- Meninjau daftar mahasiswa dan dosen, memantau tahapan, serta menerima atau menolak permintaan pindah jalur dan reset usulan.
- Perubahan jalur yang disetujui memerlukan mahasiswa memulai usulan baru pada jalur baru. Permintaan reset yang disetujui juga memulai proses usulan baru.

### 4. Admin

- Mengelola periode, data mahasiswa/dosen/koordinator, KBK, topik, informasi, pengumuman, dan persyaratan berkas.
- Memeriksa pernyataan eligibility terhadap data akademik mahasiswa dan menyetujui atau menolaknya dari halaman detail mahasiswa.
- Memeriksa pendaftaran Sempro, Semhas, Sidang, dan Evaluasi Publikasi serta berkas tahap terkait.
- Menyusun jadwal tahap, memantau status tahap, dan mengelola informasi pendaftaran.

## Tahap akademik dan aturan hasil

| Tahap | Keterangan implementasi |
|---|---|
| Sempro | Pendaftaran berkas, penjadwalan, dan penilaian. Jika hasil akhirnya gagal, usulan dibatalkan dan mahasiswa perlu memulai usulan baru. |
| Semhas | Pendaftaran dan penjadwalan. Status hasil difinalisasi sebagai lulus setelah semua penilaian wajib dikirim. |
| Sidang | Pendaftaran dan penilaian dengan maksimal dua percobaan. Jika gagal pada percobaan pertama, tersedia percobaan kedua; jika gagal dua kali, mahasiswa harus memulai usulan baru. |
| Evaluasi Publikasi | Tahap jalur publikasi setelah hasil Sempro difinalisasi; tidak melalui Semhas dan Sidang. Maksimal dua percobaan; gagal dua kali mengharuskan mahasiswa memulai usulan baru. |

Ketentuan unggahan dan kelayakan tiap pendaftaran mengikuti persyaratan aktif dan validasi aplikasi. Status berkas tahap menjadi disetujui hanya jika seluruh persyaratan tahap sudah tersedia dan disetujui.

## Fitur pendukung

- Halaman publik untuk informasi/persyaratan dan pengumuman.
- Daftar topik skripsi yang dikelola dosen/admin dan dapat dilihat mahasiswa.
- Dashboard berbeda sesuai role: mahasiswa, dosen, koordinator, dan admin.
- Permintaan pindah jalur dan mulai ulang usulan dengan persetujuan koordinator.
- Pengarsipan percobaan usulan sebelumnya agar proses baru berjalan pada usulan aktif.

## Menjalankan aplikasi secara lokal

### Kebutuhan

- PHP 8.2 atau lebih baru dan Composer.
- Node.js dan npm.
- Database yang dikonfigurasi pada `.env` (repositori menyediakan `database/database.sqlite` untuk konfigurasi SQLite).

### Instalasi

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Atur koneksi database dan konfigurasi email pada `.env` sesuai lingkungan. Untuk menjalankan server pengembangan beserta Vite dan worker/log Laravel, gunakan:

```bash
composer run dev
```

Seeder standar dapat dijalankan dengan `php artisan db:seed`. Seeder skenario demo tersedia terpisah (misalnya `ScenarioSeeder` dan `DemoAkademikSeeder`) dan tidak otomatis dipanggil oleh `DatabaseSeeder`.

## Catatan cakupan

Dokumentasi ini merangkum alur yang saat ini tampak pada aplikasi. Persyaratan, periode, status pendaftaran, dan jadwal operasional dapat berubah melalui konfigurasi/data yang dikelola admin.
