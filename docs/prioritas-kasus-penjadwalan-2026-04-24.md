# Prioritas Kasus Penjadwalan SIMTAMA

Tanggal dokumen: 2026-04-24

## Ringkasan
Dokumen ini memetakan kasus nyata yang paling mungkin mengganggu operasional penjadwalan di SIMTAMA. Fokusnya adalah alur publik jadwal yang saat ini sudah dipakai sistem, yaitu `pending`, `done`, `rescheduled`, `cancelled`, dan `scheduled`.

Urutan kasus di bawah disusun berdasarkan risiko operasional, dimulai dari kejadian yang paling mungkin membuat admin, dosen, atau mahasiswa salah mengambil keputusan. Setiap kasus ditulis sebagai skenario bisnis singkat, lalu diikat ke perilaku sistem saat ini agar mudah diterjemahkan menjadi validasi backend, pembatasan transisi status, perbaikan UI, notifikasi/log, atau feature test.

## Baseline Sistem Saat Ini
- Jadwal untuk dosen dan mahasiswa hanya tampil bila status termasuk `userVisibleStatuses()`, yaitu `done`, `rescheduled`, `cancelled`, dan `scheduled`.
- Admin masih bisa menyimpan status publik tanpa tanggal, jam, atau ruang.
- Detail jadwal dosen sudah menampilkan fallback `-` untuk data yang kosong dan menampilkan riwayat perubahan bila ada log.
- Notifikasi jadwal hanya dibuat jika status baru termasuk status yang visible untuk user.
- Sistem saat ini belum terlihat memiliki pencegahan bentrok ruang, bentrok dosen, atau aturan transisi status yang lebih ketat dari validasi enum status.

Referensi implementasi saat ini:
- `app/Models/JadwalPendaftaran.php`
- `app/Http/Controllers/Dosen/JadwalController.php`
- `app/Http/Controllers/Admin/PenjadwalanSemproController.php`
- `resources/views/dosen/jadwal/show.blade.php`
- `resources/views/admin/penjadwalan/sempro/edit.blade.php`
- `tests/Feature/JadwalStatusFlowTest.php`

## Daftar Kasus Prioritas

### 1. Jadwal terbit tetapi tanggal, jam, atau ruang belum ditetapkan
- Kondisi awal: admin membuka form penjadwalan dan ingin segera mempublikasikan status jadwal ke pihak terkait.
- Pemicu: admin menyimpan status `done` tanpa mengisi `tanggal`, `jam_mulai`, `jam_selesai`, atau `ruang`.
- Hasil yang diharapkan pengguna: jika jadwal sudah dianggap terbit, dosen dan mahasiswa menerima informasi yang cukup untuk bertindak; bila belum lengkap, sistem memberi sinyal bahwa jadwal masih tentatif.
- Risiko jika gagal:
  - dosen mengira jadwal sudah final padahal detail pelaksanaan belum ada;
  - mahasiswa menerima notifikasi tetapi tetap harus bertanya manual;
  - status terlihat "aman" padahal belum bisa dieksekusi.
- Kondisi sistem saat ini:
  - kasus ini memang diizinkan oleh controller admin;
  - test `JadwalStatusFlowTest` sudah mengafirmasi bahwa jadwal publik boleh disimpan kosong;
  - view detail dosen hanya menampilkan fallback kosong, belum membedakan jadwal final vs tentatif.
- Arah tindak lanjut yang bisa diturunkan:
  - validasi backend untuk status publik tertentu;
  - label UI seperti "tentatif" atau "belum ditetapkan";
  - notifikasi yang membedakan jadwal final dan jadwal belum lengkap;
  - feature test untuk kontrak tampilan operasional.

### 2. Admin mengubah status ke kondisi yang tidak sesuai konteks operasional
- Kondisi awal: sebuah jadwal pernah dibuat atau sedang diproses.
- Pemicu: admin bebas memilih `pending`, `done`, `rescheduled`, `cancelled`, atau `scheduled` langsung dari dropdown tanpa guard transisi.
- Hasil yang diharapkan pengguna: perubahan status mengikuti aturan yang masuk akal, misalnya jadwal tidak langsung "selesai" bila belum pernah benar-benar dijadwalkan.
- Risiko jika gagal:
  - histori status menjadi tidak kredibel;
  - dashboard dan daftar jadwal memaknai status secara salah;
  - tim akademik sulit membedakan jadwal baru, jadwal diubah, dibatalkan, atau sudah terlaksana.
