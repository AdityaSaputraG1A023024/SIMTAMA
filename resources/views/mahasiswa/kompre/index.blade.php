@extends('layouts.sidebar')

@section('pageTitle', 'Ujian Komprehensif')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@php($terakhir = $riwayat->first())

@section('content')
    <div class="page-stack">
        <div>
            <h2 class="page-title">Ujian Komprehensif</h2>
            <p class="page-subtitle">Berjalan bersamaan dengan skripsi dan wajib lulus sebelum sidang. Nilai akhir adalah rata-rata klaster 1 (tertulis) dan klaster 2 (lisan), lulus bila minimal {{ config('skripsi.kompre.nilai_lulus') }}.</p>
        </div>

        @if($terakhir?->status === \App\Models\KomprePendaftaran::STATUS_DITOLAK)
            <div class="app-alert-error">Pendaftaran perlu diperbaiki: {{ $terakhir->catatan_admin }}</div>
        @endif

        @if($alasanBlokir)
            <div class="{{ $terakhir?->isLulus() ? 'app-alert-success' : 'app-alert-warning' }}">{{ $alasanBlokir }}</div>
        @else
            <form method="POST" action="{{ route('mahasiswa.kompre.store') }}" enctype="multipart/form-data" class="form-panel space-y-5">
                @csrf
                <h3 class="text-lg font-semibold text-slate-900">
                    {{ $terakhir?->hasil ? 'Daftar ujian perbaikan: '.\App\Models\KomprePendaftaran::CAKUPAN_OPTIONS[$terakhir->ulang_cakupan] : 'Formulir pendaftaran' }}
                </h3>

                <div>
                    <label for="judul" class="field-label">Judul atau tema skripsi</label>
                    <input id="judul" name="judul" type="text" maxlength="255" required value="{{ old('judul', $terakhir?->judul ?? $usulan?->judul) }}" class="field-input">
                    @error('judul')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="kbk_id" class="field-label">Kelompok Bidang Keahlian</label>
                    <select id="kbk_id" name="kbk_id" required class="field-input">
                        <option value="">Pilih KBK</option>
                        @foreach($kbkList as $kbk)
                            <option value="{{ $kbk->id }}" @selected((int) old('kbk_id', $terakhir?->kbk_id ?? $usulan?->kbk_id) === $kbk->id)>{{ $kbk->nama }}</option>
                        @endforeach
                    </select>
                    @error('kbk_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    @foreach(['formulir' => 'Formulir pendaftaran', 'transkrip' => 'Transkrip atau KHS'] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="field-label">{{ $label }} (PDF, maks. 5 MB)</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="file" accept="application/pdf" required class="field-input">
                            @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>

                <button class="btn-primary">Kirim Pendaftaran</button>
            </form>
        @endif

        @foreach($riwayat as $kompre)
            <section class="app-panel p-5 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-base font-semibold text-slate-900">Percobaan {{ $kompre->percobaan }} · {{ $kompre->cakupanLabel() }}</h3>
                    <span class="{{ $kompre->statusClass() }}">{{ $kompre->statusLabel() }}</span>
                </div>
                <dl class="mt-4 grid gap-4 text-sm md:grid-cols-2">
                    <div><dt class="text-slate-500">Judul atau tema</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->judul }}</dd></div>
                    <div><dt class="text-slate-500">KBK</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->kbk->nama }}</dd></div>
                    <div><dt class="text-slate-500">Jadwal</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->jadwalLabel() }}</dd></div>
                    <div><dt class="text-slate-500">Penguji klaster 2</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->penguji?->name ?? '-' }}</dd></div>
                    @if($kompre->hasil)
                        <div><dt class="text-slate-500">Nilai klaster 1 / klaster 2</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->nilai_klaster_1 }} / {{ $kompre->nilai_klaster_2 }}</dd></div>
                        <div><dt class="text-slate-500">Nilai akhir</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->nilai_akhir }}</dd></div>
                    @endif
                </dl>
                <div class="mt-4 flex gap-4">
                    <a href="{{ route('kompre.dokumen', [$kompre, 'formulir']) }}" target="_blank" class="action-link">Formulir</a>
                    <a href="{{ route('kompre.dokumen', [$kompre, 'transkrip']) }}" target="_blank" class="action-link">Transkrip</a>
                </div>
            </section>
        @endforeach
    </div>
@endsection
