@extends('layouts.public')

@section('title', $informasi->judul . ' - Simtama')

@section('content')
    <section class="py-16">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="app-alert app-alert-danger mb-6">{{ session('error') }}</div>
            @endif

            <div class="page-header mb-6">
                <div>
                    <h1 class="page-title">Detail Info dan Syarat</h1>
                    <p class="page-subtitle">Informasi lengkap dan lampiran yang tersedia.</p>
                </div>
                <a href="{{ route('public.informasi.index') }}" class="btn btn-secondary">Kembali</a>
            </div>

            <div class="detail-shell">
                <section class="detail-card">
                    <div class="detail-header">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-2xl font-semibold text-slate-900">{{ $informasi->judul }}</h2>
                                <span class="status-badge status-badge-info">{{ ucfirst($informasi->kategori) }}</span>
                            </div>
                            <div class="detail-meta mt-3">
                                <span>{{ $informasi->creator?->name ?? 'Admin' }}</span>
                                <span>{{ $informasi->created_at->translatedFormat('d M Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="detail-section">
                        <h3 class="section-title">Isi Informasi</h3>
                        <div class="section-copy whitespace-pre-line text-base text-slate-700">{{ trim($informasi->isi) }}</div>
                    </div>

                    @if ($informasi->hasFile())
                        <div class="detail-section">
                            <h3 class="section-title">Lampiran</h3>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $informasi->getFileName() }}</p>
                                        <p class="text-sm text-slate-500">{{ number_format($informasi->getFileSize(), 2) }} KB</p>
                                    </div>
                                    <div class="flex flex-wrap gap-3">
                                        <a href="{{ route('public.informasi.download-file', $informasi) }}" class="btn btn-secondary">Download</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </section>
@endsection
