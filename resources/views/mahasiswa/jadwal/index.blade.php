@extends('layouts.sidebar')

@section('pageTitle', 'Jadwal Saya')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@php
    $jenisLabels = [
        'sempro' => 'Sempro',
        'semhas' => 'Semhas',
        'sidang' => 'Sidang',
        'evaluasi_publikasi' => 'Evaluasi Publikasi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Jadwal Saya</h2>
            <p class="mt-1 text-gray-600">Jadwal yang sudah ditetapkan oleh admin.</p>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jadwal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jam</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Ruang</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($jadwalList as $jadwal)
                            @php($isUnread = in_array($jadwal->id, $unreadIds, true))
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">{{ ($jadwalList->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $jenisLabels[$jadwal->jenis] ?? $jadwal->jenis }}
                                    @if(in_array($jadwal->jenis, ['sidang', 'evaluasi_publikasi'], true) && $jadwal->attempt_ke)
                                        <p class="mt-1 text-xs text-gray-500">Percobaan ke-{{ $jadwal->attempt_ke }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->tanggal?->translatedFormat('d M Y') ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    @if($jadwal->jam_mulai)
                                        {{ $jadwal->jam_mulai->format('H:i') }}{{ $jadwal->jam_selesai ? ' - ' . $jadwal->jam_selesai->format('H:i') : '' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->ruang ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="flex flex-wrap gap-2">
                                        <span class="{{ $jadwal->statusBadgeClass() }}">{{ $jadwal->statusLabel() }}</span>
                                        @if($isUnread)
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset bg-amber-100 text-amber-700 ring-amber-200">Baru/Diubah</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <a href="{{ route('mahasiswa.jadwal.show', $jadwal) }}" class="text-blue-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada jadwal yang ditetapkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $jadwalList->links() }}
    </div>
@endsection
