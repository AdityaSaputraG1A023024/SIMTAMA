# Audit Menyeluruh SIMTAMA Per Aktor

Tanggal audit: 2026-04-23

## Executive Summary
SIMTAMA sudah memiliki cakupan fitur yang luas untuk aktor publik, mahasiswa, dosen, koordinator, dan admin. Struktur route per aktor cukup jelas, middleware dasar tersedia, dan beberapa alur inti sudah dilindungi oleh feature test, terutama pada autentikasi, review usulan koordinator, konten publik, dan sebagian flow jadwal/penjadwalan.

Meski begitu, audit ini menemukan beberapa gap penting pada kontrol akses, pemisahan data antar siklus usulan, konsistensi tampilan operasional, dan cakupan testing. Temuan paling serius adalah akses detail jadwal yang masih dapat membuka status non-visible lewat URL langsung, pencampuran data berkas per mahasiswa tanpa mengikat siklus `usulan_skripsi_id`, dan reviewer lama yang tetap dapat mengakses dokumen usulan setelah assignment selesai. Selain itu ada inkonsistensi antara kontrak UI yang diharapkan test dengan implementasi view saat ini, serta area admin yang hanya menampilkan sebagian status jadwal.

## Temuan Prioritas

### High

#### 1. Mahasiswa dan dosen masih bisa membuka detail jadwal non-visible lewat URL langsung
- Aktor: `mahasiswa`, `dosen`
- Fitur: `jadwal`
- Masalah: halaman index sudah memfilter hanya `userVisibleStatuses()`, tetapi method `show()` tidak memverifikasi bahwa status jadwal termasuk status yang boleh dilihat user.
- Dampak: jadwal berstatus `pending` yang seharusnya tersembunyi dari daftar tetap bisa dibuka langsung jika ID diketahui atau bocor.
- Bukti teknis:
  - `app/Http/Controllers/Mahasiswa/JadwalController.php`, method `show()`
  - `app/Http/Controllers/Dosen/JadwalController.php`, method `show()`
  - `tests/Feature/JadwalStatusFlowTest.php` menunjukkan intent bahwa user hanya boleh melihat visible statuses.
- Rekomendasi:
  - Tambahkan guard `abort_if(!in_array($jadwal->status, JadwalPendaftaran::userVisibleStatuses(), true), 403)` pada `show()` mahasiswa dan dosen.
  - Tambahkan test eksplisit untuk akses langsung ke jadwal `pending`.
- Kebutuhan test:
  - Mahasiswa tidak bisa membuka `mahasiswa.jadwal.show` untuk jadwal `pending`.
  - Dosen tidak bisa membuka `dosen.jadwal.show` untuk jadwal `pending`.

#### 2. Data berkas pendaftaran masih dicampur per mahasiswa, bukan per siklus usulan
- Aktor: `mahasiswa`, `admin`
- Fitur: `pendaftaran sempro/semhas/sidang/evaluasi publikasi`
- Masalah: pengambilan, update, dan validasi berkas mengikat data hanya dengan `mahasiswa_id + jenis_berkas`, bukan dengan `usulan_skripsi_id` aktif.
- Dampak: jika mahasiswa punya siklus usulan baru, berkas lama bisa terbaca sebagai state aktif, mengganggu eligibility, status akhir, re-upload, dan validasi admin.
- Bukti teknis:
  - `app/Http/Controllers/Mahasiswa/PendaftaranSemproController.php`, `getSemproBerkas()` dan `updateOrCreate(...)`
  - `app/Http/Controllers/Mahasiswa/PendaftaranSemhasController.php`, `getSemhasBerkas()` dan `updateOrCreate(...)`
  - `app/Http/Controllers/Mahasiswa/PendaftaranSidangController.php`, `getSidangBerkas()` dan `updateOrCreate(...)`
  - `app/Http/Controllers/Mahasiswa/PendaftaranEvaluasiPublikasiController.php`, `getEvaluasiBerkas()` dan `updateOrCreate(...)`
  - `app/Http/Controllers/Admin/PendaftaranSemproController.php`, query validasi dan `ensureJadwalIfApproved()`