- Kondisi sistem saat ini:
  - validasi hanya memastikan nilai status termasuk enum yang dikenal;
  - belum terlihat ada state machine atau pembatasan transisi per kondisi sebelumnya.
- Arah tindak lanjut yang bisa diturunkan:
  - pembatasan transisi status;
  - helper domain untuk aturan flow jadwal;
  - test transisi valid dan invalid.

### 3. Jadwal pernah terbit lalu diubah ulang, tetapi notifikasi dan makna perubahan membingungkan
- Kondisi awal: jadwal sudah pernah dikirim ke mahasiswa dan dosen.
- Pemicu: admin mengubah tanggal, waktu, ruang, atau status menjadi `rescheduled`, `cancelled`, atau status visible lain.
- Hasil yang diharapkan pengguna: pihak terkait memahami apakah ini jadwal baru, revisi, pembatalan, atau penanda bahwa sidang sudah selesai.
- Risiko jika gagal:
  - dosen datang ke waktu atau ruang yang salah;
  - mahasiswa tidak paham mana jadwal terbaru;
  - notifikasi berulang terasa sama meskipun konteksnya berbeda.
- Kondisi sistem saat ini:
  - log perubahan dibuat ketika data inti berubah;
  - notifikasi hanya dibedakan menjadi `new` saat dari `pending`, sisanya `update`;
  - belum ada diferensiasi pesan berdasarkan jenis perubahan operasional.
- Arah tindak lanjut yang bisa diturunkan:
  - notifikasi yang lebih spesifik;
  - copy UI yang menjelaskan perubahan terakhir;
  - test untuk perubahan jadwal terbit, dijadwal ulang, dan dibatalkan.

### 4. Dosen terkait dan dosen yang tidak terkait mencoba membuka detail jadwal
- Kondisi awal: ada jadwal yang visible untuk user tertentu.
- Pemicu: dosen membuka daftar jadwal, atau mengakses URL detail jadwal secara langsung.
- Hasil yang diharapkan pengguna: hanya dosen yang benar-benar menjadi pembimbing atau penguji pada usulan terkait yang boleh melihat detailnya.
- Risiko jika gagal:
  - kebocoran informasi jadwal dan identitas mahasiswa;
  - dosen non-terkait bisa melihat ruang, waktu, dan judul skripsi yang bukan tanggung jawabnya.
- Kondisi sistem saat ini:
  - controller dosen sudah memeriksa apakah user terkait pada `usulanSkripsi`;
  - controller juga memblokir status non-visible;
  - ini sudah cukup baik dan cocok dijadikan baseline hardening.
- Arah tindak lanjut yang bisa diturunkan:
  - regression test untuk akses dosen terkait vs tidak terkait;
  - audit serupa untuk tampilan mahasiswa dan modul lain yang berbagi pola akses.

### 5. Tim pembimbing atau penguji berubah setelah jadwal pernah dibuat
- Kondisi awal: jadwal sudah ada dan nama pembimbing/penguji tersimpan di tabel jadwal.
- Pemicu: ada perubahan tim dosen di usulan skripsi setelah penjadwalan pernah dilakukan.
- Hasil yang diharapkan pengguna: jadwal tetap sinkron dengan tim akademik terbaru, dan pihak yang relevan menerima akses serta notifikasi yang benar.
- Risiko jika gagal:
  - jadwal menampilkan nama lama;
  - dosen baru tidak menerima notifikasi;
  - dosen lama masih dianggap pihak terkait padahal sudah tidak bertugas.
- Kondisi sistem saat ini:
  - field nama dosen disinkronkan saat admin membuka atau menyimpan form penjadwalan;
  - akses dosen di halaman detail didasarkan pada relasi `usulanSkripsi`, bukan nama snapshot;
  - masih ada potensi mismatch antara snapshot tampilan, penerima notifikasi, dan perubahan tim di luar momen edit jadwal.
- Arah tindak lanjut yang bisa diturunkan:
  - sinkronisasi berbasis event atau save hook;
  - audit akses setelah pergantian tim;
  - test perubahan tim setelah jadwal dibuat.

### 6. Riwayat perubahan ada, tetapi belum cukup menjelaskan apa yang sebenarnya berubah
- Kondisi awal: jadwal pernah diperbarui satu atau beberapa kali.
- Pemicu: dosen membuka halaman detail jadwal dan mencoba memahami perubahan dari timeline.
- Hasil yang diharapkan pengguna: user bisa cepat menangkap perubahan status, tanggal, jam, dan ruang tanpa menebak-nebak.
- Risiko jika gagal:
  - user salah membaca mana kondisi lama dan baru;
  - perubahan kecil tampak sama pentingnya dengan pembatalan;
  - riwayat ada tetapi tidak benar-benar membantu keputusan operasional.
