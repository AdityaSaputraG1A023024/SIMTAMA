@extends('layouts.sidebar')

@section('pageTitle', 'Cek Kelayakan Tugas Akhir')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="page-stack">
        <section class="space-y-3">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Tahap 1 dari 3</p>
                    <h2 class="mt-1 text-2xl font-semibold text-slate-900">Cek Kelayakan Tugas Akhir</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Jawab semua pertanyaan berikut. Anda bisa lanjut ke pemilihan jalur hanya jika seluruh jawaban adalah <strong>Ya</strong>.
                    </p>
                </div>

                <div class="rounded-xl border px-4 py-3 text-sm lg:min-w-[280px] {{ $mahasiswa->eligible_checked_at ? ($mahasiswa->is_eligible_ta ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800') : 'border-slate-200 bg-white text-slate-700' }}">
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $mahasiswa->eligible_checked_at ? ($mahasiswa->is_eligible_ta ? 'text-emerald-700' : 'text-amber-700') : 'text-slate-500' }}">
                        Status terakhir
                    </p>
                    @if ($mahasiswa->eligible_checked_at)
                        <p class="mt-1 font-semibold">
                            {{ $mahasiswa->is_eligible_ta ? 'Memenuhi syarat' : 'Belum memenuhi syarat' }}
                        </p>
                        <p class="mt-1 text-xs">
                            Dicek {{ $mahasiswa->eligible_checked_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                        </p>
                    @else
                        <p class="mt-1 font-semibold">Belum pernah dicek</p>
                        <p class="mt-1 text-xs text-slate-500">Hasil akan muncul setelah form dikirim.</p>
                    @endif
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="grid divide-y divide-slate-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Langkah 1</p>
                        <p class="mt-1 text-sm font-medium text-slate-900">Cek eligibility</p>
                    </div>
                    <div class="px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Langkah 2</p>
                        <p class="mt-1 text-sm text-slate-600">Pilih jalur skripsi</p>
                    </div>
                    <div class="px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Langkah 3</p>
                        <p class="mt-1 text-sm text-slate-600">Ajukan usulan skripsi</p>
                    </div>
                </div>
            </div>
        </section>

        @if ($errors->any())
            <section class="rounded-xl border border-red-200 bg-red-50 p-4">
                <h3 class="text-sm font-semibold text-red-800">Periksa kembali isian Anda</h3>
                <ul class="mt-3 space-y-2 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <form action="{{ route('mahasiswa.eligibility.store') }}" method="POST">
                @csrf

                <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
                    <h3 class="text-base font-semibold text-slate-900">Form cek eligibility</h3>
                    <p class="mt-1 text-sm text-slate-500">Pilih <strong>Ya</strong> atau <strong>Tidak</strong> untuk setiap syarat berikut.</p>
                </div>

                <div class="divide-y divide-slate-200">
                    @foreach ($questions as $field => $question)
                        <div class="px-4 py-4 sm:px-6">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div class="min-w-0 max-w-3xl">
                                    <p class="text-sm font-semibold leading-6 text-slate-900">{{ $loop->iteration }}. {{ $question }}</p>
                                </div>

                                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:justify-end">
                                    @foreach (['ya' => 'Ya', 'tidak' => 'Tidak'] as $value => $label)
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                name="{{ $field }}"
                                                value="{{ $value }}"
                                                class="peer sr-only"
                                                @checked(old($field) === $value)
                                            >
                                            <span class="inline-flex w-full min-w-[92px] items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition peer-checked:border-sky-600 peer-checked:bg-sky-50 peer-checked:text-sky-700">
                                                {{ $label }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            @error($field)
                                <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-4 py-4 sm:px-6">
                    <label class="flex items-start gap-3">
                        <input
                            type="checkbox"
                            name="declaration"
                            value="1"
                            class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                            @checked(old('declaration'))
                        >
                        <span class="text-sm leading-6 text-slate-700">
                            Saya menyatakan bahwa data yang saya isi benar dan siap menerima konsekuensi jika terdapat ketidaksesuaian.
                        </span>
                    </label>
                    @error('declaration')
                        <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1 text-sm text-slate-500">
                        <p>Semua jawaban harus <strong>Ya</strong> untuk melanjutkan ke tahap berikutnya.</p>
                        <p>Jika lolos, Anda akan diarahkan ke halaman pemilihan jalur.</p>
                    </div>
                    <button type="submit" class="btn-primary justify-center sm:w-auto">
                        Cek Kelayakan
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white px-4 py-4 sm:px-6">
            <div class="grid gap-3 text-sm text-slate-600 md:grid-cols-3">
                <p>Data pada halaman ini bersifat self-assessment dan waktu pengecekan terakhir akan disimpan oleh sistem.</p>
                <p>Jika belum memenuhi syarat, Anda bisa melakukan pengecekan ulang setelah kondisi akademik terpenuhi.</p>
                <p>Tampilan dibuat lebih ringkas agar pengisian lebih fokus dan tetap nyaman digunakan di layar mobile.</p>
            </div>
        </section>
    </div>
@endsection
