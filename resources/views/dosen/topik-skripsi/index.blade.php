@extends('layouts.sidebar')

@section('pageTitle', 'Topik Skripsi Saya')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
<div class="space-y-8">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Topik Skripsi</h2>
            <p class="text-sm text-slate-500">
                Kelola topik yang ditawarkan kepada mahasiswa
            </p>
        </div>

        <a href="{{ route('dosen.topik-skripsi.create') }}"
           class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition w-full sm:w-auto">
            + Tambah Topik
        </a>
    </div>

    <!-- ALERT -->
    @if(session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <!-- EMPTY STATE -->
    @if($topikList->isEmpty())
        <div class="bg-white border rounded-2xl p-10 text-center shadow-sm">
            <h3 class="text-lg font-semibold text-slate-700 mb-2">
                Belum ada topik skripsi
            </h3>
            <p class="text-sm text-slate-500 mb-5">
                Tambahkan topik agar mahasiswa dapat memilih topik skripsi
            </p>

            <a href="{{ route('dosen.topik-skripsi.create') }}"
               class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                Tambah Topik
            </a>
        </div>
    @else

    <!-- CARDS -->
    <div class="space-y-4">

        @foreach($topikList as $topik)
        <div class="bg-white rounded-lg border border-gray-200 p-6 hover:shadow-lg transition-shadow duration-200">

            <!-- HEADER -->
            <div class="mb-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="inline-block px-2 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded">
                        {{ $topik->kbk->nama }}
                    </span>
                    <span class="text-xs text-gray-500">
                        {{ $topik->created_at->diffForHumans() }}
                    </span>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 leading-tight">
                    {{ $topik->judul }}
                </h3>
            </div>

            <!-- DESCRIPTION -->
            <p class="text-sm text-gray-600 mb-4 leading-relaxed">
                {{ Str::limit($topik->deskripsi, 100) }}
            </p>

            <!-- INFO -->
            <div class="flex items-center justify-between mb-4">
                <div class="text-sm">
                    <span class="font-medium text-gray-700">Kuota: </span>
                    <span class="text-gray-600">{{ $topik->kuota_text }}</span>
                </div>
            </div>

            <!-- ACTIONS -->
            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                <a href="{{ route('dosen.topik-skripsi.show', $topik) }}"
                   class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                    Lihat Detail
                </a>

                <div class="flex items-center space-x-2">
                    <a href="{{ route('dosen.topik-skripsi.edit', $topik) }}"
                       class="text-sm text-amber-600 hover:text-amber-800">
                        Edit
                    </a>

                    <form action="{{ route('dosen.topik-skripsi.destroy', $topik) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus topik ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-sm text-red-600 hover:text-red-800">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>

        </div>
        @endforeach

    </div>

    <!-- PAGINATION -->
    <div class="pt-6">
        {{ $topikList->links() }}
    </div>

    @endif

</div>
@endsection