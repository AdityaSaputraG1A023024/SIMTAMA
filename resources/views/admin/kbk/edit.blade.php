@extends('layouts.sidebar')

@section('pageTitle', 'Edit KBK')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Edit KBK</h2>
            <p class="mt-1 text-gray-600">Perbarui informasi KBK.</p>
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

        <form method="POST" action="{{ route('admin.kbk.update', $kbk) }}" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kode</label>
                    <input type="text" name="kode" value="{{ old('kode', $kbk->kode) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</label>
                    <input type="text" name="nama" value="{{ old('nama', $kbk->nama) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('deskripsi', $kbk->deskripsi) }}</textarea>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-700">Dosen / Koordinator KBK</h3>
                        <p class="mt-1 text-sm text-gray-500">Pilih user yang berada pada KBK ini. Satu user hanya bisa berada di satu KBK.</p>
                    </div>
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                        {{ count(old('dosen_user_ids', $kbk->dosenDanKoordinator->pluck('id')->all())) }} dipilih
                    </span>
                </div>

                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    @forelse($assignableUsers as $user)
                        <label class="flex items-start gap-3 rounded-lg border border-gray-200 bg-white p-4 hover:border-blue-300">
                            <input
                                type="checkbox"
                                name="dosen_user_ids[]"
                                value="{{ $user->id }}"
                                class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                @checked(in_array($user->id, old('dosen_user_ids', $kbk->dosenDanKoordinator->pluck('id')->all())))
                            >
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-gray-900">{{ $user->name }}</span>
                                <span class="block text-xs text-gray-500">{{ strtoupper($user->role) }} · {{ $user->username }}</span>
                                @if($user->kbk_id && $user->kbk_id !== $kbk->id)
                                    <span class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                                        Saat ini di KBK lain
                                    </span>
                                @endif
                            </span>
                        </label>
                    @empty
                        <div class="md:col-span-2 rounded-lg border border-dashed border-gray-300 bg-white px-4 py-6 text-sm text-gray-500">
                            Belum ada dosen atau koordinator yang tersedia untuk di-assign.
                        </div>
                    @endforelse
                </div>
                @error('dosen_user_ids')
                    <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.kbk.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
