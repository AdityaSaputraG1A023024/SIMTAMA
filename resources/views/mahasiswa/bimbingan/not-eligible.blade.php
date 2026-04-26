@extends('layouts.sidebar')

@section('pageTitle', 'Bimbingan Skripsi')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
<div class="max-w-3xl mx-auto">
    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Bimbingan Skripsi</h2>
        <p class="text-gray-600 mt-1">Dokumentasi dan validasi proses bimbingan skripsi</p>
    </div>

    <!-- Not Eligible Card -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <!-- Icon Header -->
        <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-6 text-center">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-white/20 rounded-full mb-4">
                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-white">Akses Belum Tersedia</h3>
            <p class="text-orange-100 mt-2">Fitur bimbingan belum dapat diakses</p>
        </div>

        <!-- Content -->
        <div class="p-8">
            <!-- Alert Info -->
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-r-lg mb-6">
                <div class="flex items-start">
                    <svg class="w-5 h-5 text-blue-600 mt-0.5 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-blue-900 mb-1">Persyaratan Akses Bimbingan</p>
                        <p class="text-sm text-blue-800">Untuk dapat mengakses fitur bimbingan, usulan skripsi Anda harus sudah <strong>disetujui (approved)</strong> dan <strong>pembimbing sudah ditetapkan</strong> oleh koordinator.</p>
                    </div>
                </div>
            </div>

            <!-- Status Check -->
            @php
                $latestUsulan = $mahasiswa->usulanAktif();
            @endphp

            @if($latestUsulan)
                <!-- Ada Usulan, tapi belum approved/belum ada pembimbing -->
                <div class="space-y-4 mb-6">
                    <h4 class="font-semibold text-gray-900 mb-3">Status Usulan Skripsi Anda:</h4>
                    
                    <div class="flex items-start p-4 bg-gray-50 rounded-lg">
                        <div class="flex-shrink-0 mr-3">
                            @if($latestUsulan->isApproved())
                                <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            @elseif($latestUsulan->isRejected())
                                <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            @else
                                <svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            @endif
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900">{{ $latestUsulan->judul }}</p>
                            <div class="mt-2 space-y-1 text-sm">
                                <p class="text-gray-600">
                                    <span class="font-medium">Status:</span> 
                                    @if($latestUsulan->isApproved())
                                        <span class="text-green-600 font-semibold">✓ Disetujui</span>
                                    @elseif($latestUsulan->isRejected())
                                        <span class="text-red-600 font-semibold">✗ Ditolak</span>
                                    @elseif($latestUsulan->isSubmitted())
                                        <span class="text-yellow-600 font-semibold">⏳ Menunggu Review</span>
                                    @else
                                        <span class="text-gray-600">Draft</span>
                                    @endif
                                </p>
                                
                                @if($latestUsulan->isApproved())
                                <p class="text-gray-600">
                                    <span class="font-medium">Pembimbing:</span>
                                    @if($latestUsulan->pembimbing_utama_id && $latestUsulan->pembimbing_pendamping_id)
                                        <span class="text-green-600 font-semibold">✓ Sudah ditetapkan</span>
                                    @else
                                        <span class="text-red-600 font-semibold">✗ Belum ditetapkan</span>
                                    @endif
                                </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action yang perlu dilakukan -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h5 class="font-semibold text-yellow-900 mb-2">Langkah Selanjutnya:</h5>
                    <ul class="space-y-2 text-sm text-yellow-800">
                        @if(!$latestUsulan->isApproved())
                            <li class="flex items-start">
                                <svg class="w-4 h-4 mr-2 mt-0.5 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd"></path>
                                </svg>
                                <span>Tunggu usulan Anda di-review oleh dosen dan disetujui koordinator</span>
                            </li>
                        @endif
                        
                        @if($latestUsulan->isApproved() && (!$latestUsulan->pembimbing_utama_id || !$latestUsulan->pembimbing_pendamping_id))
                            <li class="flex items-start">
                                <svg class="w-4 h-4 mr-2 mt-0.5 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd"></path>
                                </svg>
                                <span>Tunggu koordinator menetapkan dosen pembimbing (Pembimbing Utama & Pembimbing Pendamping)</span>
                            </li>
                        @endif
                    </ul>
                </div>

            @else
                <!-- Belum ada usulan sama sekali -->
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-red-600 mt-0.5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <div>
                            <p class="font-semibold text-red-900 mb-1">Belum Ada Usulan Skripsi</p>
                            <p class="text-sm text-red-800">Anda belum mengajukan usulan skripsi. Silakan ajukan usulan terlebih dahulu.</p>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <a href="{{ route('mahasiswa.usulan.create') }}" class="inline-flex items-center px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-medium rounded-lg shadow-md transition">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Ajukan Usulan Skripsi
                    </a>
                </div>
            @endif

            <!-- Quick Links -->
            <div class="mt-8 pt-6 border-t">
                <h5 class="font-semibold text-gray-900 mb-3">Tautan Berguna:</h5>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <a href="{{ route('mahasiswa.usulan.index') }}" class="flex items-center p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <svg class="w-5 h-5 text-gray-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Status Usulan Saya</span>
                    </a>
                    
                    <a href="{{ route('mahasiswa.dashboard') }}" class="flex items-center p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <svg class="w-5 h-5 text-gray-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Kembali ke Dashboard</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection