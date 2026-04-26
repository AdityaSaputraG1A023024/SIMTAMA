@extends('layouts.sidebar')

@section('pageTitle', 'Validasi Sempro')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php
    $statusOptions = ['all' => 'Semua', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    $jalurLabels = [
        'reguler' => 'Reguler',
        'publikasi' => 'Publikasi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Validasi Berkas Sempro</h2>
            <p class="mt-1 text-gray-600">Daftar mahasiswa yang sudah mengajukan berkas sempro.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-4 md:grid-cols-2 xl:grid-cols-8">
                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama atau NPM" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status</label>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sort By</label>
                    <select name="sort_by" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="name" @selected($filters['sort_by'] === 'name')>Nama</option>
                        <option value="npm" @selected($filters['sort_by'] === 'npm')>NPM</option>
                        <option value="updated_at" @selected($filters['sort_by'] === 'updated_at')>Tanggal Upload</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Arah</label>
                    <select name="sort_direction" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="asc" @selected($filters['sort_direction'] === 'asc')>ASC</option>
                        <option value="desc" @selected($filters['sort_direction'] === 'desc')>DESC</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rows</label>
                    <select name="per_page" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach([10,25,50] as $opt)
                            <option value="{{ $opt }}" @selected($filters['per_page'] == $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 xl:col-span-8 flex items-center gap-3">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('admin.pendaftaran.sempro.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pending</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Approved</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Rejected</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($mahasiswaList as $item)
                            @php
                                $rowNumber = ($mahasiswaList->firstItem() ?? 1) + $loop->index;
                                $finalStatus = $item->sempro_rejected > 0 ? 'rejected' : ($item->sempro_pending > 0 ? 'pending' : 'approved');
                                $statusLabel = ucfirst($finalStatus);
                                $jalurLabel = $jalurLabels[$item->jalur] ?? '-';
                            @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $rowNumber }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $item->latest_sempro_uploaded_at ? \Illuminate\Support\Carbon::parse($item->latest_sempro_uploaded_at)->format('d-m-Y') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $item->user?->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item->npm }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jalurLabel }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item->sempro_pending }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item->sempro_approved }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item->sempro_rejected }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset
                                        @if($finalStatus === 'approved') bg-green-100 text-green-700 ring-green-200
                                        @elseif($finalStatus === 'rejected') bg-red-100 text-red-700 ring-red-200
                                        @else bg-amber-100 text-amber-700 ring-amber-200 @endif">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <a href="{{ route('admin.pendaftaran.sempro.show', $item) }}" class="text-blue-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan sempro.</td>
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
