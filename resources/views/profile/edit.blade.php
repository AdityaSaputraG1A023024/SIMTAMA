@extends('layouts.sidebar')

@section('pageTitle', 'Profil Saya')

@section('navigation')
    @include($role . '.partials.navigation')
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    @if (session('status') === 'profile-updated')
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            Profil berhasil diperbarui.
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-medium">Perubahan belum tersimpan.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Pengaturan Profil</h1>
            <p class="text-sm text-gray-500">Kelola informasi akun dan data pribadi Anda.</p>
        </div>

        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
            {{ strtoupper($role) }}
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- LEFT -->
        <div class="lg:col-span-2 space-y-6">

            <!-- AKUN -->
            <form id="profile-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
                  class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                @csrf
                @method('patch')

                <div class="px-6 py-4 bg-gray-50 border-b">
                    <h2 class="font-semibold text-gray-800">Informasi Akun</h2>
                </div>

                <div class="p-6 space-y-6">

                    <!-- FOTO -->
                    <div class="flex flex-col sm:flex-row gap-4 items-center">
                        <x-user-avatar :user="$user" size="h-20 w-20" />

                        <div class="flex-1">
                            <input type="file" name="avatar"
                                   class="block w-full text-sm text-gray-600
                                   file:mr-4 file:py-2 file:px-4
                                   file:rounded-md file:border-0
                                   file:bg-blue-600 file:text-white
                                   hover:file:bg-blue-700">

                            @if($user->avatar)
                                <label class="flex items-center gap-2 mt-2 text-sm text-gray-600">
                                    <input type="checkbox" name="remove_avatar"
                                           class="rounded border-gray-300 text-red-600">
                                    Hapus foto
                                </label>
                            @endif
                        </div>
                    </div>

                    <!-- INPUT -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        <input type="text" name="name"
                               value="{{ old('name', $user->name) }}"
                               placeholder="Nama lengkap"
                               class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                        <input type="email" name="email"
                               value="{{ old('email', $user->email) }}"
                               placeholder="Email"
                               class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                        <input type="text" name="phone"
                               value="{{ old('phone', $user->phone) }}"
                               placeholder="Nomor HP"
                               class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                        <div class="flex items-center">
                            <span class="px-3 py-1 text-xs rounded-full font-medium
                                {{ $user->profile_completed ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                {{ $user->profile_completed ? 'Profil Lengkap' : 'Belum Lengkap' }}
                            </span>
                        </div>

                    </div>

                </div>

                <div class="px-6 py-4 bg-gray-50 text-right">
                    <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm">
                        Simpan Perubahan
                    </button>
                </div>
            </form>

            <!-- MAHASISWA -->
            @if($role === 'mahasiswa')
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="px-6 py-4 bg-gray-50 border-b">
                    <h2 class="font-semibold text-gray-800">Data Akademik</h2>
                </div>

                <div class="p-6 grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">NPM</p>
                        <p class="font-semibold">{{ $mahasiswa?->npm ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Angkatan</p>
                        <p>{{ $mahasiswa?->angkatan ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Jalur</p>
                        <p>{{ $mahasiswa?->jalur ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- DATA PRIBADI -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                <div class="px-6 py-4 bg-gray-50 border-b">
                    <h2 class="font-semibold text-gray-800">Data Pribadi</h2>
                </div>

                <div class="p-6 space-y-4">

                    <textarea name="alamat" form="profile-form"
                              class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500"
                              placeholder="Alamat">{{ old('alamat', $mahasiswa?->alamat) }}</textarea>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <input type="text" name="tempat_lahir" form="profile-form"
                               value="{{ old('tempat_lahir', $mahasiswa?->tempat_lahir) }}"
                               placeholder="Tempat lahir"
                               class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500">

                        <input type="date" name="tanggal_lahir" form="profile-form"
                               value="{{ old('tanggal_lahir', $mahasiswa?->tanggal_lahir?->format('Y-m-d')) }}"
                               class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500">
                    </div>

                    <select name="jenis_kelamin" form="profile-form"
                            class="w-full border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="L" @selected(old('jenis_kelamin', $mahasiswa?->jenis_kelamin) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $mahasiswa?->jenis_kelamin) === 'P')>Perempuan</option>
                    </select>

                    <button type="submit" form="profile-form" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm w-full sm:w-auto">
                        Simpan Data
                    </button>

                </div>
            </div>
            @endif

            <!-- PASSWORD -->
            <form method="POST" action="{{ route('password.update') }}"
                  class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                @csrf
                @method('put')

                <div class="px-6 py-4 bg-red-50 border-b">
                    <h2 class="font-semibold text-red-700">Ganti Password</h2>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">

                    <input type="password" name="current_password"
                           placeholder="Password lama"
                           class="border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-red-500">

                    <input type="password" name="password"
                           placeholder="Password baru"
                           class="border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-red-500">

                    <input type="password" name="password_confirmation"
                           placeholder="Konfirmasi password"
                           class="border border-gray-300 rounded-md p-2 text-sm focus:ring-2 focus:ring-red-500">

                </div>

                <div class="px-6 py-4 bg-gray-50 text-right">
                    <button class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm">
                        Update Password
                    </button>
                </div>
            </form>

        </div>

        <!-- RIGHT SIDEBAR -->
        <div>
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm sticky top-6">

                <div class="p-6 text-center border-b">
                    <x-user-avatar :user="$user" size="h-24 w-24" class="mx-auto mb-3"/>
                    <h3 class="font-semibold text-gray-900">{{ $user->name }}</h3>
                    <p class="text-sm text-gray-500">{{ $user->email }}</p>
                </div>

                <div class="p-6 text-sm space-y-3">

                    <div class="flex justify-between">
                        <span class="text-gray-500">Terdaftar</span>
                        <span>{{ $user->created_at->format('d M Y') }}</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-gray-500">Update</span>
                        <span>{{ $user->updated_at->diffForHumans() }}</span>
                    </div>

                    <div>
                        <p class="mb-1 text-gray-500">Progress</p>
                        <div class="w-full bg-gray-200 h-2 rounded-full">
                            <div class="bg-blue-600 h-2 rounded-full"
                                 style="width: {{ $user->profile_completed ? '100%' : '50%' }}"></div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

    </div>
</div>
@endsection