- Rekomendasi:
  - Jadikan `usulan_skripsi_id` aktif sebagai kunci state pada seluruh flow pendaftaran dan validasi.
  - Pisahkan query list/history dari query state aktif.
  - Audit apakah tabel existing membutuhkan unique index baru per `usulan_skripsi_id + jenis_berkas + nama_berkas`.
- Kebutuhan test:
  - Mahasiswa dengan usulan approved baru tidak membaca berkas tahap lama.
  - Admin hanya memvalidasi berkas milik usulan aktif yang relevan.

#### 3. Reviewer lama tetap bisa mengakses dokumen usulan setelah reject/cancel
- Aktor: `dosen`
- Fitur: `dokumen usulan`
- Masalah: otorisasi dokumen mengizinkan semua dosen yang pernah tercatat di `reviews`, tanpa membedakan reviewer aktif vs reviewer historis.
- Dampak: reviewer yang assignment-nya sudah `rejected` atau `cancelled` masih dapat membaca dokumen usulan, sehingga akses dokumen lebih luas dari kebutuhan aktif.
- Bukti teknis:
  - `app/Http/Controllers/UsulanDokumenController.php`, `authorizeDocumentAccess()`
  - Check menggunakan `reviews->contains(...)` tanpa filter status.
- Rekomendasi:
  - Batasi akses reviewer ke assignment `assigned`, atau tetapkan kebijakan eksplisit bila reviewer historis memang boleh tetap membaca.
  - Jika reviewer historis masih boleh akses, dokumentasikan alasan bisnisnya dan tutup dengan test.
- Kebutuhan test:
  - Reviewer yang assignment-nya `cancelled` tidak bisa preview/download, kecuali memang diputuskan sebaliknya.

### Medium

#### 4. Daftar jadwal global admin dan print PDF hanya menampilkan status `done`
- Aktor: `admin`
- Fitur: `lihat jadwal`, `print PDF`
- Masalah: query daftar/print admin memfilter `where('status', 'done')`, padahal status operasional lain seperti `rescheduled`, `cancelled`, dan `scheduled` juga penting untuk monitoring.
- Dampak: daftar jadwal global tidak merepresentasikan keadaan riil operasional dan dapat menyembunyikan perubahan jadwal penting.
- Bukti teknis:
  - `app/Http/Controllers/Admin/PenjadwalanController.php`, method `buildFilteredQuery()`
- Rekomendasi:
  - Tentukan apakah daftar global harus menampilkan semua `userVisibleStatuses()` atau menyediakan filter status tambahan.
  - Selaraskan tampilan list, preview print, dan export PDF.
- Kebutuhan test:
  - Status `rescheduled`, `cancelled`, dan `scheduled` muncul sesuai filter yang dipilih admin.

#### 5. Kontrak UX koordinator-as-dosen tidak sinkron dengan test dan copy UI
- Aktor: `koordinator`
- Fitur: `dashboard koordinator`, `akses modul dosen`
- Masalah: koordinator memang diberi akses ke route dosen, tetapi copy, heading, dan segmentasi UI yang diharapkan test tidak lagi ada di view saat ini.
- Dampak: pengalaman koordinator sebagai dosen menjadi tidak konsisten, dan regression test gagal karena kontrak tampilan berubah tanpa penyelarasan test/spec.
- Bukti teknis:
  - `tests/Feature/Koordinator/KoordinatorDosenAccessTest.php`
  - `resources/views/koordinator/dashboard.blade.php`
  - `resources/views/dosen/review/index.blade.php`
  - Hasil `php artisan test`: 2 test gagal pada `KoordinatorDosenAccessTest`
- Rekomendasi:
  - Putuskan satu arah: kembalikan copy/section koordinator yang lama atau update test/spec agar mengikuti UX baru.
  - Buat aturan eksplisit untuk view dosen saat user ber-role koordinator.
- Kebutuhan test:
  - Snapshot/assertion baru untuk UX koordinator pada route dosen yang memang disepakati.

