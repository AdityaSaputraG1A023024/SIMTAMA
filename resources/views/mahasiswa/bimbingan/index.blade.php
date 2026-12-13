@extends('layouts.sidebar')

@section('pageTitle', 'Daftar Bimbingan')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@php
    $statusOptions = ['all' => 'Semua', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
@endphp

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h2 class="page-title">Bimbingan Saya</h2>
                <p class="page-subtitle">Pantau riwayat bimbingan dan status verifikasi dosen.</p>
            </div>
            <a href="{{ route('mahasiswa.bimbingan.create') }}" class="btn btn-primary">Tambah Bimbingan</a>
        </div>

        @if($progres)
            <section class="app-panel p-5 md:p-6">
                <p class="text-sm text-slate-600">Bimbingan disetujui untuk mendaftar <strong>{{ $progres['tahap'] }}</strong>. Minimal {{ config('skripsi.bimbingan_minimal') }} dari setiap pembimbing, dihitung setelah tahap sebelumnya dilaksanakan.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach(['PU' => 'Pembimbing Utama', 'PP' => 'Pembimbing Pendamping'] as $kode => $label)
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium text-slate-700">{{ $label }}</span>
                                <span class="font-semibold text-slate-900">{{ $progres['jumlah'][$kode] }}/{{ config('skripsi.bimbingan_minimal') }}</span>
                            </div>
                            <progress class="mt-2 h-2 w-full" value="{{ $progres['jumlah'][$kode] }}" max="{{ config('skripsi.bimbingan_minimal') }}" aria-label="{{ $label }}"></progress>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="toolbar-card">
            <form method="GET" class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
                <div class="md:col-span-2">
                    <label for="search" class="field-label">Pencarian</label>
                    <input id="search" type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari topik atau hasil bimbingan" class="field-input">
                </div>
                <div>
                    <label for="date_from" class="field-label">Dari Tanggal</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="field-input">
                </div>
                <div>
                    <label for="date_to" class="field-label">Sampai Tanggal</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="field-input">
                </div>
                <div>
                    <label for="status" class="field-label">Status</label>
                    <select id="status" name="status" class="field-input">
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="per_page" class="field-label">Rows</label>
                    <select id="per_page" name="per_page" class="field-input">
                        @foreach([10,25,50] as $opt)
                            <option value="{{ $opt }}" @selected($filters['per_page'] == $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mobile-stack-actions md:justify-end">
                    <button class="btn btn-primary">Terapkan</button>
                    <a href="{{ route('mahasiswa.bimbingan.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        @if($bimbinganList->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 4v-4z"></path>
                    </svg>
                </div>
                <h3 class="empty-state-title">Belum ada data bimbingan</h3>
                <p class="empty-state-copy">Mulai tambahkan catatan bimbingan agar progres diskusi dengan dosen terdokumentasi dengan baik.</p>
            </div>
        @else
            <div class="data-table-wrap">
                <div class="data-table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>Nama Dosen</th>
                                <th>Peran Dosen</th>
                                <th>Judul Bimbingan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bimbinganList as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ optional($item->tanggal_bimbingan)->translatedFormat('d M Y') }}</td>
                                    <td>{{ $item->dosen?->name ?? '-' }}</td>
                                    <td>{{ $item->jenis_pembimbing === 'PU' ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}</td>
                                    <td>{{ $item->topik }}</td>
                                    <td>
                                        <span class="status-badge
                                            @if($item->status === 'approved') status-approved
                                            @elseif($item->status === 'rejected') status-rejected
                                            @else status-pending @endif">
                                            {{ ucfirst($item->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="{{ route('mahasiswa.bimbingan.show', $item) }}" class="action-link">Detail</a>
                                            @if($item->status === 'pending')
                                                <a href="{{ route('mahasiswa.bimbingan.edit', $item) }}" class="action-link action-link-muted">Edit</a>
                                                <form action="{{ route('mahasiswa.bimbingan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus bimbingan ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="action-link action-link-danger">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                {{ $bimbinganList->links() }}
            </div>
        @endif
    </div>
@endsection
