@extends('layouts.sidebar')

@section('pageTitle', 'Detail Review Usulan')

@section('navigation')
    @include('dosen.partials.navigation')
@endsection

@php
    $documentLabels = [
        'proposal' => 'Proposal Penelitian',
        'transkrip' => 'Transkrip Nilai',
        'krs' => 'Kartu Rencana Studi',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">{{ $review->usulanSkripsi->judul }}</h2>
            <p class="mt-1 text-sm text-gray-600">{{ $review->usulanSkripsi->mahasiswa->user->name }} · {{ $review->usulanSkripsi->mahasiswa->npm }}</p>
        </div>

        <!-- Informasi Mahasiswa -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Informasi Mahasiswa</h3>
            <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nama</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->user->name }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">NPM</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->npm }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->user->email }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Angkatan</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->angkatan }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Jenis Kelamin</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Jalur</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ ucfirst($review->usulanSkripsi->mahasiswa->jalur) }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tempat Lahir</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->tempat_lahir ?? '-' }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tanggal Lahir</label>
                    <div class="mt-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {{ $review->usulanSkripsi->mahasiswa->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Deskripsi Usulan</h3>
            <p class="mt-3 text-sm leading-6 text-gray-700">{{ $review->usulanSkripsi->deskripsi }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Dokumen Mahasiswa</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jenis Dokumen</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama File</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Ukuran</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($review->usulanSkripsi->documents as $document)
                            <tr>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $documentLabels[$document->jenis_berkas] ?? ucfirst($document->jenis_berkas) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $document->file_name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ number_format($document->file_size / 1024, 0) }} KB</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('usulan-documents.preview', $document) }}" target="_blank" class="inline-flex items-center rounded-lg border border-green-200 px-3 py-2 text-sm font-semibold text-green-700 hover:bg-green-50">
                                            Preview
                                        </a>
                                        <a href="{{ route('usulan-documents.download', $document) }}" class="inline-flex items-center rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700">
                                            Download
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500">Tidak ada dokumen terlampir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($review->isAssigned())
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Hasil Review</h3>
                <form action="{{ route('dosen.review.submit', $review) }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Keputusan Review</label>
                        <div class="flex gap-2">
                            <label class="flex items-center cursor-pointer">
                                <input type="radio" name="status_review" value="approved" class="sr-only peer" required>
                                <span class="px-6 py-2.5 rounded-lg border-2 border-gray-300 text-sm font-semibold text-gray-700 peer-checked:border-green-600 peer-checked:bg-green-600 peer-checked:text-white hover:border-green-300 transition">
                                    Approve
                                </span>
                            </label>
                            <label class="flex items-center cursor-pointer">
                                <input type="radio" name="status_review" value="rejected" class="sr-only peer" required>
                                <span class="px-6 py-2.5 rounded-lg border-2 border-gray-300 text-sm font-semibold text-gray-700 peer-checked:border-red-600 peer-checked:bg-red-600 peer-checked:text-white hover:border-red-300 transition">
                                    Reject
                                </span>
                            </label>
                        </div>
                        @error('status_review')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="catatan_reviewer" class="block text-sm font-medium text-gray-700 mb-2">Catatan Review</label>
                        <textarea id="catatan_reviewer" name="catatan_reviewer" rows="5" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-green-500 focus:ring-green-500" placeholder="Tuliskan catatan dan masukan Anda untuk mahasiswa..."></textarea>
                        @error('catatan_reviewer')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex gap-3">
                        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Kirim Hasil Review
                        </button>
                        <a href="{{ route('dosen.review.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        @else
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Hasil Review</h3>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status Review</label>
                        <div class="mt-1 inline-flex rounded-lg px-3 py-2 text-sm font-semibold 
                            @if($review->status_review === 'approved') bg-green-100 text-green-800
                            @elseif($review->status_review === 'rejected') bg-red-100 text-red-800
                            @else bg-yellow-100 text-yellow-800
                            @endif">
                            {{ ucfirst(str_replace('_', ' ', $review->status_review)) }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Catatan Reviewer</label>
                        <p class="mt-1 text-sm text-gray-700">{{ $review->catatan_reviewer ?: 'Tidak ada catatan review.' }}</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
