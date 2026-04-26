@extends('layouts.public')

@section('title', 'Pengumuman - Simtama')

@section('content')
    <section class="py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="page-header mb-8">
                <div>
                    <h1 class="page-title">Pengumuman</h1>
                    <p class="page-subtitle">Daftar pengumuman publik terbaru dari sistem.</p>
                </div>
            </div>

            <div class="space-y-4">
                @forelse ($pengumumanList as $pengumuman)
                    <article class="list-card">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-semibold text-slate-900">{{ $pengumuman->judul }}</h2>
                                    @if ($pengumuman->hasFile())
                                        <span class="status-badge status-badge-info">Ada Lampiran</span>
                                    @endif
                                </div>
                                <p class="mt-2 text-slate-600">{{ \Illuminate\Support\Str::limit(trim($pengumuman->isi), 220) }}</p>
                                <div class="detail-meta mt-4">
                                    <span>{{ $pengumuman->creator?->name ?? 'Admin' }}</span>
                                    <span>{{ $pengumuman->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('public.pengumuman.show', $pengumuman) }}" class="btn btn-primary">Lihat</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty-state">
                        <h3 class="empty-state-title">Belum ada pengumuman publik</h3>
                        <p class="empty-state-copy">Pengumuman publik akan tampil di sini ketika tersedia.</p>
                    </div>
                @endforelse
            </div>

            @if ($pengumumanList->hasPages())
                <div class="mt-6 list-card">
                    {{ $pengumumanList->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
