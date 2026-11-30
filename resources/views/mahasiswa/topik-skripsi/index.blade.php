@extends('layouts.sidebar')

@section('pageTitle', 'Topik Skripsi')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h2 class="page-title">Topik Skripsi Tersedia</h2>
                <p class="page-subtitle">Jelajahi topik yang ditawarkan dosen dan lihat detail yang paling relevan untuk
                    Anda.</p>
            </div>
        </div>

        <div class="toolbar-card">
            <form method="GET" class="toolbar-grid">
                <div class="md:col-span-2">
                    <label for="search" class="field-label">Cari Topik</label>
                    <input id="search" type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari judul atau kata kunci topik" class="field-input">
                </div>
                <div>
                    <label for="kbk_id" class="field-label">KBK</label>
                    <select id="kbk_id" name="kbk_id" class="field-input">
                        <option value="">Semua KBK</option>
                        @foreach($kbkList as $kbk)
                            <option value="{{ $kbk->id }}" {{ request('kbk_id') == $kbk->id ? 'selected' : '' }}>
                                {{ $kbk->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mobile-stack-actions md:col-span-2 xl:col-span-1 md:justify-end self-end">
                    <button type="submit" class="btn btn-primary w-full md:w-auto">Terapkan</button>
                    <a href="{{ route('mahasiswa.topik-skripsi.index') }}"
                        class="btn btn-secondary w-full md:w-auto">Reset</a>
                </div>
            </form>
        </div>

        @if($topikList->isEmpty())
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada topik yang tersedia</h3>
                <p class="empty-state-copy">Coba ubah filter pencarian atau cek lagi nanti ketika dosen sudah menambahkan topik
                    baru.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($topikList as $topik)
                    <article class="list-card">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-semibold text-slate-900">{{ $topik->judul }}</h2>
                                    <span class="status-badge status-info">{{ $topik->kbk->nama }}</span>
                                </div>
                                <p class="mt-2 text-slate-600">{{ Str::limit($topik->deskripsi, 220) }}</p>
                                <div class="detail-meta mt-4">
                                    <span>{{ $topik->dosen->name }}</span>
                                    <span>Kuota: {{ $topik->kuota_text }}</span>
                                    <span>{{ $topik->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('mahasiswa.topik-skripsi.show', $topik) }}" class="btn btn-primary">Lihat</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($topikList->hasPages())
                <div class="mt-6 list-card">
                    {{ $topikList->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection