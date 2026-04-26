@extends('layouts.sidebar')

@section('pageTitle', 'Detail Pengumuman')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Detail Pengumuman</h1>
                <p class="page-subtitle">Tinjau isi, lampiran, dan target penerima pengumuman.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.pengumuman.index') }}" class="btn btn-secondary">Kembali</a>
                <a href="{{ route('admin.pengumuman.edit', $pengumuman) }}" class="btn btn-primary">Edit</a>
                <form method="POST" action="{{ route('admin.pengumuman.destroy', $pengumuman) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger"
                        onclick="return confirm('Yakin ingin menghapus pengumuman ini?')">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

        <div class="detail-shell">
            <section class="detail-card">
                <div class="detail-header">
                    <div>
                        <h2 class="text-2xl font-semibold text-slate-900">{{ $pengumuman->judul }}</h2>
                        <div class="detail-meta mt-3">
                            <span>{{ $pengumuman->creator->name }}</span>
                            <span>{{ $pengumuman->created_at->translatedFormat('d M Y H:i') }}</span>
                            @if ($pengumuman->is_public)
                                <span class="status-badge status-badge-success">Publik</span>
                            @else
                                <span class="status-badge status-badge-muted">Internal</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <h3 class="section-title">Isi Pengumuman</h3>
                    <div class="section-copy whitespace-pre-line text-base text-slate-700">{{ trim($pengumuman->isi) }}</div>
                </div>

                @if ($pengumuman->hasFile())
                    <div class="detail-section">
                        <h3 class="section-title">Lampiran</h3>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $pengumuman->file_name }}</p>
                                    <p class="text-sm text-slate-500">{{ number_format($pengumuman->file_size / 1024, 2) }} KB</p>
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('admin.pengumuman.preview-file', $pengumuman) }}" target="_blank" class="btn btn-ghost">Lihat</a>
                                    <a href="{{ route('admin.pengumuman.download-file', $pengumuman) }}" class="btn btn-secondary">Download</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="detail-section">
                    <h3 class="section-title">Penerima</h3>
                    <div class="space-y-4">
                        @if (count($roleRecipients) > 0)
                            <div>
                                <p class="mb-2 text-sm font-medium text-slate-700">Berdasarkan role</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($roleRecipients as $role)
                                        <span class="status-badge status-badge-info">{{ ucfirst($role) }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (count($userRecipients) > 0)
                            <div>
                                <p class="mb-2 text-sm font-medium text-slate-700">User tertentu</p>
                                <div class="grid gap-2 md:grid-cols-2">
                                    @foreach ($userRecipients as $user)
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                            <p class="font-medium text-slate-900">{{ $user->name }}</p>
                                            <p class="text-sm text-slate-500">{{ ucfirst($user->role) }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (count($roleRecipients) === 0 && count($userRecipients) === 0)
                            <p class="text-sm text-slate-500">Tidak ada penerima khusus yang dipilih.</p>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
