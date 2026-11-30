@extends('layouts.sidebar')

@section('pageTitle', 'Input Penilaian Tahap')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@php
    $isDraft = $myPenilaian && !$myPenilaian->submitted_at;
    $isSubmitted = $myPenilaian && $myPenilaian->submitted_at;
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">{{ $stageLabel }} - {{ $usulan->mahasiswa->user->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $usulan->mahasiswa->npm }} - {{ $usulan->judul }}</p>
                @if(in_array($tahap, ['sidang', 'evaluasi_publikasi'], true) && $currentAttempt)
                    <p class="mt-1 text-sm font-medium text-sky-700">Percobaan ke-{{ $currentAttempt }}</p>
                @endif
            </div>
            <div class="flex gap-2">
                <a href="{{ route('dosen.penilaian-tahap.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Kembali</a>
                @if($tahap === 'semhas' && $hasil)
                    <a href="{{ route('dosen.hasil-tahap.show', ['tahap' => $tahap, 'usulan' => $usulan, 'jadwal' => $jadwal->id]) }}" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Lihat Hasil</a>
                @elseif($isUtama)
                    <a href="{{ route('dosen.hasil-tahap.show', ['tahap' => $tahap, 'usulan' => $usulan, 'jadwal' => $jadwal->id]) }}" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Lihat Finalisasi</a>
                @endif
            </div>
        </div>

        {{-- Status Alerts --}}
        <div class="space-y-3">
            @if($hasil)
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm">
                    <p class="font-semibold text-emerald-900">Tahap Difinalisasi</p>
                    <p class="mt-1 text-emerald-800">Hasil akhir: <strong>{{ ucfirst($hasil->status) }}</strong></p>
                </div>
            @elseif($tahap === 'semhas')
                <div class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm">
                    <p class="font-semibold text-sky-900">Semhas Selesai Otomatis</p>
                    <p class="mt-1 text-sky-800">Tahap semhas akan otomatis ditandai lulus setelah keempat dosen mengirim catatan penilaian.</p>
                </div>
            @endif

            @if($myPenilaian?->is_locked)
                <div class="rounded-lg border border-slate-300 bg-slate-50 px-4 py-3 text-sm">
                    <p class="font-semibold text-slate-900">Penilaian Terkunci</p>
                    <p class="mt-1 text-slate-700">Penilaian sudah dikunci setelah finalisasi dan tidak dapat diubah.</p>
                </div>
            @endif

            @if($isDraft)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm">
                    <p class="font-semibold text-amber-900">Draft Penilaian</p>
                    <p class="mt-1 text-amber-800">Penilaian Anda masih dalam status draft. Simpan penilaian untuk menyimpan perubahan.</p>
                </div>
            @elseif($isSubmitted && !$hasil && !$myPenilaian->is_locked)
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm">
                    <p class="font-semibold text-emerald-900">Tersimpan</p>
                    <p class="mt-1 text-emerald-800">Penilaian sudah disimpan. Anda dapat mengeditnya kembali sebelum tahap difinalisasi.</p>
                </div>
            @endif
        </div>

        <section class="grid gap-6 xl:grid-cols-[1fr,420px]">
            <div class="space-y-6">
                {{-- Form Penilaian Anda --}}
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                        <h3 class="text-base font-semibold text-slate-900">Penilaian Anda</h3>
                        <p class="mt-1 text-sm text-slate-500">Isi penilaian sesuai peran Anda sebagai evaluator</p>
                        @if($myPenilaian)
                            <div class="mt-3 flex items-center gap-2">
                                <span class="inline-block rounded bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $myPenilaian->peranLabel() }}</span>
                                @if($isSubmitted)
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        Disimpan {{ $myPenilaian->submitted_at?->locale('id')->translatedFormat('d M Y H:i') }} WIB
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('dosen.penilaian-tahap.update', ['tahap' => $tahap, 'usulan' => $usulan, 'jadwal' => $jadwal->id]) }}" method="POST" class="space-y-5 px-4 py-4 sm:px-6">
                        @csrf
                        @method('PUT')

                        @if($tahap !== 'semhas')
                            <div>
                                <label class="block text-sm font-semibold text-slate-800">Status Penilaian</label>
                                <p class="mt-1 text-xs text-slate-500">Pilih apakah mahasiswa lulus atau gagal pada tahap ini</p>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    @foreach(['lulus' => 'Lulus', 'gagal' => 'Gagal'] as $value => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked(old('status', $myPenilaian?->status) === $value) @disabled($hasil || $myPenilaian?->is_locked)>
                                            <span class="inline-flex w-full items-center justify-center rounded-lg border-2 px-4 py-3 text-sm font-semibold transition
                                                {{ $value === 'lulus' 
                                                    ? 'border-emerald-300 text-emerald-700 peer-checked:border-emerald-600 peer-checked:bg-emerald-50' 
                                                    : 'border-rose-300 text-rose-700 peer-checked:border-rose-600 peer-checked:bg-rose-50' }}
                                                peer-checked:ring-2 peer-checked:ring-offset-2
                                                {{ $value === 'lulus' ? 'peer-checked:ring-emerald-600' : 'peer-checked:ring-rose-600' }}">
                                                {{ $label }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('status')
                                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                                <p class="font-semibold">Catatan Tahap Semhas</p>
                                <p class="mt-1">Pada tahap semhas, semua peserta dianggap <strong>lulus</strong>. Anda hanya perlu mengisi catatan penilaian.</p>
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-semibold text-slate-800">Catatan Penilaian</label>
                            <p class="mt-1 text-xs text-slate-500">Tulis catatan, masukan, atau evaluasi untuk mahasiswa ini</p>
                            <textarea name="catatan" rows="8" class="mt-2 w-full rounded-lg border border-slate-300 text-sm focus:border-sky-500 focus:ring-sky-500" placeholder="Tulis catatan penilaian Anda..." @disabled($hasil || $myPenilaian?->is_locked)>{{ old('catatan', $myPenilaian?->catatan) }}</textarea>
                            <p class="mt-1 text-xs text-slate-400">Maksimal 2000 karakter</p>
                            @error('catatan')
                                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end gap-2">
                            @if($isSubmitted && !$hasil && !$myPenilaian->is_locked)
                                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                                    Perbarui Penilaian
                                </button>
                            @elseif(!$isSubmitted && !$hasil && !$myPenilaian?->is_locked)
                                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                                    Simpan Penilaian
                                </button>
                            @else
                                <button type="submit" class="cursor-not-allowed rounded-lg bg-slate-300 px-4 py-2 text-sm font-semibold text-slate-500" disabled>
                                    Tidak Bisa Diubah
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            {{-- Sidebar: Jawaban Dosen Lain & Ringkasan --}}
            <aside class="space-y-6">
                {{-- Jawaban Dosen Lain yang Sudah Submit --}}
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-4 py-3 sm:px-6">
                        <h3 class="text-base font-semibold text-slate-900">Penilaian Dosen Penilai</h3>
                        <p class="mt-1 text-xs text-slate-500">Lihat penilaian dari dosen lain untuk keputusan bersama</p>
                    </div>

                    <div class="px-4 py-4 sm:px-6">
                        @php
                            $submittedReviews = $penilaianList->filter(fn($item) => $item->submitted_at && $item->dosen_id !== auth()->id());
                            $pendingReviews = $penilaianList->filter(fn($item) => !$item->submitted_at && $item->dosen_id !== auth()->id());
                        @endphp

                        @if($submittedReviews->count() > 0)
                            <div class="space-y-3">
                                @foreach($submittedReviews as $item)
                                    <div class="rounded-lg border border-slate-200 p-4 hover:border-slate-300 hover:bg-slate-50 transition">
                                        <div class="flex items-start justify-between gap-3 mb-3">
                                            <div>
                                                <p class="text-sm font-semibold text-slate-900">{{ $item->dosen?->name ?? '-' }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $item->peranLabel() }}</p>
                                            </div>
                                            @if($tahap !== 'semhas' && $item->status)
                                                <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold
                                                    {{ $item->status === 'lulus' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                                    {{ ucfirst($item->status) }}
                                                </span>
                                            @endif
                                        </div>

                                        @if($item->catatan)
                                            <div class="mt-3 border-t border-slate-200 pt-3">
                                                <p class="text-xs font-semibold uppercase text-slate-500 mb-2">Catatan</p>
                                                <p class="text-sm whitespace-pre-wrap text-slate-700 leading-relaxed">{{ $item->catatan }}</p>
                                            </div>
                                        @else
                                            <div class="mt-3 border-t border-slate-200 pt-3">
                                                <p class="text-sm italic text-slate-400">Belum ada catatan</p>
                                            </div>
                                        @endif

                                        <p class="mt-3 text-xs text-slate-400">Disimpan {{ $item->submitted_at?->locale('id')->translatedFormat('d M Y H:i') }} WIB</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-center text-sm text-slate-500 py-4">Belum ada dosen yang mengisi penilaian</p>
                        @endif

                        @if($pendingReviews->count() > 0)
                            <div class="mt-4 border-t border-slate-200 pt-4">
                                <p class="text-xs font-semibold uppercase text-slate-500 mb-3">Menunggu Penilaian Dari</p>
                                <div class="space-y-2">
                                    @foreach($pendingReviews as $item)
                                        <div class="flex items-start justify-between rounded-lg border border-amber-100 bg-amber-50 px-3 py-2.5">
                                            <div>
                                                <p class="text-xs font-semibold text-amber-900">{{ $item->dosen?->name ?? '-' }}</p>
                                                <p class="mt-0.5 text-xs text-amber-700">{{ $item->peranLabel() }}</p>
                                            </div>
                                            <span class="inline-flex items-center rounded-full bg-amber-200 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                                Belum isi
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Status Ringkasan Singkat --}}
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                    <p class="font-semibold text-slate-900">Status Penilaian</p>
                    <div class="mt-3 space-y-2 text-xs text-slate-600">
                        <p>
                            <span class="font-medium text-slate-700">Sudah diisi:</span>
                            <span class="font-semibold text-emerald-700">{{ $penilaianList->whereNotNull('submitted_at')->count() }} dari {{ $penilaianList->count() }}</span>
                        </p>
                        @if($penilaianList->where('is_locked')->count() > 0)
                            <p>
                                <span class="font-medium text-slate-700">Terkunci:</span>
                                <span class="font-semibold text-slate-700">{{ $penilaianList->where('is_locked')->count() }}</span>
                            </p>
                        @endif
                    </div>
                </div>
            </aside>
        </section>
    </div>
@endsection
