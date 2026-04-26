@extends('layouts.sidebar')

@section('pageTitle', 'Detail Jadwal')

@section('navigation')
@include('dosen.partials.navigation')
@endsection

@php
$jenisLabels = [
'sempro' => 'Sempro',
'semhas' => 'Semhas',
'sidang' => 'Sidang',
'evaluasi_publikasi' => 'Evaluasi Publikasi',
];
@endphp

@section('content')

<div class="w-full px-4 md:px-6 lg:px-8 py-6 space-y-6">
<!-- HEADER -->
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-3xl font-bold text-gray-900">Detail Jadwal</h2>
        <p class="mt-1 text-sm text-gray-500">
            Informasi lengkap jadwal {{ strtolower($jenisLabels[$jadwal->jenis] ?? $jadwal->jenis) }}
        </p>
        <span class="inline-flex mt-3 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
            {{ $jenisLabels[$jadwal->jenis] ?? $jadwal->jenis }}
        </span>
    </div>

    <div>
        <a href="{{ route('dosen.jadwal.index') }}"
           class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-gray-800 text-white text-sm font-semibold hover:bg-gray-700 transition shadow-sm">
            ← Kembali ke Jadwal
        </a>
    </div>
</div>

@php
    $tanggalLabel = $jadwal->tanggal?->translatedFormat('d M Y') ?? 'Belum ditetapkan';
    $jamLabel = $jadwal->jam_mulai
        ? $jadwal->jam_mulai->format('H:i') . ($jadwal->jam_selesai ? ' - ' . $jadwal->jam_selesai->format('H:i') : '')
        : 'Belum ditetapkan';
    $ruangLabel = $jadwal->ruang ?: 'Belum ditetapkan';
@endphp

<div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 rounded-2xl p-6 text-white shadow-sm">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-300">Ringkasan Penjadwalan</p>
            <h3 class="mt-2 text-2xl font-bold">{{ $jadwal->usulanSkripsi?->judul ?? 'Judul belum tersedia' }}</h3>
            <p class="mt-2 text-sm text-slate-200">Halaman ini merangkum detail jadwal terbaru dan perubahan yang perlu diperhatikan dosen.</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-3 lg:min-w-[420px]">
            <div class="rounded-xl bg-white/10 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-300">Hari / Tanggal</p>
                <p class="mt-2 text-sm font-semibold">{{ $tanggalLabel }}</p>
            </div>
            <div class="rounded-xl bg-white/10 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-300">Jam</p>
                <p class="mt-2 text-sm font-semibold">{{ $jamLabel }}</p>
            </div>
            <div class="rounded-xl bg-white/10 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-300">Ruang</p>
                <p class="mt-2 text-sm font-semibold">{{ $ruangLabel }}</p>
            </div>
        </div>
    </div>
</div>

<!-- DETAIL CARD -->
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

    <!-- Card Header -->
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
        <h3 class="text-lg font-semibold text-gray-800">Informasi Jadwal</h3>
    </div>

    <!-- Card Body -->
    <div class="p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Mahasiswa</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">
                    {{ $jadwal->mahasiswa?->user?->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">NPM</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->mahasiswa?->npm ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Status</p>
                <div class="mt-1">
                    <span class="{{ $jadwal->statusBadgeClass() }}">
                        {{ $jadwal->statusLabel() }}
                    </span>
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Judul Skripsi</p>
                <p class="mt-1 text-sm text-gray-800 font-medium">
                    {{ $jadwal->usulanSkripsi?->judul ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Tanggal</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->tanggal?->translatedFormat('d M Y') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Jam</p>
                <p class="mt-1 text-sm text-gray-700">
                    @if($jadwal->jam_mulai)
                        {{ $jadwal->jam_mulai->format('H:i') }}
                        @if($jadwal->jam_selesai)
                            - {{ $jadwal->jam_selesai->format('H:i') }}
                        @endif
                    @else
                        -
                    @endif
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Ruang</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->ruang ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Pembimbing Utama</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->pembimbing_utama ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Pembimbing Pendamping</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->pembimbing_pendamping ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Penguji 1</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->penguji_1 ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Penguji 2</p>
                <p class="mt-1 text-sm text-gray-700">
                    {{ $jadwal->penguji_2 ?? '-' }}
                </p>
            </div>

        </div>
    </div>
</div>

<!-- RIWAYAT PERUBAHAN -->
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

    <!-- Header -->
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
        <h3 class="text-lg font-semibold text-gray-800">Riwayat Perubahan</h3>
    </div>

    <!-- Body -->
    <div class="p-6">
        <div class="space-y-5">
            @forelse($jadwal->logs as $log)
                <div class="relative pl-6 border-l-2 border-blue-100">

                    <!-- Titik Timeline -->
                    <div class="absolute -left-[7px] top-1 w-3 h-3 rounded-full bg-blue-500"></div>

                    <div class="bg-gray-50 border border-gray-100 rounded-xl p-4">
                        <p class="text-xs text-gray-500 mb-2">
                            {{ $log->created_at->translatedFormat('d M Y H:i') }}
                        </p>

                        @if($log->old_status || $log->new_status)
                            <p class="text-sm text-gray-700 mb-1">
                                <span class="font-semibold">Status:</span>
                                {{ \App\Models\JadwalPendaftaran::statusOptions()[$log->old_status] ?? '-' }}
                                →
                                {{ \App\Models\JadwalPendaftaran::statusOptions()[$log->new_status] ?? '-' }}
                            </p>
                        @endif

                        <p class="text-sm text-gray-700">
                            <span class="font-semibold">Dari:</span>
                            {{ $log->old_tanggal?->translatedFormat('d M Y') ?? '-' }}
                            {{ $log->old_jam_mulai?->format('H:i') ?? '' }}
                            {{ $log->old_jam_selesai ? ' - '.$log->old_jam_selesai->format('H:i') : '' }}
                            ({{ $log->old_ruang ?? '-' }})
                        </p>

                        <p class="text-sm text-gray-700 mt-1">
                            <span class="font-semibold">Ke:</span>
                            {{ $log->new_tanggal?->translatedFormat('d M Y') ?? '-' }}
                            {{ $log->new_jam_mulai?->format('H:i') ?? '' }}
                            {{ $log->new_jam_selesai ? ' - '.$log->new_jam_selesai->format('H:i') : '' }}
                            ({{ $log->new_ruang ?? '-' }})
                        </p>
                    </div>
                </div>
            @empty
                <div class="text-sm text-gray-500 italic">
                    Belum ada riwayat perubahan.
                </div>
            @endforelse
        </div>
    </div>
</div>

<div class="bg-amber-50 border border-amber-200 rounded-2xl p-5">
    <h3 class="text-sm font-semibold uppercase tracking-wide text-amber-800">Catatan Operasional</h3>
    <p class="mt-2 text-sm text-amber-700">
        Jika detail jadwal belum lengkap, anggap informasi ini masih tentatif dan tunggu pembaruan resmi dari admin atau koordinator.
    </p>
</div>

</div>
@endsection
