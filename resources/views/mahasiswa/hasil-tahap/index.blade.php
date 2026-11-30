@extends('layouts.sidebar')

@section('pageTitle', 'Hasil Tahap Tugas Akhir')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Hasil Tahap Tugas Akhir</h2>
            <p class="mt-1 text-sm text-slate-500">Daftar hasil akhir untuk setiap tahap yang sudah diputuskan penguji utama.</p>
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Judul Usulan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Diputuskan</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($hasilList as $hasil)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    {{ $service->stageLabel($hasil->tahap) }}
                                    @if(in_array($hasil->tahap, ['sidang', 'evaluasi_publikasi'], true) && $hasil->percobaan_ke)
                                        <p class="mt-1 text-xs text-slate-500">Percobaan ke-{{ $hasil->percobaan_ke }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-slate-900">{{ $hasil->usulanSkripsi?->judul ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $hasil->status === 'lulus' ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-rose-100 text-rose-700 ring-rose-200' }}">
                                        {{ $hasil->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $hasil->created_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }} WIB</td>
                                <td class="px-4 py-3 text-right text-sm">
                                    <a href="{{ route('mahasiswa.hasil-tahap.show', $hasil) }}" class="text-sky-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada hasil tahap yang dipublikasikan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $hasilList->links() }}
    </div>
@endsection
