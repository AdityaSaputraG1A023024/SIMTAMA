@extends('layouts.sidebar')

@section('pageTitle', 'Finalisasi Hasil Tahap')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Finalisasi {{ $stageLabel }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $usulan->mahasiswa->user->name }} · {{ $usulan->mahasiswa->npm }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $usulan->judul }}</p>
                @if($currentAttempt)
                    <p class="mt-1 text-sm font-medium text-sky-700">Percobaan ke-{{ $currentAttempt }}</p>
                @endif
            </div>
            <a href="{{ route('dosen.penilaian-tahap.edit', ['tahap' => $tahap, 'usulan' => $usulan, 'jadwal' => $jadwal->id]) }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Kembali ke Penilaian
            </a>
        </div>

        @if($hasConflict)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800">
                Perbedaan penilaian terdeteksi. Catatan keputusan akhir wajib diisi oleh penguji 1.
            </div>
        @endif

        <section class="grid gap-6 xl:grid-cols-[minmax(0,1.2fr),400px]">
            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-4 text-sm text-slate-700">
                    <span class="{{ $jadwal->penilaianStatusBadgeClass() }}">
                        {{ strtoupper($jadwal->penilaianStatusLabel()) }}
                    </span>
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                        <h3 class="text-base font-semibold text-slate-900">Semua Penilaian Dosen</h3>
                    </div>
                    <div class="divide-y divide-slate-200">
                        @foreach($penilaianList as $item)
                            <div class="px-4 py-4 sm:px-6">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $item->dosen?->name ?? '-' }}</p>
                                        <p class="mt-1 text-xs uppercase tracking-wide text-slate-500">{{ $item->peranLabel() }}</p>
                                    </div>
                                    <div class="text-left sm:text-right">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $item->is_locked ? 'bg-slate-100 text-slate-700 ring-slate-200' : ($item->submitted_at ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-amber-100 text-amber-700 ring-amber-200') }}">
                                            {{ $item->is_locked ? 'terkunci' : ($item->submitted_at ? ($item->status ?? 'catatan') : 'belum isi') }}
                                        </span>
                                        @if($item->submitted_at)
                                            <p class="mt-1 text-xs text-slate-500">{{ $item->submitted_at->locale('id')->translatedFormat('d M Y H:i') }} WIB</p>
                                        @endif
                                    </div>
                                </div>
                                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $item->catatan ?: 'Belum ada catatan.' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <aside class="space-y-6">
                @if($hasil)
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                        <h3 class="text-base font-semibold text-emerald-900">Hasil Akhir Tersimpan</h3>
                        <p class="mt-2 text-sm text-emerald-800">Status: <strong>{{ $hasil->keputusanLabel() }}</strong></p>
                        @if($hasil->percobaan_ke)
                            <p class="mt-1 text-sm text-emerald-800">Percobaan ke-{{ $hasil->percobaan_ke }}</p>
                        @endif
                        @if($hasil->catatan)
                            <p class="mt-3 text-sm leading-6 text-emerald-800">{{ $hasil->catatan }}</p>
                        @endif
                        <div class="mt-3">@include('partials.revisi-tahap', ['hasil' => $hasil])</div>
                    </div>
                @elseif($isPengujiUtama)
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="border-b border-slate-200 px-4 py-4">
                            <h3 class="text-base font-semibold text-slate-900">Tentukan Hasil Akhir</h3>
                            <p class="mt-1 text-sm text-slate-500">Minor: revisi paling lama 1 bulan. Major: paling lama 2 bulan.{{ isset($pilihanKeputusan['ulang']) ? ' Ulang: mahasiswa mendaftar kembali, paling lama 6 bulan.' : '' }}</p>
                        </div>
                        <form action="{{ route('dosen.hasil-tahap.store', ['tahap' => $tahap, 'usulan' => $usulan, 'jadwal' => $jadwal->id]) }}" method="POST" class="space-y-5 px-4 py-4">
                            @csrf

                            <div>
                                <label class="block text-sm font-semibold text-slate-800">Hasil Akhir</label>
                                <div class="mt-3 grid gap-2">
                                    @foreach($pilihanKeputusan as $value => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="keputusan" value="{{ $value }}" class="peer sr-only" @checked(old('keputusan') === $value)>
                                            <span class="inline-flex w-full items-center justify-center rounded-lg border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition peer-checked:border-sky-600 peer-checked:bg-sky-50 peer-checked:text-sky-700">
                                                {{ $label }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('keputusan')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-800">Catatan Keputusan Akhir</label>
                                <textarea name="catatan" rows="6" class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-sky-500 focus:ring-sky-500" placeholder="Wajib diisi jika ada konflik penilaian">{{ old('catatan') }}</textarea>
                                @error('catatan')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            @foreach(['penilaian', 'tahap'] as $kunci)
                                @error($kunci)<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                            @endforeach

                            <button type="submit" class="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                                Simpan Hasil Akhir
                            </button>
                        </form>
                    </div>
                @else
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800">
                        Hasil akhir ditetapkan Penguji 1 setelah keempat dosen mengirim catatan.
                    </div>
                @endif
            </aside>
        </section>
    </div>
@endsection
