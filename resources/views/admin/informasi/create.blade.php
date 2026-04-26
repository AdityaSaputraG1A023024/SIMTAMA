@extends('layouts.sidebar')

@section('pageTitle', 'Tambah Informasi')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="page-stack">
        <div class="page-header">
            <div>
                <h1 class="page-title">Tambah Informasi</h1>
                <p class="page-subtitle">Buat informasi dan syarat baru untuk mahasiswa.</p>
            </div>
            <a href="{{ route('admin.informasi.index') }}" class="btn btn-secondary">
                Kembali
            </a>
        </div>

        <div class="form-shell">
            <form action="{{ route('admin.informasi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="form-panel">
                    <div class="space-y-1">
                        <h2 class="section-title">Informasi Utama</h2>
                        <p class="section-copy">Isi judul, kategori, dan konten utama informasi.</p>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label for="judul" class="field-label">Judul Informasi</label>
                            <input type="text" id="judul" name="judul" value="{{ old('judul') }}" required
                                class="field-input @error('judul') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror"
                                placeholder="Masukkan judul informasi">
                            @error('judul')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="kategori" class="field-label">Kategori</label>
                            <select id="kategori" name="kategori" required
                                class="field-input @error('kategori') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">
                                <option value="">Pilih kategori</option>
                                <option value="umum" @selected(old('kategori') === 'umum')>Umum</option>
                                <option value="usulan" @selected(old('kategori') === 'usulan')>Usulan Skripsi</option>
                                <option value="sempro" @selected(old('kategori') === 'sempro')>Seminar Proposal</option>
                                <option value="semhas" @selected(old('kategori') === 'semhas')>Seminar Hasil</option>
                                <option value="sidang" @selected(old('kategori') === 'sidang')>Sidang Skripsi</option>
                                <option value="evaluasi" @selected(old('kategori') === 'evaluasi')>Evaluasi Publikasi</option>
                            </select>
                            @error('kategori')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="isi" class="field-label">Isi Informasi</label>
                            <textarea id="isi" name="isi" rows="8" required
                                class="field-input @error('isi') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror"
                                placeholder="Masukkan isi informasi...">{{ old('isi') }}</textarea>
                            @error('isi')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-panel">
                    <div class="space-y-1">
                        <h2 class="section-title">Lampiran</h2>
                        <p class="section-copy">Upload file PDF jika informasi perlu dilampirkan.</p>
                    </div>

                    <div>
                        <label for="file" class="field-label">File PDF</label>
                        <input type="file" id="file" name="file" accept=".pdf"
                            class="field-input @error('file') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror">
                        <p id="fileName" class="mt-1 text-sm text-slate-500">Format PDF, maksimal 10 MB.</p>
                        @error('file')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.informasi.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Informasi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('file').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || '';
            document.getElementById('fileName').textContent = fileName ? `File dipilih: ${fileName}` : 'Format PDF, maksimal 10 MB.';
        });
    </script>
@endsection
