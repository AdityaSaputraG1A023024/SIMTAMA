@extends('layouts.sidebar')

@section('pageTitle', 'Progress Mahasiswa')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@php
    $toneClasses = [
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-200',
        'sky' => 'bg-sky-100 text-sky-700 ring-sky-200',
        'indigo' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',
        'amber' => 'bg-amber-100 text-amber-700 ring-amber-200',
        'emerald' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'rose' => 'bg-rose-100 text-rose-700 ring-rose-200',
        'blue' => 'bg-blue-100 text-blue-700 ring-blue-200',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Daftar Mahasiswa</h2>
            <p class="mt-1 text-gray-600">Pantau progress mahasiswa dari usulan skripsi sampai tahapan pendaftaran dan jadwal.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-3 lg:grid-cols-[minmax(0,1fr),190px,208px,128px,auto] lg:items-end">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama, NPM, atau email"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="w-full lg:w-48">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Jalur</label>
                    <select name="jalur" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($jalurOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['jalur'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full lg:w-52">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Progress</label>
                    <select name="progress" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($progressOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['progress'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full lg:w-32">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Rows</label>
                    <select name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($perPageOptions as $perPage)
                            <option value="{{ $perPage }}" @selected($filters['per_page'] === $perPage)>{{ $perPage }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('koordinator.mahasiswa.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Avatar</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Angkatan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Progress Saat Ini</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Usulan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Bimbingan</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($mahasiswaList as $mahasiswa)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ ($mahasiswaList->firstItem() ?? 1) + $loop->index }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <x-user-avatar :user="$mahasiswa->user" size="h-10 w-10" text="text-sm" />
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <div class="font-semibold">{{ $mahasiswa->user->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $mahasiswa->user->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->npm }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->angkatan }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->jalur ? ucfirst($mahasiswa->jalur) : 'Belum pilih' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $toneClasses[$mahasiswa->progress_stage['tone']] ?? $toneClasses['gray'] }}">
                                        {{ $mahasiswa->progress_stage['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->usulan_total_count }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $mahasiswa->bimbingan_total_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('koordinator.mahasiswa.show', $mahasiswa) }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada data mahasiswa yang sesuai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-4">
                {{ $mahasiswaList->links() }}
            </div>
        </div>
    </div>
@endsection
