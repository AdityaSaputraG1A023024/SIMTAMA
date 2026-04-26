@extends('layouts.sidebar')

@section('pageTitle', 'Manajemen Dosen & Koordinator')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Manajemen Dosen & Koordinator</h2>
                <p class="mt-1 text-gray-600">Kelola akun dosen dan koordinator serta perannya.</p>
            </div>
            <a href="{{ route('admin.dosen.create') }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Tambah Akun
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
                <div class="flex-1">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Nama, NIP, atau email"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="w-full md:w-44">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Peran</label>
                    <select name="role" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="all" @selected($filters['role'] === 'all')>Semua</option>
                        <option value="dosen" @selected($filters['role'] === 'dosen')>Dosen</option>
                        <option value="koordinator" @selected($filters['role'] === 'koordinator')>Koordinator</option>
                    </select>
                </div>
                <div class="w-full md:w-44">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Akun</label>
                    <select name="active" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="all" @selected($filters['active'] === 'all')>Semua</option>
                        <option value="active" @selected($filters['active'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['active'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="w-full md:w-40">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rows</label>
                    <select name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="10" @selected($filters['per_page'] === 10)>10</option>
                        <option value="25" @selected($filters['per_page'] === 25)>25</option>
                        <option value="50" @selected($filters['per_page'] === 50)>50</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('admin.dosen.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Foto</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Username</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Email</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Peran</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">KBK</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status Akun</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($userList as $user)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm">
                                    <x-user-avatar :user="$user" size="h-10 w-10" />
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <div class="font-semibold">{{ $user->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $user->phone ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $user->username }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $user->email }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $user->role === 'koordinator' ? 'bg-indigo-100 text-indigo-700 ring-indigo-200' : 'bg-blue-100 text-blue-700 ring-blue-200' }}">
                                        {{ $user->role === 'koordinator' ? 'koordinator' : 'dosen' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $user->kbk?->nama ?? 'Belum ditetapkan' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $user->is_active ? 'bg-green-100 text-green-700 ring-green-200' : 'bg-gray-100 text-gray-700 ring-gray-200' }}">
                                        {{ $user->is_active ? 'aktif' : 'nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.dosen.show', $user) }}" class="text-blue-600 hover:underline">Lihat</a>
                                        <a href="{{ route('admin.dosen.edit', $user) }}" class="text-blue-600 hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('admin.dosen.destroy', $user) }}" onsubmit="return confirm('Hapus akun ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:underline" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data dosen atau koordinator.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $userList->links() }}
    </div>
@endsection
