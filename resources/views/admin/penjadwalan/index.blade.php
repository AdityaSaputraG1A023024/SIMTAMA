@extends('layouts.sidebar')

@section('pageTitle', 'Lihat Jadwal')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php
    $jenisOptions = [
        'all' => 'Semua',
        'sempro' => 'Sempro',
        'semhas' => 'Semhas',
        'sidang' => 'Sidang',
        'evaluasi_publikasi' => 'Evaluasi Publikasi',
    ];
    $jalurLabels = [
        'reguler' => 'Reguler',
        'publikasi' => 'Publikasi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Lihat Jadwal</h2>
            <p class="mt-1 text-gray-600">Daftar semua jadwal yang sudah diterbitkan dan siap dipantau atau dicetak.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-3 lg:grid-cols-[minmax(0,1fr),180px,180px,160px,auto] lg:items-end">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Nama mahasiswa, NPM, atau judul"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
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
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jenis</label>
                    <select name="jenis" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($jenisOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['jenis'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('admin.penjadwalan.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                    <a href="{{ route('admin.penjadwalan.print', request()->only(['search', 'jenis', 'date_from', 'date_to'])) }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                        Print PDF
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No.</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jadwal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jam</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Ruang</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($jadwalList as $jadwal)
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">{{ ($jadwalList->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-gray-100 text-gray-700 ring-gray-200">
                                        {{ $jenisOptions[$jadwal->jenis] ?? $jadwal->jenis }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->scheduled_at?->locale('id')->translatedFormat('l, d M Y') ?? 'Belum ditetapkan' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $jadwal->mahasiswa?->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->mahasiswa?->npm ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jalurLabels[$jadwal->mahasiswa?->jalur] ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->tanggal?->locale('id')->translatedFormat('l, d M Y') ?? 'Belum ditetapkan' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    @if($jadwal->jam_mulai)
                                        {{ $jadwal->jam_mulai->format('H:i') }}{{ $jadwal->jam_selesai ? ' - ' . $jadwal->jam_selesai->format('H:i') : '' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->ruang ?? 'Belum ditetapkan' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="{{ $jadwal->statusBadgeClass() }}">{{ $jadwal->statusLabel() }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <a href="{{ match($jadwal->jenis) {
                                        'sempro' => route('admin.penjadwalan.sempro.edit', $jadwal->mahasiswa_id),
                                        'semhas' => route('admin.penjadwalan.semhas.edit', $jadwal->mahasiswa_id),
                                        'sidang' => route('admin.penjadwalan.sidang.edit', $jadwal->mahasiswa_id),
                                        'evaluasi_publikasi' => route('admin.penjadwalan.evaluasi-publikasi.edit', $jadwal->mahasiswa_id),
                                        default => '#',
                                    } }}" class="text-blue-600 hover:underline">View Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada jadwal yang diterbitkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $jadwalList->links() }}
    </div>
@endsection
