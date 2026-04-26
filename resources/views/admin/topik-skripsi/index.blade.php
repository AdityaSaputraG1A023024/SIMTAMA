@extends('layouts.sidebar')

@section('pageTitle', 'Kelola Topik Skripsi')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h2 class="page-title">Kelola Topik Skripsi</h2>
                <p class="page-subtitle">Monitor dan moderasi topik yang ditawarkan dosen dari satu halaman.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="app-alert app-alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="toolbar-card">
            <form method="GET" class="toolbar-grid">
                <div class="md:col-span-2">
                    <label for="search" class="field-label">Cari Topik</label>
                    <input id="search" type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari judul topik atau dosen" class="field-input">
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
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn btn-primary h-[42px]">
                        Terapkan
                    </button>

                    <a href="{{ route('admin.topik-skripsi.index') }}" class="btn btn-secondary h-[42px]">
                        Reset
                    </a>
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
                <h3 class="empty-state-title">Belum ada topik yang ditawarkan</h3>
                <p class="empty-state-copy">Daftar ini akan otomatis terisi saat dosen mulai menambahkan topik skripsi.</p>
            </div>
        @else
            <div class="data-table-wrap">
                <div class="data-table-scroll">
                    <table class="data-table">

                        {{-- HEADER TENGAH --}}
                        <thead>
                            <tr>
                                <th class="text-center">Topik</th>
                                <th class="text-center">KBK</th>
                                <th class="text-center">Dosen</th>
                                <th class="text-center">Kuota</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($topikList as $topik)
                                <tr>
                                    {{-- Tetap kiri --}}
                                    <td>
                                        <div class="space-y-1">
                                            <p class="font-semibold text-slate-900">
                                                {{ Str::limit($topik->judul, 70) }}
                                            </p>
                                            <p class="text-sm leading-6 text-slate-600">
                                                {{ Str::limit($topik->deskripsi, 120) }}
                                            </p>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="status-badge status-info">
                                            {{ $topik->kbk->nama }}
                                        </span>
                                    </td>

                                    <td>{{ $topik->dosen->name }}</td>
                                    <td>{{ $topik->kuota_text }}</td>

                                    {{-- AKSI --}}
                                    <td class="min-w-[140px]">
                                        <div class="flex items-center gap-3 whitespace-nowrap">
                                            <a href="{{ route('admin.topik-skripsi.show', $topik) }}" class="action-link-muted">
                                                Lihat
                                            </a>

                                            <form action="{{ route('admin.topik-skripsi.destroy', $topik) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus topik ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-link-danger">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                {{ $topikList->links() }}
            </div>
        @endif
    </div> 
@endsection