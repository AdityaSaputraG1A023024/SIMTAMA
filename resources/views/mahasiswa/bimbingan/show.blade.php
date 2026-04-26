@extends('layouts.sidebar')

@section('pageTitle', 'Detail Bimbingan')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ $bimbingan->topik }}</h2>
                <p class="mt-1 text-sm text-gray-600">
                    {{ optional($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y') }} ·
                    {{ $bimbingan->jenis_pembimbing === 'PU' ? 'Pembimbing Utama' : 'Pendamping' }}
                </p>
                <p class="mt-1 text-sm text-gray-500">Status: {{ strtoupper($bimbingan->status) }}</p>
            </div>
            <a href="{{ route('mahasiswa.bimbingan.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Pembimbing</h3>
                <p class="mt-2 text-sm text-gray-700">{{ $bimbingan->dosen?->name ?? '-' }}</p>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Hasil Bimbingan</h3>
                <p class="mt-2 text-sm text-gray-700 leading-6">{{ $bimbingan->hasil_bimbingan }}</p>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Catatan Dosen</h3>
                <p class="mt-2 text-sm text-gray-700">{{ $bimbingan->catatan_dosen ?? '-' }}</p>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Lampiran</h3>
                <a href="{{ route('bimbingan.preview', $bimbingan) }}" target="_blank" class="mt-2 inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Lihat Lampiran (PDF)
                </a>
            </div>
        </div>
    </div>
@endsection
