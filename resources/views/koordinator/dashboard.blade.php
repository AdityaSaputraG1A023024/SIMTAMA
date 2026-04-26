@extends('layouts.sidebar')

@section('pageTitle', 'Dashboard Koordinator')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@section('content')
    @php
        $toneClasses = [
            'pending'      => 'status-pending',
            'under_review' => 'status-under-review',
            'danger'       => 'status-danger',
            'approved'     => 'status-approved',
            'info'         => 'status-info',
            'draft'        => 'status-draft',
        ];

        $statusLabels = [
            'submitted'    => ['label' => 'Pending',      'class' => 'status-pending'],
            'under_review' => ['label' => 'Under Review', 'class' => 'status-under-review'],
            'approved'     => ['label' => 'Approved',     'class' => 'status-approved'],
            'rejected'     => ['label' => 'Rejected',     'class' => 'status-danger'],
            'draft'        => ['label' => 'Draft',        'class' => 'status-draft'],
        ];
    @endphp

    <div class="page-stack">

        {{-- ═══ HEADER PROFIL ═══ --}}
        <section class="app-panel overflow-hidden">

            {{-- Banner biru --}}
            <div class="relative flex items-center gap-4 overflow-hidden px-6 py-5" style="background: #0C447C;">
                <div class="absolute -right-5 -top-5 h-28 w-28 rounded-full" style="background:rgba(255,255,255,0.05)"></div>
                <div class="absolute bottom-0 right-14 h-16 w-16 rounded-full" style="background:rgba(255,255,255,0.04)"></div>

                {{-- Avatar --}}
                <x-user-avatar
                    :user="$user"
                    size="h-[52px] w-[52px]"
                    text="text-base"
                    class="relative z-10 shrink-0 border border-white/25 bg-white/10"
                />

                {{-- Nama & KBK --}}
                <div class="relative z-10 min-w-0 flex-1">
                    <p class="text-xs font-medium uppercase tracking-widest" style="color:#85B7EB;">Dashboard Koordinator</p>
                    <p class="mt-1 truncate text-base font-semibold text-white">{{ $user->name }}</p>
                    <p class="mt-0.5 text-sm" style="color:rgba(255,255,255,0.65);">
                        {{ $user->kbk?->nama ?? 'KBK belum ditetapkan' }}
                    </p>
                </div>

                {{-- Badge status --}}
                <span class="relative z-10 shrink-0 rounded-full border px-3 py-1 text-xs font-medium"
                      style="{{ $user->is_active
                          ? 'background:rgba(255,255,255,0.12);border-color:rgba(255,255,255,0.2);color:#B5D4F4;'
                          : 'background:rgba(239,68,68,0.2);border-color:rgba(239,68,68,0.3);color:#fca5a5;' }}">
                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            {{-- Strip info bawah --}}
            <div class="grid grid-cols-2 divide-x divide-gray-100 border-t border-gray-100 bg-white">
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">KBK</p>
                    <p class="mt-0.5 text-sm font-medium text-gray-800">
                        {{ $user->kbk?->nama ?? 'Belum ditetapkan' }}
                    </p>
                </div>
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Status akun</p>
                    <p class="mt-0.5 text-sm font-medium {{ $user->is_active ? 'text-sky-700' : 'text-red-600' }}">
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </p>
                </div>
            </div>

        </section>
        {{-- ═══ END HEADER ═══ --}}

        {{-- Stat cards --}}
        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($dashboardCards as $card)
                <article class="app-panel p-5 md:p-6">
                    <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                    <div class="mt-3">
                        <span class="{{ $toneClasses[$card['tone']] ?? 'status-draft' }}">{{ $card['value'] }}</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">{{ $card['helper'] }}</p>
                </article>
            @endforeach
        </section>

        {{-- Quick Links + Distribusi Beban --}}
        <section class="grid gap-6 xl:grid-cols-[1.55fr,1fr]">
            <article class="app-panel p-6 md:p-7">
                <h2 class="text-lg font-semibold text-slate-900">Quick Links</h2>
                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($quickActions as $action)
                        <a href="{{ $action['route'] }}"
                           class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 transition hover:border-sky-300 hover:bg-sky-50">
                            <p class="text-sm font-semibold text-slate-900">{{ $action['label'] }}</p>
                            <p class="mt-1.5 text-xs text-slate-500">{{ $action['helper'] }}</p>
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="app-panel p-6">
                <h2 class="text-lg font-semibold text-slate-900">Distribusi Beban Dosen</h2>

                @if ($dosenWorkload->isEmpty())
                    <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-sm text-slate-500">
                        Belum ada data dosen yang bisa ditampilkan.
                    </div>
                @else
                    <div class="mt-5 space-y-2.5">
                        @foreach ($dosenWorkload as $dosen)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $dosen->name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $dosen->kbk?->kode ?? '-' }} &bull;
                                        {{ $dosen->reviewer_aktif }} aktif, {{ $dosen->reviewer_selesai }} selesai
                                    </p>
                                </div>
                                <span class="status-info shrink-0">{{ $dosen->total_beban }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($personalDosenSummary['cards'] as $card)
                <article class="app-panel p-5 md:p-6">
                    <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                    <div class="mt-3">
                        <span class="{{ $toneClasses[$card['tone']] ?? 'status-draft' }}">{{ $card['value'] }}</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">{{ $card['helper'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.55fr,1fr]">
            <article class="app-panel p-6 md:p-7">
                <h2 class="text-lg font-semibold text-slate-900">Peran Anda Sebagai Dosen</h2>
                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($personalDosenActions as $action)
                        <a href="{{ $action['route'] }}"
                           class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 transition hover:border-emerald-300 hover:bg-emerald-50">
                            <p class="text-sm font-semibold text-slate-900">{{ $action['label'] }}</p>
                            <p class="mt-1.5 text-xs text-slate-500">{{ $action['helper'] }}</p>
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="app-panel p-6">
                <h2 class="text-lg font-semibold text-slate-900">Ringkasan Personal Dosen</h2>
                <div class="mt-5 space-y-3">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm text-slate-500">Review aktif milik Anda</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $personalDosenSummary['activeReviews']->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm text-slate-500">Agenda pribadi terdekat</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $personalDosenSummary['upcomingJadwal']->count() }}</p>
                    </div>
                </div>
            </article>
        </section>

        {{-- Antrean Review --}}
        <section class="app-panel p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-slate-900">Antrean Review Terkini</h2>
                <a href="{{ route('koordinator.usulan.pending') }}" class="action-link">Buka antrean</a>
            </div>

            @if ($latestQueue->isEmpty())
                <div class="empty-state mt-5">
                    <div class="empty-state-icon">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="empty-state-title">Tidak ada antrean aktif</h3>
                    <p class="empty-state-copy">Saat ini tidak ada usulan yang berstatus pending atau under review.</p>
                </div>
            @else
                <div class="mt-5 space-y-3">
                    @foreach ($latestQueue as $usulan)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $usulan->judul }}</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        {{ $usulan->mahasiswa->user->name ?? 'Mahasiswa tidak ditemukan' }}
                                    </p>
                                </div>
                                @php $status = $statusLabels[$usulan->status] ?? $statusLabels['draft']; @endphp
                                <span class="{{ $status['class'] }}">{{ $status['label'] }}</span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-500">
                                <span>KBK {{ $usulan->kbk->kode ?? '-' }}</span>
                                <span>Dikirim {{ optional($usulan->submitted_at)->diffForHumans() ?? '-' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.45fr,1fr]">
            <article class="app-panel p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900">Review Aktif Anda</h2>
                    <a href="{{ route('dosen.review.index') }}" class="action-link">Buka modul review</a>
                </div>

                @if ($personalDosenSummary['activeReviews']->isEmpty())
                    <div class="empty-state mt-5">
                        <div class="empty-state-icon">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h3 class="empty-state-title">Tidak ada review aktif pribadi</h3>
                        <p class="empty-state-copy">Assignment reviewer yang ditujukan ke Anda akan muncul di sini tanpa mengganggu antrean koordinasi.</p>
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($personalDosenSummary['activeReviews'] as $review)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $review->usulanSkripsi->judul }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ $review->usulanSkripsi->mahasiswa->user->name ?? 'Mahasiswa tidak ditemukan' }}</p>
                                    </div>
                                    <span class="status-under-review">Assigned</span>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-500">
                                    <span>KBK {{ $review->usulanSkripsi->kbk->kode ?? '-' }}</span>
                                    <span>Ditugaskan {{ optional($review->assigned_at)->diffForHumans() ?? '-' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>

            <article class="app-panel p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900">Agenda Personal Dosen</h2>
                    <a href="{{ route('dosen.jadwal.index') }}" class="action-link">Lihat jadwal</a>
                </div>

                @if ($personalDosenSummary['upcomingJadwal']->isEmpty())
                    <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-sm text-slate-500">
                        Belum ada agenda pribadi yang melibatkan Anda sebagai pembimbing atau penguji.
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($personalDosenSummary['upcomingJadwal'] as $jadwal)
                            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $jadwal->jenisLabel() }}</p>
                                        <p class="mt-1 text-sm text-slate-600">{{ $jadwal->mahasiswa->user->name ?? 'Mahasiswa tidak ditemukan' }}</p>
                                    </div>
                                    <span class="status-info">{{ $jadwal->jam_mulai?->format('H:i') ?? '-' }}</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-500">{{ $jadwal->tanggal?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        </section>

    </div>
@endsection
