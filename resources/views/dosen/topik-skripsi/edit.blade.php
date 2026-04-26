@extends('layouts.sidebar')

@section('pageTitle', 'Edit Topik Skripsi')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Edit Topik Tawaran</h1>
                <p class="page-subtitle">Perbarui detail topik skripsi yang sedang Anda tawarkan.</p>
            </div>
            <a href="{{ route('dosen.topik-skripsi.show', $topikSkripsi) }}" class="btn btn-secondary">Kembali</a>
        </div>

        <div class="form-shell">
            <form action="{{ route('dosen.topik-skripsi.update', $topikSkripsi) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="form-panel">
                    <div class="space-y-1">
                        <h2 class="section-title">Informasi Topik</h2>
                        <p class="section-copy">Perbarui judul, KBK, deskripsi, dan kuota topik.</p>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="judul" class="field-label">Judul Topik</label>
                            <input
                                type="text"
                                name="judul"
                                id="judul"
                                value="{{ old('judul', $topikSkripsi->judul) }}"
                                required
                                maxlength="255"
                                class="field-input @error('judul') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">
                            @error('judul')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="kbk_id" class="field-label">Kelompok Bidang Keahlian</label>
                            <select
                                name="kbk_id"
                                id="kbk_id"
                                required
                                class="field-input @error('kbk_id') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">
                                <option value="">Pilih KBK</option>
                                @foreach ($kbkList as $kbk)
                                    <option value="{{ $kbk->id }}" {{ old('kbk_id', $topikSkripsi->kbk_id) == $kbk->id ? 'selected' : '' }}>
                                        {{ $kbk->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('kbk_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="deskripsi" class="field-label">Deskripsi Topik</label>
                            <textarea
                                name="deskripsi"
                                id="deskripsi"
                                rows="7"
                                required
                                maxlength="5000"
                                class="field-input @error('deskripsi') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">{{ old('deskripsi', $topikSkripsi->deskripsi) }}</textarea>
                            <p class="mt-1 text-sm text-slate-500">Maksimal 5000 karakter.</p>
                            @error('deskripsi')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="kuota" class="field-label">Kuota Mahasiswa</label>
                            <input
                                type="number"
                                name="kuota"
                                id="kuota"
                                value="{{ old('kuota', $topikSkripsi->kuota) }}"
                                min="1"
                                class="field-input @error('kuota') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">
                            <p class="mt-1 text-sm text-slate-500">Kosongkan jika tidak ada batasan kuota.</p>
                            @error('kuota')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <a href="{{ route('dosen.topik-skripsi.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Update Topik</button>
                </div>
            </form>
        </div>
    </div>
@endsection
