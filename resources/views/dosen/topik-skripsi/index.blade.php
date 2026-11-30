@extends('layouts.sidebar')

@section('pageTitle', 'Topik Skripsi Saya')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Topik Skripsi</h1>
                <p class="page-subtitle">Kelola topik yang ditawarkan kepada mahasiswa</p>
            </div>
            <a href="{{ route('dosen.topik-skripsi.create') }}" class="btn btn-primary">
                Tambah Topik
            </a>
        </div>

        @if(session('success'))
            <div class="app-alert app-alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($topikList->isEmpty())
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada topik skripsi</h3>
                <p class="empty-state-copy">Tambahkan topik agar mahasiswa dapat memilih topik skripsi</p>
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
                                    <span>Kuota: {{ $topik->kuota_text }}</span>
                                    <span>{{ $topik->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('dosen.topik-skripsi.show', $topik) }}" class="btn btn-primary">Lihat</a>
                                <a href="{{ route('dosen.topik-skripsi.edit', $topik) }}" class="btn btn-secondary">Edit</a>
                                <form action="{{ route('dosen.topik-skripsi.destroy', $topik) }}"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus topik ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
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