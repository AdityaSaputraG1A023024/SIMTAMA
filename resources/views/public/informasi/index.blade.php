@extends('layouts.public')

@section('title', 'Info dan Syarat - Simtama')

@section('content')
    <section class="py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="page-header mb-8">
                <div>
                    <h1 class="page-title">Info dan Syarat</h1>
                    <p class="page-subtitle">Kumpulan informasi akademik dan syarat yang tersedia untuk publik.</p>
                </div>
            </div>

            <div class="space-y-4">
                @forelse ($informasiList as $informasi)
                    <article class="list-card">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-semibold text-slate-900">{{ $informasi->judul }}</h2>
                                    <span class="status-badge status-badge-info">{{ ucfirst($informasi->kategori) }}</span>
                                    @if ($informasi->file)
                                        <span class="status-badge status-badge-success">Ada File</span>
                                    @endif
                                </div>
                                <p class="mt-2 text-slate-600">{{ \Illuminate\Support\Str::limit(trim($informasi->isi), 220) }}</p>
                                <div class="detail-meta mt-4">
                                    <span>{{ $informasi->creator?->name ?? 'Admin' }}</span>
                                    <span>{{ $informasi->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('public.informasi.show', $informasi) }}" class="btn btn-primary">Lihat</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty-state">
                        <h3 class="empty-state-title">Belum ada informasi publik</h3>
                        <p class="empty-state-copy">Informasi dan syarat akan tampil di sini ketika tersedia.</p>
                    </div>
                @endforelse
            </div>

            @if ($informasiList->hasPages())
                <div class="mt-6 list-card">
                    {{ $informasiList->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
