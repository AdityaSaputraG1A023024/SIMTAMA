@extends('layouts.sidebar')

@section('pageTitle', 'Tambah Bimbingan')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Tambah Bimbingan</h2>
            <p class="mt-1 text-gray-600">Lampirkan file PDF wajib dan pilih pembimbing.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('mahasiswa.bimbingan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tanggal Bimbingan</label>
                    <input type="date" name="tanggal_bimbingan" value="{{ old('tanggal_bimbingan', now()->toDateString()) }}" class="mt-1 w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Pembimbing</label>
                    <select name="jenis_pembimbing" class="mt-1 w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                        <option value="">Pilih Pembimbing</option>
                        <option value="PU" @selected(old('jenis_pembimbing') === 'PU')>Pembimbing Utama - {{ $pembimbingUtama?->name }}</option>
                        <option value="PP" @selected(old('jenis_pembimbing') === 'PP')>Pembimbing Pendamping - {{ $pembimbingPendamping?->name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Topik</label>
                    <input type="text" name="topik" value="{{ old('topik') }}" class="mt-1 w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Hasil / Catatan Bimbingan</label>
                    <textarea name="hasil_bimbingan" rows="4" class="mt-1 w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>{{ old('hasil_bimbingan') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Lampiran (PDF, max 10MB)</label>
                    <input type="file" name="file_lampiran" accept="application/pdf" class="mt-1 w-full text-sm" required>
                </div>
                <div class="flex items-center gap-3">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
                    <a href="{{ route('mahasiswa.bimbingan.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
