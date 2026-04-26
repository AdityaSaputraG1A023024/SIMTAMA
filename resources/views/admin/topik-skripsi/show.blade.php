@extends('layouts.sidebar')

@section('pageTitle', 'Detail Topik Skripsi')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Detail Topik Tawaran</h1>
                <p class="page-subtitle">Tinjau detail topik dan lakukan moderasi bila diperlukan.</p>
            </div>
            <a href="{{ route('admin.topik-skripsi.index') }}" class="btn btn-secondary">Kembali</a>
        </div>

        <div class="detail-shell">
            <section class="detail-card">
                <div class="detail-header">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-semibold text-slate-900">{{ $topikSkripsi->judul }}</h2>
                            <span class="status-badge status-badge-info">{{ $topikSkripsi->kbk->nama }}</span>
                            <span class="status-badge status-badge-muted">Kuota: {{ $topikSkripsi->kuota_text }}</span>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Deskripsi</h3>
                    <div class="section-copy whitespace-pre-line text-base text-slate-700">{{ $topikSkripsi->deskripsi }}</div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Dosen Pengusul</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm text-slate-500">Nama</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->dosen->name }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm text-slate-500">Email</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->dosen->email }}</p>
                        </div>
                        @if ($topikSkripsi->dosen->phone)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 md:col-span-2">
                                <p class="text-sm text-slate-500">No. HP</p>
                                <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->dosen->phone }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Informasi Waktu</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm text-slate-500">Dibuat pada</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm text-slate-500">Terakhir diperbarui</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $topikSkripsi->updated_at->translatedFormat('d F Y, H:i') }} WIB</p>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Moderasi</h3>
                    <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-4">
                        <p class="text-sm text-red-800">Hapus topik hanya jika memang tidak layak tayang atau melanggar aturan.</p>
                        <form action="{{ route('admin.topik-skripsi.destroy', $topikSkripsi) }}" method="POST" class="mt-4"
                            onsubmit="return confirm('Yakin ingin menghapus topik ini secara permanen?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus Topik</button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
