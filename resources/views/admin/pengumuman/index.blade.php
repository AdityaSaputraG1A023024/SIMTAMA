@extends('layouts.sidebar')

@section('pageTitle', 'Kelola Pengumuman')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Kelola Pengumuman</h1>
                <p class="page-subtitle">Kelola pengumuman internal dan publik dari satu halaman.</p>
            </div>
            <a href="{{ route('admin.pengumuman.create') }}" class="btn btn-primary">
                Buat Pengumuman
            </a>
        </div>

        @if (session('success'))
            <div class="app-alert app-alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="app-alert app-alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <div class="toolbar-card">
            <form method="GET" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_180px_180px_auto] lg:items-end">
                <div class="min-w-0">
                    <label for="search" class="field-label">Cari Pengumuman</label>
                    <input id="search" type="text" name="search" value="{{ $search ?? '' }}"
                        placeholder="Cari judul, isi, atau pembuat pengumuman" class="field-input">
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
                    <a href="{{ route('admin.pengumuman.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        @if ($pengumumanList->count() > 0)
            <div class="data-table-wrap">
                <div class="data-table-scroll">
                    <table class="data-table min-w-[920px]">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Pembuat</th>
                                <th>Status</th>
                                <th>Penerima</th>
                                <th>Lampiran</th>
                                <th>Tanggal</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pengumumanList as $pengumuman)
                                @php
                                    $roleRecipients = $pengumuman->getRoleRecipients();
                                    $userCount = $pengumuman->getUserRecipients() ? count($pengumuman->getUserRecipients()) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="min-w-[16rem]">
                                            <p class="font-semibold text-slate-900">{{ $pengumuman->judul }}</p>
                                            <p class="mt-1 text-sm text-slate-600">
                                                {{ \Illuminate\Support\Str::limit(trim($pengumuman->isi), 90) }}
                                            </p>
                                        </div>
                                    </td>
                                    <td>{{ $pengumuman->creator->name }}</td>
                                    <td>
                                        @if ($pengumuman->is_public)
                                            <span class="status-badge status-badge-success">Publik</span>
                                        @else
                                            <span class="status-badge status-badge-muted">Internal</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-2">
                                            @if (count($roleRecipients) > 0)
                                                @foreach ($roleRecipients as $role)
                                                    <span class="status-badge status-badge-info">{{ ucfirst($role) }}</span>
                                                @endforeach
                                            @elseif ($userCount > 0)
                                                <span class="status-badge status-badge-warning">{{ $userCount }} User</span>
                                            @else
                                                <span class="text-sm text-slate-500">-</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if ($pengumuman->hasFile())
                                            <span class="status-badge status-badge-info">PDF</span>
                                        @else
                                            <span class="text-sm text-slate-500">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-sm text-slate-700">
                                            <p>{{ $pengumuman->created_at->translatedFormat('d M Y') }}</p>
                                            <p class="text-slate-500">{{ $pengumuman->created_at->format('H:i') }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-end gap-3 whitespace-nowrap">
                                            <a href="{{ route('admin.pengumuman.show', $pengumuman) }}" class="action-link-muted">
                                                Lihat
                                            </a>

                                            <a href="{{ route('admin.pengumuman.edit', $pengumuman) }}" class="action-link">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('admin.pengumuman.destroy', $pengumuman) }}"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-link-danger"
                                                    onclick="return confirm('Yakin ingin menghapus pengumuman ini?')">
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

            @if ($pengumumanList->hasPages())
                <div class="list-card">
                    {{ $pengumumanList->links() }}
                </div>
            @endif
        @else
            <div class="empty-state">
                <h3 class="empty-state-title">Belum ada pengumuman</h3>
                <p class="empty-state-copy">Mulai dengan membuat pengumuman baru untuk pengguna sistem.</p>
                <a href="{{ route('admin.pengumuman.create') }}" class="btn btn-primary">
                    Buat Pengumuman
                </a>
            </div>
        @endif
    </div>
@endsection