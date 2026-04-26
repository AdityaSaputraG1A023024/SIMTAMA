@extends('layouts.sidebar')

@section('pageTitle', 'Detail KBK')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Detail KBK</h2>
            <p class="mt-1 text-gray-600">Informasi lengkap KBK {{ $kbk->nama }}</p>
        </div>

        <div class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kode</label>
                    <p class="mt-1 text-sm font-medium text-gray-900">{{ $kbk->kode }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</label>
                    <p class="mt-1 text-sm font-medium text-gray-900">{{ $kbk->nama }}</p>
                </div>
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Deskripsi</label>
                    <p class="mt-1 text-sm text-gray-700">{{ $kbk->deskripsi ?: '-' }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-700">Dosen / Koordinator KBK</h3>
                    <p class="mt-1 text-sm text-gray-500">Total: {{ $kbk->dosenDanKoordinator->count() }} orang</p>
                </div>

                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    @forelse($kbk->dosenDanKoordinator as $user)
                        <div class="rounded-lg border border-gray-200 bg-white p-4">
                            <span class="block text-sm font-semibold text-gray-900">{{ $user->name }}</span>
                            <span class="block text-xs text-gray-500">{{ strtoupper($user->role) }} · {{ $user->username }}</span>
                        </div>
                    @empty
                        <div class="md:col-span-2 rounded-lg border border-dashed border-gray-300 bg-white px-4 py-6 text-sm text-gray-500">
                            Belum ada dosen atau koordinator yang di-assign.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.kbk.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
                <a href="{{ route('admin.kbk.edit', $kbk) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Edit</a>
            </div>
        </div>
    </div>
@endsection
