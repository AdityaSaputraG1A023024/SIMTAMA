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

$submittedCount = $penilaianList->whereNotNull('submitted_at')->count();
$totalEvaluator = $penilaianList->count();
$pendingCount = max($totalEvaluator - $submittedCount, 0);
$statusAkhirClass = $hasil
    ? ($hasil->status === 'lulus'
        ? 'bg-emerald-100 text-emerald-700 ring-emerald-200'
        : 'bg-rose-100 text-rose-700 ring-rose-200')
    : 'bg-amber-100 text-amber-700 ring-amber-200';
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

<!-- PENILAIAN TAHAP -->
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-800">Penilaian Tahap Tugas Akhir</h3>
            <p class="mt-1 text-sm text-gray-500">Ringkasan progres penilaian untuk tahap {{ strtolower($stageLabel) }}.</p>
        </div>

        @if($canAssess && $myPenilaian)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('dosen.penilaian-tahap.edit', ['tahap' => $jadwal->jenis, 'usulan' => $jadwal->usulanSkripsi, 'jadwal' => $jadwal->id]) }}"
                   class="inline-flex items-center justify-center rounded-lg border border-sky-200 px-4 py-2 text-sm font-semibold text-sky-700 hover:bg-sky-50 transition">
                    Isi Penilaian
                </a>
                @if($canOpenResult)
                    <a href="{{ route('dosen.hasil-tahap.show', ['tahap' => $jadwal->jenis, 'usulan' => $jadwal->usulanSkripsi, 'jadwal' => $jadwal->id]) }}"
                       class="inline-flex items-center justify-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700 transition">
                        {{ $jadwal->jenis === 'semhas' ? 'Lihat Hasil' : 'Finalisasi' }}
                    </a>
                @endif
            </div>
        @endif
    </div>

    <div class="p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Peran Anda</p>
                <p class="mt-2 text-sm font-semibold text-gray-900">{{ $myPenilaian?->peranLabel() ?? '-' }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Status Penilaian</p>
                <div class="mt-2">
                    <span class="{{ $jadwal->penilaianStatusBadgeClass() }}">
                        {{ strtoupper($jadwal->penilaianStatusLabel()) }}
                    </span>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Progres Evaluator</p>
                <p class="mt-2 text-sm font-semibold text-gray-900">{{ $submittedCount }} / {{ $totalEvaluator ?: 0 }} dosen</p>
                <p class="mt-1 text-xs text-gray-500">{{ $pendingCount }} evaluator belum submit</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Status Akhir</p>
                <div class="mt-2">
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $statusAkhirClass }}">
                        {{ $hasil ? $hasil->status : 'Belum Final' }}
                    </span>
                </div>
                @if(in_array($jadwal->jenis, ['sidang', 'evaluasi_publikasi'], true) && $currentAttempt)
                    <p class="mt-1 text-xs text-gray-500">Percobaan ke-{{ $currentAttempt }}</p>
                @endif
            </div>
        </div>

        @if(!$canAssess)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800">
                Penilaian tidak dapat diakses dari jadwal ini karena status jadwal saat ini adalah <strong>{{ strtolower($jadwal->statusLabel()) }}</strong>.
            </div>
        @elseif(!$myPenilaian)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800">
                Data penilaian untuk akun dosen Anda belum tersedia pada jadwal ini.
            </div>
        @endif

        <div class="overflow-hidden rounded-xl border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                <h4 class="text-sm font-semibold text-gray-800">Daftar Evaluator</h4>
            </div>

            <div class="divide-y divide-gray-100">
                @forelse($penilaianList as $item)
                    <div class="px-4 py-4 flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">{{ $item->dosen?->name ?? '-' }}</p>
                            <p class="mt-1 text-xs uppercase tracking-wide text-gray-500">{{ $item->peranLabel() }}</p>
                            <p class="mt-2 text-sm text-gray-600">{{ $item->catatan ?: 'Belum ada catatan penilaian.' }}</p>
                        </div>

                        <div class="lg:text-right">
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $item->is_locked ? 'bg-slate-100 text-slate-700 ring-slate-200' : ($item->submitted_at ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-amber-100 text-amber-700 ring-amber-200') }}">
                                {{ $item->is_locked ? 'terkunci' : ($item->submitted_at ? ($item->status ?? 'catatan') : 'belum isi') }}
                            </span>
                            @if($item->submitted_at)
                                <p class="mt-1 text-xs text-gray-500">{{ $item->submitted_at->locale('id')->translatedFormat('d M Y H:i') }} WIB</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-sm text-gray-500 italic">
                        Belum ada data evaluator untuk jadwal ini.
                    </div>
                @endforelse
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
