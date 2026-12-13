@extends('layouts.sidebar')

@section('pageTitle', 'Atur Jadwal Sempro')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php($statusOptions = collect(\App\Models\JadwalPendaftaran::statusOptions())->except([\App\Models\JadwalPendaftaran::STATUS_SCHEDULED])->all())

@section('content')
<div class="w-full px-10 py-6 space-y-8">

    <!-- HEADER -->
    <div class="pb-4 border-b">
        <h1 class="text-2xl font-semibold text-gray-800">Atur Jadwal Sempro</h1>
        <p class="text-gray-500 mt-1">
            {{ $mahasiswa->user?->name }} • NPM: {{ $mahasiswa->npm }}
        </p>
    </div>

    <!-- INFO MAHASISWA -->
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm hover:shadow-md transition p-6 space-y-4">
        <h3 class="text-base font-semibold text-gray-800">Informasi Mahasiswa</h3>

        <div class="space-y-3 text-gray-700">
            <div>
                <p class="text-sm text-gray-500">Judul Skripsi</p>
                <p class="font-semibold text-gray-900">
                    {{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->judul ?? '-' }}
                </p>
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Pembimbing Utama</p>
                    <p class="font-medium">
                        {{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->pembimbingUtama?->name ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Pembimbing Pendamping</p>
                    <p class="font-medium">
                        {{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->pembimbingPendamping?->name ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Penguji 1</p>
                    <p class="font-medium">
                        {{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->penguji1?->name ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Penguji 2</p>
                    <p class="font-medium">
                        {{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->penguji2?->name ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- ERROR -->
    @if($errors->any())
    <div class="bg-red-50 border border-red-300 text-red-700 rounded-xl p-4">
        <ul class="list-disc pl-5 space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- FORM -->
    <form method="POST"
        action="{{ route('admin.penjadwalan.sempro.update', $mahasiswa) }}"
        class="bg-white border border-gray-200 rounded-2xl shadow-sm hover:shadow-md transition p-6 space-y-6">
        @csrf

        <!-- STATUS -->
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
                Status Jadwal
            </label>
            <select name="status"
                class="w-full text-sm rounded-xl border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 p-3"
                required>
                @foreach($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $jadwal->status) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- WAKTU -->
        <div class="space-y-4">
            <h3 class="text-base font-semibold text-gray-800">Waktu Pelaksanaan</h3>
            <p class="text-sm text-gray-500">Sistem memeriksa bentrok dengan jadwal semua pembimbing dan penguji. Slot yang bertabrakan tidak dapat disimpan.</p>

            <div>
                <label class="block text-sm text-gray-600 mb-1">Tanggal</label>
                <input id="tanggal" type="date" name="tanggal"
                    value="{{ old('tanggal', $jadwal->tanggal?->format('Y-m-d')) }}"
                    class="w-full rounded-xl border-gray-300 p-3 text-sm focus:ring-2 focus:ring-blue-500">

                @include('admin.penjadwalan.partials.hari-preview', [
                    'inputId' => 'tanggal',
                    'value' => old('tanggal', $jadwal->tanggal?->format('Y-m-d')),
                ])
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Jam Mulai</label>
                    <input type="time" name="jam_mulai"
                        value="{{ old('jam_mulai', $jadwal->jam_mulai?->format('H:i')) }}"
                        class="w-full rounded-xl border-gray-300 p-3 text-sm">
                </div>

                <div>
                    <label class="block text-sm text-gray-600 mb-1">Jam Selesai</label>
                    <input type="time" name="jam_selesai"
                        value="{{ old('jam_selesai', $jadwal->jam_selesai?->format('H:i')) }}"
                        class="w-full rounded-xl border-gray-300 p-3 text-sm">
                </div>
            </div>
        </div>

        <!-- TEMPAT -->
        <div>
            <h3 class="text-base font-semibold text-gray-800 mb-2">Tempat</h3>

            <input type="text" name="ruang"
                value="{{ old('ruang', $jadwal->ruang) }}"
                placeholder="Contoh: Ruang R-301"
                class="w-full rounded-xl border-gray-300 p-3 text-sm">
        </div>

        <!-- ACTION -->
        <div class="flex items-center justify-between pt-4 border-t">
            <a href="{{ route('admin.penjadwalan.sempro.index') }}"
                class="text-sm text-gray-600 hover:text-gray-800">
                ← Kembali
            </a>

            <button
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-6 py-3 rounded-xl shadow-sm">
                Simpan Jadwal
            </button>
        </div>
    </form>

</div>
@endsection