#### 6. Halaman daftar jadwal mahasiswa/dosen tidak lagi menampilkan judul usulan
- Aktor: `mahasiswa`, `dosen`
- Fitur: `jadwal`
- Masalah: daftar jadwal hanya menampilkan jenis, tanggal, jam, ruang, dan status; judul usulan tidak tampil di index walau dipakai sebagai identifier kuat dalam test dan operasi harian.
- Dampak: user sulit membedakan beberapa jadwal serupa, terutama jika satu mahasiswa memiliki lebih dari satu entri historis.
- Bukti teknis:
  - `resources/views/mahasiswa/jadwal/index.blade.php`
  - `resources/views/dosen/jadwal/index.blade.php`
  - `tests/Feature/JadwalStatusFlowTest.php` gagal karena mengharapkan judul terlihat.
- Rekomendasi:
  - Tambahkan kembali kolom atau secondary text judul usulan di daftar jadwal.
  - Jika memang sengaja dihilangkan, perbarui test dan pastikan ada identifier pengganti yang cukup kuat.
- Kebutuhan test:
  - Test index jadwal memastikan identifier utama yang dipilih memang tampil.

#### 7. Logic pendaftaran multi-berkas masih sangat duplikatif dan rawan drift
- Aktor: `mahasiswa`, `admin`
- Fitur: `pendaftaran` dan `penjadwalan`
- Masalah: flow per tahap dipecah ke banyak controller yang hampir identik. Ini sudah menimbulkan drift naming/perhitungan di area lain dan meningkatkan risiko mismatch perilaku antar tahap.
- Dampak: bug kecil mudah muncul di satu tahap tapi tidak tertangkap di tahap lain; biaya perubahan bisnis meningkat.
- Bukti teknis:
  - `app/Http/Controllers/Mahasiswa/PendaftaranSemproController.php`
  - `app/Http/Controllers/Mahasiswa/PendaftaranSemhasController.php`
  - `app/Http/Controllers/Mahasiswa/PendaftaranSidangController.php`
  - `app/Http/Controllers/Mahasiswa/PendaftaranEvaluasiPublikasiController.php`
  - Pola serupa juga ada di `Admin/Pendaftaran*` dan `Admin/Penjadwalan*`
- Rekomendasi:
  - Ekstrak shared policy/service untuk gating, status resolution, rejected resubmission, dan jadwal sync.
  - Pertahankan per-controller hanya pada daftar berkas dan copy khusus tahap.
- Kebutuhan test:
  - Contract test lintas tahap untuk aturan yang harus identik.

### Low

#### 8. Cakupan test masih berat di beberapa domain, tetapi masih gelap pada master data dan bimbingan
- Aktor: semua
- Fitur: `engineering quality`
- Masalah: coverage bagus pada auth, public content, review koordinator, dan sebagian jadwal; namun masih tipis pada master data admin, workflow bimbingan mahasiswa-dosen, topik skripsi, dan akses file berkas mahasiswa.
- Dampak: regresi pada area operasional non-core lebih mudah lolos.
- Bukti teknis:
  - Folder `tests/Feature` belum memiliki suite khusus untuk:
    - admin user management
    - KBK/periode CRUD detail
    - mahasiswa bimbingan CRUD
    - dosen validasi bimbingan
    - topik skripsi CRUD lintas aktor
- Rekomendasi:
  - Tambahkan coverage berdasarkan risiko proses akademik dan akses data.
- Kebutuhan test:
  - Lihat bagian backlog test di bawah.

## Matriks Coverage Per Aktor

