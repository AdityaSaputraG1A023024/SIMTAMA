@extends('layouts.sidebar')

@section('pageTitle', 'Informasi & Syarat')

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
                <h1 class="page-title">Informasi & Syarat</h1>
                <p class="page-subtitle">Kumpulan informasi akademik dan syarat yang tersedia untuk Anda.</p>
            </div>
        </div>

        <div class="toolbar-card">
            <form method="GET" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="min-w-0">
                    <label for="search" class="field-label">Cari Informasi & Syarat</label>
                    <input id="search" type="text" name="search" value="{{ $search ?? '' }}"
                        placeholder="Cari judul, isi, kategori, atau pembuat" class="field-input">
                </div>
                <div class="mobile-stack-actions lg:justify-end">
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <a href="{{ route('mahasiswa.informasi.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($informasi as $item)
                <article class="list-card">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-semibold text-slate-900">{{ $item->judul }}</h2>
                                <span class="status-badge status-badge-info">{{ ucfirst($item->kategori) }}</span>
                                @if ($item->hasFile())
                                    <span class="status-badge status-badge-success">Ada File</span>
                                @endif
                            </div>
                            <p class="mt-2 text-slate-600">{{ \Illuminate\Support\Str::limit(trim($item->isi), 220) }}</p>
                            <div class="detail-meta mt-4">
                                <span>{{ $item->creator?->name ?? 'Admin' }}</span>
                                <span>{{ $item->created_at->translatedFormat('d M Y') }}</span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('mahasiswa.informasi.show', $item) }}" class="btn btn-primary">Lihat</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <h3 class="empty-state-title">{{ filled($search ?? '') ? 'Informasi tidak ditemukan' : 'Belum ada informasi' }}</h3>
                    <p class="empty-state-copy">
                        {{ filled($search ?? '') ? 'Coba gunakan kata kunci lain untuk menemukan informasi atau syarat yang Anda butuhkan.' : 'Informasi penting akan ditampilkan di sini' }}
                    </p>
                </div>
            @endforelse
        </div>

        @if ($informasi->hasPages())
            <div class="mt-6 list-card">
                {{ $informasi->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
