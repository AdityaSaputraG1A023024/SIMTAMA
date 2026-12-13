@extends('layouts.sidebar')

@section('pageTitle', 'Detail Ujian Komprehensif')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php
    $status = $kompre->status;
    $bisaDijadwalkan = in_array($status, ['diterima', 'dijadwalkan'], true);
@endphp

@section('content')
    <div class="detail-shell space-y-6">
        <div class="page-header">
            <div>
                <h2 class="page-title">{{ $kompre->mahasiswa->user->name }}</h2>
                <p class="page-subtitle">{{ $kompre->mahasiswa->npm }} · Percobaan {{ $kompre->percobaan }} · {{ $kompre->cakupanLabel() }}</p>
            </div>
            <span class="{{ $kompre->statusClass() }}">{{ $kompre->statusLabel() }}</span>
        </div>

        @if($errors->any())
            <div class="app-alert-error">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="app-panel p-6">
            <dl class="grid gap-4 text-sm md:grid-cols-2">
                <div><dt class="text-slate-500">Judul atau tema</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->judul }}</dd></div>
                <div><dt class="text-slate-500">KBK</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->kbk->nama }}</dd></div>
                <div><dt class="text-slate-500">Jadwal</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->jadwalLabel() }}</dd></div>
                <div><dt class="text-slate-500">Penguji klaster 2</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->penguji?->name ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Nilai klaster 1 / klaster 2</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->nilai_klaster_1 ?? '-' }} / {{ $kompre->nilai_klaster_2 ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Nilai akhir</dt><dd class="mt-1 font-medium text-slate-900">{{ $kompre->nilai_akhir ?? '-' }}</dd></div>
                @if($kompre->catatan_penguji)
                    <div class="md:col-span-2"><dt class="text-slate-500">Catatan penguji</dt><dd class="mt-1 text-slate-900">{{ $kompre->catatan_penguji }}</dd></div>
                @endif
            </dl>
            <div class="mt-4 flex gap-4">
                <a href="{{ route('kompre.dokumen', [$kompre, 'formulir']) }}" target="_blank" class="action-link">Buka formulir</a>
                <a href="{{ route('kompre.dokumen', [$kompre, 'transkrip']) }}" target="_blank" class="action-link">Buka transkrip</a>
                <a href="{{ route('admin.mahasiswa.show', $kompre->mahasiswa) }}" class="action-link">Data akademik</a>
            </div>
        </section>

        @if($status === 'diajukan')
            <section class="app-panel p-6">
                <h3 class="text-lg font-semibold text-slate-900">Pemeriksaan</h3>
                @if($syaratKurang)
                    <div class="app-alert-warning mt-3">
                        Belum memenuhi syarat:
                        <ul class="ml-5 list-disc">@foreach($syaratKurang as $alasan)<li>{{ $alasan }}</li>@endforeach</ul>
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.kompre.periksa', $kompre) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="catatan_admin" class="field-label">Catatan (wajib bila dikembalikan)</label>
                        <textarea id="catatan_admin" name="catatan_admin" rows="3" maxlength="1000" class="field-input">{{ old('catatan_admin') }}</textarea>
                    </div>
                    <div class="flex gap-3">
                        <button name="keputusan" value="diterima" class="btn-primary" @disabled($syaratKurang)>Terima</button>
                        <button name="keputusan" value="ditolak" class="btn-danger">Kembalikan</button>
                    </div>
                </form>
            </section>
        @endif

        @if($bisaDijadwalkan)
            <section class="app-panel p-6">
                <h3 class="text-lg font-semibold text-slate-900">Jadwal ujian</h3>
                <form method="POST" action="{{ route('admin.kompre.jadwal', $kompre) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="tanggal" class="field-label">Tanggal</label>
                            <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $kompre->tanggal?->format('Y-m-d')) }}" class="field-input">
                        </div>
                        <div>
                            <label for="ruang" class="field-label">Ruang</label>
                            <input id="ruang" name="ruang" type="text" maxlength="100" required value="{{ old('ruang', $kompre->ruang) }}" class="field-input">
                        </div>
                        <div>
                            <label for="jam_mulai" class="field-label">Jam mulai</label>
                            <input id="jam_mulai" name="jam_mulai" type="time" required value="{{ old('jam_mulai', $kompre->jam_mulai?->format('H:i')) }}" class="field-input">
                        </div>
                        <div>
                            <label for="jam_selesai" class="field-label">Jam selesai</label>
                            <input id="jam_selesai" name="jam_selesai" type="time" required value="{{ old('jam_selesai', $kompre->jam_selesai?->format('H:i')) }}" class="field-input">
                        </div>
                        @if($kompre->mengujiKlaster(2))
                            <div class="md:col-span-2">
                                <label for="penguji_id" class="field-label">Penguji klaster 2 (dosen {{ $kompre->kbk->nama }})</label>
                                <select id="penguji_id" name="penguji_id" required class="field-input">
                                    <option value="">Pilih penguji</option>
                                    @foreach($pengujiList as $dosen)
                                        <option value="{{ $dosen->id }}" @selected((int) old('penguji_id', $kompre->penguji_id) === $dosen->id)>{{ $dosen->name }}</option>
                                    @endforeach
                                </select>
                                @if($pengujiList->isEmpty())<p class="mt-1 text-sm text-red-600">Belum ada dosen aktif di KBK ini.</p>@endif
                            </div>
                        @endif
                    </div>
                    <button class="btn-primary">Simpan Jadwal</button>
                </form>
            </section>
        @endif

        @if($status === 'dijadwalkan' && $kompre->mengujiKlaster(1))
            <section class="app-panel p-6">
                <h3 class="text-lg font-semibold text-slate-900">Nilai klaster 1 (tertulis)</h3>
                <p class="mt-1 text-sm text-slate-600">Dapat diisi mulai hari ujian. Hasil ditetapkan otomatis setelah nilai kedua klaster lengkap.</p>
                <form method="POST" action="{{ route('admin.kompre.nilai', $kompre) }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="nilai_klaster_1" class="field-label">Nilai (0–100)</label>
                        <input id="nilai_klaster_1" name="nilai_klaster_1" type="number" min="0" max="100" step="0.01" required value="{{ old('nilai_klaster_1', $kompre->nilai_klaster_1) }}" class="field-input">
                    </div>
                    <button class="btn-primary">Simpan Nilai</button>
                </form>
            </section>
        @endif

        @if($kompre->hasil === 'belum_lulus')
            <section class="app-panel p-6">
                <h3 class="text-lg font-semibold text-slate-900">Ujian perbaikan</h3>
                <p class="mt-1 text-sm text-slate-600">Mahasiswa dapat mendaftar lagi pada bulan berikutnya. Nilai klaster yang tidak diulang tetap dipakai.</p>
                <form method="POST" action="{{ route('admin.kompre.perbaikan', $kompre) }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="ulang_cakupan" class="field-label">Klaster yang diulang</label>
                        <select id="ulang_cakupan" name="ulang_cakupan" required class="field-input">
                            <option value="">Pilih</option>
                            @foreach(\App\Models\KomprePendaftaran::CAKUPAN_OPTIONS as $value => $label)
                                <option value="{{ $value }}" @selected($kompre->ulang_cakupan === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn-primary">Tetapkan</button>
                </form>
            </section>
        @endif

        <a href="{{ route('admin.kompre.index') }}" class="action-link-muted">Kembali ke daftar</a>
    </div>
@endsection
