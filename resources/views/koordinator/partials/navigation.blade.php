<x-sidebar-link :href="route('koordinator.dashboard')" :active="request()->routeIs('koordinator.dashboard')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"></path>
        </svg>
    </x-slot>
    Dashboard
</x-sidebar-link>

<div class="my-4 border-t"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Usulan Skripsi</p>
</div>

<x-sidebar-link :href="route('koordinator.usulan.pending')" :active="request()->routeIs('koordinator.usulan.pending') || (request()->routeIs('koordinator.usulan.show') && request()->route('usulan')?->status === 'submitted')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
    </x-slot>
    Pending
</x-sidebar-link>

<x-sidebar-link :href="route('koordinator.usulan.reassign')" :active="request()->routeIs('koordinator.usulan.reassign')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
        </svg>
    </x-slot>
    Reassign
</x-sidebar-link>

<x-sidebar-link :href="route('koordinator.usulan.approved')" :active="request()->routeIs('koordinator.usulan.approved')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
    </x-slot>
    Approved
</x-sidebar-link>

<div class="my-4 border-t"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Data Akademik</p>
</div>

<x-sidebar-link :href="route('koordinator.mahasiswa.index')" :active="request()->routeIs('koordinator.mahasiswa.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5V4H2v16h5m10 0v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6m10 0H7"></path>
        </svg>
    </x-slot>
    Mahasiswa
</x-sidebar-link>

<x-sidebar-link :href="route('koordinator.dosen.index')" :active="request()->routeIs('koordinator.dosen.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5V4H2v16h5m0-8h10M9 10h6"></path>
        </svg>
    </x-slot>
    Dosen
</x-sidebar-link>

<div class="my-4 border-t"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Aktivitas Dosen</p>
</div>

<x-sidebar-link :href="route('dosen.review.index')" :active="request()->routeIs('dosen.review.index') || request()->routeIs('dosen.review.show')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.364-2.364a9 9 0 11-12.728 0 9 9 0 0112.728 0z"></path>
        </svg>
    </x-slot>
    Review Usulan
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.review.history')" :active="request()->routeIs('dosen.review.history')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
    </x-slot>
    Riwayat Review
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.ganti-judul.index')" :active="request()->routeIs('dosen.ganti-judul.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h11m0 0l-3-3m3 3l-3 3M20 17H9m0 0l3 3m-3-3l3-3"></path>
        </svg>
    </x-slot>
    Ganti Judul
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.bimbingan.index')" :active="request()->routeIs('dosen.bimbingan.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
        </svg>
    </x-slot>
    Validasi Bimbingan
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.topik-skripsi.index')" :active="request()->routeIs('dosen.topik-skripsi.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
        </svg>
    </x-slot>
    Manajemen Topik
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.jadwal.index')" :active="request()->routeIs('dosen.jadwal.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10m-11 9h12a2 2 0 002-2V7a2 2 0 00-2-2H6a2 2 0 00-2 2v11a2 2 0 002 2z"></path>
        </svg>
    </x-slot>
    Jadwal
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.kompre.index')" :active="request()->routeIs('dosen.kompre.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-9v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"></path>
        </svg>
    </x-slot>
    Ujian Komprehensif
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.revisi.index')" :active="request()->routeIs('dosen.revisi.*')">
    <x-slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.2 5.2l3.6 3.6M4 20h4L19 9a2.5 2.5 0 00-3.6-3.6L4.4 16.4 4 20z"></path>
        </svg>
    </x-slot>
    Persetujuan Revisi
</x-sidebar-link>

<x-sidebar-link :href="route('dosen.penilaian-tahap.index')" :active="request()->routeIs('dosen.penilaian-tahap.*') || request()->routeIs('dosen.hasil-tahap.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
        </svg>
    </x-slot>
    Penilaian Tahap
</x-sidebar-link>

<div class="my-4 border-t"></div>

<div class="mb-2">
    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Informasi</p>
</div>

<x-sidebar-link :href="route('pengumuman.index')" :active="request()->routeIs('pengumuman.*')">
    <x-slot name="icon">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V4a2 2 0 10-4 0v1.341C7.67 6.165 6 8.389 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
        </svg>
    </x-slot>
    Pengumuman
</x-sidebar-link>
