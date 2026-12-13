@php
    $enrollmentRoute = ! $mahasiswa->isEligibleForTa()
        ? route('mahasiswa.eligibility.index')
        : route('mahasiswa.jalur.pilih');
@endphp

<!-- Dashboard -->
<x-sidebar-link :href="route('mahasiswa.dashboard')" :active="request()->routeIs('mahasiswa.dashboard')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
        </svg>
    </x-slot>
    Dashboard
</x-sidebar-link>

<div class="border-t my-4"></div>

<x-sidebar-link :href="$enrollmentRoute" :active="request()->routeIs('mahasiswa.enrollment-process.*') || request()->routeIs('mahasiswa.eligibility.*') || request()->routeIs('mahasiswa.jalur.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
        </svg>
    </x-slot>
    Pendaftaran Tugas Akhir
</x-sidebar-link>

<x-sidebar-link :href="route('mahasiswa.kompre.index')" :active="request()->routeIs('mahasiswa.kompre.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-9v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"></path>
        </svg>
    </x-slot>
    Ujian Komprehensif
</x-sidebar-link>

@if($mahasiswa->hasSelectedJalur())
    <div class="border-t my-4"></div>
    <div class="mb-2">
        <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Pengajuan</p>
    </div>

    <x-sidebar-link :href="route('mahasiswa.usulan.create')" :active="request()->routeIs('mahasiswa.usulan.create')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        </x-slot>
        Ajukan Usulan
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.usulan.index')" :active="request()->routeIs('mahasiswa.usulan.index')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
            </svg>
        </x-slot>
        Status Usulan
    </x-sidebar-link>

    <div class="border-t my-4"></div>
    <div class="mb-2">
        <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Bimbingan</p>
    </div>

    <x-sidebar-link :href="route('mahasiswa.bimbingan.index')" :active="request()->routeIs('mahasiswa.bimbingan.index')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
            </svg>
        </x-slot>
        Daftar Bimbingan
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.bimbingan.create')" :active="request()->routeIs('mahasiswa.bimbingan.create') || request()->routeIs('mahasiswa.bimbingan.edit')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
        </x-slot>
        Tambah Bimbingan
    </x-sidebar-link>

    <div class="border-t my-4"></div>
    <div class="mb-2">
        <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Pendaftaran</p>
    </div>

    <x-sidebar-link :href="route('mahasiswa.pendaftaran.sempro.status')" :active="request()->routeIs('mahasiswa.pendaftaran.sempro.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
        </x-slot>
        Seminar Proposal
    </x-sidebar-link>

    @if($mahasiswa->isJalurReguler())
        <x-sidebar-link :href="route('mahasiswa.pendaftaran.semhas.status')" :active="request()->routeIs('mahasiswa.pendaftaran.semhas.*')">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </x-slot>
            Seminar Hasil
        </x-sidebar-link>

        <x-sidebar-link :href="route('mahasiswa.pendaftaran.sidang.status')" :active="request()->routeIs('mahasiswa.pendaftaran.sidang.*')">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </x-slot>
            Sidang Skripsi
        </x-sidebar-link>
    @else
        <x-sidebar-link :href="route('mahasiswa.pendaftaran.evaluasi-publikasi.status')" :active="request()->routeIs('mahasiswa.pendaftaran.evaluasi-publikasi.*')">
            <x-slot name="icon">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </x-slot>
            Sidang Publikasi
        </x-sidebar-link>
    @endif

    <div class="border-t my-4"></div>
    <div class="mb-2">
        <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Informasi</p>
    </div>

    <x-sidebar-link :href="route('pengumuman.index')" :active="request()->routeIs('pengumuman.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </x-slot>
        Pengumuman
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.informasi.index')" :active="request()->routeIs('mahasiswa.informasi.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        </x-slot>
        Info dan Syarat
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.topik-skripsi.index')" :active="request()->routeIs('mahasiswa.topik-skripsi.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
        </x-slot>
        Topik Tawaran
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.jadwal.index')" :active="request()->routeIs('mahasiswa.jadwal.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
        </x-slot>
        Jadwal Saya
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.hasil-tahap.index')" :active="request()->routeIs('mahasiswa.hasil-tahap.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
            </svg>
        </x-slot>
        Hasil Tahap
    </x-sidebar-link>

    <x-sidebar-link :href="route('mahasiswa.administrasi-akhir.index')" :active="request()->routeIs('mahasiswa.administrasi-akhir.*')">
        <x-slot name="icon">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </x-slot>
        Administrasi Akhir
    </x-sidebar-link>
@endif
