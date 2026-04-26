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
                <div class="empty-state-icon">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                </div>
                <h3 class="empty-state-title">Belum ada topik yang tersedia</h3>
                <p class="empty-state-copy">Coba ubah filter pencarian atau cek lagi nanti ketika dosen sudah menambahkan topik
                    baru.</p>
            </div>
        @else
            <div class="topik-grid">
                @foreach($topikList as $topik)
                    <article class="topik-card">
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1 space-y-4">
                                <div class="space-y-2">
                                    <div class="topik-meta">
                                        <span class="status-badge status-info">{{ $topik->kbk->nama }}</span>
                                        <span
                                            class="text-xs font-medium text-slate-500">{{ $topik->created_at->diffForHumans() }}</span>
                                    </div>
                                    <h3 class="text-lg font-semibold leading-tight text-slate-900">{{ $topik->judul }}</h3>
                                    <p class="text-sm leading-6 text-slate-600">{{ Str::limit($topik->deskripsi, 220) }}</p>
                                </div>

                                <dl class="grid gap-3 text-sm text-slate-600 sm:grid-cols-2 xl:grid-cols-3">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3">
                                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dosen</dt>
                                        <dd class="mt-1 font-medium text-slate-800">{{ $topik->dosen->name }}</dd>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3">
                                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kuota</dt>
                                        <dd class="mt-1 font-medium text-slate-800">{{ $topik->kuota_text }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="mobile-stack-actions lg:w-auto lg:flex-col lg:items-end">
                                <a href="{{ route('mahasiswa.topik-skripsi.show', $topik) }}" class="btn btn-primary">Lihat</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>
                {{ $topikList->links() }}
            </div>
        @endif
    </div>
@endsection