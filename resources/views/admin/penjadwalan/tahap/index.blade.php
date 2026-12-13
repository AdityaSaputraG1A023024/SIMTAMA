@extends('layouts.sidebar')

@section('pageTitle', "Penjadwalan {$label}")

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php
    $jalurLabels = [
        'reguler' => 'Reguler',
        'publikasi' => 'Publikasi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Penjadwalan {{ $label }}</h2>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <form method="GET" class="grid gap-3 lg:grid-cols-[minmax(0,1fr),180px,180px,auto] lg:items-end">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama atau NPM" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No.</th>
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
                        @forelse($mahasiswaList as $item)
                            @php
                                $jadwal = $jadwalMap->get($item->id);
                                $status = $jadwal?->status ?? 'pending';
                                $jalurLabel = $jalurLabels[$item->jalur] ?? '-';
                            @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $item->latest_uploaded_at ? \Illuminate\Support\Carbon::parse($item->latest_uploaded_at)->locale('id')->translatedFormat('l, d M Y') : 'Belum ditetapkan' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $item->user?->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $item->npm }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jalurLabel }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $jadwal?->tanggal?->locale('id')->translatedFormat('l, d M Y') ?? 'Belum ditetapkan' }}
                                    @if($jadwal?->attempt_ke > 1)
                                        <p class="mt-1 text-xs text-gray-500">Percobaan ke-{{ $jadwal->attempt_ke }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    @if($jadwal?->jam_mulai)
                                        {{ $jadwal->jam_mulai->format('H:i') }}{{ $jadwal->jam_selesai ? ' - ' . $jadwal->jam_selesai->format('H:i') : '' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal?->ruang ?? 'Belum ditetapkan' }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ $jadwal?->statusBadgeClass() ?? 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-slate-100 text-slate-700 ring-slate-200' }}">
                                        {{ $jadwal?->statusLabel() ?? 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    @if($status === \App\Models\JadwalPendaftaran::STATUS_SCHEDULED)
                                        <span class="text-gray-500">Selesai</span>
                                    @else
                                        <a href="{{ route("admin.penjadwalan.{$slug}.edit", $item) }}" class="text-blue-600 hover:underline">
                                            {{ $status === 'pending' ? 'Atur Jadwal' : 'Edit Jadwal' }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada mahasiswa yang siap dijadwalkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
