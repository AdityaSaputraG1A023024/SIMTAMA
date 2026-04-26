@extends('layouts.sidebar')

@section('pageTitle', 'Detail Bimbingan')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ $bimbingan->topik }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ $bimbingan->mahasiswa->user->name }} · {{ $bimbingan->mahasiswa->npm }}</p>
                <p class="mt-1 text-sm text-gray-500">Tanggal {{ optional($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y') }} · {{ $bimbingan->jenis_pembimbing === 'PU' ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}</p>
                <p class="mt-1 text-sm text-gray-500">Status: {{ strtoupper($bimbingan->status) }}</p>
            </div>
            <a href="{{ route('dosen.bimbingan.mahasiswa.show', $bimbingan->mahasiswa_id) }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Hasil Bimbingan</h3>
                <p class="mt-2 text-sm text-gray-700 leading-6">{{ $bimbingan->hasil_bimbingan }}</p>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Lampiran</h3>
                <a href="{{ route('bimbingan.preview', $bimbingan) }}" target="_blank" class="mt-2 inline-flex items-center rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    Lihat Lampiran (PDF)
                </a>
            </div>
            @if($bimbingan->catatan_dosen)
                <div class="rounded-lg bg-gray-50 p-4">
                    <h4 class="text-sm font-semibold text-gray-800">Catatan Dosen</h4>
                    <p class="mt-2 text-sm text-gray-700">{{ $bimbingan->catatan_dosen }}</p>
                </div>
            @endif
        </div>

        @if($bimbingan->status === 'pending')
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-xl border border-green-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">Approve</h3>
                    <form action="{{ route('dosen.bimbingan.approve', $bimbingan) }}" method="POST" class="mt-4 space-y-4">
                        @csrf
                        <textarea name="catatan_dosen" rows="4" class="w-full rounded-lg border-gray-300 focus:border-green-500 focus:ring-green-500" placeholder="Catatan wajib diisi"></textarea>
                        <button type="submit" class="w-full rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Setujui</button>
                    </form>
                </div>
                <div class="rounded-xl border border-red-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">Reject</h3>
                    <form action="{{ route('dosen.bimbingan.reject', $bimbingan) }}" method="POST" class="mt-4 space-y-4">
                        @csrf
                        <textarea name="catatan_dosen" rows="4" class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500" placeholder="Catatan wajib diisi"></textarea>
                        <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Tolak</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
