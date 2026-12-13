@extends('layouts.sidebar')

@section('pageTitle', 'Preview Print Jadwal')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Preview Print Jadwal</h2>
                <p class="mt-1 text-gray-600">Periksa section yang akan dicetak dan isi catatan tambahan sebelum membuka PDF final.</p>
            </div>
            <a href="{{ route('admin.penjadwalan.index', $filters) }}" class="inline-flex items-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Kembali ke Lihat Jadwal
            </a>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Jadwal</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['total'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sempro + Semhas</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['sempro_semhas'] }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sidang + Evaluasi</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['sidang_evaluasi'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Section yang Akan Dicetak</h3>
            <div class="mt-4 space-y-3">
                @if($grouped['sempro_semhas']->isNotEmpty())
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-sm font-semibold text-gray-900">Sempro + Semhas</p>
                        <p class="mt-1 text-sm text-gray-600">{{ $grouped['sempro_semhas']->count() }} baris akan masuk ke template seminar dengan kolom Seminar.</p>
                    </div>
                @endif
                @if($grouped['sidang_evaluasi']->isNotEmpty())
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-sm font-semibold text-gray-900">Sidang Reguler + Sidang Publikasi</p>
                        <p class="mt-1 text-sm text-gray-600">{{ $grouped['sidang_evaluasi']->count() }} baris akan masuk ke template sidang tanpa kolom Seminar.</p>
                    </div>
                @endif
                @if($summary['total'] === 0)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        Tidak ada data jadwal yang cocok dengan filter saat ini. PDF tetap bisa dibuka, tetapi isinya kosong.
                    </div>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('admin.penjadwalan.print.generate') }}" target="_blank" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf
            <input type="hidden" name="search" value="{{ $filters['search'] }}">
            <input type="hidden" name="jenis" value="{{ $filters['jenis'] }}">
            <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
            <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">

            <div class="grid gap-6 lg:grid-cols-2">
                <div>
                    <label for="kaprodi_id" class="text-sm font-semibold text-gray-700">Nama Kaprodi / Penandatangan</label>
                    <select
                        id="kaprodi_id"
                        name="kaprodi_id"
                        class="mt-2 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        @foreach($kaprodiOptions as $kaprodi)
                            <option value="{{ $kaprodi->id }}" @selected((int) old('kaprodi_id', $defaultKaprodiId) === $kaprodi->id)>
                                {{ $kaprodi->name }} ({{ ucfirst($kaprodi->role) }})
                            </option>
                        @endforeach
                    </select>
                    @error('kaprodi_id')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 space-y-5">
                @if($grouped['sempro_semhas']->isNotEmpty())
                    <div>
                        <label for="catatan_sempro_semhas" class="text-sm font-semibold text-gray-700">Catatan Tambahan Sempro + Semhas</label>
                        <textarea
                            id="catatan_sempro_semhas"
                            name="catatan_sempro_semhas"
                            rows="5"
                            class="mt-2 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Catatan khusus untuk section sempro dan semhas...">{{ old('catatan_sempro_semhas', $defaultCatatanTambahan) }}</textarea>
                        @error('catatan_sempro_semhas')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                @if($grouped['sidang_evaluasi']->isNotEmpty())
                    <div>
                        <label for="catatan_sidang_evaluasi" class="text-sm font-semibold text-gray-700">Catatan Tambahan Sidang Reguler + Sidang Publikasi</label>
                        <textarea
                            id="catatan_sidang_evaluasi"
                            name="catatan_sidang_evaluasi"
                            rows="5"
                            class="mt-2 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Catatan khusus untuk section sidang dan sidang publikasi...">{{ old('catatan_sidang_evaluasi', $defaultCatatanTambahan) }}</textarea>
                        @error('catatan_sidang_evaluasi')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <p class="text-xs text-gray-500">Catatan ini hanya berlaku untuk sekali print, bisa diedit atau dihapus, dan tidak disimpan ke database.</p>
            </div>

            <div class="mt-6 flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Buka PDF Final
                </button>
                <a href="{{ route('admin.penjadwalan.index', $filters) }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
