@extends('layouts.sidebar')

@section('pageTitle', 'Pelaksanaan Seminar')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $usulan = $jadwal->usulanSkripsi;
        $dosen = [
            'pembimbing_utama' => ['Pembimbing Utama', $usulan->pembimbingUtama],
            'pembimbing_pendamping' => ['Pembimbing Pendamping', $usulan->pembimbingPendamping],
            'penguji_1' => ['Penguji 1', $usulan->penguji1],
            'penguji_2' => ['Penguji 2', $usulan->penguji2],
        ];
        $audiens = [
            'audiens_belum_keduanya' => 'Belum Sempro dan belum Semhas',
            'audiens_belum_semhas' => 'Sudah Sempro, belum Semhas',
            'audiens_lainnya' => 'Sudah Sempro dan Semhas',
        ];
        $hadir = old('dosen_luring', $errors->any() ? [] : ($pelaksanaan?->dosen_luring ?? []));
    @endphp
    <div class="page-stack">
        <div>
            <h2 class="page-title">Pelaksanaan {{ $jadwal->jenisLabel() }}</h2>
            <p class="page-subtitle">{{ $jadwal->mahasiswa->user->name }} ({{ $jadwal->mahasiswa->npm }}), {{ $jadwal->tanggal->locale('id')->translatedFormat('d F Y') }}</p>
        </div>

        @if($pelaksanaan)
            @if($kekurangan = $pelaksanaan->kekurangan())
                <div class="app-alert-warning">
                    <div>
                        <p class="font-semibold">Belum sesuai panduan. Penilaian tetap dapat berjalan.</p>
                        <ul class="mt-1 list-disc pl-5">@foreach($kekurangan as $item)<li>{{ $item }}</li>@endforeach</ul>
                    </div>
                </div>
            @else
                <div class="app-alert-success">Audiens, kehadiran dosen, dan dokumentasi sesuai panduan.</div>
            @endif
        @endif

        @if($errors->any())
            <div class="app-alert-error"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('admin.pelaksanaan.update', $jadwal) }}" enctype="multipart/form-data" class="app-panel space-y-6 p-5 md:p-6">
            @csrf
            <fieldset>
                <legend class="text-base font-semibold text-slate-900">Jumlah audiens</legend>
                <p class="mt-1 text-sm text-slate-500">Hitung mahasiswa aktif Informatika dari daftar hadir. Satu orang masuk satu kelompok saja.</p>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach($audiens as $name => $label)
                        <div>
                            <label for="{{ $name }}" class="field-label">{{ $label }}</label>
                            <input id="{{ $name }}" name="{{ $name }}" type="number" min="0" max="500" required value="{{ old($name, $pelaksanaan?->{$name} ?? 0) }}" class="field-input">
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="text-base font-semibold text-slate-900">Dosen yang hadir luring</legend>
                <div class="mt-3 grid gap-2 md:grid-cols-2">
                    @foreach($dosen as $peran => [$label, $user])
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="dosen_luring[]" value="{{ $peran }}" @checked(in_array($peran, $hadir, true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            {{ $label }}: {{ $user?->name ?? '-' }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="text-base font-semibold text-slate-900">Foto ruangan</legend>
                <p class="mt-1 text-sm text-slate-500">JPG atau PNG, maksimal 5 MB. Seluruh peserta harus terlihat utuh.</p>
                <div class="mt-3 grid gap-4 md:grid-cols-2">
                    @foreach(['depan', 'belakang'] as $posisi)
                        <div>
                            <label for="foto_{{ $posisi }}" class="field-label">Dari bagian {{ $posisi }}</label>
                            <input id="foto_{{ $posisi }}" name="foto_{{ $posisi }}" type="file" accept=".jpg,.jpeg,.png" class="field-input">
                            @if($pelaksanaan?->{"foto_{$posisi}"})
                                <a href="{{ route('admin.pelaksanaan.foto', [$jadwal, $posisi]) }}" target="_blank" class="mt-2 inline-block text-sm font-semibold text-blue-700">Lihat foto tersimpan</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="catatan" class="field-label">Catatan</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="2000" class="field-input">{{ old('catatan', $pelaksanaan?->catatan) }}</textarea>
            </div>

            <div class="flex flex-wrap gap-3">
                <button class="btn-primary">Simpan Catatan</button>
                <a href="{{ route('admin.monitoring-tahap.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
@endsection
