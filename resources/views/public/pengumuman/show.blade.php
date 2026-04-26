@extends('layouts.public')

@section('title', $pengumuman->judul . ' - Simtama')

@section('content')
    <section class="py-16">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="app-alert app-alert-danger mb-6">{{ session('error') }}</div>
            @endif

            <div class="page-header mb-6">
                <div>
                    <h1 class="page-title">Detail Pengumuman</h1>
                    <p class="page-subtitle">Informasi lengkap pengumuman publik.</p>
                </div>
                <a href="{{ route('public.pengumuman.index') }}" class="btn btn-secondary">Kembali</a>
            </div>

            <div class="detail-shell">
                <section class="detail-card">
                    <div class="detail-header">
                        <div>
                            <h2 class="text-2xl font-semibold text-slate-900">{{ $pengumuman->judul }}</h2>
                            <div class="detail-meta mt-3">
                                <span>{{ $pengumuman->creator?->name ?? 'Admin' }}</span>
                                <span>{{ $pengumuman->created_at->translatedFormat('d M Y H:i') }}</span>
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
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('public.pengumuman.preview-file', $pengumuman) }}" target="_blank" class="btn btn-primary">Preview Lampiran</a>
                                <a href="{{ route('public.pengumuman.download-file', $pengumuman) }}" class="btn btn-secondary">Download Lampiran</a>
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </section>
@endsection
