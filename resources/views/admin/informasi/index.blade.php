@extends('layouts.sidebar')

@section('pageTitle', 'Kelola Informasi & Syarat')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Informasi &amp; Syarat</h1>
                <p class="page-subtitle">Kelola konten informasi akademik dan syarat untuk mahasiswa.</p>
            </div>
            <a href="{{ route('admin.informasi.create') }}" class="btn btn-primary">
                Tambah Informasi
            </a>
        </div>

        @if (session('success'))
            <div class="app-alert app-alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="toolbar-card">
            <form method="GET" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_180px_180px_auto] lg:items-end">
                <div class="min-w-0">
                    <label for="search" class="field-label">Cari Informasi</label>
                    <input id="search" type="text" name="search" value="{{ $search ?? '' }}"
                        placeholder="Cari judul, isi, kategori, atau pembuat" class="field-input">
                </div>
                <div>
                    <label for="date_from" class="field-label">Dari Tanggal</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="field-input">
                </div>
                <div>
                    <label for="date_to" class="field-label">Sampai Tanggal</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="field-input">
                </div>
                <div class="mobile-stack-actions lg:justify-end">
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                    <a href="{{ route('admin.informasi.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        @if ($informasi->count() > 0)
            <div class="data-table-wrap">
                <div class="data-table-scroll">
                    <table class="data-table min-w-[860px]">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th>Pembuat</th>
                                <th>Lampiran</th>
                                <th>Tanggal</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($informasi as $item)
                                <tr>
                                    <td>
                                        <div class="min-w-[16rem]">
                                            <p class="font-semibold text-slate-900">{{ $item->judul }}</p>
                                            <p class="mt-1 text-sm text-slate-600">
                                                {{ \Illuminate\Support\Str::limit(trim($item->isi), 100) }}
                                            </p>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-badge-info">{{ ucfirst($item->kategori) }}</span>
                                    </td>
                                    <td>{{ $item->creator->name }}</td>
                                    <td>
                                        @if ($item->file)
                                            <span class="status-badge status-badge-success">Ada File</span>
                                        @else
                                            <span class="text-sm text-slate-500">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td>{{ $item->created_at->translatedFormat('d M Y') }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-3 whitespace-nowrap">
                                            <a href="{{ route('admin.informasi.show', $item) }}" class="action-link-muted">
                                                Lihat
                                            </a>
                                            <a href="{{ route('admin.informasi.edit', $item) }}" class="action-link">
                                                Edit
                                            </a>

                                            <form action="{{ route('admin.informasi.destroy', $item) }}" method="POST"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-link-danger"
                                                    onclick="return confirm('Yakin ingin menghapus informasi ini?')">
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
        @else
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada informasi</h3>
                <p class="empty-state-copy">Mulai dengan membuat informasi dan syarat baru untuk mahasiswa.</p>
                <a href="{{ route('admin.informasi.create') }}" class="btn btn-primary">
                    Tambah Informasi
                </a>
            </div>
        @endif
    </div>
@endsection
