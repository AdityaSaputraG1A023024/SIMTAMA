@extends('layouts.sidebar')

@section('pageTitle', 'Detail Bimbingan')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex justify-end">
            <a href="{{ route('dosen.bimbingan.mahasiswa.show', $bimbingan->mahasiswa_id) }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 hover:border-gray-400 transition">
                <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Kembali
            </a>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-6">
            <!-- JUDUL DAN INFORMASI MAHASISWA -->
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ $bimbingan->topik }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ $bimbingan->mahasiswa->user->name }} · {{ $bimbingan->mahasiswa->npm }}</p>
            </div>

            <!-- INFORMASI MAHASISWA -->
            <div class="border-t pt-6">
                <h3 class="text-sm font-semibold text-gray-700">Informasi Mahasiswa</h3>
                <div class="mt-3 space-y-3">
                    <div>
                        <label class="text-xs text-gray-500 uppercase tracking-wide">Nama</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $bimbingan->mahasiswa->user->name }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 uppercase tracking-wide">NPM</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $bimbingan->mahasiswa->npm }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 uppercase tracking-wide">Tanggal Bimbingan</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ optional($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y') }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 uppercase tracking-wide">Jenis Pembimbing</label>
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ $bimbingan->jenis_pembimbing === 'PU' ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 uppercase tracking-wide">Status</label>
                        <p class="mt-1">
                            <span class="status-badge
                                @if($bimbingan->status === 'approved') status-approved
                                @elseif($bimbingan->status === 'rejected') status-rejected
                                @else status-pending @endif">
                                {{ ucfirst($bimbingan->status) }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- HASIL BIMBINGAN -->
            <div class="border-t pt-6">
                <h3 class="text-lg font-semibold text-gray-900">Hasil Bimbingan</h3>
                <p class="mt-3 text-sm text-gray-700 leading-6">{{ $bimbingan->hasil_bimbingan }}</p>
            </div>

            <!-- LAMPIRAN -->
            <div class="border-t pt-6">
                <h3 class="text-lg font-semibold text-gray-900">Lampiran</h3>
                <a href="{{ route('bimbingan.preview', $bimbingan) }}" target="_blank" class="mt-3 inline-flex items-center rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    Lihat Lampiran (PDF)
                </a>
            </div>

            <!-- CATATAN DOSEN (JIKA ADA) -->
            @if($bimbingan->catatan_dosen)
                <div class="border-t pt-6">
                    <h4 class="text-sm font-semibold text-gray-800">Catatan Dosen</h4>
                    <p class="mt-2 text-sm text-gray-700">{{ $bimbingan->catatan_dosen }}</p>
                </div>
            @endif
        </div>

        <!-- FORM VERIFIKASI -->
        @if($bimbingan->status === 'pending')
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Kirim Verifikasi</h3>
                <form action="{{ route('dosen.bimbingan.approve', $bimbingan) }}" method="POST" class="mt-6 space-y-6">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Hasil Verifikasi</label>
                        <div class="flex gap-4">
                            <label class="flex items-center">
                                <input type="radio" name="status" value="approved" class="h-4 w-4 border-gray-300 text-green-600 focus:ring-green-500" required>
                                <span class="ml-2 text-sm font-medium text-gray-700">Approve</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="status" value="rejected" class="h-4 w-4 border-gray-300 text-red-600 focus:ring-red-500" required>
                                <span class="ml-2 text-sm font-medium text-gray-700">Reject</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Catatan</label>
                        <textarea name="catatan_dosen" rows="5" class="mt-2 w-full rounded-lg border-gray-300 focus:border-green-500 focus:ring-green-500" placeholder="Tuliskan catatan verifikasi"></textarea>
                    </div>
                    <button type="submit" class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                        Kirim Verifikasi
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
