<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <title>@yield('title', 'Simtama')</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <nav class="bg-gradient-to-r from-primary-900 to-primary-700 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <a href="{{ route('landing') }}" class="flex items-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo UNIB" class="h-10 w-10 object-contain">
                    <span class="ml-3 text-2xl font-bold text-white">Simtama</span>
                </a>

                <div class="hidden md:flex items-center space-x-8">
                    <a href="{{ route('landing') }}" class="text-white hover:text-accent-500 font-medium transition">Home</a>
                    <a href="{{ route('public.informasi.index') }}" class="text-white hover:text-accent-500 font-medium transition">Info dan Syarat</a>
                    <a href="{{ route('public.pengumuman.index') }}" class="text-white hover:text-accent-500 font-medium transition">Pengumuman</a>
                    <a href="{{ route('login') }}" class="text-white hover:text-accent-500 font-medium transition">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="bg-gray-900 text-white py-12 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">Simtama</h3>
                    <p class="text-gray-400">Sistem Manajemen Tugas Akhir Mahasiswa Informatika UNIB</p>
                </div>
                <div>
                    <h3 class="text-xl font-bold mb-4">Quick Links</h3>
                    <div class="flex flex-wrap gap-4">
                        <a href="{{ route('landing') }}" class="text-gray-400 hover:text-accent-500 transition text-sm">Home</a>
                        <span class="text-gray-600">•</span>
                        <a href="{{ route('public.informasi.index') }}" class="text-gray-400 hover:text-accent-500 transition text-sm">Info dan Syarat</a>
                        <span class="text-gray-600">•</span>
                        <a href="{{ route('public.pengumuman.index') }}" class="text-gray-400 hover:text-accent-500 transition text-sm">Pengumuman</a>
                        <span class="text-gray-600">•</span>
                        <a href="{{ route('login') }}" class="text-gray-400 hover:text-accent-500 transition text-sm">Login</a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2026 Simtama - Universitas Bengkulu. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
