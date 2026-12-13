<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <title>{{ config('app.name', 'Simtama') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body
    class="app-shell font-sans antialiased"
    data-user-role="{{ auth()->user()?->role ?? 'guest' }}"
    x-data="{ sidebarOpen: false, isDesktop: false }"
    x-init="
        const syncSidebar = () => {
            isDesktop = window.innerWidth >= 1024;
            sidebarOpen = isDesktop;
        };
        syncSidebar();
        window.addEventListener('resize', syncSidebar);
    "
>
    <div
        :style="isDesktop ? `display: grid; grid-template-columns: ${sidebarOpen ? '16rem' : '0'} minmax(0, 1fr);` : 'display: flex;'"
        class="min-h-screen"
    >
        <aside
            :class="sidebarOpen ? 'translate-x-0 lg:w-64' : '-translate-x-full lg:translate-x-0 lg:w-0 lg:border-r-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col overflow-hidden border-r border-slate-200 bg-white shadow-xl transition-all duration-300 ease-in-out lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:shadow-none"
        >
            <a href="{{ url('/') }}" class="flex h-20 shrink-0 items-center justify-center gap-3 border-b border-slate-200 px-4">
                <img src="{{ asset('images/logo.png') }}" class="h-12 w-12 shrink-0 object-contain" alt="Logo UNIB">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900">Universitas Bengkulu</p>
                    <p class="text-xs text-slate-500">Simtama Informatika</p>
                </div>
            </a>

            <nav id="app-sidebar-nav" class="min-h-0 flex-1 space-y-1 overflow-y-auto px-4 py-6">
                @yield('navigation')
            </nav>

            <div class="shrink-0 border-t border-slate-200 px-4 py-4" x-data="{ profileOpen: false }">
                <div class="relative">
                    <button
                        @click="profileOpen = !profileOpen"
                        type="button"
                        class="flex w-full items-center rounded-xl p-2 transition hover:bg-slate-100"
                    >
                        <div class="shrink-0">
                            <x-user-avatar :user="auth()->user()" size="h-10 w-10" text="text-sm" />
                        </div>
                        <div class="ml-3 min-w-0 flex-1 text-left">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="ml-2">
                            <svg
                                class="h-5 w-5 text-slate-400 transition-transform"
                                :class="{ 'rotate-180': profileOpen }"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                    </button>

                    <div
                        x-show="profileOpen"
                        @click.away="profileOpen = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute bottom-full left-0 right-0 mb-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
                        style="display: none;"
                    >
                        <a href="{{ route('profile.edit') }}" class="flex items-center px-4 py-3 text-sm text-slate-700 transition hover:bg-slate-100">
                            <svg class="mr-3 h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            <span>Profile</span>
                        </a>

                        <div class="border-t border-slate-200"></div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center px-4 py-3 text-sm text-red-600 transition hover:bg-red-50">
                                <svg class="mr-3 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <main data-responsive-tables class="min-w-0 flex-1 bg-slate-50">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white px-4 md:px-6">
                <div class="flex h-20 items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            @click="sidebarOpen = !sidebarOpen"
                            type="button"
                            aria-label="Buka atau tutup menu samping"
                            :aria-expanded="sidebarOpen.toString()"
                            class="inline-flex shrink-0 items-center rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                        >
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <h1 class="truncate text-lg font-semibold text-slate-900 md:text-xl">@yield('pageTitle', 'Dashboard')</h1>
                    </div>

                    @yield('headerActions')
                </div>
            </header>

            <div class="w-full px-4 pb-4 pt-3 md:px-6 md:pb-6 md:pt-4">
                @if (session('success'))
                    <div class="app-alert-success">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="app-alert-error">{{ session('error') }}</div>
                @endif

                @if (session('info'))
                    <div class="app-alert-info">{{ session('info') }}</div>
                @endif

                @if (session('warning'))
                    <div class="app-alert-warning">{{ session('warning') }}</div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <div
        x-show="sidebarOpen && !isDesktop"
        @click="sidebarOpen = false"
        x-cloak
        class="fixed inset-0 z-40 bg-slate-950/45 lg:hidden"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    ></div>

    <script>
        (() => {
            const nav = document.getElementById('app-sidebar-nav');
            if (!nav) return;

            const role = document.body.dataset.userRole || 'guest';
            const storageKey = `simtama.sidebar.scroll.${role}`;
            const restoreScroll = () => {
                const savedPosition = sessionStorage.getItem(storageKey);
                if (savedPosition !== null) nav.scrollTop = Number(savedPosition) || 0;
            };

            requestAnimationFrame(restoreScroll);
            window.addEventListener('pageshow', restoreScroll);
            nav.addEventListener('scroll', () => {
                sessionStorage.setItem(storageKey, String(nav.scrollTop));
            }, { passive: true });
        })();
    </script>

    @stack('scripts')
</body>
</html>
