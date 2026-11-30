@extends('layouts.sidebar')

@section('pageTitle', 'Penilaian Tahap Tugas Akhir')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@php
    $tahapOptions = [
        '' => 'Semua Tahap',
        'sempro' => 'Sempro',
        'semhas' => 'Semhas',
        'sidang' => 'Sidang',
        'evaluasi_publikasi' => 'Evaluasi Publikasi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Penilaian Tahap Tugas Akhir</h2>
            <p class="mt-1 text-sm text-slate-500">Daftar mahasiswa yang menunggu penilaian atau finalisasi pada tahap tugas akhir.</p>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <form method="GET" class="grid gap-3 md:grid-cols-[minmax(0,1fr),220px,auto] md:items-end">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama, NPM, atau judul usulan" class="w-full rounded-lg border-slate-300 text-sm focus:border-sky-500 focus:ring-sky-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap</label>
                    <select name="tahap" class="w-full rounded-lg border-slate-300 text-sm focus:border-sky-500 focus:ring-sky-500">
                        @foreach($tahapOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['tahap'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Terapkan</button>
                    <a href="{{ route('dosen.penilaian-tahap.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">No</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">NPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Judul</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Peran</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status Penilaian</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status Akhir</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($jadwalList as $index => $jadwal)
                            @php
                                $hasil = $service->resultForJadwal($jadwal);
                                $myAssignment = $jadwal->penilaianTahap->firstWhere('dosen_id', auth()->id());
                                $isUtama = $myAssignment?->peran === \App\Models\PenilaianTahap::ROLE_PENGUJI_1;
                                $peranLabel = $myAssignment?->peranLabel() ?? '-';
                                $currentAttempt = $jadwal->jenis === 'sidang'
                                    ? $service->attemptNumberForJadwal($jadwal)
                                    : $service->currentAttempt($jadwal->usulanSkripsi, $jadwal->jenis);
                                $canOpenResult = $jadwal->jenis === 'semhas'
                                    ? $hasil !== null
                                    : $isUtama;
                            @endphp
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    {{ $jadwal->tanggal?->locale('id')->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}
                                    @if(in_array($jadwal->jenis, ['sidang', 'evaluasi_publikasi'], true) && $currentAttempt)
                                        <p class="mt-1 text-xs text-slate-500">
                                            Percobaan ke-{{ $currentAttempt }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $service->stageLabel($jadwal->jenis) }}</td>
                                <td class="px-4 py-3 text-sm font-semibold text-slate-900">{{ $jadwal->mahasiswa?->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $jadwal->mahasiswa?->npm ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $jadwal->usulanSkripsi?->judul ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $peranLabel }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="{{ $jadwal->penilaianStatusBadgeClass() }}">
                                        {{ strtoupper($jadwal->penilaianStatusLabel()) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if($hasil)
                                        @php
                                            $hasilBadgeClass = match ($hasil->status) {
                                                'lulus' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                                                'gagal' => 'bg-rose-100 text-rose-700 ring-rose-200',
                                                default => 'bg-slate-100 text-slate-700 ring-slate-200',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $hasilBadgeClass }}">
                                            {{ strtoupper($hasil->status) }}
                                        </span>
                                        @if(in_array($hasil->tahap, ['sidang', 'evaluasi_publikasi'], true) && $hasil->percobaan_ke)
                                            <p class="mt-1 text-xs text-slate-500">Percobaan ke-{{ $hasil->percobaan_ke }}</p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-amber-700 ring-1 ring-inset ring-amber-200">
                                            Belum Final
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('dosen.penilaian-tahap.edit', ['tahap' => $jadwal->jenis, 'usulan' => $jadwal->usulanSkripsi, 'jadwal' => $jadwal->id]) }}" class="rounded-lg border border-sky-200 px-3 py-2 font-semibold text-sky-700 hover:bg-sky-50">
                                            Input Nilai
                                        </a>
                                        @if($canOpenResult)
                                            <a href="{{ route('dosen.hasil-tahap.show', ['tahap' => $jadwal->jenis, 'usulan' => $jadwal->usulanSkripsi, 'jadwal' => $jadwal->id]) }}" class="rounded-lg bg-sky-600 px-3 py-2 font-semibold text-white hover:bg-sky-700">
                                                {{ $jadwal->jenis === 'semhas' ? 'Lihat Hasil' : 'Finalisasi' }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada data tahap tugas akhir untuk Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
