@extends('layouts.sidebar')

@section('pageTitle', 'Jadwal')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@php
    $jenisLabels = [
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
            <h2 class="text-2xl font-bold text-gray-900">Jadwal</h2>
            <p class="mt-1 text-gray-600">Jadwal yang melibatkan Anda sebagai pembimbing/penguji.</p>
        </div>

        <div class="toolbar-card">
            <form method="GET" class="toolbar-grid">
                <div class="md:col-span-2">
                    <label for="search" class="field-label">Pencarian</label>
                    <input
                        id="search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Cari mahasiswa, NPM, judul, atau ruang"
                        class="field-input">
                </div>
                <div>
                    <label for="jenis" class="field-label">Jenis</label>
                    <select id="jenis" name="jenis" class="field-input">
                        <option value="all" @selected($filters['jenis'] === 'all')>Semua Jenis</option>
                        @foreach($jenisLabels as $value => $label)
                            <option value="{{ $value }}" @selected($filters['jenis'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="field-label">Status</label>
                    <select id="status" name="status" class="field-input">
                        <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                        @foreach(\App\Models\JadwalPendaftaran::userVisibleStatuses() as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \App\Models\JadwalPendaftaran::statusOptions()[$status] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_from" class="field-label">Dari Tanggal</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="field-input">
                </div>
                <div>
                    <label for="date_to" class="field-label">Sampai Tanggal</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="field-input">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                    <a href="{{ route('dosen.jadwal.index') }}" class="btn btn-secondary">Reset</a>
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
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jalur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Role (Dosen)</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jadwal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jam</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Ruang</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($jadwalList as $jadwal)
                            @php
                                $isUnread = in_array($jadwal->id, $unreadIds, true);
                                $dosenRoles = collect([
                                    $jadwal->usulanSkripsi?->pembimbing_utama_id === auth()->id() ? 'Pembimbing Utama' : null,
                                    $jadwal->usulanSkripsi?->pembimbing_pendamping_id === auth()->id() ? 'Pembimbing Pendamping' : null,
                                    $jadwal->usulanSkripsi?->penguji_1_id === auth()->id() ? 'Penguji 1' : null,
                                    $jadwal->usulanSkripsi?->penguji_2_id === auth()->id() ? 'Penguji 2' : null,
                                ])->filter()->implode(', ');
                            @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-700">{{ ($jadwalList->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jenisLabels[$jadwal->jenis] ?? $jadwal->jenis }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $jadwal->mahasiswa?->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jadwal->mahasiswa?->npm ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $jalurLabels[$jadwal->mahasiswa?->jalur] ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $dosenRoles !== '' ? $dosenRoles : '-' }}</td>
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
                                    <a href="{{ route('dosen.jadwal.show', $jadwal) }}" class="text-blue-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada jadwal yang ditetapkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $jadwalList->links() }}
    </div>
@endsection
