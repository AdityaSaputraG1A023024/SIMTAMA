@extends('layouts.sidebar')

@section('pageTitle', 'Dashboard Admin')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $toneClasses = [
            'info' => 'status-info',
            'approved' => 'status-approved',
            'pending' => 'status-pending',
            'draft' => 'status-draft',
            'public' => 'status-public',
        ];
    @endphp

    <div class="page-stack">
        <section class="app-panel overflow-hidden">
            <div class="relative flex items-center gap-4 overflow-hidden px-6 py-5" style="background: #0B4F8A;">
                <div class="absolute -right-5 -top-5 h-28 w-28 rounded-full" style="background:rgba(255,255,255,0.05)"></div>
                <div class="absolute bottom-0 right-14 h-16 w-16 rounded-full" style="background:rgba(255,255,255,0.04)"></div>

                <x-user-avatar
                    :user="$user"
                    size="h-[52px] w-[52px]"
                    text="text-base"
                    class="relative z-10 shrink-0 border border-white/25 bg-white/10"
                />

                <div class="relative z-10 min-w-0 flex-1">
                    <p class="text-xs font-medium uppercase tracking-widest" style="color:#9BC4EB;">Dashboard Admin</p>
                    <p class="mt-1 truncate text-base font-semibold text-white">{{ $user->name }}</p>
                    <p class="mt-0.5 truncate text-sm" style="color:rgba(255,255,255,0.65);">
                        {{ $user->email }}
                    </p>
                </div>

                <span class="relative z-10 shrink-0 rounded-full border px-3 py-1 text-xs font-medium"
                    style="{{ $user->is_active
                        ? 'background:rgba(255,255,255,0.12);border-color:rgba(255,255,255,0.2);color:#C9E2F8;'
                        : 'background:rgba(239,68,68,0.2);border-color:rgba(239,68,68,0.3);color:#fca5a5;' }}">
                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="grid grid-cols-2 divide-x divide-gray-100 border-t border-gray-100 bg-white">
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Email</p>
                    <p class="mt-0.5 truncate text-sm font-medium text-gray-800">
                        {{ $user->email }}
                    </p>
                </div>
                <div class="px-6 py-3.5">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Akses</p>
                    <p class="mt-0.5 text-sm font-medium text-sky-700">
                        Admin Sistem
                    </p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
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

        <section class="grid gap-6 xl:grid-cols-[1.5fr,1fr]">
            <article class="app-panel p-6 md:p-7">
                <h2 class="text-xl font-semibold text-slate-900">Quick Actions</h2>

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($quickActions as $action)
                        <a href="{{ $action['route'] }}"
                            class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-5 transition hover:border-primary-300 hover:bg-primary-50">
                            <p class="text-base font-semibold text-slate-900">{{ $action['label'] }}</p>
                            <p class="mt-2 text-sm text-slate-600">{{ $action['helper'] }}</p>
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="app-panel p-6">
                <h2 class="text-lg font-semibold text-slate-900">Status Operasional</h2>

                <div class="mt-5 space-y-3">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm text-slate-500">Validasi berkas</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $dashboardCards[2]['value'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm text-slate-500">Jadwal final</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $dashboardCards[5]['value'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-sm text-slate-500">Pengumuman publik</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $dashboardCards[6]['value'] }}</p>
                    </div>
                </div>
            </article>
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.5fr,1fr]">
            <article class="app-panel p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Berkas Pending Terbaru</h2>
                    </div>
                    <a href="{{ route('admin.pendaftaran.sempro.index') }}" class="action-link">Buka validasi</a>
                </div>

                @if ($recentPendingBerkas->isEmpty())
                    <div class="empty-state mt-5">
                        <div class="empty-state-icon">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="empty-state-title">Tidak ada berkas pending</h3>
                        <p class="empty-state-copy">Antrean validasi saat ini kosong.</p>
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($recentPendingBerkas as $berkas)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-base font-semibold text-slate-900">
                                            {{ $berkas->mahasiswa->user->name ?? 'Mahasiswa tidak ditemukan' }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ ucfirst(str_replace('_', ' ', $berkas->jenis_berkas)) }}
                                        </p>
                                    </div>
                                    <span class="status-pending">Pending</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-500">
                                    Diunggah {{ optional($berkas->uploaded_at)->diffForHumans() ?? '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>

            <article class="app-panel p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Jadwal Final Terbaru</h2>
                    </div>
                    <a href="{{ route('admin.penjadwalan.index') }}" class="action-link">Lihat jadwal</a>
                </div>

                @if ($recentSchedules->isEmpty())
                    <div
                        class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-sm text-slate-500">
                        Belum ada jadwal final yang diterbitkan.
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($recentSchedules as $jadwal)
                            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $jadwal->mahasiswa->user->name ?? 'Mahasiswa tidak ditemukan' }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-600">{{ $jadwal->jenisLabel() }}</p>
                                    </div>
                                    <span class="status-approved">{{ $jadwal->jam_mulai?->format('H:i') ?? '-' }}</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-500">
                                    {{ $jadwal->tanggal?->locale('id')?->translatedFormat('d F Y') ?? '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        </section>
    </div>
@endsection
