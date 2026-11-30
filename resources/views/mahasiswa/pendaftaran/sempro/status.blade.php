@extends('layouts.sidebar')

@section('pageTitle', 'Pendaftaran Sempro')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@php
    $statusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'none' => 'Belum Ada'];
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Pendaftaran Seminar Proposal</h2>
                <p class="mt-1 text-gray-600">Unggah {{ $requirements->count() }} requirement berkas aktif untuk pendaftaran seminar proposal.</p>
            </div>
            @if($canSubmit)
                <a href="{{ route('mahasiswa.pendaftaran.sempro.create') }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Ajukan Sempro
                </a>
            @else
                <span class="inline-flex items-center rounded-lg bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-600">Ajukan Sempro</span>
            @endif
        </div>

        @if(session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Pendaftaran</p>
                <div class="mt-2">
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset
                        @if($finalStatus === 'approved') bg-green-100 text-green-700 ring-green-200
                        @elseif($finalStatus === 'rejected') bg-red-100 text-red-700 ring-red-200
                        @elseif($finalStatus === 'pending') bg-amber-100 text-amber-700 ring-amber-200
                        @else bg-gray-100 text-gray-700 ring-gray-200 @endif">
                        {{ $statusLabels[$finalStatus] ?? 'Belum Ada' }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-gray-600">
                    @if($finalStatus === 'approved')
                        Semua berkas sempro sudah disetujui.
                    @elseif($finalStatus === 'rejected')
                        Ada berkas yang ditolak. Silakan perbaiki dan ajukan ulang.
                    @elseif($finalStatus === 'pending')
                        Berkas sedang menunggu validasi admin.
                    @else
                        Berkas sempro aktif belum lengkap diajukan.
                    @endif
                </p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Periode Sempro</p>
                <p class="mt-2 text-sm text-gray-700">
                    @if($periode && $periode->tanggal_mulai && $periode->tanggal_selesai)
                        {{ $periode->tanggal_mulai->translatedFormat('d M Y') }} - {{ $periode->tanggal_selesai->translatedFormat('d M Y') }}
                    @else
                        Belum diatur
                    @endif
                </p>
                <p class="mt-1 text-sm text-gray-600">
                    {{ ($periode && $periode->isCurrentlyOpen()) ? 'Sedang dibuka' : 'Belum dibuka' }}
                </p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Akses Pengajuan</p>
                <p class="mt-2 text-sm text-gray-700">
                    {{ $canSubmit ? 'Anda dapat mengajukan sempro.' : 'Pengajuan sedang diblokir.' }}
                </p>
                @if(!$canSubmit && $blockReason)
                    <p class="mt-1 text-sm text-gray-600">{{ $blockReason }}</p>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dosen Pembimbing & Penguji</p>
            <div class="mt-3 grid gap-3 text-sm text-gray-700 md:grid-cols-2">
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Utama</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->pembimbingUtama?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Pendamping</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->pembimbingPendamping?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 1</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->penguji1?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 2</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->penguji2?->name ?? '-' }}</p>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Berkas</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Catatan Admin</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach($requirements as $requirement)
                            @php($item = $berkasByRequirement->get($requirement->id))
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <p class="font-medium">{{ $requirement->nama }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset
                                        @if(($item?->status) === 'approved') bg-green-100 text-green-700 ring-green-200
                                        @elseif(($item?->status) === 'rejected') bg-red-100 text-red-700 ring-red-200
                                        @elseif(($item?->status) === 'pending') bg-amber-100 text-amber-700 ring-amber-200
                                        @else bg-gray-100 text-gray-700 ring-gray-200 @endif">
                                        {{ $item?->status ?? 'belum ada' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item?->catatan_admin ?? '-' }}</td>
                                <td class="px-4 py-3 text-right text-sm">
                                    @if($item)
                                        <a href="{{ route('berkas-mahasiswa.preview', $item) }}" target="_blank" class="text-blue-600 hover:underline">Preview</a>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($historyBerkas->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-white shadow-sm">
                <div class="border-b border-amber-200 bg-amber-50 px-4 py-3">
                    <h3 class="text-sm font-semibold text-amber-900">Histori Requirement Nonaktif</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-amber-100">
                        <thead class="bg-amber-50/70">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-amber-700">Berkas</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-amber-700">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-amber-700">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100 bg-white">
                            @foreach($historyBerkas as $item)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-slate-800">{{ $item->nama_berkas }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $item->status }}</td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        <a href="{{ route('berkas-mahasiswa.preview', $item) }}" target="_blank" class="text-blue-600 hover:underline">Preview</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
