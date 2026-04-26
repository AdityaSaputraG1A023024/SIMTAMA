@extends('layouts.sidebar')

@section('pageTitle', 'Data Dosen')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@php
    $sortDirection = $filters['sort_direction'] === 'asc' ? 'asc' : 'desc';
    $sortBy = $filters['sort_by'] ?: 'name';
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Daftar Dosen</h2>
            <p class="mt-1 text-gray-600">Pantau beban reviewer, pembimbing, dan penguji seluruh dosen.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-3 lg:grid-cols-[minmax(0,1fr),224px,160px,auto] lg:items-end">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama, username, atau email dosen"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="w-full lg:w-56">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">KBK</label>
                    <select name="kbk_filter" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua KBK</option>
                        @foreach($kbkOptions as $kbk)
                            <option value="{{ $kbk->id }}" @selected((string) $filters['kbk_filter'] === (string) $kbk->id)>{{ $kbk->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full lg:w-40">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Rows</label>
                    <select name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($perPageOptions as $perPage)
                            <option value="{{ $perPage }}" @selected($filters['per_page'] === $perPage)>{{ $perPage }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('koordinator.dosen.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No</th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Avatar</th>
                            @php
                                $nameNextDirection = $sortBy === 'name' && $sortDirection === 'asc' ? 'desc' : 'asc';
                                $reviewerAktifNextDirection = $sortBy === 'reviewer_aktif' && $sortDirection === 'asc' ? 'desc' : 'asc';
                                $totalBebanNextDirection = $sortBy === 'total_beban' && $sortDirection === 'asc' ? 'desc' : 'asc';
                            @endphp
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'name', 'sort_direction' => $nameNextDirection]) }}" class="inline-flex items-center gap-1 hover:text-blue-600">
                                    Nama Dosen
                                    @if($sortBy === 'name')
                                        <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
                                    @endif
                                </a>
                            </th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'reviewer_aktif', 'sort_direction' => $reviewerAktifNextDirection]) }}" class="inline-flex items-center gap-1 hover:text-blue-600">
                                    Reviewer Aktif
                                    @if($sortBy === 'reviewer_aktif')
                                        <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
                                    @endif
                                </a>
                            </th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Reviewer Selesai</th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pembimbing Utama</th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pembimbing Pendamping</th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Penguji 1</th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Penguji 2</th>
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'total_beban', 'sort_direction' => $totalBebanNextDirection]) }}" class="inline-flex items-center gap-1 hover:text-blue-600">
                                    Total Beban
                                    @if($sortBy === 'total_beban')
                                        <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
                                    @endif
                                </a>
                            </th>
                            <th class="px-4 py-4 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($dosenList as $dosen)
                            @php
                                $totalBeban = $dosen->pembimbing_utama_count + $dosen->pembimbing_pendamping_count;
                            @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-4 text-sm text-gray-500">{{ ($dosenList->currentPage() - 1) * $dosenList->perPage() + $loop->iteration }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">
                                    <x-user-avatar :user="$dosen" size="h-10 w-10" text="text-sm" />
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-gray-900">{{ $dosen->name }}</p>
                                    <p class="mt-1 text-sm text-gray-500">{{ $dosen->username }}</p>
                                    <p class="text-sm text-gray-500">{{ $dosen->email }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm font-semibold text-gray-900">{{ $dosen->reviewer_aktif_count }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">{{ $dosen->reviewer_selesai_count }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">{{ $dosen->pembimbing_utama_count }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">{{ $dosen->pembimbing_pendamping_count }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">{{ $dosen->penguji_satu_count }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">{{ $dosen->penguji_dua_count }}</td>
                                <td class="px-4 py-4 text-sm font-semibold text-blue-700">{{ $totalBeban }}</td>
                                <td class="px-4 py-4 text-right">
                                    <a href="{{ route('koordinator.dosen.show', $dosen) }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-10 text-center text-sm text-gray-500">Tidak ada data dosen pada kriteria ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-4">
                {{ $dosenList->links() }}
            </div>
        </div>
    </div>
@endsection
