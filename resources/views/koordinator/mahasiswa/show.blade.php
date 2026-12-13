@extends('layouts.sidebar')

@section('pageTitle', 'Detail Progress Mahasiswa')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@php
    $toneClasses = [
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-200',
        'amber' => 'bg-amber-100 text-amber-700 ring-amber-200',
        'green' => 'bg-green-100 text-green-700 ring-green-200',
        'red' => 'bg-red-100 text-red-700 ring-red-200',
        'blue' => 'bg-blue-100 text-blue-700 ring-blue-200',
        'rose' => 'bg-rose-100 text-rose-700 ring-rose-200',
        'emerald' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'indigo' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',
        'sky' => 'bg-sky-100 text-sky-700 ring-sky-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];

    $stateTones = ['done' => 'green', 'current' => 'blue', 'warning' => 'amber', 'blocked' => 'gray', 'upcoming' => 'gray'];
    $stateLabels = ['done' => 'Selesai', 'current' => 'Berjalan', 'warning' => 'Perlu perbaikan', 'blocked' => 'Belum memenuhi', 'upcoming' => 'Belum dimulai'];

    $teamLabel = function ($usulan) {
        $parts = array_filter([
            $usulan->pembimbingUtama?->name ? 'PU: ' . $usulan->pembimbingUtama->name : null,
            $usulan->pembimbingPendamping?->name ? 'PP: ' . $usulan->pembimbingPendamping->name : null,
            $usulan->penguji1?->name ? 'P1: ' . $usulan->penguji1->name : null,
            $usulan->penguji2?->name ? 'P2: ' . $usulan->penguji2->name : null,
        ]);

        return $parts ? implode(' | ', $parts) : '-';
    };

    $jalurLabel = match ($mahasiswa->jalur) {
        'publikasi' => 'Publikasi',
        'reguler' => 'Reguler',
        default => 'Belum pilih jalur',
    };

    $flowMap = [
        'reguler' => [
            'sempro' => 'Seminar Proposal',
            'semhas' => 'Seminar Hasil',
            'sidang' => 'Sidang Skripsi',
        ],
        'publikasi' => [
            'sempro' => 'Seminar Proposal',
            'evaluasi_publikasi' => 'Sidang Publikasi',
        ],
    ];

    $progressLookup = $progressItems->keyBy('jenis');
    $visibleFlow = collect($flowMap[$mahasiswa->jalur] ?? []);

    $visibleProgressItems = $visibleFlow->map(function (string $label, string $jenis) use ($progressLookup, $progres) {
        $item = $progressLookup->get($jenis, [
            'label' => $label,
            'jenis' => $jenis,
            'status' => 'belum_dibuat',
            'status_label' => 'Belum Dibuat',
            'tone' => 'gray',
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'last_uploaded_at' => null,
            'jadwal' => null,
        ]);

        $item['progres'] = $progres[$jenis];

        return $item;
    })->values();

@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Detail Progress Mahasiswa</h2>
                <p class="mt-1 text-sm text-slate-600">Pantau identitas, tahapan aktif, dan riwayat penting mahasiswa secara ringkas.</p>
            </div>
            <a href="{{ route('koordinator.mahasiswa.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                Kembali ke Daftar
            </a>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-white via-sky-50 to-emerald-50 shadow-sm">
            <div class="grid gap-5 p-5 lg:grid-cols-[1.35fr,0.65fr] lg:p-6">
                <div class="flex items-start gap-4">
                    <div class="rounded-2xl border border-white/80 bg-white/90 p-1 shadow-sm">
                        <x-user-avatar :user="$mahasiswa->user" size="h-16 w-16" text="text-lg" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xl font-bold text-slate-900">{{ $mahasiswa->user->name }}</h3>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $toneClasses[$progressStage['tone']] ?? $toneClasses['slate'] }}">
                                {{ $progressStage['label'] }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-sm text-slate-600">
                            {{ $mahasiswa->npm }} | Angkatan {{ $mahasiswa->angkatan ?? '-' }} | Jalur {{ $jalurLabel }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                    <div class="rounded-xl border border-white/70 bg-white/85 p-3.5 shadow-sm backdrop-blur">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Usulan Skripsi</p>
                        <p class="mt-1.5 text-xl font-bold text-slate-900">{{ $summary['usulan_total'] }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $latestUsulan ? ucfirst($latestUsulan->status) : 'Belum ada usulan' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/70 bg-white/85 p-3.5 shadow-sm backdrop-blur">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Bimbingan</p>
                        <p class="mt-1.5 text-xl font-bold text-slate-900">{{ $summary['bimbingan_total'] }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $summary['bimbingan_pending'] }} pending | {{ $summary['bimbingan_approved'] }} approved</p>
                    </div>
                    <div class="rounded-xl border border-white/70 bg-white/85 p-3.5 shadow-sm backdrop-blur">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Tahap Aktif</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-900">{{ $progressStage['label'] }}</p>
                        <p class="mt-1 text-xs text-slate-600">
                            {{ $visibleProgressItems->where('status', '!=', 'belum_ajukan')->count() > 0 ? 'Sudah ada aktivitas progress' : 'Progress belum dibuat' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Informasi Mahasiswa</h3>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-r from-slate-50 to-white">
                <div class="grid gap-0 lg:grid-cols-[1.2fr,0.8fr]">
                    <div class="p-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Profil Inti</p>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nama</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa->user->name }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">NPM</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa->npm ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Angkatan</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa->angkatan ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Jalur</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $jalurLabel }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900 break-all">{{ $mahasiswa->user->email ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nomor HP</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa->user->phone ?: '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 bg-slate-50/70 p-5 lg:border-l lg:border-t-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Pendampingan</p>
                        <div class="mt-4 space-y-3">
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Dosen PA</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa->dosenPA?->name ?: '-' }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Status Akun</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa->user->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Progress Akademik</h3>
                    <p class="mt-1 text-sm text-slate-500">Tahapan disesuaikan dengan jalur mahasiswa dan diringkas agar mudah dipahami.</p>
                </div>
                <div class="flex flex-col items-start gap-2 sm:items-end">
                    @if($mahasiswa->jalur)
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                            Alur {{ $jalurLabel }}
                        </span>
                    @endif
                    @if($latestUsulan)
                        <a href="{{ route('koordinator.tahap.show', $latestUsulan) }}" class="inline-flex items-center rounded-xl border border-sky-200 px-4 py-2 text-sm font-semibold text-sky-700 shadow-sm transition hover:bg-sky-50">
                            Lihat Detail Penilaian Tahap
                        </a>
                    @endif
                </div>
            </div>

            @if(!$mahasiswa->jalur)
                <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800">
                    Jalur skripsi mahasiswa belum dipilih, sehingga progress akademik belum dapat ditampilkan secara spesifik.
                </div>
            @else
                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($visibleProgressItems as $index => $item)
                        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-white to-slate-50 p-5 shadow-sm">
                            <div class="absolute right-4 top-4 text-4xl font-bold leading-none text-slate-100">
                                {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                            </div>

                            <div class="relative">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tahap {{ $index + 1 }}</p>
                                        <h4 class="mt-2 text-lg font-semibold text-slate-900">{{ $item['label'] }}</h4>
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $toneClasses[$stateTones[$item['progres']['state']]] }}">
                                        {{ $stateLabels[$item['progres']['state']] }}
                                    </span>
                                </div>

                                <p class="mt-4 text-sm leading-6 text-slate-600">{{ $item['progres']['description'] }}</p>
                                @if($item['progres']['syarat'] ?? [])
                                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-6">
                                        @foreach($item['progres']['syarat'] as $alasan)<li>{{ $alasan }}</li>@endforeach
                                    </ul>
                                @endif

                                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">Status Berkas</p>
                                        <p class="mt-2 text-sm font-semibold text-slate-900">{{ $item['status_label'] }}</p>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">Update Terakhir</p>
                                        <p class="mt-2 text-sm font-semibold text-slate-900">
                                            {{ $item['last_uploaded_at'] ? $item['last_uploaded_at']->translatedFormat('d M Y H:i') : 'Belum ada' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach([$kompre, $administrasiAkhir] as $item)
                    <div class="rounded-2xl border border-slate-200 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h4 class="text-base font-semibold text-slate-900">{{ $item['title'] }}</h4>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $toneClasses[$stateTones[$item['state']]] }}">{{ $stateLabels[$item['state']] }}</span>
                        </div>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $item['description'] }}</p>
                        @if($item['syarat'] ?? [])
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-6">
                                @foreach($item['syarat'] as $alasan)<li>{{ $alasan }}</li>@endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Request Pindah Jalur</h3>
                    <p class="mt-1 text-sm text-slate-500">Koordinator dapat menyetujui atau menolak perpindahan jalur mahasiswa dari sini.</p>
                </div>
            </div>

            <div class="mt-5 space-y-4">
                @forelse($mahasiswa->pindahJalurRequests as $requestItem)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ ucfirst($requestItem->jalur_lama) }} ke {{ ucfirst($requestItem->jalur_baru) }}</p>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $requestItem->status === 'pending' ? 'bg-amber-100 text-amber-700' : ($requestItem->status === 'disetujui' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') }}">
                                        {{ $requestItem->statusLabel() }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ $requestItem->alasan }}</p>
                                <p class="mt-2 text-xs text-slate-500">
                                    Usulan lama: {{ $requestItem->usulanLama?->judul ?? '-' }} | Dibuat {{ $requestItem->created_at->translatedFormat('d M Y H:i') }}
                                    @if($requestItem->approvedBy)
                                        | Diproses oleh {{ $requestItem->approvedBy->name }}
                                    @endif
                                </p>
                            </div>

                            @if($requestItem->status === 'pending')
                                <div class="flex flex-wrap gap-2">
                                    <form action="{{ route('koordinator.pindah-jalur-requests.approve', $requestItem) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                            Setujui
                                        </button>
                                    </form>
                                    <form action="{{ route('koordinator.pindah-jalur-requests.reject', $requestItem) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada request pindah jalur.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Request Reset Usulan</h3>
                    <p class="mt-1 text-sm text-slate-500">Approve reset tanpa memaksa UI mahasiswa langsung berubah. Mahasiswa akan mengonfirmasi sendiri sebelum draft baru dibuat.</p>
                </div>
            </div>

            <div class="mt-5 space-y-4">
                @forelse($mahasiswa->resetUsulanRequests as $requestItem)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $requestItem->usulanLama?->judul ?? 'Usulan lama' }}</p>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $requestItem->status === 'pending' ? 'bg-amber-100 text-amber-700' : ($requestItem->status === 'disetujui' ? 'bg-green-100 text-green-700' : ($requestItem->status === 'acknowledged' ? 'bg-sky-100 text-sky-700' : 'bg-red-100 text-red-700')) }}">
                                        {{ $requestItem->statusLabel() }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ $requestItem->alasan }}</p>
                                <p class="mt-2 text-xs text-slate-500">
                                    Dibuat {{ $requestItem->created_at->translatedFormat('d M Y H:i') }}
                                    @if($requestItem->approvedBy)
                                        | Diproses oleh {{ $requestItem->approvedBy->name }}
                                    @endif
                                </p>
                            </div>

                            @if($requestItem->status === 'pending')
                                <div class="flex flex-wrap gap-2">
                                    <form action="{{ route('koordinator.reset-usulan-requests.approve', $requestItem) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                            Setujui
                                        </button>
                                    </form>
                                    <form action="{{ route('koordinator.reset-usulan-requests.reject', $requestItem) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada request reset usulan.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Riwayat Usulan Skripsi</h3>
                    <p class="mt-1 text-sm text-slate-500">Tetap disimpan untuk kebutuhan monitoring, tetapi tampil lebih rapi.</p>
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Judul</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">KBK</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Submit</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($mahasiswa->usulanSkripsi as $usulan)
                            <tr class="align-top">
                                <td class="px-4 py-4 text-sm text-slate-900">
                                    <p class="font-semibold">{{ $usulan->judul }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $teamLabel($usulan) }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm text-slate-700">{{ $usulan->kbk?->nama ?? '-' }}</td>
                                <td class="px-4 py-4 text-sm text-slate-700">{{ $usulan->submitted_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-4 text-sm text-slate-700">{{ ucfirst($usulan->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada usulan skripsi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Riwayat Bimbingan</h3>
                <p class="mt-1 text-sm text-slate-500">Daftar singkat aktivitas bimbingan mahasiswa.</p>
            </div>

            <div class="mt-5 space-y-3">
                @forelse($mahasiswa->bimbingan->take(6) as $bimbingan)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-semibold text-slate-900">{{ $bimbingan->topik }}</p>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                {{ ucfirst($bimbingan->status) }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">{{ $bimbingan->dosen?->name ?? '-' }} | {{ $bimbingan->jenis_pembimbing ?? '-' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $bimbingan->tanggal_bimbingan?->translatedFormat('d M Y') ?? '-' }}</p>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada data bimbingan.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
