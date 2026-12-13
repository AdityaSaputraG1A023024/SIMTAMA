<!-- Dashboard -->
<x-sidebar-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
        </svg>
    </x-slot>
    Dashboard
</x-sidebar-link>

<div class="border-t my-4"></div>

<x-sidebar-link :href="route('admin.periode.index')" :active="request()->routeIs('admin.periode.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
    </x-slot>
    Kelola Periode
</x-sidebar-link>

<div class="border-t my-4"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Validasi Berkas</p>
</div>

<x-sidebar-link :href="route('admin.manajemen-berkas.index')" :active="request()->routeIs('admin.manajemen-berkas.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h10"></path>
        </svg>
    </x-slot>
    Manajemen Berkas
</x-sidebar-link>

<x-sidebar-link :href="route('admin.kompre.index')" :active="request()->routeIs('admin.kompre.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-9v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"></path>
        </svg>
    </x-slot>
    Ujian Komprehensif
</x-sidebar-link>

<x-sidebar-link :href="route('admin.pendaftaran.sempro.index')" :active="request()->routeIs('admin.pendaftaran.sempro.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
        </svg>
    </x-slot>
    Sempro
</x-sidebar-link>

<x-sidebar-link :href="route('admin.pendaftaran.semhas.index')" :active="request()->routeIs('admin.pendaftaran.semhas.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
        </svg>
    </x-slot>
    Semhas
</x-sidebar-link>

<x-sidebar-link :href="route('admin.pendaftaran.sidang.index')" :active="request()->routeIs('admin.pendaftaran.sidang.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
        </svg>
    </x-slot>
    Sidang
</x-sidebar-link>

<x-sidebar-link :href="route('admin.pendaftaran.evaluasi-publikasi.index')" :active="request()->routeIs('admin.pendaftaran.evaluasi-publikasi.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
        </svg>
    </x-slot>
    Sidang Publikasi
</x-sidebar-link>

<div class="border-t my-4"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Penjadwalan</p>
</div>

<x-sidebar-link :href="route('admin.penjadwalan.sempro.index')" :active="request()->routeIs('admin.penjadwalan.sempro.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
        </svg>
    </x-slot>
    Penjadwalan Sempro
</x-sidebar-link>

<x-sidebar-link :href="route('admin.penjadwalan.semhas.index')" :active="request()->routeIs('admin.penjadwalan.semhas.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
        </svg>
    </x-slot>
    Penjadwalan Semhas
</x-sidebar-link>

<x-sidebar-link :href="route('admin.penjadwalan.sidang.index')" :active="request()->routeIs('admin.penjadwalan.sidang.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
        </svg>
    </x-slot>
    Penjadwalan Sidang
</x-sidebar-link>

<x-sidebar-link :href="route('admin.penjadwalan.evaluasi-publikasi.index')" :active="request()->routeIs('admin.penjadwalan.evaluasi-publikasi.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
        </svg>
    </x-slot>
    Penjadwalan Sidang Publikasi
</x-sidebar-link>

<x-sidebar-link :href="route('admin.penjadwalan.index')" :active="request()->routeIs('admin.penjadwalan.index')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
    </x-slot>
    Lihat Jadwal
</x-sidebar-link>

<x-sidebar-link :href="route('admin.monitoring-tahap.index')" :active="request()->routeIs('admin.monitoring-tahap.*', 'admin.pelaksanaan.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
        </svg>
    </x-slot>
    Monitoring Tahap
</x-sidebar-link>

<x-sidebar-link :href="route('admin.administrasi-akhir.index')" :active="request()->routeIs('admin.administrasi-akhir.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
    </x-slot>
    Administrasi Akhir
</x-sidebar-link>

<div class="border-t my-4"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Informasi</p>
</div>

<x-sidebar-link :href="route('admin.pengumuman.index')" :active="request()->routeIs('admin.pengumuman.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path>
        </svg>
    </x-slot>
    Pengumuman
</x-sidebar-link>

<x-sidebar-link :href="route('admin.informasi.index')" :active="request()->routeIs('admin.informasi.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
    </x-slot>
    Info dan Syarat
</x-sidebar-link>

<x-sidebar-link :href="route('admin.topik-skripsi.index')" :active="request()->routeIs('admin.topik-skripsi.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>
    </x-slot>
    Topik Tawaran
</x-sidebar-link>

<div class="border-t my-4"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Manajemen Data</p>
</div>

<x-sidebar-link :href="route('admin.kbk.index')" :active="request()->routeIs('admin.kbk.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
        </svg>
    </x-slot>
    KBK
</x-sidebar-link>

<x-sidebar-link :href="route('admin.mahasiswa.index')" :active="request()->routeIs('admin.mahasiswa.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
        </svg>
    </x-slot>
    Mahasiswa
</x-sidebar-link>

<x-sidebar-link :href="route('admin.dosen.index')" :active="request()->routeIs('admin.dosen.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 0 014 0z"></path>
        </svg>
    </x-slot>
    Koordinator dan Dosen
</x-sidebar-link>

<x-sidebar-link :href="route('admin.admin-users.index')" :active="request()->routeIs('admin.admin-users.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
        </svg>
    </x-slot>
    Admin
</x-sidebar-link>
