@extends('layouts.sidebar')

@section('pageTitle', 'Detail Jadwal')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@php
    $jenisLabels = [
        'sempro' => 'Sempro',
        'semhas' => 'Semhas',
        'sidang' => 'Sidang',
        'evaluasi_publikasi' => 'Sidang Publikasi',
    ];
@endphp

@section('content')

    <div class="w-full px-4 md:px-6 lg:px-8 py-6 space-y-6">
        <!-- HEADER -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">Detail Jadwal</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Informasi jadwal {{ strtolower($jenisLabels[$jadwal->jenis] ?? $jadwal->jenis) }}
                </p>

                <span class="inline-flex mt-3 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                    {{ $jenisLabels[$jadwal->jenis] ?? $jadwal->jenis }}
                </span>
            </div>

            <!-- Tombol Kembali -->
            <a href="{{ route('mahasiswa.jadwal.index') }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-gray-800 text-white text-sm font-semibold hover:bg-gray-700 transition shadow-sm w-full md:w-auto">
                ← Kembali ke Jadwal
            </a>
        </div>

        @if($jadwal->status === \App\Models\JadwalPendaftaran::STATUS_DONE && $jadwal->tanggal)
            <p class="app-alert-info">
                Serahkan {{ config('skripsi.naskah_cetak.rangkap') }} rangkap naskah cetak kepada pembimbing dan penguji paling lambat
                <strong>{{ $jadwal->tanggal->copy()->subDays(config('skripsi.naskah_cetak.hari_sebelum'))->locale('id')->translatedFormat('l, d F Y') }}</strong>.
            </p>
        @endif

        <!-- DETAIL -->
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

            <div class="px-6 py-4 border-b bg-gray-50">
                <h3 class="text-lg font-semibold text-gray-800">Informasi Jadwal</h3>
            </div>

            <div class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

                    <div class="lg:col-span-3">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Judul Skripsi</p>
                        <p class="mt-1 text-sm font-semibold text-gray-900">
                            {{ $jadwal->usulanSkripsi?->judul ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Status</p>
                        <span class="{{ $jadwal->statusBadgeClass() }}">
                            {{ $jadwal->statusLabel() }}
                        </span>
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
                                {{ $jadwal->jam_selesai ? ' - ' . $jadwal->jam_selesai->format('H:i') : '' }}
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

        <!-- RIWAYAT -->
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

            <div class="px-6 py-4 border-b bg-gray-50">
                <h3 class="text-lg font-semibold text-gray-800">Riwayat Perubahan</h3>
            </div>

            <div class="p-6">
                <div class="space-y-5">
                    @forelse($jadwal->logs as $log)
                        <div class="relative pl-6 border-l-2 border-blue-100">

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
                                    {{ $log->old_jam_selesai ? ' - ' . $log->old_jam_selesai->format('H:i') : '' }}
                                    ({{ $log->old_ruang ?? '-' }})
                                </p>

                                <p class="text-sm text-gray-700 mt-1">
                                    <span class="font-semibold">Ke:</span>
                                    {{ $log->new_tanggal?->translatedFormat('d M Y') ?? '-' }}
                                    {{ $log->new_jam_mulai?->format('H:i') ?? '' }}
                                    {{ $log->new_jam_selesai ? ' - ' . $log->new_jam_selesai->format('H:i') : '' }}
                                    ({{ $log->new_ruang ?? '-' }})
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 italic">Belum ada riwayat perubahan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection