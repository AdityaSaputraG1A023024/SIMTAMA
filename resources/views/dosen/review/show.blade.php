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
                <h3 class="text-lg font-semibold text-gray-900">Kirim Hasil Review</h3>
                <form action="{{ route('dosen.review.submit', $review) }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <select name="status_review" class="w-full rounded-lg border-gray-300 focus:border-green-500 focus:ring-green-500">
                        <option value="">Pilih hasil review</option>
                        <option value="approved">Approve</option>
                        <option value="rejected">Reject</option>
                    </select>
                    <textarea name="catatan_reviewer" rows="5" class="w-full rounded-lg border-gray-300 focus:border-green-500 focus:ring-green-500" placeholder="Tuliskan catatan review"></textarea>
                    <button type="submit" class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                        Kirim Hasil Review
                    </button>
                </form>
            </div>
        @else
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Hasil Review</h3>
                <p class="mt-2 text-sm text-gray-600">Status: {{ strtoupper($review->status_review) }}</p>
                <p class="mt-3 text-sm text-gray-700">{{ $review->catatan_reviewer ?: 'Tidak ada catatan review.' }}</p>
            </div>
        @endif
    </div>
@endsection
