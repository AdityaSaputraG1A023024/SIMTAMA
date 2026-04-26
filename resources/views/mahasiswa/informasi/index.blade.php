@extends('layouts.sidebar')

@section('pageTitle', 'Informasi & Syarat')

@section('navigation')
    @if (auth()->user()->isMahasiswa())
        @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
    @elseif (auth()->user()->isDosen())
        @include('dosen.partials.navigation')
    @elseif (auth()->user()->isKoordinator())
        @include('koordinator.partials.navigation')
    @elseif (auth()->user()->isAdmin())
        @include('admin.partials.navigation')
    @endif
@endsection

@section('content')
<div class="w-full">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-4xl font-bold text-gray-900">Informasi & Syarat</h1>
            <p class="mt-2 text-lg text-gray-600">Informasi penting untuk kegiatan akademik Anda</p>
        </div>

        {{-- Informasi List --}}
        <div class="space-y-4">
            @if ($informasi->count() > 0)
                @foreach ($informasi as $item)
                    <a href="{{ route('mahasiswa.informasi.show', $item) }}" class="group block bg-white rounded-xl shadow-sm hover:shadow-md transition-all duration-200 border border-gray-100 hover:border-blue-200 overflow-hidden">
                        <div class="p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    {{-- Title and Category --}}
                                    <div class="flex items-center gap-3 mb-2 flex-wrap">
                                        <h2 class="text-lg font-semibold text-gray-900 group-hover:text-blue-600 transition">{{ $item->judul }}</h2>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                                            {{ ucfirst($item->kategori) }}
                                        </span>
                                    </div>

                                    {{-- Preview --}}
                                    <p class="text-gray-600 line-clamp-2 leading-relaxed mb-4">{{ Str::limit($item->isi, 200) }}</p>

                                    {{-- Meta Info --}}
                                    <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                            </svg>
                                            <span class="font-medium">{{ $item->creator->name }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            <span>{{ $item->created_at->translatedFormat('d M Y') }}</span>
                                        </div>
                                        @if ($item->file)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700">
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M8 16.5a1 1 0 11-2 0 1 1 0 012 0zM15 7a.75.75 0 00-.1 1.492h.001l.004.004a2 2 0 01-1.91 2.502H2.75a.75.75 0 000 1.5h10.256a3.5 3.5 0 003.348-4.772.75.75 0 00-.707-.496h-.004l-.003-.001H15z"></path>
                                                </svg>
                                                Ada File
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Arrow Icon --}}
                                <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600 flex-shrink-0 transition mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </div>
                        </div>
                    </a>
                @endforeach
            @else
                {{-- Empty State --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="mx-auto w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900">Belum ada informasi</h3>
                    <p class="mt-2 text-gray-600">Informasi penting akan ditampilkan di sini</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
