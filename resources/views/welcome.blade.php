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
<body data-responsive-tables class="antialiased bg-slate-50">
    <nav class="bg-gradient-to-r from-primary-900 to-primary-700 shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo UNIB" class="h-10 w-10 object-contain">
                    <span class="ml-3 text-2xl font-bold text-white">Simtama</span>
                </div>

                <div class="hidden md:flex items-center space-x-8">
                    <a href="#home" class="text-white hover:text-accent-500 font-medium transition">Home</a>
                    <a href="#beban-pembimbing" class="text-white hover:text-accent-500 font-medium transition">Beban Pembimbing</a>
                    <a href="#jadwal-bulan-ini" class="text-white hover:text-accent-500 font-medium transition">Jadwal</a>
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
                <a href="#beban-pembimbing" class="block text-white">Beban Pembimbing</a>
                <a href="#jadwal-bulan-ini" class="block text-white">Jadwal</a>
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

    <section id="beban-pembimbing" class="scroll-mt-20 bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @php
                $bebanMaksimum = max(1, (int) $bebanPembimbing->max(fn ($dosen) => (int) $dosen->pembimbing_utama_count + (int) $dosen->pembimbing_pendamping_count));
            @endphp
            <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.18em] text-primary-700">Distribusi bimbingan</p>
                    <h2 class="mt-2 text-3xl font-bold text-slate-900 sm:text-4xl">Beban Dosen Pembimbing</h2>
                    <p class="mt-2 max-w-2xl text-slate-600">Jumlah mahasiswa pada usulan tugas akhir yang masih aktif, dihitung dari peran pembimbing utama dan pendamping.</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-700">{{ $bebanPembimbing->count() }} dosen</span>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="font-semibold text-slate-900">Sebaran mahasiswa bimbingan</h3>
                        <p class="mt-1 text-sm text-slate-500">Perbandingan jumlah mahasiswa per dosen</p>
                    </div>
                    <div class="flex flex-wrap gap-x-5 gap-y-2 text-xs font-medium text-slate-600" aria-label="Legenda grafik">
                        <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-primary-700"></span>Pembimbing Utama</span>
                        <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-cyan-500"></span>Pembimbing Pendamping</span>
                    </div>
                </div>
                <div class="space-y-5" role="list" aria-label="Grafik beban dosen pembimbing">
                    @forelse($bebanPembimbing as $dosen)
                        @php
                            $jumlahUtama = (int) $dosen->pembimbing_utama_count;
                            $jumlahPendamping = (int) $dosen->pembimbing_pendamping_count;
                            $totalBeban = $jumlahUtama + $jumlahPendamping;
                            $lebarUtama = $jumlahUtama / $bebanMaksimum * 100;
                            $lebarPendamping = $jumlahPendamping / $bebanMaksimum * 100;
                        @endphp
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-[minmax(10rem,15rem)_1fr_3rem] sm:items-center sm:gap-5" role="listitem" aria-label="{{ $dosen->name }}: {{ $jumlahUtama }} mahasiswa pembimbing utama, {{ $jumlahPendamping }} pembimbing pendamping, total {{ $totalBeban }}">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800" title="{{ $dosen->name }}">{{ $dosen->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">PU {{ $jumlahUtama }} <span class="px-1 text-slate-300">|</span> PP {{ $jumlahPendamping }}</p>
                            </div>
                            <div class="relative h-7 overflow-hidden rounded-md bg-slate-100" style="background-image: linear-gradient(to right, transparent calc(25% - 1px), #e2e8f0 25%, transparent calc(25% + 1px), transparent calc(50% - 1px), #e2e8f0 50%, transparent calc(50% + 1px), transparent calc(75% - 1px), #e2e8f0 75%, transparent calc(75% + 1px));">
                                <div class="relative z-10 flex h-full overflow-hidden rounded-md">
                                    <div class="h-full bg-primary-700 transition-all" style="width: {{ $lebarUtama }}%"></div>
                                    <div class="h-full bg-cyan-500 transition-all" style="width: {{ $lebarPendamping }}%"></div>
                                </div>
                            </div>
                            <div class="text-left text-sm font-bold tabular-nums text-slate-800 sm:text-right">{{ $totalBeban }}</div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-slate-500">Data beban pembimbing belum tersedia.</p>
                    @endforelse
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">Skala grafik mengikuti beban tertinggi. Beban dihitung dari usulan aktif; PU = Pembimbing Utama dan PP = Pembimbing Pendamping.</p>
        </div>
    </section>

    <section id="jadwal-bulan-ini" class="scroll-mt-20 bg-slate-100 py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @php
                $seminarJadwal = collect($jadwalBulanan->get('sempro', collect()))
                    ->concat($jadwalBulanan->get('semhas', collect()))
                    ->sortBy(fn ($item) => ($item->tanggal?->format('Y-m-d') ?? '9999-12-31').' '.($item->jam_mulai?->format('H:i') ?? '99:99'))
                    ->values();
                $sidangJadwal = $jadwalBulanan->get('sidang', collect());
                $namaDosenJadwal = fn ($jadwal, $field, $relasi) => $jadwal->{$field} ?? $jadwal->usulanSkripsi?->{$relasi}?->name ?? '-';
            @endphp

            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.18em] text-primary-700">Agenda akademik</p>
                    <h2 class="mt-2 text-3xl font-bold text-slate-900 sm:text-4xl">Jadwal Sidang Bulan {{ $bulanJadwal }}</h2>
                    <p class="mt-2 max-w-2xl text-slate-600">Daftar jadwal Sempro, Semhas, dan Sidang yang telah diterbitkan untuk bulan berjalan.</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full border border-primary-100 bg-white px-4 py-2 text-sm font-semibold text-primary-800 shadow-sm">
                    {{ $jadwalBulanan->flatten()->count() }} jadwal bulan ini
                </span>
            </div>

            <div class="space-y-8">
                @foreach([
                    ['title' => 'Jadwal Seminar Proposal & Hasil', 'items' => $seminarJadwal, 'seminar' => true],
                    ['title' => 'Jadwal Sidang', 'items' => $sidangJadwal, 'seminar' => false],
                ] as $bagian)
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
                            <h3 class="text-lg font-bold text-slate-900">{{ $bagian['title'] }}</h3>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $bagian['items']->count() }} mahasiswa</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-[920px] w-full border-collapse text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                                    <tr>
                                        <th class="border-b border-slate-200 px-4 py-3 text-center">No</th>
                                        <th class="border-b border-slate-200 px-4 py-3">Nama / NPM</th>
                                        <th class="border-b border-slate-200 px-4 py-3">Pembimbing</th>
                                        <th class="border-b border-slate-200 px-4 py-3">Penguji</th>
                                        <th class="border-b border-slate-200 px-4 py-3">Hari / Tanggal</th>
                                        <th class="border-b border-slate-200 px-4 py-3">Pukul</th>
                                        @if($bagian['seminar']) <th class="border-b border-slate-200 px-4 py-3">Seminar</th> @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @forelse($bagian['items'] as $jadwal)
                                        <tr class="align-top hover:bg-slate-50/70">
                                            <td class="px-4 py-4 text-center text-slate-500">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-4">
                                                <p class="font-semibold text-slate-900">{{ $jadwal->mahasiswa?->user?->name ?? '-' }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $jadwal->mahasiswa?->npm ?? '-' }}</p>
                                            </td>
                                            <td class="px-4 py-4 leading-6">
                                                <p>{{ $namaDosenJadwal($jadwal, 'pembimbing_utama', 'pembimbingUtama') }}</p>
                                                <p>{{ $namaDosenJadwal($jadwal, 'pembimbing_pendamping', 'pembimbingPendamping') }}</p>
                                            </td>
                                            <td class="px-4 py-4 leading-6">
                                                <p>{{ $namaDosenJadwal($jadwal, 'penguji_1', 'penguji1') }}</p>
                                                <p>{{ $namaDosenJadwal($jadwal, 'penguji_2', 'penguji2') }}</p>
                                            </td>
                                            <td class="px-4 py-4">{{ $jadwal->tanggal?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}</td>
                                            <td class="whitespace-nowrap px-4 py-4">{{ $jadwal->jam_mulai?->format('H.i') ?? '-' }} WIB</td>
                                            @if($bagian['seminar'])
                                                <td class="px-4 py-4">{{ $jadwal->jenis === 'sempro' ? 'Proposal' : 'Hasil' }}</td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ $bagian['seminar'] ? 7 : 6 }}" class="px-4 py-10 text-center text-slate-500">Belum ada jadwal diterbitkan untuk bagian ini pada bulan {{ $bulanJadwal }}.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-slate-500">Daftar ini berganti otomatis setiap awal bulan.</p>
        </div>
    </section>

    <section id="info-dan-syarat" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-12">
                <div>
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Info dan Syarat</h2>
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
