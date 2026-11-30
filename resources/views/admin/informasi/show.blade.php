@extends('layouts.sidebar')

@section('pageTitle', 'Detail Informasi')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Detail Informasi</h1>
                <p class="page-subtitle">Tinjau isi, kategori, dan lampiran informasi akademik.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.informasi.index') }}" class="btn btn-secondary">Kembali</a>
                <a href="{{ route('admin.informasi.edit', $informasi) }}" class="btn btn-primary">Edit</a>
                <form method="POST" action="{{ route('admin.informasi.destroy', $informasi) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger"
                        onclick="return confirm('Yakin ingin menghapus informasi ini?')">
                        Hapus
                    </button>
                </form>
            </div>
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
                            <span>{{ $informasi->updated_at->translatedFormat('d M Y H:i') }}</span>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Isi Informasi</h3>
                    <div class="section-copy whitespace-pre-line text-base text-slate-700">{{ trim($informasi->isi) }}</div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Lampiran</h3>

                    @if ($informasi->hasFile())
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $informasi->getFileName() }}</p>
                                    <p class="text-sm text-slate-500">{{ number_format($informasi->getFileSize(), 2) }} KB</p>
                                </div>
                                <a href="{{ route('admin.informasi.download-file', $informasi) }}" class="btn btn-secondary">
                                    Download
                                </a>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-slate-500">Tidak ada lampiran pada informasi ini.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
