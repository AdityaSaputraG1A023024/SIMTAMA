@extends('layouts.sidebar')

@section('pageTitle', 'Status Usulan')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@php
    $statusMap = [
        'draft' => ['label' => 'Draft', 'class' => 'bg-slate-100 text-slate-800'],
        'submitted' => ['label' => 'Submitted', 'class' => 'bg-blue-100 text-blue-800'],
        'under_review' => ['label' => 'Under Review', 'class' => 'bg-yellow-100 text-yellow-800'],
        'approved' => ['label' => 'Approved', 'class' => 'bg-green-100 text-green-800'],
        'rejected' => ['label' => 'Rejected', 'class' => 'bg-red-100 text-red-800'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'bg-gray-100 text-gray-800'],
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Status Usulan Skripsi</h2>
                <p class="text-gray-600 mt-1">Pantau seluruh riwayat pengajuan usulan skripsi Anda.</p>
            </div>

            <a href="{{ route('mahasiswa.usulan.create') }}"
                class="inline-flex items-center rounded-lg bg-primary-600 px-5 py-2.5 font-semibold text-white shadow-sm transition hover:bg-primary-700">
                Ajukan Usulan Baru
            </a>
        </div>

        @if(!$canSubmit && $activeUsulan)
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <p class="text-sm text-yellow-700">{{ $blockedReason }}</p>
            </div>
        @elseif($draftUsulan)
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <p class="text-sm text-blue-700">Perpindahan jalur telah disetujui. Draft usulan baru sudah aktif dan siap dilengkapi dari awal.</p>
            </div>
        @elseif($canSubmit && $usulanList->where('status', 'rejected')->isNotEmpty())
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <p class="text-sm text-green-700">Usulan sebelumnya ditolak. Anda sudah dapat mengajukan usulan baru.</p>
            </div>
        @endif

        @forelse($usulanList as $usulan)
            @php($status = $statusMap[$usulan->status] ?? ['label' => ucfirst($usulan->status), 'class' => 'bg-gray-100 text-gray-800'])
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4 flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $usulan->judul }}</h3>
                        <div class="mt-2 flex flex-wrap gap-3 text-sm text-gray-500">
                            <span>KBK: {{ $usulan->kbk?->nama ?? '-' }}</span>
                            <span>Jalur: {{ ucfirst($usulan->jalur) }}</span>
                            @if($usulan->is_active)
                                <span>Aktif</span>
                            @else
                                <span>Riwayat</span>
                            @endif
                            <span>Submitted: {{ optional($usulan->submitted_at)->translatedFormat('d M Y H:i') ?? '-' }}</span>
                        </div>
                    </div>

                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $status['class'] }}">
                        {{ $status['label'] }}
                    </span>
                </div>

                <div class="px-6 py-5 space-y-5">
                    <div>
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Abstrak / Deskripsi Singkat</h4>
                        <p class="mt-2 text-sm leading-6 text-gray-700">{{ $usulan->deskripsi }}</p>
                    </div>

                    <div>
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Dokumen</h4>
                        <div class="mt-3 grid gap-3 md:grid-cols-3">
                            @foreach($usulan->documents as $document)
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm font-semibold text-gray-900">{{ ucfirst($document->jenis_berkas) }}</p>
                                    <p class="mt-1 break-all text-sm text-gray-600">{{ $document->file_name }}</p>
                                    <p class="mt-2 text-xs text-gray-500">{{ number_format($document->file_size / 1024, 0) }} KB</p>
                                    <div class="mt-3">
                                        <a href="{{ route('usulan-documents.preview', $document) }}" target="_blank" class="inline-flex items-center rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                            Preview
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($usulan->isRejected())
                        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                            <h4 class="text-sm font-semibold text-red-800">Alasan Penolakan</h4>
                            <p class="mt-1 text-sm text-red-700">{{ $usulan->alasan_penolakan ?: 'Koordinator belum mengisi alasan penolakan.' }}</p>
                        </div>
                    @endif

                    @if($usulan->isApproved())
                        <div>
                            <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Penugasan Dosen dan Penguji</h4>
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Utama</p>
                                    <p class="mt-1 font-semibold text-gray-900">{{ $usulan->pembimbingUtama?->name ?? '-' }}</p>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Pendamping</p>
                                    <p class="mt-1 font-semibold text-gray-900">{{ $usulan->pembimbingPendamping?->name ?? '-' }}</p>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 1</p>
                                    <p class="mt-1 font-semibold text-gray-900">{{ $usulan->penguji1?->name ?? '-' }}</p>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 2</p>
                                    <p class="mt-1 font-semibold text-gray-900">{{ $usulan->penguji2?->name ?? '-' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-dashed border-gray-300 p-10 text-center">
                <h3 class="text-lg font-semibold text-gray-900">Belum ada usulan skripsi</h3>
                <p class="mt-2 text-sm text-gray-600">Gunakan halaman ajukan usulan untuk mengirim usulan pertama Anda.</p>
            </div>
        @endforelse
    </div>
@endsection
