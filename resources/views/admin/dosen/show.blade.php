@extends('layouts.sidebar')

@section('pageTitle', 'Detail Dosen & Koordinator')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Detail Dosen & Koordinator</h2>
            <p class="mt-1 text-gray-600">Informasi lengkap {{ $user->name }}</p>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="mb-6 flex items-end gap-4">
                    <x-user-avatar :user="$user" size="h-20 w-20" text="text-lg" />
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $user->name }}</h3>
                        <p class="text-sm text-gray-500">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Username</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $user->username }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Peran</label>
                            <p class="mt-1">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $user->role === 'koordinator' ? 'bg-indigo-100 text-indigo-700 ring-indigo-200' : 'bg-blue-100 text-blue-700 ring-blue-200' }}">
                                    {{ $user->role === 'koordinator' ? 'koordinator' : 'dosen' }}
                                </span>
                            </p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nomor HP</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $user->phone ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">KBK</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $user->kbk?->nama ?? 'Belum ditetapkan' }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Kualifikasi</label>
                            <p class="mt-1 text-sm font-medium text-gray-900">{{ $user->kualifikasiLabel() }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Akun</label>
                            <p class="mt-1">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $user->is_active ? 'bg-green-100 text-green-700 ring-green-200' : 'bg-gray-100 text-gray-700 ring-gray-200' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.dosen.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
                <a href="{{ route('admin.dosen.edit', $user) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Edit</a>
            </div>
        </div>
    </div>
@endsection