| Aktor | Fitur | Status implementasi | Risiko utama | Gap test |
|---|---|---|---|---|
| Publik | landing, informasi publik, pengumuman publik | Ada dan cukup jelas | akses public/internal | belum ada test mendalam untuk lampiran informasi publik |
| Mahasiswa | pilih jalur | Ada | gating ke fitur lain | belum ada test eksplisit bypass jalur di semua route penting |
| Mahasiswa | usulan skripsi | Ada | state aktif vs resubmit | coverage cukup baik |
| Mahasiswa | bimbingan | Ada | integritas assignment PU/PP, file access | test minim |
| Mahasiswa | pendaftaran sempro | Ada | state bercampur antar usulan | test parsial |
| Mahasiswa | pendaftaran semhas | Ada | jalur reguler only, dependency sempro | test ada sebagian, belum ada resubmission per usulan |
| Mahasiswa | pendaftaran sidang | Ada | jalur reguler only, dependency semhas | test ada sebagian |
| Mahasiswa | evaluasi publikasi | Ada | jalur publikasi only | test ada sebagian |
| Mahasiswa | jadwal | Ada | detail route membuka non-visible status | test ada dan sudah menangkap gap |
| Mahasiswa | topik skripsi | Ada | akses dan filtering | belum ada test khusus |
| Dosen | review usulan | Ada | akses reviewer historis, UX koordinator | coverage cukup baik untuk flow dasar |
| Dosen | riwayat review | Ada | search/filter dan role koordinator | belum ada test eksplisit isi/filter |
| Dosen | validasi bimbingan | Ada | akses personal scope dan state pending | belum ada test suite khusus |
| Dosen | jadwal | Ada | detail route membuka non-visible status | test ada dan sudah menangkap gap |
| Dosen | topik skripsi CRUD | Ada | ownership topik | belum ada test suite khusus |
| Koordinator | dashboard | Ada | contract UX dan personal scope | test ada, sedang gagal |
| Koordinator | monitoring mahasiswa | Ada | progress summarization | coverage dasar ada |
| Koordinator | monitoring dosen | Ada | workload accuracy | test tipis |
| Koordinator | usulan pending/reassign/approved | Ada | workflow inti | coverage cukup baik |
| Koordinator | assignment team dosen | Ada | workload naming drift, validasi team | coverage ada sebagian |
| Admin | periode | Ada | jadwal buka/tutup proses | belum ada test suite khusus |
| Admin | pengumuman/informasi | Ada | recipient/public scope | test publik dan inbox ada sebagian |
| Admin | KBK | Ada | master data integrity | belum ada test khusus |
| Admin | manajemen user | Ada | role segregation, activation | belum ada test khusus |
| Admin | validasi berkas | Ada | state approval, usulan binding | test ada sebagian |
| Admin | penjadwalan per tahap | Ada | status transitions, notifications | coverage dasar ada |
| Admin | daftar jadwal global + print | Ada | status coverage tidak lengkap | print test ada, status breadth belum ada |

## Backlog Rekomendasi

### Quick Wins
- Tutup akses `show` jadwal untuk status non-visible pada mahasiswa dan dosen.
- Putuskan kontrak UX koordinator-as-dosen lalu selaraskan view dan test.
- Kembalikan identifier judul pada daftar jadwal atau ubah test/spec secara resmi.
- Tambahkan test regression untuk akses langsung jadwal `pending`.

### Stabilisasi Proses Inti
- Refactor semua flow pendaftaran agar state aktif selalu berbasis `usulan_skripsi_id`.
- Audit ulang validasi admin dan sinkronisasi jadwal agar tidak membaca berkas historis yang salah.
- Perketat akses dokumen usulan untuk reviewer aktif saja, kecuali ada keputusan bisnis lain.
- Perluas daftar jadwal global admin agar mencakup seluruh status operasional yang relevan.

### Refactor dan Standardisasi
- Ekstrak service/policy bersama untuk flow `pendaftaran` dan `penjadwalan` antar tahap.
- Standardisasi naming field agregat workload dan tampilannya agar tidak drift lagi.
- Tambahkan contract test lintas tahap akademik untuk aturan yang seharusnya identik.

## Skenario Test yang Perlu Ditambah
- Mahasiswa tidak bisa membuka `show` jadwal `pending`.
- Dosen tidak bisa membuka `show` jadwal `pending`.
- Reviewer `cancelled` tidak bisa lagi mengakses dokumen usulan.
- Mahasiswa dengan usulan baru tidak mewarisi state berkas tahap dari usulan lama.
- Admin validate-all hanya memproses berkas milik usulan aktif yang relevan.
- Koordinator pada route dosen menampilkan UX sesuai kontrak yang disepakati.
- CRUD bimbingan mahasiswa dan validasi dosen terlindungi oleh test ownership dan state.
- CRUD topik skripsi dosen terlindungi oleh test ownership.
- Master data admin `KBK`, `periode`, dan manajemen user punya regression test dasar.

## Hasil Eksekusi Test Saat Audit
- Perintah dijalankan: `php artisan test`
- Ringkasan:
  - `58` test pass
  - `3` test fail
- Test yang gagal:
  - `Tests\Feature\JadwalStatusFlowTest`
  - `Tests\Feature\Koordinator\KoordinatorDosenAccessTest` (2 assertion path)