- Kondisi sistem saat ini:
  - timeline menampilkan waktu perubahan, status lama ke baru, lalu blok "Dari" dan "Ke";
  - belum ada penanda siapa yang mengubah, alasan perubahan, atau ringkasan jenis perubahan;
  - fallback untuk data kosong masih sangat generik.
- Arah tindak lanjut yang bisa diturunkan:
  - perbaikan tampilan riwayat;
  - penambahan metadata perubahan;
  - feature test untuk kontrak presentasi riwayat.

### 7. Jadwal bentrok pada ruang, waktu, atau dosen, tetapi sistem belum mencegahnya
- Kondisi awal: admin menjadwalkan lebih dari satu sidang atau seminar pada periode yang berdekatan.
- Pemicu: admin menyimpan dua jadwal dengan ruang sama, jam tumpang tindih, atau dosen yang sama pada waktu yang sama.
- Hasil yang diharapkan pengguna: sistem mendeteksi konflik sebelum jadwal dipublikasikan atau minimal memberi peringatan kuat.
- Risiko jika gagal:
  - dua sidang memakai ruang yang sama;
  - dosen dijadwalkan hadir di dua tempat pada jam yang sama;
  - penjadwalan terlihat sah di sistem tetapi gagal total di lapangan.
- Kondisi sistem saat ini:
  - validasi hanya memeriksa format tanggal atau jam dan urutan `jam_selesai > jam_mulai`;
  - belum terlihat ada query bentrok ruang atau bentrok dosen.
- Arah tindak lanjut yang bisa diturunkan:
  - validasi backend konflik jadwal;
  - indikator bentrok di form admin;
  - feature test untuk bentrok ruang dan bentrok dosen.

### 8. Makna status di UI tidak konsisten dengan kondisi lapangan
- Kondisi awal: user melihat badge status di daftar atau detail jadwal.
- Pemicu: status `done` dilabeli "Dijadwalkan", sementara `scheduled` dilabeli "Selesai".
- Hasil yang diharapkan pengguna: nama status konsisten dengan bahasa operasional kampus dan mudah dipahami lintas peran.
- Risiko jika gagal:
  - admin salah memilih status;
  - dosen dan mahasiswa menafsirkan badge secara berbeda;
  - diskusi operasional memakai istilah yang tidak sinkron dengan sistem.
- Kondisi sistem saat ini:
  - mapping label tersimpan langsung di model;
  - belum ada aturan eksplisit yang menjelaskan kapan memakai `done` vs `scheduled`.
- Arah tindak lanjut yang bisa diturunkan:
  - standardisasi istilah status;
  - revisi copy pada form admin dan halaman detail;
  - test terhadap label status yang disepakati.

## Prioritas Implementasi yang Turun dari Kasus Ini

### Prioritas 1
- Tangani jadwal publik yang masih kosong detailnya.
- Putuskan aturan transisi status yang valid.
- Tambahkan deteksi bentrok ruang, waktu, dan dosen.

### Prioritas 2
- Perjelas notifikasi dan riwayat perubahan.
- Selaraskan makna status di UI dan domain.
- Audit ulang sinkronisasi pembimbing atau penguji setelah perubahan tim.

### Prioritas 3
- Tambahkan regression test akses dan tampilan operasional.
- Rapikan kontrak copy halaman detail agar lebih membantu user non-teknis.

## Skenario Test yang Disarankan
- Admin tidak bisa mempublikasikan jadwal final tanpa detail minimum, jika nanti aturan itu dipilih.
- Admin mendapat error atau warning saat membuat jadwal bentrok.
- Dosen terkait bisa membuka detail jadwal visible, dosen non-terkait tidak bisa.
- Perubahan dari `done` ke `rescheduled` menghasilkan log dan notifikasi yang tepat.
- Pergantian tim dosen setelah jadwal dibuat memperbarui penerima notifikasi dan akses.
- Timeline riwayat menampilkan perubahan yang cukup jelas saat detail lama atau baru kosong.
- Label badge status tetap sesuai istilah operasional yang disepakati.

## Catatan
Dokumen ini sengaja berhenti di level prioritas kasus. Ia belum memutuskan solusi akhir. Tujuan utamanya adalah memberi daftar masalah yang paling layak dibahas lebih dulu sebelum tim masuk ke hardening, refactor, atau penulisan test tambahan.
