@extends('layouts.sidebar')

@section('pageTitle', 'Monitoring Tahap')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php
    $tahapOptions = [
        '' => 'Semua Tahap',
        'sempro' => 'Sempro',
        'semhas' => 'Semhas',
        'sidang' => 'Sidang',
        'evaluasi_publikasi' => 'Sidang Publikasi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Monitoring Penilaian Tahap</h2>
            <p class="mt-1 text-sm text-slate-500">Admin hanya memantau progres penilaian dan finalisasi, tanpa akses untuk menilai atau mengubah hasil.</p>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <form method="GET" class="grid gap-3 md:grid-cols-[minmax(0,1fr),220px,auto] md:items-end">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pencarian</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama, NPM, atau judul usulan" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap</label>
                    <select name="tahap" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach($tahapOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['tahap'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan</button>
                    <a href="{{ route('admin.monitoring-tahap.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Penguji</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Progres</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Hasil Akhir</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($jadwalList as $jadwal)
                            @php
                                $penilaian = $jadwal->penilaianTahap;
                                $hasil = $service->resultForJadwal($jadwal);
                                $submittedCount = $penilaian->whereNotNull('submitted_at')->count();
                                $totalCount = max($penilaian->count(), 4);
                            @endphp
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <p class="text-sm font-semibold text-slate-900">{{ $jadwal->mahasiswa?->user?->name ?? '-' }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $jadwal->mahasiswa?->npm ?? '-' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $jadwal->usulanSkripsi?->judul ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    {{ $service->stageLabel($jadwal->jenis) }}
                                    @if($jadwal->attempt_ke > 1)
                                        <p class="mt-1 text-xs text-slate-500">Percobaan ke-{{ $jadwal->attempt_ke }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    <p>{{ $jadwal->usulanSkripsi?->penguji1?->name ?? '-' }}</p>
                                    <p class="mt-1">{{ $jadwal->usulanSkripsi?->penguji2?->name ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    <p>{{ $submittedCount }}/{{ $totalCount }} dosen sudah menilai</p>
                                    @if($submittedCount < $totalCount)
                                        <span class="mt-2 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-amber-700 ring-1 ring-inset ring-amber-200">
                                            Belum lengkap
                                        </span>
                                    @else
                                        <span class="mt-2 inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                            Lengkap
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if($hasil)
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $hasil->status === 'lulus' ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-rose-100 text-rose-700 ring-rose-200' }}">
                                            {{ $hasil->keputusanLabel() }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700 ring-1 ring-inset ring-slate-200">
                                            Belum final
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ $hasil?->catatan ?: '-' }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if($hasil)
                                        <a href="{{ route('admin.monitoring-tahap.show', $hasil) }}" class="inline-flex items-center rounded-lg border border-blue-200 px-3 py-2 font-semibold text-blue-700 hover:bg-blue-50">
                                            Lihat Detail
                                        </a>
                                    @else
                                        <span class="text-slate-400">Belum tersedia</span>
                                    @endif
                                    @if($jadwal->bisaDicatatPelaksanaannya())
                                        <a href="{{ route('admin.pelaksanaan.edit', $jadwal) }}" class="mt-3 block font-semibold text-blue-700 hover:underline">Catatan pelaksanaan</a>
                                        @if(!$jadwal->pelaksanaan)
                                            <p class="mt-1 text-xs text-slate-500">Belum diisi</p>
                                        @elseif($jadwal->pelaksanaan->kekurangan())
                                            <p class="mt-1 text-xs font-medium text-amber-700">Belum sesuai panduan</p>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada data monitoring tahap.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $jadwalList->links() }}
    </div>
@endsection
