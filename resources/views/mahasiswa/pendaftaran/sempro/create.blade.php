@extends('layouts.sidebar')

@section('pageTitle', 'Ajukan Sempro')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Ajukan Pendaftaran Sempro</h2>
            <p class="mt-1 text-gray-600">Lengkapi {{ $requirements->count() }} requirement berkas aktif dalam format PDF.</p>
        </div>

        @if(!$canSubmit && $blockReason)
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $blockReason }}
            </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dosen Pembimbing & Penguji</p>
            <div class="mt-3 grid gap-3 text-sm text-gray-700 md:grid-cols-2">
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Utama</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->pembimbingUtama?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Pendamping</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->pembimbingPendamping?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 1</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->penguji1?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 2</p>
                    <p class="font-medium text-gray-900">{{ $usulan?->penguji2?->name ?? '-' }}</p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('mahasiswa.pendaftaran.sempro.store') }}" enctype="multipart/form-data" class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf

            @foreach($requirements as $requirement)
                @include('mahasiswa.pendaftaran.partials.file-upload-field', ['requirement' => $requirement])
            @endforeach

            @if($historyBerkas->isNotEmpty())
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-semibold text-amber-900">Histori Requirement Nonaktif</p>
                    <div class="mt-3 space-y-2 text-sm text-amber-800">
                        @foreach($historyBerkas as $item)
                            <p>{{ $item->nama_berkas }} - {{ $item->file_name }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center gap-3">
                <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-gray-400" @disabled(!$canSubmit)>
                    Kirim Berkas
                </button>
                <a href="{{ route('mahasiswa.pendaftaran.sempro.status') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">
                    Kembali ke Status
                </a>
            </div>
        </form>
    </div>
    @include('mahasiswa.pendaftaran.partials.file-upload-script')
@endsection
