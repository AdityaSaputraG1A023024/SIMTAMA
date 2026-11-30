@extends('layouts.sidebar')

@section('pageTitle', 'Daftar Pengumuman')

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
                <h1 class="page-title">Pengumuman</h1>
                <p class="page-subtitle">Daftar pengumuman yang ditujukan untuk akun Anda.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="app-alert app-alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="app-alert app-alert-danger">{{ session('error') }}</div>
        @endif

        <div class="toolbar-card">
            <form method="GET" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="min-w-0">
                    <label for="search" class="field-label">Cari Pengumuman</label>
                    <input id="search" type="text" name="search" value="{{ $search ?? '' }}"
                        placeholder="Cari judul, isi, atau pembuat pengumuman" class="field-input">
                </div>
                <div class="mobile-stack-actions lg:justify-end">
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <a href="{{ route('pengumuman.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($pengumumanList as $pengumuman)
                <article class="list-card">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-semibold text-slate-900">{{ $pengumuman->judul }}</h2>
                                @if ($pengumuman->is_public)
                                    <span class="status-badge status-badge-success">Publik</span>
                                @endif
                                @if ($pengumuman->hasFile())
                                    <span class="status-badge status-badge-info">Ada Lampiran</span>
                                @endif
                            </div>
                            <p class="mt-2 text-slate-600">{{ \Illuminate\Support\Str::limit(trim($pengumuman->isi), 220) }}</p>
                            <div class="detail-meta mt-4">
                                <span>{{ $pengumuman->creator->name }}</span>
                                <span>{{ $pengumuman->created_at->translatedFormat('d M Y') }}</span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('pengumuman.show', $pengumuman) }}" class="btn btn-primary">Lihat</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <h3 class="empty-state-title">{{ filled($search ?? '') ? 'Pengumuman tidak ditemukan' : 'Belum ada pengumuman' }}</h3>
                    <p class="empty-state-copy">
                        {{ filled($search ?? '') ? 'Coba gunakan kata kunci lain untuk menemukan pengumuman yang Anda cari.' : 'Pengumuman yang ditujukan untuk Anda akan muncul di sini.' }}
                    </p>
                </div>
            @endforelse
        </div>

        @if ($pengumumanList->hasPages())
            <div class="list-card">
                {{ $pengumumanList->links() }}
            </div>
        @endif
    </div>
@endsection
