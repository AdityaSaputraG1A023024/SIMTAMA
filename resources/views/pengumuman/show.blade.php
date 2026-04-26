@extends('layouts.sidebar')

@section('pageTitle', 'Detail Pengumuman')

@section('navigation')
    @if (auth()->user()->isMahasiswa())
        @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
    @elseif (auth()->user()->isDosen())
        @include('dosen.partials.navigation')
    @elseif (auth()->user()->isKoordinator())
        @include('koordinator.partials.navigation')
    @elseif (auth()->user()->isAdmin())
        @include('admin.partials.navigation')
    @endif
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Detail Pengumuman</h1>
                <p class="page-subtitle">Tinjau isi pengumuman dan lampiran yang tersedia.</p>
            </div>
            <a href="{{ route('pengumuman.index') }}" class="btn btn-secondary">Kembali</a>
        </div>

        @if (session('success'))
            <div class="app-alert app-alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="app-alert app-alert-danger">{{ session('error') }}</div>
        @endif

        <div class="detail-shell">
            <section class="detail-card">
                <div class="detail-header">
                    <div>
                        <h2 class="text-2xl font-semibold text-slate-900">{{ $pengumuman->judul }}</h2>
                        <div class="detail-meta mt-3">
                            <span>{{ $pengumuman->creator->name }}</span>
                            <span>{{ $pengumuman->created_at->translatedFormat('d M Y H:i') }}</span>
                            @if ($pengumuman->is_public)
                                <span class="status-badge status-badge-success">Publik</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Isi Pengumuman</h3>
                    <div class="section-copy whitespace-pre-line text-base text-slate-700">{{ trim($pengumuman->isi) }}</div>
                </div>

                @if ($pengumuman->hasFile())
                    <div class="detail-section">
                        <h3 class="section-title">Lampiran</h3>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $pengumuman->file_name }}</p>
                                    <p class="text-sm text-slate-500">{{ number_format($pengumuman->file_size / 1024, 2) }} KB</p>
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('pengumuman.preview-file', $pengumuman) }}" target="_blank" class="btn btn-ghost">Preview</a>
                                    <a href="{{ route('pengumuman.download-file', $pengumuman) }}" class="btn btn-secondary">Download</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
