@extends('layouts.sidebar')

@section('pageTitle', 'Kelola Periode')

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- List Periode -->
    <div class="space-y-5">
    @foreach($periode as $p)
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md transition">

            <!-- Header -->
            <div class="px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b">

                <!-- Info -->
                <div>
                    <h3 class="text-base font-semibold text-gray-800">
                        {{ $p->jenis_label }}
                    </h3>
                    <p class="text-sm text-gray-500">
                        {{ $p->catatan ?: 'Tidak ada keterangan tambahan' }}
                    </p>
                    <p class="mt-1 text-sm text-gray-600">{{ $p->rentangLabel() }}</p>
                </div>

                <!-- Status + Action -->
                <div class="flex items-center gap-3">

                    <!-- Status -->
                    @if($p->isCurrentlyOpen())
                        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                            Aktif
                        </span>
                    @elseif($p->is_open)
                        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">
                            Terjadwal
                        </span>
                    @else
                        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-gray-200 text-gray-600">
                            Nonaktif
                        </span>
                    @endif

                    <!-- Toggle -->
                    <form action="{{ route('admin.periode.toggle', $p) }}" method="POST">
                        @csrf
                        <button 
                            type="submit"
                            class="text-xs px-4 py-2 rounded-lg font-medium transition
                            {{ $p->is_open 
                                ? 'bg-red-600 hover:bg-red-700 text-white' 
                                : 'bg-primary-600 hover:bg-primary-700 text-white' }}">
                            {{ $p->is_open ? 'Tutup' : 'Buka' }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Form -->
            <form action="{{ route('admin.periode.update', $p) }}" method="POST" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <input type="hidden" name="is_open" value="{{ $p->is_open ? '1' : '0' }}">

                @if($p->bisaOtomatis())
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="hidden" name="otomatis" value="0">
                        <input type="checkbox" name="otomatis" value="1" @checked($p->otomatis) class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>
                            Buka otomatis {{ config('skripsi.hari_kerja_pendaftaran') }} hari kerja pertama tiap bulan
                            <span class="block text-xs text-gray-500">Tanggal di bawah diabaikan. Libur nasional tidak diperhitungkan; matikan pilihan ini dan isi tanggal bila bergeser.</span>
                        </span>
                    </label>
                @endif

                <!-- Grid Input -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

                    <!-- Tanggal Mulai -->
                    <div>
                        <label class="text-xs font-semibold text-gray-600">Tanggal Mulai</label>
                        <input 
                            type="date"
                            name="tanggal_mulai"
                            value="{{ $p->tanggal_mulai?->format('Y-m-d') }}"
                            class="mt-1 w-full px-3 py-2 border rounded-lg text-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500">
                    </div>

                    <!-- Tanggal Selesai -->
                    <div>
                        <label class="text-xs font-semibold text-gray-600">Tanggal Selesai</label>
                        <input 
                            type="date"
                            name="tanggal_selesai"
                            value="{{ $p->tanggal_selesai?->format('Y-m-d') }}"
                            class="mt-1 w-full px-3 py-2 border rounded-lg text-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500">
                    </div>

                    <!-- Kuota -->
                    <div>
                        <label class="text-xs font-semibold text-gray-600">Kuota</label>
                        <input 
                            type="number"
                            name="kuota"
                            value="{{ $p->kuota }}"
                            min="1"
                            placeholder="Unlimited"
                            class="mt-1 w-full px-3 py-2 border rounded-lg text-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                </div>

                <!-- Catatan -->
                <div>
                    <label class="text-xs font-semibold text-gray-600">Catatan</label>
                    <textarea 
                        name="catatan"
                        rows="2"
                        maxlength="1000"
                        class="mt-1 w-full px-3 py-2 border rounded-lg text-sm focus:ring-1 focus:ring-primary-500 focus:border-primary-500">{{ $p->catatan }}</textarea>
                </div>

                <!-- Action -->
                <div class="flex justify-end">
                    <button 
                        type="submit"
                        class="px-5 py-2 text-sm font-medium bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    @endforeach
    </div>
</div>
@endsection
