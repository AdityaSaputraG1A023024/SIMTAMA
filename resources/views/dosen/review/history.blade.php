@extends('layouts.sidebar')

@section('pageTitle', 'Riwayat Review Usulan')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack space-y-6">

        {{-- HEADER --}}
        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Riwayat Review</h2>
                <p class="text-sm text-gray-500">Daftar review yang sudah diselesaikan</p>
            </div>
        </div>

        {{-- FILTER --}}
        <section class="bg-white rounded-2xl shadow-sm border p-5">
            <form method="GET" action="{{ route('dosen.review.history') }}"
                class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">

                {{-- SEARCH --}}
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Pencarian</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Mahasiswa, judul, status..."
                        class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500">
                </div>

                {{-- DATE FROM --}}
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-1">Dari</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}"
                        class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500">
                </div>

                {{-- DATE TO --}}
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-1">Sampai</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}"
                        class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500">
                </div>

                {{-- BUTTON --}}
                <div class="flex flex-wrap items-center gap-2 lg:col-span-4">
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 transition">
                        Terapkan
                    </button>

                    <a href="{{ route('dosen.review.history') }}"
                        class="px-4 py-2 rounded-lg border text-sm font-medium text-gray-600 hover:bg-gray-100 transition">
                        Reset
                    </a>
                </div>
            </form>
        </section>

        {{-- TABLE --}}
        <section class="bg-white rounded-2xl shadow-sm border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">

                    {{-- HEAD --}}
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wide">
                        <tr>
                            <th class="px-6 py-4 text-left">No</th>
                            <th class="px-6 py-4 text-left">Tanggal</th>
                            <th class="px-6 py-4 text-left">Nama</th>
                            <th class="px-6 py-4 text-left">NPM</th>
                            <th class="px-6 py-4 text-left">Jalur</th>
                            <th class="px-6 py-4 text-left">Judul</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    {{-- BODY --}}
                    <tbody class="divide-y">
                        @forelse($historyReviews as $review)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 text-gray-500">
                                    {{ $loop->iteration }}
                                </td>

                                {{-- TANGGAL --}}
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                    {{ optional($review->reviewed_at ?? $review->cancelled_at)->translatedFormat('d M Y') ?? '-' }}
                                </td>

                                {{-- NAMA --}}
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-800">
                                        {{ $review->usulanSkripsi->mahasiswa->user->name }}
                                    </div>
                                </td>

                                {{-- NPM --}}
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                    {{ $review->usulanSkripsi->mahasiswa->npm }}
                                </td>

                                {{-- JALUR --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                        {{ ucfirst($review->usulanSkripsi->mahasiswa->jalur ?? '-') }}
                                    </span>
                                </td>

                                {{-- JUDUL --}}
                                <td class="px-6 py-4 max-w-md font-medium text-gray-800">
                                    {{ $review->usulanSkripsi->judul }}
                                </td>

                                {{-- AKSI --}}
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('dosen.review.show', $review) }}"
                                        class="inline-flex items-center px-3 py-2 text-xs font-semibold rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-50 transition">
                                        Detail
                                    </a>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12 text-gray-400">
                                    <span class="text-sm">
                                        {{ $search ? 'Data tidak ditemukan' : 'Belum ada riwayat review' }}
                                    </span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </section>

    </div>
@endsection
