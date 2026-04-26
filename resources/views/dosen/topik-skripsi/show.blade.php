@extends('layouts.sidebar')

@section('pageTitle', 'Detail Topik Skripsi')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Detail Topik Tawaran</h1>
                <p class="page-subtitle">Ringkasan lengkap topik yang Anda tawarkan.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('dosen.topik-skripsi.index') }}" class="btn btn-secondary">Kembali</a>
                <a href="{{ route('dosen.topik-skripsi.edit', $topikSkripsi) }}" class="btn btn-primary">Edit</a>
            </div>
        </div>

        <div class="detail-shell">
            <section class="detail-card">
                <div class="detail-header">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-semibold text-slate-900">{{ $topikSkripsi->judul }}</h2>
                            <span class="status-badge status-badge-info">{{ $topikSkripsi->kbk->nama }}</span>
                            <span class="status-badge status-badge-muted">Kuota: {{ $topikSkripsi->kuota_text }}</span>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Deskripsi</h3>
                    <div class="section-copy whitespace-pre-line text-base text-slate-700">{{ $topikSkripsi->deskripsi }}</div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Informasi Waktu</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm text-slate-500">Dibuat pada</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm text-slate-500">Terakhir diperbarui</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->updated_at->translatedFormat('d F Y, H:i') }} WIB</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
