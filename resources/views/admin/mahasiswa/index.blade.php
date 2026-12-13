@extends('layouts.sidebar')

@section('pageTitle', 'Manajemen Mahasiswa')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Manajemen Mahasiswa</h2>
                <p class="mt-1 text-gray-600">Kelola data mahasiswa dan status akun dari satu halaman.</p>
            </div>
            <a href="{{ route('admin.mahasiswa.create') }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Tambah Mahasiswa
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
                        placeholder="Nama, NPM, atau email"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="w-full md:w-44">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Akun</label>
                    <select name="active" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="all" @selected($filters['active'] === 'all')>Semua</option>
                        <option value="active" @selected($filters['active'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['active'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="w-full md:w-52">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Eligibility</label>
                    <select name="eligibility" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="all" @selected($filters['eligibility'] !== 'menunggu')>Semua</option>
                        <option value="menunggu" @selected($filters['eligibility'] === 'menunggu')>Menunggu verifikasi ({{ $jumlahMenunggu }})</option>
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
                    <a href="{{ route('admin.mahasiswa.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Foto</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Angkatan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status Akun</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Dosen PA</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($mahasiswaList as $mahasiswa)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm">
                                    <x-user-avatar :user="$mahasiswa->user" size="h-10 w-10" />
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <div class="font-semibold">{{ $mahasiswa->user->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $mahasiswa->user->email }}</div>
                                    @if($mahasiswa->eligible_checked_at && !$mahasiswa->eligibility_verified_at)
                                        <span class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Menunggu verifikasi eligibility</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->npm }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->angkatan }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->jalur ? ucfirst($mahasiswa->jalur) : '-' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $mahasiswa->user->is_active ? 'bg-green-100 text-green-700 ring-green-200' : 'bg-gray-100 text-gray-700 ring-gray-200' }}">
                                        {{ $mahasiswa->user->is_active ? 'aktif' : 'nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $mahasiswa->dosenPA?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.mahasiswa.show', $mahasiswa) }}" class="text-blue-600 hover:underline">Lihat</a>
                                        <a href="{{ route('admin.mahasiswa.edit', $mahasiswa) }}" class="text-blue-600 hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('admin.mahasiswa.destroy', $mahasiswa) }}" onsubmit="return confirm('Hapus mahasiswa ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:underline" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data mahasiswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $mahasiswaList->links() }}
    </div>
@endsection
