@extends('layouts.sidebar')

@section('pageTitle', 'Tambah KBK')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Tambah KBK</h2>
            <p class="mt-1 text-gray-600">Masukkan informasi KBK baru.</p>
        </div>

        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.kbk.store') }}" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kode</label>
                    <input type="text" name="kode" value="{{ old('kode') }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</label>
                    <input type="text" name="nama" value="{{ old('nama') }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('deskripsi') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.kbk.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
