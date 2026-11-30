@extends('layouts.sidebar')

@section('pageTitle', 'Ajukan Usulan Skripsi')

@section('navigation')
    @include('mahasiswa.partials.navigation', ['mahasiswa' => $mahasiswa])
@endsection

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Ajukan Usulan Skripsi</h2>
        <p class="text-gray-500 mt-1">Lengkapi data dan unggah dokumen dalam format PDF</p>
        @php($currentAttemptUsulan = $draftUsulan ?? $activeUsulan ?? null)
        @if($currentAttemptUsulan)
            <p class="mt-2 text-sm font-medium text-primary-700">
                Percobaan ke-{{ $currentAttemptUsulan->attempt_ke }}
            </p>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-[2fr,1fr]">

        <!-- FORM -->
        <div class="bg-white rounded-2xl shadow-md border p-6 space-y-6">

            @if($draftUsulan?->isRestartDraft())
                <div class="rounded-xl border border-blue-300 bg-blue-50 p-4">
                    <h3 class="font-semibold text-blue-800">Draft Jalur Baru Siap Dilanjutkan</h3>
                    <p class="text-sm text-blue-700 mt-1">Sistem sudah menyiapkan draft usulan untuk jalur {{ ucfirst($draftUsulan->jalur) }}. Lengkapi form ini untuk memulai kembali dari tahap pengajuan judul.</p>
                </div>
            @elseif($draftUsulan)
                <div class="rounded-xl border border-sky-300 bg-sky-50 p-4">
                    <h3 class="font-semibold text-sky-800">Draft Usulan Tersedia</h3>
                    <p class="text-sm text-sky-700 mt-1">Anda masih memiliki draft usulan yang belum dikirim. Lengkapi atau perbarui form ini lalu kirimkan usulan saat sudah siap.</p>
                </div>
            @endif

            @if($hasApprovedRestartConfirmation)
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4">
                <h3 class="font-semibold text-emerald-800">Reset Sudah Disetujui</h3>
                <p class="text-sm text-emerald-700 mt-1">Untuk menghindari perubahan UI yang mendadak, draft baru belum dibuat otomatis. Buka halaman status usulan lalu klik <strong>OK, lanjutkan</strong>.</p>
                <div class="mt-4">
                    <a href="{{ route('mahasiswa.usulan.index') }}" class="inline-flex items-center rounded-lg border border-emerald-300 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100">
                        Buka Halaman Status Usulan
                    </a>
                </div>
            </div>
            @elseif($restartableUsulan)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4">
                <h3 class="font-semibold text-amber-800">Mulai Ulang Belum Dikonfirmasi</h3>
                <p class="text-sm text-amber-700 mt-1">{{ $restartableUsulan->restartReasonMessage() }}</p>
                <div class="mt-4">
                    <a href="{{ route('mahasiswa.usulan.index') }}" class="inline-flex items-center rounded-lg border border-amber-300 px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-100">
                        Buka Halaman Status Usulan
                    </a>
                </div>
            </div>
            @endif

            @if(!$canSubmit)
            <div class="rounded-xl border border-yellow-300 bg-yellow-50 p-4">
                <h3 class="font-semibold text-yellow-800">Pengajuan belum tersedia</h3>
                <p class="text-sm text-yellow-700 mt-1">{{ $blockedReason }}</p>
            </div>
            @endif

            <form action="{{ route('mahasiswa.usulan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- JUDUL -->
                <div class="space-y-2">
                    <label class="text-sm font-semibold text-gray-700">Judul Skripsi</label>
                    <input type="text" name="judul" value="{{ old('judul', $draftUsulan?->isRestartDraft() ? '' : $draftUsulan?->judul) }}" maxlength="255"
                        @disabled(!$canSubmit)
                        class="w-full rounded-xl border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    @error('judul')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- DESKRIPSI -->
                <div class="space-y-2">
                    <label class="text-sm font-semibold text-gray-700">Abstrak / Deskripsi</label>
                    <textarea name="deskripsi" rows="5" maxlength="3000"
                        @disabled(!$canSubmit)
                        class="w-full rounded-xl border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">{{ old('deskripsi', $draftUsulan?->isRestartDraft() ? '' : $draftUsulan?->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- KBK -->
                <div class="space-y-2">
                    <label class="text-sm font-semibold text-gray-700">Kelompok Bidang Keahlian</label>
                    <select name="kbk_id" @disabled(!$canSubmit)
                        class="w-full rounded-xl border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <option value="">Pilih KBK</option>
                        @foreach($kbkList as $kbk)
                            <option value="{{ $kbk->id }}" @selected(old('kbk_id', $draftUsulan?->kbk_id) == $kbk->id)>
                                {{ $kbk->kode }} - {{ $kbk->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('kbk_id')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- FILE UPLOAD (VERTICAL) -->
                <div class="space-y-4">
                    <h4 class="text-sm font-semibold text-gray-800">Dokumen Wajib</h4>

                    <!-- ITEM -->
                    @foreach([
                        ['name' => 'proposal_pdf', 'label' => 'Proposal Penelitian'],
                        ['name' => 'transkrip_pdf', 'label' => 'Transkrip Nilai'],
                        ['name' => 'krs_pdf', 'label' => 'Kartu Rencana Studi']
                    ] as $file)

                    <div class="border rounded-xl p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-700">{{ $file['label'] }}</p>
                            <p class="text-xs text-gray-400">Format PDF, max 10MB</p>
                        </div>

                        <input type="file" name="{{ $file['name'] }}" accept="application/pdf"
                            @disabled(!$canSubmit)
                            class="text-sm file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-primary-700 hover:file:bg-primary-100">
                    </div>

                    @error($file['name'])
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    @endforeach
                </div>

                <!-- SUBMIT -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-t pt-5">
                    <p class="text-xs text-gray-400">
                        Pastikan semua file valid sebelum mengirim
                    </p>

                    <button type="submit" @disabled(!$canSubmit)
                        class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-primary-600 text-white font-semibold hover:bg-primary-700 transition disabled:bg-gray-300">
                        {{ $draftUsulan ? 'Lanjutkan dan Kirim Usulan' : 'Kirim Usulan' }}
                    </button>
                </div>

            </form>
        </div>

        <!-- SIDEBAR -->
        <div class="space-y-5">

            <!-- KETENTUAN -->
            <div class="bg-white rounded-2xl shadow-md border p-5">
                <h3 class="font-semibold text-gray-900">Ketentuan</h3>
                <ul class="mt-3 space-y-2 text-sm text-gray-600">
                    <li>✔ Sudah memilih jalur skripsi</li>
                    <li>✔ Periode pengajuan aktif</li>
                    <li>✔ Tidak ada usulan aktif</li>
                    <li>✔ Bisa ajukan ulang jika ditolak</li>
                </ul>
            </div>

            <!-- PERIODE -->
            <div class="bg-white rounded-2xl shadow-md border p-5">
                <h3 class="font-semibold text-gray-900">Status Periode</h3>

                @if($periode)
                    <p class="mt-2 text-sm">
                        <span class="font-semibold">{{ $periode->jenis_label }}</span>
                        <span class="{{ $periode->isCurrentlyOpen() ? 'text-green-600' : 'text-red-500' }}">
                            {{ $periode->isCurrentlyOpen() ? 'aktif' : 'tidak aktif' }}
                        </span>
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        {{ $periode->tanggal_mulai?->translatedFormat('d M Y') ?? '-' }}
                        -
                        {{ $periode->tanggal_selesai?->translatedFormat('d M Y') ?? '-' }}
                    </p>
                @else
                    <p class="text-sm text-gray-400 mt-2">Belum tersedia</p>
                @endif
            </div>

            <!-- STATUS -->
            <div class="bg-white rounded-2xl shadow-md border p-5">
                <h3 class="font-semibold text-gray-900">Status Usulan</h3>
                <p class="text-sm text-gray-500 mt-2">
                    Cek riwayat dan hasil review usulan kamu
                </p>

                <a href="{{ route('mahasiswa.usulan.index') }}"
                    class="mt-4 block text-center w-full rounded-xl border border-primary-200 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50">
                    Lihat Status
                </a>
            </div>

        </div>
    </div>
</div>
@endsection
