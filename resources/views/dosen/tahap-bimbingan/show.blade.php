@extends('layouts.sidebar')

@section('pageTitle', 'Hasil Tahap Mahasiswa Bimbingan')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ $usulan->mahasiswa->user->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $usulan->mahasiswa->npm }} | {{ $usulan->judul }}</p>
                <p class="mt-1 text-sm text-slate-500">
                    PU: {{ $usulan->pembimbingUtama?->name ?? '-' }} | PP: {{ $usulan->pembimbingPendamping?->name ?? '-' }}
                </p>
                <p class="mt-1 text-sm text-sky-700">
                    Jalur {{ ucfirst($usulan->jalur ?? 'belum ditetapkan') }}. Tahap yang ditampilkan disesuaikan dengan jalur mahasiswa.
                </p>
            </div>
            <a href="{{ route('dosen.bimbingan.mahasiswa.show', $usulan->mahasiswa_id) }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Kembali ke Bimbingan
            </a>
        </div>

        @if($stageOptions === [])
            <section class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                <h3 class="text-base font-semibold text-slate-900">Jalur mahasiswa belum ditetapkan</h3>
                <p class="mt-2 text-sm text-slate-500">Tahap hasil belum dapat ditampilkan karena jalur usulan ini belum valid.</p>
            </section>
        @else
            @foreach($stageOptions as $stage)
                @php
                    $stagePenilaian = $usulan->penilaianTahap->where('created_from_jadwal_id', $jadwalMap->get($stage)?->id)->sortBy('peran')->values();
                    $hasil = $usulan->hasilTahap->where('tahap', $stage)->sortByDesc('percobaan_ke')->sortByDesc('id')->first();
                    $jadwal = $jadwalMap->get($stage);
                @endphp
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-slate-900">{{ $service->stageLabel($stage) }}</h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    Jadwal: {{ $jadwal?->tanggal?->locale('id')->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}{{ $jadwal?->attempt_ke > 1 ? " (percobaan ke-{$jadwal->attempt_ke})" : '' }}
                                </p>
                            </div>
                            <div class="text-sm">
                                @if($hasil)
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $hasil->status === 'lulus' ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-rose-100 text-rose-700 ring-rose-200' }}">
                                        {{ $hasil->keputusanLabel() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700 ring-1 ring-inset ring-slate-200">
                                        Belum final
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-6 px-4 py-4 sm:px-6 lg:grid-cols-[minmax(0,1.2fr),360px]">
                        <div class="space-y-3">
                            @forelse($stagePenilaian as $item)
                                <div class="rounded-lg border border-slate-200 px-4 py-3">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">{{ $item->dosen?->name ?? '-' }}</p>
                                            <p class="mt-1 text-xs uppercase tracking-wide text-slate-500">{{ $item->peranLabel() }}</p>
                                        </div>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $item->submitted_at ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-amber-100 text-amber-700 ring-amber-200' }}">
                                            {{ $item->submitted_at ? ($item->status ?? 'catatan') : 'belum isi' }}
                                        </span>
                                    </div>
                                    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $item->catatan ?: 'Belum ada catatan.' }}</p>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-sm text-slate-500">
                                    Belum ada data penilaian untuk tahap ini.
                                </div>
                            @endforelse
                        </div>

                        <aside class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-4">
                            <h4 class="text-sm font-semibold text-slate-900">Hasil Akhir</h4>
                            @if($hasil)
                                <p class="mt-3 text-sm text-slate-700">Status: <strong>{{ $hasil->keputusanLabel() }}</strong></p>
                                @if($hasil->percobaan_ke)
                                    <p class="mt-1 text-sm text-slate-700">Percobaan ke-{{ $hasil->percobaan_ke }}</p>
                                @endif
                                <p class="mt-1 text-sm text-slate-700">Diputuskan oleh {{ $hasil->penentu?->name ?? '-' }}</p>
                                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $hasil->catatan ?: 'Tidak ada catatan tambahan.' }}</p>
                            @include('partials.revisi-tahap', ['hasil' => $hasil])
                            @else
                                <p class="mt-3 text-sm text-slate-500">Belum ada hasil akhir untuk tahap ini.</p>
                            @endif
                        </aside>
                    </div>
                </section>
            @endforeach
        @endif
    </div>
@endsection
