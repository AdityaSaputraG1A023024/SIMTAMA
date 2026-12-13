@extends('layouts.sidebar')

@section('pageTitle', "Atur Jadwal {$label}")

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@php($statusOptions = collect(\App\Models\JadwalPendaftaran::statusOptions())->except([\App\Models\JadwalPendaftaran::STATUS_SCHEDULED])->all())

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Atur Jadwal {{ $label }}</h2>
            <p class="mt-1 text-gray-600">{{ $mahasiswa->user?->name }} ({{ $mahasiswa->npm }})</p>
            @if($jadwal->attempt_ke > 1)
                <p class="mt-1 text-sm font-medium text-blue-700">Percobaan ke-{{ $jadwal->attempt_ke }}</p>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Informasi</p>
            <div class="mt-3 grid gap-3 text-sm text-gray-700 md:grid-cols-2">
                <div class="md:col-span-2">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Judul</p>
                    <p class="font-medium text-gray-900">{{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->judul ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Utama</p>
                    <p class="font-medium text-gray-900">{{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->pembimbingUtama?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pembimbing Pendamping</p>
                    <p class="font-medium text-gray-900">{{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->pembimbingPendamping?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 1</p>
                    <p class="font-medium text-gray-900">{{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->penguji1?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Penguji 2</p>
                    <p class="font-medium text-gray-900">{{ $mahasiswa->latestApprovedUsulanWithTeamRelation?->penguji2?->name ?? '-' }}</p>
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route("admin.penjadwalan.{$slug}.update", $mahasiswa) }}" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf
            <p class="text-sm text-gray-500">Sistem memeriksa bentrok dengan jadwal semua pembimbing dan penguji. Slot yang bertabrakan tidak dapat disimpan.</p>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status Jadwal</label>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @foreach($statusOptions as $value => $statusLabel)
                            <option value="{{ $value }}" @selected(old('status', $jadwal->status) === $value)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal</label>
                    <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $jadwal->tanggal?->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @include('admin.penjadwalan.partials.hari-preview', [
                        'inputId' => 'tanggal',
                        'value' => old('tanggal', $jadwal->tanggal?->format('Y-m-d')),
                    ])
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ruang</label>
                    <input type="text" name="ruang" value="{{ old('ruang', $jadwal->ruang) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jam Mulai</label>
                    <input type="time" name="jam_mulai" value="{{ old('jam_mulai', $jadwal->jam_mulai?->format('H:i')) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-gray-500">Jam Selesai</label>
                    <input type="time" name="jam_selesai" value="{{ old('jam_selesai', $jadwal->jam_selesai?->format('H:i')) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route("admin.penjadwalan.{$slug}.index") }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Kembali</a>
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Jadwal</button>
            </div>
        </form>
    </div>
@endsection
