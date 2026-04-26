@extends('layouts.sidebar')

@section('pageTitle', 'Proses Pendaftaran Tugas Akhir')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
<div class="max-w-5xl mx-auto py-6 px-4">
    <!-- Progress Indicator -->
    <div class="mb-10">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Proses Pendaftaran Tugas Akhir</h1>
                <p class="text-gray-600 mt-2">Ikuti 2 langkah untuk menyelesaikan pendaftaran</p>
            </div>
            <div class="text-center">
                <div class="inline-flex items-center gap-4">
                    <div class="flex flex-col items-center">
                        <div class="w-12 h-12 rounded-full {{ $mahasiswa->is_eligible_ta ? 'bg-green-100 border-2 border-green-500' : 'bg-blue-100 border-2 border-blue-500' }} flex items-center justify-center mb-2">
                            @if($mahasiswa->is_eligible_ta)
                                <svg class="w-6 h-6 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            @else
                                <span class="text-sm font-bold text-blue-600">1</span>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-gray-600">Eligibility</span>
                    </div>
                    
                    <div class="flex-1 h-1 {{ $mahasiswa->is_eligible_ta ? 'bg-green-400' : 'bg-gray-300' }}"></div>
                    
                    <div class="flex flex-col items-center">
                        <div class="w-12 h-12 rounded-full {{ $mahasiswa->hasSelectedJalur() ? 'bg-green-100 border-2 border-green-500' : 'bg-gray-100 border-2 border-gray-300' }} flex items-center justify-center mb-2">
                            @if($mahasiswa->hasSelectedJalur())
                                <svg class="w-6 h-6 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            @else
                                <span class="text-sm font-bold {{ $mahasiswa->is_eligible_ta ? 'text-blue-600' : 'text-gray-400' }}">2</span>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-gray-600">Pilih Jalur</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 1: ELIGIBILITY CHECK -->
    <div id="step-1" class="mb-8">
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <!-- Step Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-8 py-6">
                <div class="flex items-center gap-3">
                    <span class="flex items-center justify-center w-10 h-10 bg-white/20 rounded-full text-white font-bold text-lg">1</span>
                    <div>
                        <h2 class="text-2xl font-bold text-white">Cek Kelayakan Tugas Akhir</h2>
                        <p class="text-blue-100 text-sm mt-1">Jawab pertanyaan di bawah dengan jujur</p>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8">
                @if (!$mahasiswa->is_eligible_ta)
                    <!-- Status before checking -->
                    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl">
                        <p class="text-sm text-blue-800">
                            <span class="font-semibold">Status:</span> Anda belum melakukan pengecekan kelayakan. Jawab semua pertanyaan dengan <strong>Ya</strong> untuk dapat melanjutkan ke pemilihan jalur.
                        </p>
                    </div>

                    <!-- Form -->
                    <form action="{{ route('mahasiswa.enrollment-process.check-eligibility') }}" method="POST" id="eligibility-form" class="space-y-6">
                        @csrf

                        @foreach ($questions as $field => $question)
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 hover:border-blue-300 transition">
                                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                    <div class="flex-1">
                                        <p class="text-base font-semibold text-gray-900">{{ $question }}</p>
                                    </div>

                                    <div class="flex gap-3 flex-shrink-0">
                                        @foreach (['ya' => 'Ya', 'tidak' => 'Tidak'] as $value => $label)
                                            <label class="cursor-pointer">
                                                <input
                                                    type="radio"
                                                    name="{{ $field }}"
                                                    value="{{ $value }}"
                                                    class="peer sr-only"
                                                    @checked(old($field) === $value)
                                                >
                                                <span class="inline-flex items-center justify-center px-4 py-2 rounded-lg border-2 text-sm font-semibold transition {{ $value === 'ya' ? 'peer-checked:border-green-500 peer-checked:bg-green-50 peer-checked:text-green-700 border-gray-300 text-gray-700' : 'peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-700 border-gray-300 text-gray-700' }}">
                                                    {{ $label }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                @error($field)
                                    <p class="mt-3 text-sm text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach

                        <!-- Declaration -->
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="declaration"
                                    value="1"
                                    class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    @checked(old('declaration'))
                                >
                                <span class="text-sm leading-6 text-gray-700">
                                    Saya menyatakan bahwa data yang saya isi adalah benar dan saya bersedia menerima konsekuensi apabila terdapat ketidaksesuaian.
                                </span>
                            </label>

                            @error('declaration')
                                <p class="mt-3 text-sm text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Error Messages -->
                        @if ($errors->any())
                            <div class="rounded-xl border border-red-200 bg-red-50 p-4">
                                <h3 class="text-sm font-semibold text-red-800 mb-2">Periksa kembali jawaban Anda</h3>
                                <ul class="space-y-1 text-sm text-red-700">
                                    @foreach ($errors->all() as $error)
                                        <li>• {{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Action Button -->
                        <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                            <p class="text-sm text-gray-600">Setelah hasil memenuhi syarat, Anda dapat melanjutkan ke tahap pemilihan jalur</p>
                            <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition shadow-md hover:shadow-lg">
                                <span>Cek Kelayakan</span>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                </svg>
                            </button>
                        </div>
                    </form>
                @else
                    <!-- Eligibility Passed -->
                    <div class="space-y-6">
                        <div class="flex items-start gap-4 p-5 bg-green-50 border border-green-200 rounded-xl">
                            <svg class="w-6 h-6 text-green-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            <div class="flex-1">
                                <p class="font-semibold text-green-800">Selamat! Anda memenuhi syarat untuk mengambil Tugas Akhir</p>
                                <p class="text-sm text-green-700 mt-1">
                                    Diperiksa pada {{ $mahasiswa->eligible_checked_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                                </p>
                            </div>
                        </div>

                        <!-- Checklist -->
                        <div class="space-y-3">
                            @foreach ($questions as $field => $question)
                                <div class="flex items-center gap-3">
                                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                    </svg>
                                    <span class="text-gray-700">{{ $question }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-6 border-t border-gray-200">
                            <p class="text-sm text-gray-600 mb-4">Langkah selanjutnya: Pilih jalur Tugas Akhir Anda</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- STEP 2: SELECT JALUR -->
    @if ($mahasiswa->is_eligible_ta)
        <div id="step-2" class="mb-8">
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <!-- Step Header -->
                <div class="bg-gradient-to-r from-purple-600 to-purple-700 px-8 py-6">
                    <div class="flex items-center gap-3">
                        <span class="flex items-center justify-center w-10 h-10 bg-white/20 rounded-full text-white font-bold text-lg">2</span>
                        <div>
                            <h2 class="text-2xl font-bold text-white">Pilih Jalur Skripsi</h2>
                            <p class="text-purple-100 text-sm mt-1">Pilih salah satu jalur yang sesuai dengan rencana penelitian Anda</p>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div class="p-8">
                    @if (!$mahasiswa->hasSelectedJalur())
                        <!-- Selection Form -->
                        <form action="{{ route('mahasiswa.enrollment-process.select-jalur') }}" method="POST" id="jalur-form">
                            @csrf

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                                <!-- JALUR REGULER -->
                                <label for="jalur-reguler" class="cursor-pointer group">
                                    <input type="radio" name="jalur" value="reguler" id="jalur-reguler" class="hidden peer" required>
                                    
                                    <div class="h-full bg-white rounded-2xl border-2 border-gray-300 peer-checked:border-blue-500 peer-checked:bg-blue-50 p-6 transition hover:shadow-lg">
                                        <!-- Icon -->
                                        <div class="flex justify-center mb-5">
                                            <div class="w-16 h-16 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center shadow-lg">
                                                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Title -->
                                        <h3 class="text-xl font-bold text-center text-gray-900 mb-2">Jalur Reguler</h3>
                                        <p class="text-center text-gray-600 text-sm mb-4">Skripsi konvensional dengan proses lengkap</p>

                                        <!-- Process List -->
                                        <ul class="space-y-2 mb-4">
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-blue-100 text-blue-600 text-xs font-bold flex-shrink-0">1</span>
                                                Seminar Proposal
                                            </li>
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-blue-100 text-blue-600 text-xs font-bold flex-shrink-0">2</span>
                                                Bimbingan Skripsi
                                            </li>
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-blue-100 text-blue-600 text-xs font-bold flex-shrink-0">3</span>
                                                Seminar Hasil
                                            </li>
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-blue-100 text-blue-600 text-xs font-bold flex-shrink-0">4</span>
                                                Sidang Skripsi
                                            </li>
                                        </ul>

                                        <!-- Badge -->
                                        <div class="text-center">
                                            <span class="inline-block px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">Proses Standar</span>
                                        </div>

                                        <!-- Selection Indicator -->
                                        <div class="mt-5 pt-4 border-t border-gray-200">
                                            <div class="flex items-center justify-center gap-2 text-sm font-semibold text-blue-600 peer-checked:block hidden">
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                </svg>
                                                Terpilih
                                            </div>
                                            <div class="flex items-center justify-center text-sm text-gray-400 peer-checked:hidden">
                                                Klik untuk memilih
                                            </div>
                                        </div>
                                    </div>
                                </label>

                                <!-- JALUR PUBLIKASI -->
                                <label for="jalur-publikasi" class="cursor-pointer group">
                                    <input type="radio" name="jalur" value="publikasi" id="jalur-publikasi" class="hidden peer" required>
                                    
                                    <div class="h-full bg-white rounded-2xl border-2 border-gray-300 peer-checked:border-purple-500 peer-checked:bg-purple-50 p-6 transition hover:shadow-lg">
                                        <!-- Icon -->
                                        <div class="flex justify-center mb-5">
                                            <div class="w-16 h-16 bg-gradient-to-br from-purple-400 to-purple-600 rounded-full flex items-center justify-center shadow-lg">
                                                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Title -->
                                        <h3 class="text-xl font-bold text-center text-gray-900 mb-2">Jalur Publikasi</h3>
                                        <p class="text-center text-gray-600 text-sm mb-4">Skripsi dengan publikasi artikel ilmiah</p>

                                        <!-- Process List -->
                                        <ul class="space-y-2 mb-4">
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-purple-100 text-purple-600 text-xs font-bold flex-shrink-0">1</span>
                                                Seminar Proposal
                                            </li>
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-purple-100 text-purple-600 text-xs font-bold flex-shrink-0">2</span>
                                                Bimbingan Artikel
                                            </li>
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-purple-100 text-purple-600 text-xs font-bold flex-shrink-0">3</span>
                                                Submit ke Jurnal
                                            </li>
                                            <li class="flex items-center gap-2 text-sm text-gray-700">
                                                <span class="flex items-center justify-center w-5 h-5 rounded-full bg-purple-100 text-purple-600 text-xs font-bold flex-shrink-0">4</span>
                                                Evaluasi Publikasi
                                            </li>
                                        </ul>

                                        <!-- Badge -->
                                        <div class="text-center">
                                            <span class="inline-block px-3 py-1 bg-purple-100 text-purple-700 text-xs font-semibold rounded-full">Dengan Publikasi</span>
                                        </div>

                                        <!-- Selection Indicator -->
                                        <div class="mt-5 pt-4 border-t border-gray-200">
                                            <div class="flex items-center justify-center gap-2 text-sm font-semibold text-purple-600 peer-checked:block hidden">
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                </svg>
                                                Terpilih
                                            </div>
                                            <div class="flex items-center justify-center text-sm text-gray-400 peer-checked:hidden">
                                                Klik untuk memilih
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            <!-- Action Button -->
                            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                                <p class="text-sm text-gray-600">Pilihan jalur tidak dapat diubah setelah dikonfirmasi</p>
                                <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white font-semibold rounded-xl transition shadow-md hover:shadow-lg">
                                    <span>Pilih Jalur</span>
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    @else
                        <!-- Jalur Already Selected -->
                        <div class="space-y-6">
                            <div class="flex items-start gap-4 p-5 bg-purple-50 border border-purple-200 rounded-xl">
                                <svg class="w-6 h-6 text-purple-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <div class="flex-1">
                                    <p class="font-semibold text-purple-800">Anda telah memilih jalur</p>
                                    <p class="text-sm text-purple-700 mt-1">
                                        Jalur {{ $mahasiswa->isJalurReguler() ? 'Reguler' : 'Publikasi' }} - Dipilih pada {{ $mahasiswa->jalur_selected_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                                    </p>
                                </div>
                            </div>

                            <!-- Selected Jalur Details -->
                            <div class="rounded-xl border-2 {{ $mahasiswa->isJalurReguler() ? 'border-blue-300 bg-blue-50' : 'border-purple-300 bg-purple-50' }} p-6">
                                <div class="flex items-center justify-center mb-4">
                                    <div class="w-14 h-14 rounded-full {{ $mahasiswa->isJalurReguler() ? 'bg-blue-200' : 'bg-purple-200' }} flex items-center justify-center">
                                        @if($mahasiswa->isJalurReguler())
                                            <svg class="w-8 h-8 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        @else
                                            <svg class="w-8 h-8 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                            </svg>
                                        @endif
                                    </div>
                                </div>

                                <h4 class="text-center text-2xl font-bold {{ $mahasiswa->isJalurReguler() ? 'text-blue-900' : 'text-purple-900' }} mb-4">
                                    Jalur {{ $mahasiswa->isJalurReguler() ? 'Reguler' : 'Publikasi' }}
                                </h4>

                                <p class="text-center {{ $mahasiswa->isJalurReguler() ? 'text-blue-800' : 'text-purple-800' }} text-sm mb-6">
                                    {{ $mahasiswa->isJalurReguler() ? 'Skripsi konvensional dengan proses lengkap' : 'Skripsi dengan publikasi artikel ilmiah' }}
                                </p>

                                <ul class="space-y-2">
                                    @if($mahasiswa->isJalurReguler())
                                        <li class="flex items-center gap-3 text-blue-900">
                                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Seminar Proposal</span>
                                        </li>
                                        <li class="flex items-center gap-3 text-blue-900">
                                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Bimbingan Skripsi</span>
                                        </li>
                                        <li class="flex items-center gap-3 text-blue-900">
                                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Seminar Hasil</span>
                                        </li>
                                        <li class="flex items-center gap-3 text-blue-900">
                                            <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Sidang Skripsi</span>
                                        </li>
                                    @else
                                        <li class="flex items-center gap-3 text-purple-900">
                                            <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Seminar Proposal</span>
                                        </li>
                                        <li class="flex items-center gap-3 text-purple-900">
                                            <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Bimbingan Artikel</span>
                                        </li>
                                        <li class="flex items-center gap-3 text-purple-900">
                                            <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Submit Artikel ke Jurnal</span>
                                        </li>
                                        <li class="flex items-center gap-3 text-purple-900">
                                            <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                            </svg>
                                            <span class="text-sm">Evaluasi Publikasi</span>
                                        </li>
                                    @endif
                                </ul>
                            </div>

                            <div class="pt-6 border-t border-gray-200">
                                <a href="{{ route('mahasiswa.dashboard') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white font-semibold rounded-xl transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                    </svg>
                                    <span>Kembali ke Dashboard</span>
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Info Box -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6">
            <div class="flex gap-3">
                <svg class="w-6 h-6 text-blue-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 5v8a2 2 0 01-2 2h-5l-5 4v-4H4a2 2 0 01-2-2V5a2 2 0 012-2h12a2 2 0 012 2zM7 8H5v2h2V8zm2 0h2v2H9V8zm6 0h-2v2h2V8z" clip-rule="evenodd"></path>
                </svg>
                <div>
                    <h4 class="font-semibold text-blue-900 mb-1">Catatan Penting</h4>
                    <p class="text-sm text-blue-800">Semua jawaban eligibility harus "Ya" untuk dapat melanjutkan. Pilihan jalur tidak dapat diubah setelah dikonfirmasi.</p>
                </div>
            </div>
        </div>

        <div class="bg-purple-50 border border-purple-200 rounded-xl p-6">
            <div class="flex gap-3">
                <svg class="w-6 h-6 text-purple-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 5v8a2 2 0 01-2 2h-5l-5 4v-4H4a2 2 0 01-2-2V5a2 2 0 012-2h12a2 2 0 012 2zM7 8H5v2h2V8zm2 0h2v2H9V8zm6 0h-2v2h2V8z" clip-rule="evenodd"></path>
                </svg>
                <div>
                    <h4 class="font-semibold text-purple-900 mb-1">Setelah Memilih Jalur</h4>
                    <p class="text-sm text-purple-800">Anda dapat melanjutkan ke tahap berikutnya: Pengajuan Topik Skripsi. Akses halaman "Usulan Skripsi" di menu samping.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
