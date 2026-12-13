@extends('layouts.sidebar')

@section('pageTitle', 'Dashboard')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    @php
        $stepClasses = [
            'done' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'current' => 'border-primary-200 bg-primary-50 text-primary-700',
            'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
            'blocked' => 'border-slate-200 bg-slate-100 text-slate-500',
            'upcoming' => 'border-slate-200 bg-white text-slate-600',
        ];

        $statusClasses = [
            'approved' => 'status-approved',
            'under_review' => 'status-under-review',
            'danger' => 'status-danger',
            'draft' => 'status-draft',
            'info' => 'status-info',
        ];
    @endphp

    <div class="page-stack">
        <section class="app-panel overflow-hidden">
            <div class="relative flex items-center gap-4 overflow-hidden px-6 py-5" style="background: #1E4FA3;">
                <div class="absolute -right-5 -top-5 h-28 w-28 rounded-full" style="background:rgba(255,255,255,0.05)"></div>
                <div class="absolute bottom-0 right-14 h-16 w-16 rounded-full" style="background:rgba(255,255,255,0.04)"></div>

                <x-user-avatar
                    :user="auth()->user()"
                    size="h-[52px] w-[52px]"
                    text="text-base"
                    class="relative z-10 shrink-0 border border-white/25 bg-white/10"
                />

                <div class="relative z-10 min-w-0 flex-1">
                    <p class="text-xs font-medium uppercase tracking-widest" style="color:#B6CCF6;">Dashboard Mahasiswa</p>
                    <p class="mt-1 truncate text-base font-semibold text-white">{{ auth()->user()->name }}</p>
                    <p class="mt-0.5 truncate text-sm" style="color:rgba(255,255,255,0.65);">
                        {{ $mahasiswa->npm }} • {{ $mahasiswa->hasSelectedJalur() ? ($mahasiswa->isJalurPublikasi() ? 'Jalur Publikasi' : 'Jalur Reguler') : 'Jalur belum dipilih' }}
                    </p>
                </div>

                <span class="relative z-10 shrink-0 rounded-full border px-3 py-1 text-xs font-medium"
                    style="background:rgba(255,255,255,0.12);border-color:rgba(255,255,255,0.2);color:#DCE7FF;">
                    {{ $mahasiswa->user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="grid grid-cols-3 divide-x divide-gray-100 border-t border-gray-100 bg-white">
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Jalur</p>
                    <p class="mt-0.5 text-sm font-medium text-gray-800">
                        @if ($mahasiswa->hasSelectedJalur())
                            {{ $mahasiswa->isJalurPublikasi() ? 'Publikasi' : 'Reguler' }}
                        @else
                            Belum dipilih
                        @endif
                    </p>
                </div>
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Eligibility</p>
                    <p class="mt-0.5 text-sm font-medium {{ $mahasiswa->isEligibleForTa() ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $mahasiswa->isEligibleForTa() ? 'Memenuhi syarat' : 'Belum dicek / belum memenuhi syarat' }}
                    </p>
                </div>
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Status Akun</p>
                    <p class="mt-0.5 text-sm font-medium text-primary-700">
                        {{ $mahasiswa->user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-3">
            @foreach ($dashboardCards as $card)
                <article class="app-panel p-5 md:p-6">
                    <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                    <div class="mt-3 flex items-center gap-3">
                        <span class="{{ $statusClasses[$card['tone']] ?? 'status-draft' }}">{{ $card['value'] }}</span>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $card['helper'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.7fr,1fr]">
            <article class="app-panel p-6 md:p-7">
                <div class="page-header gap-3">
                    <div>
                        <h2 class="page-title text-xl md:text-2xl">Progress Tugas Akhir</h2>
                    </div>
                    <a href="{{ $nextAction['route'] }}" class="btn-primary"> {{ $nextAction['label'] }} </a>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2">
                    @foreach ($progressSteps as $index => $step)
                        <div class="rounded-2xl border p-4 md:p-5 {{ $stepClasses[$step['state']] ?? $stepClasses['upcoming'] }}">
                            <div class="flex items-start gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full border border-current/20 bg-white/70 text-sm font-bold">
                                    {{ $index + 1 }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-semibold">{{ $step['title'] }}</h3>
                                        <span class="status-badge {{ $step['state'] === 'done' ? 'status-approved' : ($step['state'] === 'current' ? 'status-under-review' : ($step['state'] === 'warning' ? 'status-pending' : 'status-draft')) }}">
                                            {{ $step['state'] === 'done' ? 'Selesai' : ($step['state'] === 'current' ? 'Aktif' : ($step['state'] === 'warning' ? 'Revisi' : 'Menunggu')) }}
                                        </span>
                                    </div>
                                    <p class="mt-2 text-sm leading-6 text-current/90">{{ $step['description'] }}</p>
                                    @if($step['syarat'] ?? [])
                                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-6">
                                            @foreach($step['syarat'] as $alasan)<li>{{ $alasan }}</li>@endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 border-t border-slate-200 pt-6">
                    <p class="text-sm text-slate-500">Berjalan paralel, dapat diikuti sebelum atau sesudah Sempro.</p>
                    <div class="mt-3 rounded-2xl border p-4 md:p-5 {{ $stepClasses[$kompre['state']] }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-base font-semibold">{{ $kompre['title'] }}</h3>
                            <a href="{{ route('mahasiswa.kompre.index') }}" class="action-link">Buka</a>
                        </div>
                        <p class="mt-2 text-sm leading-6">{{ $kompre['description'] }}</p>
                        @if($kompre['syarat'] ?? [])
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-6">
                                @foreach($kompre['syarat'] as $alasan)<li>{{ $alasan }}</li>@endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </article>

            <div class="space-y-6">
                <article class="app-panel p-6">
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Aksi Berikutnya</p>
                    <h2 class="mt-2 text-xl font-semibold text-slate-900">{{ $nextAction['label'] }}</h2>
                    <p class="mt-3 text-sm text-slate-600">{{ $nextAction['helper'] }}</p>
                    <div class="mt-5">
                        <a href="{{ $nextAction['route'] }}" class="btn-primary w-full">Buka Sekarang</a>
                    </div>
                </article>

                <article class="app-panel p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Jadwal Terdekat</h2>
                        </div>
                        <a href="{{ route('mahasiswa.jadwal.index') }}" class="action-link">Lihat semua</a>
                    </div>

                    @if ($upcomingJadwal->isEmpty())
                        <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-sm text-slate-500">
                            Belum ada jadwal yang diterbitkan untuk akun Anda.
                        </div>
                    @else
                        <div class="mt-5 space-y-3">
                            @foreach ($upcomingJadwal->take(3) as $jadwal)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">{{ $jadwal->jenisLabel() }}</p>
                                            <p class="mt-1 text-sm text-slate-600">{{ $jadwal->tanggal->locale('id')->translatedFormat('l, d F Y') }}</p>
                                        </div>
                                        <span class="status-info">{{ $jadwal->jam_mulai?->format('H:i') ?? '-' }}</span>
                                    </div>
                                    <p class="mt-2 text-sm text-slate-500">Ruang {{ $jadwal->ruang ?: 'menunggu penetapan ruang' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.5fr,1fr]">
            <article class="app-panel p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Ringkasan Usulan Skripsi</h2>
                    </div>
                    <a href="{{ route('mahasiswa.usulan.index') }}" class="action-link">Kelola usulan</a>
                </div>

                @if ($usulanAktif)
                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-semibold text-slate-900">{{ $usulanAktif->judul }}</h3>
                            <span class="{{ $statusClasses[match ($usulanAktif->status) {'approved' => 'approved', 'submitted', 'under_review' => 'under_review', 'rejected' => 'danger', default => 'draft',}] }}">
                                {{ $dashboardCards[0]['value'] }}
                            </span>
                        </div>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="field-label">KBK</p>
                                <p class="text-sm font-medium text-slate-800">{{ $usulanAktif->kbk?->nama ?? 'Belum ditentukan' }}</p>
                            </div>
                            <div>
                                <p class="field-label">Jalur</p>
                                <p class="text-sm font-medium text-slate-800">{{ ucfirst($usulanAktif->jalur) }}</p>
                            </div>
                            <div>
                                <p class="field-label">Percobaan</p>
                                <p class="text-sm font-medium text-slate-800">Percobaan ke-{{ $usulanAktif->attempt_ke }}</p>
                            </div>
                            <div>
                                <p class="field-label">Pembimbing Utama</p>
                                <p class="text-sm font-medium text-slate-800">{{ $usulanAktif->pembimbingUtama->name ?? 'Menunggu penetapan' }}</p>
                            </div>
                            <div>
                                <p class="field-label">Pembimbing Pendamping</p>
                                <p class="text-sm font-medium text-slate-800">{{ $usulanAktif->pembimbingPendamping->name ?? 'Menunggu penetapan' }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="empty-state mt-5">
                        <div class="empty-state-icon">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h3 class="empty-state-title">Belum ada usulan aktif</h3>
                        <p class="empty-state-copy">Mulai dari menyusun usulan agar proses skripsi Anda bisa berjalan.</p>
                    </div>
                @endif
            </article>

            <article class="app-panel p-6">
                <h2 class="text-lg font-semibold text-slate-900">Akses Cepat</h2>
                <div class="mt-5 space-y-3">
                    <a href="{{ route('mahasiswa.usulan.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3 transition hover:border-primary-300 hover:bg-primary-50">
                        <span class="font-medium text-slate-800">Usulan Skripsi</span>
                        <span class="text-sm text-slate-500">Pantau status</span>
                    </a>
                    <a href="{{ route('mahasiswa.eligibility.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3 transition hover:border-primary-300 hover:bg-primary-50">
                        <span class="font-medium text-slate-800">Cek Kelayakan</span>
                        <span class="text-sm text-slate-500">{{ $mahasiswa->isEligibleForTa() ? 'Sudah dicek' : 'Wajib diisi' }}</span>
                    </a>
                    <a href="{{ route('mahasiswa.bimbingan.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3 transition hover:border-primary-300 hover:bg-primary-50">
                        <span class="font-medium text-slate-800">Bimbingan</span>
                        <span class="text-sm text-slate-500">Catat progres</span>
                    </a>
                    <a href="{{ $mahasiswa->isJalurPublikasi() ? route('mahasiswa.pendaftaran.evaluasi-publikasi.status') : route('mahasiswa.pendaftaran.sidang.status') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3 transition hover:border-primary-300 hover:bg-primary-50">
                        <span class="font-medium text-slate-800">{{ $mahasiswa->isJalurPublikasi() ? 'Sidang Publikasi' : 'Sidang' }}</span>
                        <span class="text-sm text-slate-500">Tahap akhir</span>
                    </a>
                    <a href="{{ route('mahasiswa.jadwal.index') }}" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 py-3 transition hover:border-primary-300 hover:bg-primary-50">
                        <span class="font-medium text-slate-800">Jadwal</span>
                        <span class="text-sm text-slate-500">Lihat agenda</span>
                    </a>
                </div>
            </article>
        </section>
    </div>
@endsection
