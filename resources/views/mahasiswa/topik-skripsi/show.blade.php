@extends('layouts.sidebar')

@section('pageTitle', 'Detail Topik Skripsi')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Detail Topik Tawaran</h1>
                <p class="page-subtitle">Informasi topik dan kontak dosen pengusul.</p>
            </div>
            <a href="{{ route('mahasiswa.topik-skripsi.index') }}" class="btn btn-secondary">Kembali</a>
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
                    <h3 class="section-title">Deskripsi Topik</h3>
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
                            <a href="mailto:{{ $topikSkripsi->dosen->email }}" class="mt-1 block font-medium text-primary-700 hover:text-primary-800">
                                {{ $topikSkripsi->dosen->email }}
                            </a>
                        </div>
                        @if ($topikSkripsi->dosen->phone)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 md:col-span-2">
                                <p class="text-sm text-slate-500">No. HP / WhatsApp</p>
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $topikSkripsi->dosen->phone) }}" target="_blank"
                                    class="mt-1 block font-medium text-primary-700 hover:text-primary-800">
                                    {{ $topikSkripsi->dosen->phone }}
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="https://mail.google.com/mail/?view=cm&fs=1&to={{ $topikSkripsi->dosen->email }}" target="_blank" rel="noopener noreferrer"
                            class="btn btn-primary">
                            Kirim Email
                        </a>
                        @if ($topikSkripsi->dosen->phone)
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $topikSkripsi->dosen->phone) }}" target="_blank" class="btn btn-secondary">
                                Chat WhatsApp
                            </a>
                        @endif
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Informasi Waktu</h3>
                    <p class="section-copy">Dipublikasikan {{ $topikSkripsi->created_at->locale('id')->diffForHumans() }} ({{ $topikSkripsi->created_at->translatedFormat('d F Y') }}).</p>
                </div>
            </section>
        </div>
    </div>
@endsection
