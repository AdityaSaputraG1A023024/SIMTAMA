@extends('layouts.sidebar')

@section('pageTitle', 'Reassign Reviewer')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@php
    $sortDirection = $filters['sort_direction'] === 'asc' ? 'asc' : 'desc';
    $sortBy = $filters['sort_by'] ?: 'submitted_at';
    $sortableColumns = [
        'submitted_at' => 'Tanggal',
        'mahasiswa' => 'Nama',
        'npm' => 'NPM',
        'judul' => 'Judul',
        'kbk' => 'KBK',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Reassign Reviewer</h2>
            <p class="mt-1 text-gray-600">Daftar usulan yang membutuhkan reviewer baru. Usulan approved tidak tampil di sini.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total Data</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['total'] }}</p>
            </div>
            <div class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Waiting</p>
                <p class="mt-2 text-2xl font-bold text-amber-700">{{ $summary['waiting'] }}</p>
            </div>
            <div class="rounded-xl border border-green-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Done</p>
                <p class="mt-2 text-2xl font-bold text-green-700">{{ $summary['done'] }}</p>
            </div>
        </div>

        @include('koordinator.usulan.partials.table-toolbar', [
            'routeName' => 'koordinator.usulan.reassign',
            'filters' => $filters,
            'statusOptions' => $statusOptions,
            'perPageOptions' => $perPageOptions,
            'kbkOptions' => $kbkOptions,
            'withKbkFilter' => $withKbkFilter,
        ])

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="w-16 px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No</th>
                            @foreach ($sortableColumns as $key => $label)
                                @php
                                    $nextDirection = $sortBy === $key && $sortDirection === 'asc' ? 'desc' : 'asc';
                                @endphp
                                <th class="{{ in_array($key, ['submitted_at', 'npm'], true) ? 'w-40' : '' }} px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => $key, 'sort_direction' => $nextDirection]) }}" class="inline-flex items-center gap-1 hover:text-blue-600">
                                        {{ $label }}
                                        @if ($sortBy === $key)
                                            <span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th class="px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="w-36 px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="w-28 px-4 py-4 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($usulanList as $usulan)
                            @php
                                $rowNumber = ($usulanList->currentPage() - 1) * $usulanList->perPage() + $loop->iteration;
                                $tableStatus = $usulan->reassignTableStatus();
                            @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-4 text-sm text-gray-500">{{ $rowNumber }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-700">{{ optional($usulan->submitted_at)->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-4 font-semibold text-gray-900">{{ $usulan->mahasiswa->user->name }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-700">{{ $usulan->mahasiswa->npm }}</td>
                                <td class="px-4 py-4 text-sm font-medium text-gray-900">{{ $usulan->judul }}</td>
                                <td class="px-4 py-4 text-sm text-gray-700">
                                    <span>{{ $usulan->kbk->nama }}</span>
                                </td>
                                <td class="px-4 py-4 text-sm text-gray-700"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide {{ $usulan->mahasiswa->isJalurPublikasi() ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">{{ ucfirst($usulan->mahasiswa->jalur ?? 'belum') }}</span></td>
                                <td class="px-4 py-4">
                                    <div class="space-y-2">
                                        @include('koordinator.usulan.partials.status-badge', ['status' => $tableStatus])
                                        @if ($usulan->hasMultipleReassigns())
                                            <span class="block inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide text-orange-700">
                                                Reassign {{ $usulan->reviews()->whereIn('status_review', ['rejected', 'cancelled'])->count() }}x+
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <a href="{{ route('koordinator.usulan.show', $usulan) }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-sm text-gray-500">
                                    Tidak ada data reassign pada kriteria ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-4 py-4">
                {{ $usulanList->links() }}
            </div>
        </div>
    </div>
@endsection
