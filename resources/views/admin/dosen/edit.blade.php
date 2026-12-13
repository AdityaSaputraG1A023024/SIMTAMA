@extends('layouts.sidebar')

@section('pageTitle', 'Edit Dosen/Koordinator')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Edit Dosen/Koordinator</h2>
            <p class="mt-1 text-gray-600">Perbarui data akun dosen atau koordinator.</p>
        </div>

        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <div class="font-semibold">Periksa kembali input Anda.</div>
                <ul class="mt-2 list-disc pl-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.dosen.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Info Akun</h3>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Nama</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="email" required>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Nomor HP</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Username (NIP/NIDN)</label>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="username" required>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Peran</label>
                        <select name="role" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                            <option value="dosen" @selected(old('role', $user->role) === 'dosen')>Dosen</option>
                            <option value="koordinator" @selected(old('role', $user->role) === 'koordinator')>Koordinator</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Status Akun</label>
                        <select name="is_active" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="1" @selected(old('is_active', $user->is_active ? '1' : '0') == '1')>Aktif</option>
                            <option value="0" @selected(old('is_active', $user->is_active ? '1' : '0') == '0')>Nonaktif</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Password Baru</label>
                        <input type="password" name="password" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="new-password">
                        <p class="mt-1 text-xs text-gray-500">Kosongkan jika tidak ingin mengubah password.</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="new-password">
                    </div>
                </div>
            </div>

            @include('admin.dosen.partials.kualifikasi', ['user' => $user])

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
                <a href="{{ route('admin.dosen.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</a>
            </div>
        </form>
    </div>
@endsection
