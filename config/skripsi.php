<?php

/*
| Angka aturan dari Panduan Skripsi Informatika 2026. Ubah di sini bila panduan berubah.
*/
return [
    // Subbab 2.2: SKS lulus minimal per tahap.
    'sks_minimal' => [
        'kompre' => 120,
        'sempro' => 132,
        'semhas' => 138,
        'sidang' => 138,
        'evaluasi_publikasi' => 138,
    ],

    // Subbab 2.3: syarat dan kelulusan Ujian Komprehensif.
    'kompre' => [
        'ipk_minimal' => 2.75,
        'nilai_metodologi_minimal' => 'C',
        'nilai_lulus' => 70,
    ],

    // Subbab 2.4.1: mata kuliah peminatan sebelum Sempro.
    'peminatan' => [
        'mk_minimal' => 3,
        'sks_minimal' => 9,
    ],

    // Subbab 2.4 dan 2.5: bimbingan disetujui dari masing-masing pembimbing per tahap.
    'bimbingan_minimal' => 10,

    // Subbab 2.5.2: jeda sejak pelaksanaan Sempro sampai Sidang jalur publikasi.
    'jeda_sidang_publikasi_bulan' => 3,

    // Subbab 2.9.3: batas revisi atau pelaksanaan ulang sejak tanggal tahap. Hanya ditampilkan, tanpa sanksi.
    'batas_keputusan_bulan' => [
        'minor' => 1,
        'major' => 2,
        'ulang' => 6,
    ],

    // Subbab 2.6.5: pendaftaran dibuka N hari kerja pertama tiap bulan.
    'hari_kerja_pendaftaran' => 5,

    // Subbab 2.6: batas naskah cetak sebelum pelaksanaan dan surat Koordinator Prodi sebelum mendaftar sidang.
    'naskah_cetak' => ['rangkap' => 4, 'hari_sebelum' => 3],
    'surat_koorprodi_hari_sebelum' => 5,

    // Subbab 2.6.2: hanya Sempro dan Semhas. Ketentuan 2 (15 orang belum keduanya) sudah tercakup dalam dua angka komposisi.
    'seminar' => [
        'audiens_minimal' => 15,
        'belum_sempro' => 10,
        'belum_semhas' => 5,
        'dosen_luring_minimal' => 3,
    ],

    // Urut dari tertinggi; dipakai untuk membandingkan nilai mata kuliah.
    'nilai_huruf' => ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'],
];
