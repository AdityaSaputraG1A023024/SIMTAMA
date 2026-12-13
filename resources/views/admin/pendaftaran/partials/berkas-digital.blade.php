{{-- Panduan Tabel 2.8: diperiksa staf di laptop mahasiswa, tidak diunggah. --}}
@php
    $laporan = match ($tahap) {
        'sempro' => 'PPL (Capstone Project), KP',
        'sidang' => 'PPL, KP, Proposal Skripsi, Hasil Skripsi',
        default => 'PPL, KP, Proposal Skripsi',
    };
@endphp

<div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <h3 class="text-sm font-semibold text-gray-900">Daftar periksa berkas digital</h3>
    <p class="mt-1 text-sm text-gray-600">Periksa di laptop mahasiswa saat pendaftaran. Berkas ini tidak diunggah.</p>
    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-gray-700">
        <li>Laporan dalam PDF dan Word, dengan halaman pengesahan bertanda tangan: {{ $laporan }}</li>
        <li>Sistem/aplikasi dalam ZIP dan dapat dijalankan: PPL, KP</li>
        <li>Presentasi dalam PPT: {{ $laporan }}</li>
    </ul>
</div>
