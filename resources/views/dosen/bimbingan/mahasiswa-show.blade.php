@extends('layouts.sidebar')

@section('pageTitle', 'Detail Bimbingan Mahasiswa')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@php
    $statusOptions = ['all' => 'Semua', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ $mahasiswa->user->name }}</h2>
                <p class="mt-1 text-sm text-gray-600">NPM {{ $mahasiswa->npm }}</p>
            </div>
            <div class="flex flex-col items-end gap-2 sm:flex-row sm:items-center">
                <a href="{{ route('dosen.bimbingan.hasil-tahap.show', $assignedUsulan) }}" class="rounded-lg border border-sky-200 px-4 py-2 text-sm font-semibold text-sky-700 hover:bg-sky-50">
                    Lihat Hasil Tahap
                </a>
                <a href="{{ route('dosen.bimbingan.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari topik atau hasil" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status</label>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wider text-gray-500">Rows</label>
                    <select name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-500 focus:ring-green-500">
                        @foreach([10,25,50] as $opt)
                            <option value="{{ $opt }}" @selected($filters['per_page'] == $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 xl:col-span-6 flex items-center gap-3">
                    <button class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Terapkan</button>
                    <a href="{{ route('dosen.bimbingan.mahasiswa.show', $mahasiswa) }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Topik</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Catatan</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($bimbinganList as $item)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">{{ optional($item->tanggal_bimbingan)->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <div class="font-semibold">{{ $item->topik }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset
                                        @if($item->status === 'approved') bg-green-100 text-green-700 ring-green-200
                                        @elseif($item->status === 'rejected') bg-red-100 text-red-700 ring-red-200
                                        @else bg-amber-100 text-amber-700 ring-amber-200 @endif">
                                        {{ $item->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item->catatan_dosen ?? '-' }}</td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <a href="{{ route('dosen.bimbingan.show', $item) }}" class="text-green-700 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada bimbingan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-4">
                {{ $bimbinganList->links() }}
            </div>
        </div>
    </div>
@endsection
