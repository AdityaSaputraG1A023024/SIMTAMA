@extends('layouts.sidebar')

@section('pageTitle', 'Detail Hasil Tahap')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Hasil {{ $stageLabel }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $hasilTahap->usulanSkripsi?->judul ?? '-' }}</p>
                @if($hasilTahap->percobaan_ke)
                    <p class="mt-1 text-sm font-medium text-sky-700">Percobaan ke-{{ $hasilTahap->percobaan_ke }}</p>
                @endif
            </div>
            <a href="{{ route('mahasiswa.hasil-tahap.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Kembali
            </a>
        </div>

        <section class="grid gap-6 xl:grid-cols-[minmax(0,1.1fr),380px]">
            <div class="space-y-6">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                        <h3 class="text-base font-semibold text-slate-900">Catatan Penguji</h3>
                    </div>
                    <div class="divide-y divide-slate-200">
                        @forelse($penilaianList as $item)
                            <div class="px-4 py-4 sm:px-6">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $item->dosen?->name ?? '-' }}</p>
                                        <p class="mt-1 text-xs uppercase tracking-wide text-slate-500">{{ $item->peranLabel() }}</p>
                                    </div>
                                    @if($item->submitted_at)
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $item->status === 'gagal' ? 'bg-rose-100 text-rose-700 ring-rose-200' : 'bg-emerald-100 text-emerald-700 ring-emerald-200' }}">
                                            {{ $item->status ?? 'catatan' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700 ring-1 ring-inset ring-slate-200">
                                            Belum isi
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $item->catatan ?: 'Belum ada catatan.' }}</p>
                            </div>
                        @empty
                            <div class="px-4 py-8 text-sm text-slate-500">Belum ada data penilaian yang bisa ditampilkan.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <aside class="rounded-xl border border-slate-200 bg-white p-4">
                <h3 class="text-base font-semibold text-slate-900">Keputusan Akhir</h3>
                <div class="mt-4 space-y-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</p>
                        <span class="mt-2 inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $hasilTahap->status === 'lulus' ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-rose-100 text-rose-700 ring-rose-200' }}">
                            {{ $hasilTahap->keputusanLabel() }}
                        </span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diputuskan Oleh</p>
                        <p class="mt-1 text-sm text-slate-800">{{ $hasilTahap->penentu?->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu Keputusan</p>
                        <p class="mt-1 text-sm text-slate-800">{{ $hasilTahap->created_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }} WIB</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan Akhir</p>
                        <p class="mt-1 text-sm leading-6 text-slate-700">{{ $hasilTahap->catatan ?: 'Tidak ada catatan tambahan.' }}</p>
                    </div>
                    <div>
                        @include('partials.revisi-tahap', ['hasil' => $hasilTahap])
                    </div>
                </div>

                @if($bisaUnggahRevisi)
                    <form method="POST" action="{{ route('mahasiswa.revisi.store', $hasilTahap) }}" enctype="multipart/form-data" class="mt-5 space-y-4 border-t border-slate-200 pt-5">
                        @csrf
                        <div>
                            <label for="file" class="field-label">{{ $hasilTahap->revisi ? 'Unggah Perbaikan' : 'Unggah Revisi' }} (PDF, maks. 20 MB)</label>
                            <input id="file" name="file" type="file" accept="application/pdf" required class="field-input">
                            @error('file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="catatan" class="field-label">Ringkasan perubahan</label>
                            <textarea id="catatan" name="catatan" rows="3" maxlength="2000" class="field-input">{{ old('catatan') }}</textarea>
                            @error('catatan')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <button class="btn-primary">Kirim Revisi</button>
                    </form>
                @endif
            </aside>
        </section>
    </div>
@endsection
