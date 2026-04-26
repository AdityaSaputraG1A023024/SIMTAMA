<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <title>Simtama - Sistem Manajemen Tugas Akhir Mahasiswa</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-slate-50">
    <nav class="bg-gradient-to-r from-primary-900 to-primary-700 shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo UNIB" class="h-10 w-10 object-contain">
                    <span class="ml-3 text-2xl font-bold text-white">Simtama</span>
                </div>

                <div class="hidden md:flex items-center space-x-8">
                    <a href="#home" class="text-white hover:text-accent-500 font-medium transition">Home</a>
                    <a href="#info-dan-syarat" class="text-white hover:text-accent-500 font-medium transition">Info dan Syarat</a>
                    <a href="#pengumuman" class="text-white hover:text-accent-500 font-medium transition">Pengumuman</a>
                    <a href="{{ route('login') }}" class="text-white hover:text-accent-500 font-medium transition">Login</a>
                </div>

                <div class="md:hidden">
                    <button onclick="toggleMenu()" class="text-white focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden bg-primary-800">
            <div class="px-4 pt-4 pb-6 space-y-3">
                <a href="#home" class="block text-white">Home</a>
                <a href="#info-dan-syarat" class="block text-white">Info dan Syarat</a>
                <a href="#pengumuman" class="block text-white">Pengumuman</a>
                <a href="{{ route('login') }}" class="block text-white">Login</a>
            </div>
        </div>
    </nav>

    <section id="home" class="relative bg-gradient-to-br from-primary-900 via-primary-800 to-primary-600 min-h-[80vh] flex items-center pt-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                <div class="text-white">
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold leading-tight mb-6">
                        Selamat Datang di<br>
                        Sistem Informasi<br>
                        Manajemen TA<br>
                        Mahasiswa<br>
                        Informatika UNIB
                    </h1>

                    <div class="flex flex-wrap gap-4">
                        <a href="{{ route('login') }}" class="inline-block bg-accent-500 hover:bg-accent-600 text-white font-bold py-3 px-8 rounded-full transition transform hover:scale-105 shadow-lg">
                            Masuk
                        </a>
                        <a href="{{ route('public.informasi.index') }}" class="inline-block border border-white/40 hover:border-white text-white font-semibold py-3 px-8 rounded-full transition">
                            Lihat Info dan Syarat
                        </a>
                    </div>
                </div>

                <div class="mt-10 md:mt-0">
                    <img src="{{ asset('images/graduation.png') }}" alt="Graduation Illustration" class="w-3/4 mx-auto md:w-full h-auto object-contain">
                </div>
            </div>
        </div>
    </section>

    <section id="info-dan-syarat" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-12">
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Info dan Syarat</h2>
                    <p class="text-gray-600 max-w-2xl">
                        Informasi terbaru dan syarat akademik yang sudah dikelola melalui modul informasi di sistem.
                    </p>
                </div>
                <a href="{{ route('public.informasi.index') }}" class="inline-flex items-center text-primary-700 hover:text-primary-800 font-semibold">
                    Lihat Semua
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                @forelse ($informasiList as $informasi)
                    <a href="{{ route('public.informasi.show', $informasi) }}" class="group bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition border border-slate-100">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                {{ ucfirst($informasi->kategori) }}
                            </span>
                            <span class="text-xs text-slate-500">{{ $informasi->created_at->translatedFormat('d M Y') }}</span>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3 group-hover:text-primary-700 transition">
                            {{ $informasi->judul }}
                        </h3>
                        <p class="text-gray-600 line-clamp-3">{{ \Illuminate\Support\Str::limit($informasi->isi, 170) }}</p>
                    </a>
                @empty
                    <div class="md:col-span-3 bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-500">
                        Belum ada informasi yang ditampilkan.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section id="pengumuman" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-12">
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Pengumuman</h2>
                    <p class="text-gray-600 max-w-2xl">
                        Pengumuman publik terbaru yang dibagikan admin melalui modul pengumuman sistem.
                    </p>
                </div>
                <a href="{{ route('public.pengumuman.index') }}" class="inline-flex items-center text-primary-700 hover:text-primary-800 font-semibold">
                    Lihat Semua
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                @forelse ($pengumumanList as $pengumuman)
                    <a href="{{ route('public.pengumuman.show', $pengumuman) }}" class="group bg-white p-6 rounded-2xl shadow-md hover:shadow-lg transition border border-slate-100">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                Publik
                            </span>
                            <span class="text-xs text-slate-500">{{ $pengumuman->created_at->translatedFormat('d M Y') }}</span>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3 group-hover:text-primary-700 transition">
                            {{ $pengumuman->judul }}
                        </h3>
                        <p class="text-gray-600 line-clamp-3">{{ \Illuminate\Support\Str::limit($pengumuman->isi, 170) }}</p>
                    </a>
                @empty
                    <div class="md:col-span-3 bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-500">
                        Belum ada pengumuman publik.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">Simtama</h3>
                    <p class="text-gray-400">Sistem Manajemen Tugas Akhir Mahasiswa Informatika UNIB</p>
                </div>
                <div>
                    <h3 class="text-xl font-bold mb-4">Quick Links</h3>
                    <div class="flex flex-wrap gap-4">
                        <a href="#home" class="text-gray-400 hover:text-accent-500 transition text-sm">Home</a>
                        <span class="text-gray-600">•</span>
                        <a href="#info-dan-syarat" class="text-gray-400 hover:text-accent-500 transition text-sm">Info dan Syarat</a>
                        <span class="text-gray-600">•</span>
                        <a href="#pengumuman" class="text-gray-400 hover:text-accent-500 transition text-sm">Pengumuman</a>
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

    <script>
        function toggleMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        }
    </script>
</body>
</html>
