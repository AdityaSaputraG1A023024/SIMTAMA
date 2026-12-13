@extends('layouts.sidebar')

@section('pageTitle', 'Manajemen Berkas')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php
    $stageMeta = [
        'sempro' => [
            'accent' => 'blue',
            'title' => 'Sempro',
        ],
        'semhas' => [
            'accent' => 'emerald',
            'title' => 'Semhas',
        ],
        'sidang' => [
            'accent' => 'amber',
            'title' => 'Sidang',
        ],
        'evaluasi_publikasi' => [
            'accent' => 'violet',
            'title' => 'Sidang Publikasi',
        ],
    ];

    $selectedTahapKey = isset($selectedTahap) && is_string($selectedTahap) ? $selectedTahap : 'sempro';
    $selectedMeta = $stageMeta[$selectedTahapKey] ?? $stageMeta['sempro'];
    $activeItems = $selectedRequirements->where('is_active', true);
    $inactiveItems = $selectedRequirements->where('is_active', false);
    $stageCount = $selectedRequirements->count();
@endphp

@section('content')
    <div class="page-stack">
        @if (session('success'))
            <div class="app-alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="app-alert app-alert-danger">{{ session('error') }}</div>
        @endif

        <section class="app-panel p-5 md:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="section-title">Pilih Tahap</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($stageOptions as $tahap)
                        @php
                            $meta = $stageMeta[$tahap] ?? ['accent' => 'slate', 'title' => ucfirst(str_replace('_', ' ', $tahap))];
                            $isActive = $selectedTahap === $tahap;
                            $count = $groupedRequirements->get($tahap, collect())->count();
                        @endphp
                        <a
                            href="{{ route('admin.manajemen-berkas.index', ['tahap' => $tahap]) }}"
                            class="rounded-2xl border px-4 py-4 text-left transition {{ $isActive ? 'border-slate-900 bg-slate-900 text-white shadow-lg' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }}"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-base font-semibold">{{ $meta['title'] }}</span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $isActive ? 'bg-white/15 text-slate-100' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $count }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="flex flex-col gap-6">
            <section class="app-panel overflow-hidden">
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-5 md:px-8">
                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">{{ $selectedMeta['title'] }}</h2>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="status-approved">{{ $activeItems->count() }} aktif</span>
                            <span class="status-waiting">{{ $inactiveItems->count() }} nonaktif</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 px-6 py-6 md:px-8">
                    @forelse ($selectedRequirements as $item)
                        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-lg font-semibold text-slate-900">{{ $item->nama }}</h3>
                                        <span class="{{ $item->is_active ? 'status-approved' : 'status-waiting' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-3 text-sm text-slate-500">
                                        <span>Kode: <strong class="text-slate-700">{{ $item->kode }}</strong></span>
                                        <span>Urutan: <strong class="text-slate-700">{{ $item->urutan }}</strong></span>
                                        <span>{{ $item->wajib ? 'Wajib' : 'Opsional' }}{{ $item->jalur ? ', jalur '.$item->jalur : '' }}</span>
                                    </div>
                                </div>

                                <div class="shrink-0 space-y-2">
                                    <form method="POST" action="{{ route('admin.manajemen-berkas.toggle', $item) }}">
                                        @csrf
                                        <input type="hidden" name="selected_tahap" value="{{ $selectedTahap }}">
                                        <button type="submit" class="btn {{ $item->is_active ? 'btn-secondary' : 'btn-primary' }} w-full">
                                            {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    @if (($item->berkas_mahasiswa_count ?? 0) === 0)
                                        <form method="POST" action="{{ route('admin.manajemen-berkas.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="selected_tahap" value="{{ $selectedTahap }}">
                                            <button
                                                type="submit"
                                                class="btn btn-danger w-full"
                                                onclick="return confirm('Yakin ingin menghapus requirement berkas ini?')"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    @else
                                        <button
                                            type="button"
                                            class="btn btn-secondary w-full opacity-60 cursor-not-allowed"
                                            disabled
                                            title="Requirement yang sudah pernah dipakai tidak bisa dihapus."
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <form method="POST" action="{{ route('admin.manajemen-berkas.update', $item) }}" class="mt-5 grid gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 md:grid-cols-2">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="selected_tahap" value="{{ $selectedTahap }}">

                                <div class="md:col-span-2">
                                    <label class="field-label text-sm">Nama Berkas</label>
                                    <input type="text" name="nama" value="{{ old('nama', $item->nama) }}" class="field-input">
                                </div>

                                <div>
                                    <label class="field-label text-sm">Urutan</label>
                                    <input type="number" name="urutan" min="1" max="999" value="{{ old('urutan', $item->urutan) }}" class="field-input">
                                </div>

                                <div>
                                    <label class="field-label text-sm">Berlaku untuk</label>
                                    <select name="jalur" class="field-input">
                                        @foreach(['' => 'Semua jalur', 'reguler' => 'Jalur reguler', 'publikasi' => 'Jalur publikasi'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($item->jalur ?? '') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="flex items-end">
                                    <input type="hidden" name="wajib" value="0">
                                    <label class="inline-flex items-center gap-2 pb-2.5 text-sm text-slate-700">
                                        <input type="checkbox" name="wajib" value="1" class="rounded border-slate-300 text-primary-600" @checked($item->wajib)>
                                        Wajib diunggah
                                    </label>
                                </div>

                                <div class="flex items-end justify-end md:col-span-2">
                                    <button type="submit" class="btn btn-primary w-full md:w-auto">Simpan Perubahan</button>
                                </div>

                                @if (($item->berkas_mahasiswa_count ?? 0) > 0)
                                    <div class="md:col-span-2">
                                        <p class="text-sm text-slate-500">
                                            Requirement ini sudah dipakai {{ $item->berkas_mahasiswa_count }} kali pada upload mahasiswa, jadi hanya bisa dinonaktifkan dan tidak bisa dihapus.
                                        </p>
                                    </div>
                                @endif
                            </form>
                        </article>
                    @empty
                        <div class="empty-state">
                            <h3 class="empty-state-title">Belum ada requirement</h3>
                            <p class="empty-state-copy">Tahap {{ strtolower($selectedMeta['title']) }} belum memiliki requirement. Tambahkan melalui formulir di atas.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <aside class="order-first space-y-6">
                <section class="form-panel">
                    <div class="space-y-1">
                        <h2 class="section-title">Tambah Requirement Baru</h2>
                        <p class="section-copy">Form ini hanya menambahkan requirement ke tahap {{ strtolower($selectedMeta['title']) }} yang sedang dipilih.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.manajemen-berkas.store') }}" class="mt-6 space-y-5">
                        @csrf
                        <input type="hidden" name="tahap" value="{{ $selectedTahap }}">
                        <input type="hidden" name="selected_tahap" value="{{ $selectedTahap }}">

                        <div>
                            <label class="field-label text-sm">Tahap Aktif</label>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800">
                                {{ $selectedMeta['title'] }}
                            </div>
                        </div>

                        <div>
                            <label class="field-label text-sm">Kode Input</label>
                            <input type="text" name="kode" value="{{ old('kode') }}" class="field-input" placeholder="contoh: surat_revisi">
                            @error('kode')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label text-sm">Nama Berkas</label>
                            <input type="text" name="nama" value="{{ old('nama') }}" class="field-input" placeholder="Masukkan nama requirement">
                            @error('nama')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label text-sm">Urutan</label>
                            <input type="number" name="urutan" min="1" max="999" value="{{ old('urutan', $stageCount + 1) }}" class="field-input">
                            @error('urutan')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label text-sm">Berlaku untuk</label>
                            <select name="jalur" class="field-input">
                                @foreach(['' => 'Semua jalur', 'reguler' => 'Jalur reguler', 'publikasi' => 'Jalur publikasi'] as $value => $label)
                                    <option value="{{ $value }}" @selected((string) old('jalur') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-end">
                            <input type="hidden" name="wajib" value="0">
                            <label class="inline-flex items-center gap-2 pb-2.5 text-sm text-slate-700">
                                <input type="checkbox" name="wajib" value="1" class="rounded border-slate-300 text-primary-600" @checked(old('wajib', '1') === '1')>
                                Wajib diunggah
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary w-full">Tambah Requirement</button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
@endsection
