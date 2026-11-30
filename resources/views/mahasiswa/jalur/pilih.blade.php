@extends('layouts.sidebar')

@section('pageTitle', 'Pilih Jalur Skripsi')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
<div class="max-w-7xl mx-auto">
    @php
        $jalurSekarang = $mahasiswa->isJalurReguler() ? 'Reguler' : 'Publikasi';
        $jalurTone = $mahasiswa->isJalurReguler()
            ? [
                'border' => 'border-primary-600',
                'gradient' => 'from-blue-500 to-blue-600',
                'soft' => 'border-blue-200 bg-blue-50 text-blue-800',
            ]
            : [
                'border' => 'border-purple-600',
                'gradient' => 'from-purple-500 to-purple-600',
                'soft' => 'border-purple-200 bg-purple-50 text-purple-800',
            ];
    @endphp

    @if($mahasiswa->hasSelectedJalur())
        <div class="mb-6 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                <p class="text-sm font-semibold text-emerald-800">Status Eligibility</p>
                <p class="mt-2 text-sm text-emerald-700">
                    Anda dinyatakan eligible untuk Tugas Akhir
                    @if($mahasiswa->eligible_checked_at)
                        pada {{ $mahasiswa->eligible_checked_at->translatedFormat('d F Y, H:i') }} WIB.
                    @else
                        dan data eligibility sudah tercatat di sistem.
                    @endif
                </p>
            </div>

            <div class="rounded-2xl border {{ $jalurTone['soft'] }} p-5">
                <p class="text-sm font-semibold">Jalur Aktif</p>
                <p class="mt-2 text-sm">
                    Jalur {{ $jalurSekarang }} aktif sejak
                    <strong>{{ $mahasiswa->jalur_selected_at->translatedFormat('d F Y, H:i') }} WIB</strong>.
                </p>
            </div>
        </div>

        @if($latestApprovedPindahJalurRequest)
            <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <p class="text-sm font-semibold text-amber-900">Perpindahan Jalur Terakhir</p>
                <p class="mt-2 text-sm text-amber-800">
                    Perpindahan dari {{ ucfirst($latestApprovedPindahJalurRequest->jalur_lama) }} ke {{ ucfirst($latestApprovedPindahJalurRequest->jalur_baru) }}
                    sudah disetujui{{ $latestApprovedPindahJalurRequest->approvedBy ? ' oleh ' . $latestApprovedPindahJalurRequest->approvedBy->name : '' }}.
                </p>
                <p class="mt-1 text-xs text-amber-700">
                    Diajukan {{ $latestApprovedPindahJalurRequest->created_at->translatedFormat('d F Y, H:i') }} WIB.
                </p>
                <p class="mt-2 text-xs text-amber-700">
                    Mahasiswa dapat membuka halaman status usulan, membaca konfirmasi, lalu menekan tombol <strong>OK, lanjutkan</strong> untuk membuat draft baru.
                </p>
            </div>
        @endif

        <!-- Tampilkan Jalur yang Sudah Dipilih -->
        <div class="bg-white rounded-2xl shadow-lg p-8 border-4 {{ $jalurTone['border'] }}">
            <!-- Icon -->
            <div class="flex justify-center mb-6">
                <div class="w-24 h-24 bg-gradient-to-br {{ $jalurTone['gradient'] }} rounded-full flex items-center justify-center">
                    @if($mahasiswa->isJalurReguler())
                        <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    @else
                        <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                    @endif
                </div>
            </div>

            <!-- Title -->
            <h3 class="text-3xl font-bold text-center text-gray-900 mb-4">
                Jalur {{ $jalurSekarang }}
            </h3>

            <!-- Selected Date -->
            <p class="text-center text-gray-600 mb-6">
                Dipilih pada: <strong>{{ $mahasiswa->jalur_selected_at->translatedFormat('d F Y, H:i') }} WIB</strong>
            </p>

            <!-- Description -->
            <p class="text-gray-600 text-center mb-6">
                {{ $mahasiswa->isJalurReguler() ? 'Jalur skripsi konvensional dengan proses lengkap' : 'Jalur skripsi dengan publikasi artikel ilmiah' }}
            </p>

            <!-- Process List -->
            <div class="bg-gray-50 rounded-lg p-6 space-y-3 max-w-2xl mx-auto">
                <p class="font-semibold text-gray-900 mb-3 text-center">Tahapan Proses:</p>
                
                @if($mahasiswa->isJalurReguler())
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Seminar Proposal</span>
                    </div>
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Bimbingan Skripsi</span>
                    </div>
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Seminar Hasil</span>
                    </div>
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Sidang Skripsi</span>
                    </div>
                @else
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Seminar Proposal</span>
                    </div>
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Bimbingan Artikel</span>
                    </div>
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Submit Artikel ke Jurnal</span>
                    </div>
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm text-gray-700">Evaluasi Publikasi</span>
                    </div>
                @endif
            </div>

            <!-- Back to Dashboard Button -->
            <div class="mt-8 text-center">
                <a href="{{ route('mahasiswa.dashboard') }}" class="inline-flex items-center px-8 py-4 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Kembali ke Dashboard
                </a>
            </div>

            <!-- Info -->
            <div class="mt-6 text-center">
                <p class="text-xs text-gray-500">
                    Perubahan jalur dilakukan melalui permintaan pindah jalur dan persetujuan koordinator.
                </p>
            </div>

            <div class="mt-8 max-w-3xl mx-auto rounded-2xl border border-gray-200 bg-gray-50 p-6 text-left">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h4 class="text-xl font-bold text-gray-900">Request Pindah Jalur</h4>
                        <p class="text-sm text-gray-600 mt-1">Ajukan perpindahan jalur jika penelitian saat ini tidak dapat dilanjutkan.</p>
                    </div>
                    @if($activeUsulan)
                        <span class="inline-flex items-center rounded-full bg-white px-3 py-1 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-200">
                            Usulan aktif: {{ ucfirst($activeUsulan->status) }}
                        </span>
                    @endif
                </div>

                @if($canRequestPindahJalur)
                    <form action="{{ route('mahasiswa.pindah-jalur-requests.store') }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Pindah ke Jalur</label>
                            <select name="jalur_baru" class="w-full rounded-xl border-gray-300 focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Pilih jalur baru</option>
                                <option value="reguler" @selected(old('jalur_baru') === 'reguler')>Reguler</option>
                                <option value="publikasi" @selected(old('jalur_baru') === 'publikasi')>Publikasi</option>
                            </select>
                            @error('jalur_baru')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Alasan</label>
                            <textarea name="alasan" rows="4" class="w-full rounded-xl border-gray-300 focus:border-primary-500 focus:ring-primary-500">{{ old('alasan') }}</textarea>
                            @error('alasan')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="inline-flex items-center rounded-xl bg-primary-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-700">
                            Kirim Request Pindah Jalur
                        </button>
                    </form>
                @else
                    <div class="mt-6 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                        <p class="text-sm text-yellow-800">{{ $pindahJalurBlockedReason }}</p>
                    </div>
                @endif

                @if($mahasiswa->pindahJalurRequests->isNotEmpty())
                    <div class="mt-6 space-y-3">
                        <h5 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Riwayat Request</h5>
                        @foreach($mahasiswa->pindahJalurRequests as $requestItem)
                            <div class="rounded-xl border border-gray-200 bg-white p-4">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-sm font-semibold text-gray-900">{{ ucfirst($requestItem->jalur_lama) }} ke {{ ucfirst($requestItem->jalur_baru) }}</p>
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $requestItem->status === 'pending' ? 'bg-amber-100 text-amber-700' : ($requestItem->status === 'disetujui' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') }}">
                                        {{ $requestItem->statusLabel() }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-gray-600">{{ $requestItem->alasan }}</p>
                                <p class="mt-2 text-xs text-gray-500">
                                    Dibuat {{ $requestItem->created_at->translatedFormat('d M Y H:i') }}
                                    @if($requestItem->approvedBy)
                                        | Diproses oleh {{ $requestItem->approvedBy->name }}
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @else
        <!-- Header -->
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Pilih Jalur Skripsi Anda</h2>
            <p class="text-gray-600">Pilih salah satu jalur di bawah ini untuk melanjutkan</p>
        </div>

        <!-- Form Pilih Jalur -->
        <form action="{{ route('mahasiswa.jalur.simpan') }}" method="POST" id="jalur-form">
            @csrf
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-6xl mx-auto">
                <!-- Card Jalur Reguler -->
                <label for="jalur-reguler" class="cursor-pointer group">
                    <input type="radio" name="jalur" value="reguler" id="jalur-reguler" class="hidden peer" required>
                    
                    <div class="bg-white rounded-2xl shadow-lg p-8 border-4 border-transparent peer-checked:border-primary-600 peer-checked:shadow-2xl transition-all duration-300 hover:shadow-xl h-full">
                        <!-- Icon -->
                        <div class="flex justify-center mb-6">
                            <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center">
                                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Title -->
                        <h3 class="text-2xl font-bold text-center text-gray-900 mb-4">Jalur Reguler</h3>

                        <!-- Description -->
                        <p class="text-gray-600 text-center mb-6">Jalur skripsi konvensional dengan proses lengkap</p>

                        <!-- Process List -->
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Seminar Proposal</span>
                            </div>
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Bimbingan Skripsi</span>
                            </div>
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Seminar Hasil</span>
                            </div>
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Sidang Skripsi</span>
                            </div>
                        </div>

                        <!-- Badge -->
                        <div class="mt-6 text-center">
                            <span class="inline-block px-4 py-2 bg-blue-100 text-blue-800 text-sm font-semibold rounded-full">
                                Proses Standar
                            </span>
                        </div>
                    </div>
                </label>

                <!-- Card Jalur Publikasi -->
                <label for="jalur-publikasi" class="cursor-pointer group">
                    <input type="radio" name="jalur" value="publikasi" id="jalur-publikasi" class="hidden peer" required>
                    
                    <div class="bg-white rounded-2xl shadow-lg p-8 border-4 border-transparent peer-checked:border-purple-600 peer-checked:shadow-2xl transition-all duration-300 hover:shadow-xl h-full">
                        <!-- Icon -->
                        <div class="flex justify-center mb-6">
                            <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-purple-600 rounded-full flex items-center justify-center">
                                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Title -->
                        <h3 class="text-2xl font-bold text-center text-gray-900 mb-4">Jalur Publikasi</h3>

                        <!-- Description -->
                        <p class="text-gray-600 text-center mb-6">Jalur skripsi dengan publikasi artikel ilmiah</p>

                        <!-- Process List -->
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Seminar Proposal</span>
                            </div>
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Bimbingan Artikel</span>
                            </div>
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Submit Artikel ke Jurnal</span>
                            </div>
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-gray-700">Evaluasi Publikasi</span>
                            </div>
                        </div>

                        <!-- Badge -->
                        <div class="mt-6 text-center">
                            <span class="inline-block px-4 py-2 bg-purple-100 text-purple-800 text-sm font-semibold rounded-full">
                                Tanpa Semhas
                            </span>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Submit Button -->
            <div class="mt-8 text-center">
                <button type="submit" class="px-8 py-4 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl shadow-lg transition-all duration-300 transform hover:scale-105">
                    Konfirmasi Pilihan Jalur
                </button>
            </div>

            <!-- Info -->
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-500">
                    Setelah dikonfirmasi, perubahan jalur berikutnya harus melalui request pindah jalur
                </p>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Auto submit on selection (optional)
    document.querySelectorAll('input[name="jalur"]').forEach(radio => {
        radio.addEventListener('change', function() {
            // Optional: Auto submit after selection
            // Uncomment jika mau auto submit
            // setTimeout(() => {
            //     document.getElementById('jalur-form').submit();
            // }, 500);
        });
    });
</script>
@endpush
