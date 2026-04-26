@extends('layouts.sidebar')

@section('pageTitle', 'Cek Kelayakan Tugas Akhir')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
    <div class="page-stack">
        <section class="app-panel overflow-hidden">
            <div class="relative overflow-hidden px-6 py-6" style="background: linear-gradient(135deg, #1E4FA3 0%, #173B7A 100%);">
                <div class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/5"></div>
                <div class="absolute bottom-0 right-20 h-16 w-16 rounded-full bg-white/5"></div>

                <div class="relative flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="max-w-3xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-blue-100/80">Tahap 1 dari 3</p>
                        <h2 class="mt-3 text-2xl font-semibold text-white md:text-3xl">Cek Kelayakan Tugas Akhir</h2>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-50/90">
                            Jawab seluruh pertanyaan berikut secara jujur. Anda hanya dapat melanjutkan ke pemilihan jalur jika seluruh jawaban adalah <strong>Ya</strong>.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white/90 backdrop-blur">
                        <p class="text-xs uppercase tracking-wider text-blue-100/70">Status terakhir</p>
                        @if ($mahasiswa->eligible_checked_at)
                            <p class="mt-1 font-semibold">
                                {{ $mahasiswa->is_eligible_ta ? 'Memenuhi syarat' : 'Belum memenuhi syarat' }}
                            </p>
                            <p class="mt-1 text-xs text-blue-100/80">
                                Dicek {{ $mahasiswa->eligible_checked_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                            </p>
                        @else
                            <p class="mt-1 font-semibold">Belum pernah dicek</p>
                            <p class="mt-1 text-xs text-blue-100/80">Lengkapi form untuk melihat hasil kelayakan Anda.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if ($errors->any())
            <section class="rounded-2xl border border-red-200 bg-red-50 p-5">
                <h3 class="text-sm font-semibold text-red-800">Periksa kembali isian Anda</h3>
                <ul class="mt-3 space-y-2 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="grid gap-6 xl:grid-cols-[1.7fr,0.9fr]">
            <article class="app-panel p-6 md:p-7">
                <form action="{{ route('mahasiswa.eligibility.store') }}" method="POST" class="space-y-6">
                    @csrf

                    @foreach ($questions as $field => $question)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div class="max-w-2xl">
                                    <p class="text-base font-semibold text-slate-900">{{ $question }}</p>
                                    <p class="mt-1 text-sm text-slate-500">Pilih jawaban yang paling sesuai dengan kondisi Anda saat ini.</p>
                                </div>

                                <div class="flex flex-wrap gap-3">
                                    @foreach (['ya' => 'Ya', 'tidak' => 'Tidak'] as $value => $label)
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                name="{{ $field }}"
                                                value="{{ $value }}"
                                                class="peer sr-only"
                                                @checked(old($field) === $value)
                                            >
                                            <span class="inline-flex min-w-24 items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition peer-checked:border-primary-600 peer-checked:bg-primary-50 peer-checked:text-primary-700">
                                                {{ $label }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            @error($field)
                                <p class="mt-3 text-sm font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <label class="flex items-start gap-3">
                            <input
                                type="checkbox"
                                name="declaration"
                                value="1"
                                class="mt-1 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                @checked(old('declaration'))
                            >
                            <span class="text-sm leading-6 text-slate-700">
                                Saya menyatakan bahwa data yang saya isi adalah benar dan saya bersedia menerima konsekuensi apabila terdapat ketidaksesuaian.
                            </span>
                        </label>
                        @error('declaration')
                            <p class="mt-3 text-sm font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-500">
                            Setelah hasil dinyatakan memenuhi syarat, Anda akan diarahkan ke tahap pemilihan jalur.
                        </p>
                        <button type="submit" class="btn-primary justify-center">
                            Cek Kelayakan
                        </button>
                    </div>
                </form>
            </article>

            <aside class="space-y-6">
                <article class="app-panel p-6">
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Alur Tugas Akhir</p>
                    <div class="mt-5 space-y-4">
                        <div class="rounded-2xl border border-primary-200 bg-primary-50 p-4">
                            <p class="text-sm font-semibold text-primary-700">1. Eligibility</p>
                            <p class="mt-1 text-sm text-primary-700/90">Isi self-assessment kelayakan mahasiswa.</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-sm font-semibold text-slate-800">2. Pilih Jalur</p>
                            <p class="mt-1 text-sm text-slate-500">Buka setelah Anda dinyatakan memenuhi syarat.</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-sm font-semibold text-slate-800">3. Usulan Skripsi</p>
                            <p class="mt-1 text-sm text-slate-500">Ajukan topik sesuai jalur yang dipilih.</p>
                        </div>
                    </div>
                </article>

                <article class="app-panel p-6">
                    <h3 class="text-lg font-semibold text-slate-900">Catatan Penting</h3>
                    <div class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
                        <p>Semua jawaban harus <strong>Ya</strong> untuk melanjutkan ke tahap berikutnya.</p>
                        <p>Data eligibility bersifat self-assessment dan dicatat bersama waktu pengecekan terakhir.</p>
                        <p>Jika belum memenuhi syarat, Anda dapat kembali melakukan pengecekan setelah kondisi Anda terpenuhi.</p>
                    </div>
                </article>
            </aside>
        </section>
    </div>
@endsection
