@extends('layouts.sidebar')

@section('pageTitle', 'Detail Review Usulan')

@section('navigation')
    @include('koordinator.partials.navigation')
@endsection

@php
    $documentLabels = [
        'proposal' => 'Proposal Penelitian',
        'transkrip' => 'Transkrip Nilai',
        'krs' => 'Kartu Rencana Studi',
    ];

    $currentTeamIds = collect([
        $usulan->pembimbing_utama_id,
        $usulan->pembimbing_pendamping_id,
        $usulan->penguji_1_id,
        $usulan->penguji_2_id,
    ])->filter()->values()->all();

    $backUrl = url()->previous();

    if ($backUrl === url()->current()) {
        $backUrl = route('koordinator.usulan.pending');
    }

    $statusConfig = match ($usulan->status) {
        'submitted' => ['label' => 'Pending', 'class' => 'bg-amber-100 text-amber-800 ring-amber-200'],
        'under_review' => ['label' => 'Under Review', 'class' => 'bg-sky-100 text-sky-800 ring-sky-200'],
        'approved' => ['label' => 'Approved', 'class' => 'bg-emerald-100 text-emerald-800 ring-emerald-200'],
        'rejected' => ['label' => 'Rejected', 'class' => 'bg-rose-100 text-rose-800 ring-rose-200'],
        default => ['label' => strtoupper($usulan->status), 'class' => 'bg-slate-100 text-slate-700 ring-slate-200'],
    };


    $reviewerOptions = $reviewerWorkloadList->map(fn ($dosen) => [
        'id' => (string) $dosen->id,
        'name' => $dosen->name,
        'kbk' => $dosen->kbk?->nama ?? 'Belum ditetapkan',
        'reviewerAktif' => (int) $dosen->reviewer_aktif_count,
        'reviewerSelesai' => (int) $dosen->reviewer_selesai_count,
        'reviewerTotal' => (int) $dosen->reviewer_total_count,
    ])->values();

    $teamOptions = $teamWorkloadList->map(fn ($dosen) => [
        'id' => (string) $dosen->id,
        'name' => $dosen->name,
        'kbk' => $dosen->kbk?->nama ?? 'Belum ditetapkan',
        'alasan' => collect(['pembimbing_utama_id', 'pembimbing_pendamping_id', 'penguji_1_id', 'penguji_2_id'])
            ->mapWithKeys(fn ($role) => [$role => $dosen->alasanTidakLayak($role)]),
        'pu' => (int) $dosen->pembimbing_utama_count,
        'pp' => (int) $dosen->pembimbing_pendamping_count,
        'penguji1' => (int) $dosen->penguji_satu_count,
        'penguji2' => (int) $dosen->penguji_dua_count,
        'total' => (int) $dosen->team_total_count,
    ])->values();

    $initialReviewerId = old('reviewer_id');

    $initialTeam = [
        'pembimbing_utama_id' => (string) old('pembimbing_utama_id', $usulan->pembimbing_utama_id),
        'pembimbing_pendamping_id' => (string) old('pembimbing_pendamping_id', $usulan->pembimbing_pendamping_id),
        'penguji_1_id' => (string) old('penguji_1_id', $usulan->penguji_1_id),
        'penguji_2_id' => (string) old('penguji_2_id', $usulan->penguji_2_id),
    ];

    $defaultTeamRole = collect([
        'pembimbing_utama_id',
        'pembimbing_pendamping_id',
        'penguji_1_id',
        'penguji_2_id',
    ])->first(fn ($role) => blank($initialTeam[$role])) ?? 'pembimbing_utama_id';

    $roleLabels = [
        'pembimbing_utama_id' => 'Pembimbing Utama',
        'pembimbing_pendamping_id' => 'Pembimbing Pendamping',
        'penguji_1_id' => 'Penguji 1',
        'penguji_2_id' => 'Penguji 2',
    ];

    $teamKbkOptions = $teamWorkloadList
        ->map(fn ($dosen) => $dosen->kbk?->nama)
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp

@section('content')
    <div
        x-data="detailUsulanPage({
            reviewerId: @js((string) $initialReviewerId),
            reviewerOptions: @js($reviewerOptions),
            team: @js($initialTeam),
            teamOptions: @js($teamOptions),
            usulanKbk: @js($usulan->kbk?->nama),
            selectedRole: @js($defaultTeamRole),
        })"
        class="space-y-6"
    >
        <section class="app-panel overflow-hidden p-6 md:p-8">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusConfig['class'] }}">
                            {{ $statusConfig['label'] }}
                        </span>
                        <span class="text-xs font-medium text-slate-400">
                            Dikirim {{ optional($usulan->submitted_at)->translatedFormat('d M Y H:i') ?? '-' }}
                        </span>
                    </div>

                    <h2 class="mt-3 text-xl font-bold tracking-tight text-slate-900 md:text-2xl">{{ $usulan->judul }}</h2>

                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
                        <span>{{ $usulan->mahasiswa->user->name }}</span>
                        <span>NPM {{ $usulan->mahasiswa->npm }}</span>
                        <span>{{ $usulan->kbk?->nama ?? 'KBK belum ditetapkan' }}</span>
                        @if($activeReview)
                            <span>Reviewer aktif: {{ $activeReview->reviewer->name }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <a href="{{ $backUrl }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Kembali
                    </a>
                </div>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-6">
                <h3 class="text-base font-semibold text-slate-900">Deskripsi Usulan</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $usulan->deskripsi }}</p>
            </div>
        </section>

        <section class="app-panel p-6 md:p-7">
            <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Dokumen Mahasiswa</h3>
                    <p class="mt-1 text-sm text-slate-500">Dokumen pendukung usulan ditata dalam satu tabel agar proses verifikasi lebih cepat.</p>
                </div>
                <span class="text-sm text-slate-500">{{ $usulan->documents->count() }} dokumen</span>
            </div>

            <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Jenis Dokumen</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama File</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Ukuran</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse($usulan->documents as $document)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-slate-900">{{ $documentLabels[$document->jenis_berkas] ?? ucfirst($document->jenis_berkas) }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $document->file_name }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-600">{{ number_format($document->file_size / 1024, 0) }} KB</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('usulan-documents.preview', $document) }}" target="_blank" class="inline-flex items-center rounded-lg border border-sky-200 px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">
                                                Preview
                                            </a>
                                            <a href="{{ route('usulan-documents.download', $document) }}" class="inline-flex items-center rounded-lg bg-sky-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-sky-700">
                                                Download
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada dokumen terlampir.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="app-panel p-6 md:p-7">
            <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Riwayat Reviewer</h3>
                </div>
                <span class="text-sm text-slate-500">{{ $usulan->reviews->count() }} riwayat</span>
            </div>

            <div class="mt-5 space-y-3">
                @forelse($usulan->reviews->sortByDesc('assigned_at') as $review)
                    @php
                        $reviewStatusClass = match ($review->status_review) {
                            'assigned' => 'bg-amber-100 text-amber-800 ring-amber-200',
                            'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
                            'rejected', 'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200',
                            default => 'bg-slate-100 text-slate-700 ring-slate-200',
                        };
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $review->reviewer->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Assigned {{ optional($review->assigned_at)->translatedFormat('d M Y H:i') ?? '-' }}
                                    oleh {{ $review->assignedBy->name }}
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold uppercase ring-1 ring-inset {{ $reviewStatusClass }}">
                                {{ $review->status_review }}
                            </span>
                        </div>
                        @if($review->catatan_reviewer)
                            <p class="mt-3 text-sm leading-6 text-slate-600">{{ $review->catatan_reviewer }}</p>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada riwayat reviewer.
                    </div>
                @endforelse
            </div>
        </section>

        <div class="space-y-6">
            @if($usulan->status === 'submitted' || (!$activeReview && $usulan->needsReassign()))
                <section class="app-panel p-6 md:p-7">
                    <div class="mx-auto max-w-none">
                        <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">{{ $usulan->status === 'submitted' ? 'Penentuan Reviewer' : 'Assign Reviewer Baru' }}</h3>
                                <p class="mt-1 text-sm text-slate-500">Pilih reviewer langsung dari tabel agar keputusan lebih cepat dan tetap mempertimbangkan beban dosen.</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Setelah informasi usulan</span>
                        </div>

                        @error('reviewer_id')
                            <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
                        @enderror
                        @error('review')
                            <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
                        @enderror

                        <form action="{{ route('koordinator.usulan.assign-reviewer', $usulan) }}" method="POST" class="mt-5 space-y-5">
                            @csrf
                            <input type="hidden" name="reviewer_id" x-model="reviewerId">

                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reviewer Terpilih</p>
                                <template x-if="selectedReviewer">
                                    <div class="mt-3 flex flex-col gap-1">
                                        <p class="text-sm font-semibold text-slate-900" x-text="selectedReviewer.name"></p>
                                        <p class="text-xs text-slate-500">
                                            <span x-text="selectedReviewer.kbk"></span>
                                            <span> • </span>
                                            <span x-text="`${selectedReviewer.reviewerAktif} aktif / ${selectedReviewer.reviewerSelesai} selesai / total ${selectedReviewer.reviewerTotal}`"></span>
                                        </p>
                                    </div>
                                </template>
                                <template x-if="!selectedReviewer">
                                    <p class="mt-3 text-sm text-slate-500">Belum ada reviewer yang dipilih.</p>
                                </template>
                            </div>

                            <div class="overflow-hidden rounded-2xl border border-slate-200">
                                <div class="max-h-[28rem] overflow-auto">
                                    <table class="min-w-full divide-y divide-slate-200">
                                        <thead class="sticky top-0 bg-slate-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Dosen</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">KBK</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Aktif</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Selesai</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Total</th>
                                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 bg-white">
                                            @foreach($reviewerWorkloadList as $dosen)
                                                @php
                                                    $isActiveReviewer = $activeReview?->reviewer_id === $dosen->id;
                                                @endphp
                                                <tr x-bind:class="reviewerId === '{{ $dosen->id }}' ? 'bg-sky-50' : ''">
                                                    <td class="px-4 py-3 align-top">
                                                        <div class="text-sm font-semibold text-slate-900">{{ $dosen->name }}</div>
                                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                                            @if($isActiveReviewer)
                                                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">Reviewer aktif</span>
                                                            @endif
                                                            <template x-if="reviewerId === '{{ $dosen->id }}'">
                                                                <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-1 text-[11px] font-semibold text-sky-800">Dipilih</span>
                                                            </template>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $dosen->kbk?->nama ?? 'Belum ditetapkan' }}</td>
                                                    <td class="px-4 py-3 text-center text-sm font-semibold text-slate-900">{{ $dosen->reviewer_aktif_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->reviewer_selesai_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm font-semibold text-sky-700">{{ $dosen->reviewer_total_count }}</td>
                                                    <td class="px-4 py-3 text-right">
                                                        <button type="button" @click="reviewerId = '{{ $dosen->id }}'" class="inline-flex items-center rounded-lg border border-sky-200 px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">
                                                            Pilih Reviewer
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row">
                                <button type="submit" :disabled="!reviewerId" class="inline-flex flex-1 items-center justify-center rounded-xl bg-sky-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-sky-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                                    {{ $usulan->status === 'submitted' ? 'Assign Reviewer' : 'Assign Reviewer Baru' }}
                                </button>
                                <button type="button" @click="reviewerId = ''" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                    Reset Pilihan
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            @endif

            @if(!$activeReview && $latestReview?->isApproved() && $usulan->status !== 'approved')
                <section class="app-panel p-6 md:p-7">
                    <div class="mx-auto max-w-none">
                        <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Penentuan Tim Dosen</h3>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Siap Final Approval</span>
                        </div>

                        @if($errors->has('assignment'))
                            <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('assignment') }}</div>
                        @endif
                        @if($errors->has('review'))
                            <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('review') }}</div>
                        @endif

                        <form action="{{ route('koordinator.usulan.approve', $usulan) }}" method="POST" class="mt-5 space-y-5">
                            @csrf
                            <input type="hidden" name="pembimbing_utama_id" x-model="team.pembimbing_utama_id">
                            <input type="hidden" name="pembimbing_pendamping_id" x-model="team.pembimbing_pendamping_id">
                            <input type="hidden" name="penguji_1_id" x-model="team.penguji_1_id">
                            <input type="hidden" name="penguji_2_id" x-model="team.penguji_2_id">

                            <div class="space-y-3">
                                @foreach($roleLabels as $roleKey => $label)
                                    <div
                                        :class="selectedRole === '{{ $roleKey }}' ? 'border-sky-300 bg-sky-50 ring-2 ring-sky-100' : 'border-slate-200 bg-white'"
                                        class="flex items-start justify-between gap-4 rounded-2xl border px-5 py-4 transition"
                                    >
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                                            <p class="mt-2 text-sm font-semibold text-slate-900" x-text="selectedTeamMemberName('{{ $roleKey }}')"></p>
                                            <p class="mt-1 text-xs text-slate-500" x-text="selectedTeamMemberKbk('{{ $roleKey }}')"></p>
                                            <p class="mt-1 text-xs font-medium text-amber-700" x-show="kbkBerbeda('{{ $roleKey }}')" style="display: none">KBK berbeda dari KBK usulan ({{ $usulan->kbk?->nama }}).</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            <button type="button" @click="selectedRole = '{{ $roleKey }}'" class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-200">
                                                Tetapkan
                                            </button>
                                            <button type="button" @click.stop="clearTeamMember('{{ $roleKey }}')" class="inline-flex items-center rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-100">
                                                Reset
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tetapkan Dosen</p>
                                <p class="mt-2 text-sm font-semibold text-slate-900" x-text="roleLabel(selectedRole)"></p>
                                <p class="mt-1 text-xs text-slate-500">Klik tombol pilih pada baris dosen untuk mengisi slot ini.</p>
                            </div>

                            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr),220px]">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search Dosen</label>
                                    <input type="text" x-model="teamSearch" placeholder="Cari nama dosen..." class="w-full rounded-xl border-slate-200 text-sm text-slate-700 focus:border-sky-500 focus:ring-sky-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Filter KBK</label>
                                    <select x-model="teamKbkFilter" class="w-full rounded-xl border-slate-200 text-sm text-slate-700 focus:border-sky-500 focus:ring-sky-500">
                                        <option value="">Semua KBK</option>
                                        @foreach($teamKbkOptions as $kbkName)
                                            <option value="{{ $kbkName }}">{{ $kbkName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="overflow-hidden rounded-2xl border border-slate-200">
                                <div class="max-h-[30rem] overflow-auto">
                                    <table class="min-w-full divide-y divide-slate-200">
                                        <thead class="sticky top-0 bg-slate-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Dosen</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">KBK</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">PU</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">PP</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">P1</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">P2</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Total</th>
                                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 bg-white">
                                            @foreach($teamWorkloadList as $dosen)
                                                <tr
                                                    x-show="matchesTeamOption({ name: @js($dosen->name), kbk: @js($dosen->kbk?->nama ?? 'Belum ditetapkan') })"
                                                    x-bind:class="isSelectedAnywhere('{{ $dosen->id }}') ? 'bg-sky-50' : ''"
                                                >
                                                    <td class="px-4 py-3 align-top">
                                                        <div class="text-sm font-semibold text-slate-900">{{ $dosen->name }}</div>
                                                        <div class="mt-1 text-xs text-slate-500">{{ $dosen->kualifikasiLabel() }}</div>
                                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                                            @if(in_array($dosen->id, $currentTeamIds, true))
                                                                <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-1 text-[11px] font-semibold text-sky-800">Tim saat ini</span>
                                                            @endif
                                                            <template x-if="isSelectedAnywhere('{{ $dosen->id }}')">
                                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">Dipilih</span>
                                                            </template>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $dosen->kbk?->nama ?? 'Belum ditetapkan' }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->pembimbing_utama_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->pembimbing_pendamping_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->penguji_satu_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->penguji_dua_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm font-semibold text-sky-700">{{ $dosen->team_total_count }}</td>
                                                    <td class="px-4 py-3 text-right">
                                                        <button type="button" @click="assignTeamMember('{{ $dosen->id }}')" :disabled="alasanTidakLayak('{{ $dosen->id }}') !== null" class="disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-400 disabled:hover:bg-transparent inline-flex items-center rounded-lg border border-sky-200 px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">
                                                            Pilih
                                                        </button>
                                                        <p class="mt-1 text-xs text-slate-500" x-show="alasanTidakLayak('{{ $dosen->id }}')" x-text="alasanTidakLayak('{{ $dosen->id }}')" style="display: none"></p>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr x-show="filteredTeamCount() === 0">
                                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada dosen yang cocok dengan pencarian atau filter KBK.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div>
                                <label class="flex items-start gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="kesesuaian" value="1" required class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    Judul sesuai dengan KBK {{ $usulan->kbk?->nama }} serta visi dan misi program studi.
                                </label>
                                @error('kesesuaian')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                                <button type="button" @click="resetAllTeamMembers()" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                    Reset Semua
                                </button>
                                <button type="submit" :disabled="!isTeamComplete()" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                                    Final Approve
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            @endif

            @if($usulan->isApproved())
                <section class="app-panel p-6 md:p-7">
                    <div class="mx-auto max-w-none">
                        <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Edit Tim Dosen</h3>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">Mode Edit Tim</span>
                        </div>

                        @if($errors->has('assignment'))
                            <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('assignment') }}</div>
                        @endif

                        <form action="{{ route('koordinator.usulan.update-team', $usulan) }}" method="POST" class="mt-5 space-y-5">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="pembimbing_utama_id" x-model="team.pembimbing_utama_id">
                            <input type="hidden" name="pembimbing_pendamping_id" x-model="team.pembimbing_pendamping_id">
                            <input type="hidden" name="penguji_1_id" x-model="team.penguji_1_id">
                            <input type="hidden" name="penguji_2_id" x-model="team.penguji_2_id">

                            <div class="space-y-3">
                                @foreach($roleLabels as $roleKey => $label)
                                    <div
                                        :class="selectedRole === '{{ $roleKey }}' ? 'border-sky-300 bg-sky-50 ring-2 ring-sky-100' : 'border-slate-200 bg-white'"
                                        class="flex items-start justify-between gap-4 rounded-2xl border px-5 py-4 transition"
                                    >
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                                            <p class="mt-2 text-sm font-semibold text-slate-900" x-text="selectedTeamMemberName('{{ $roleKey }}')"></p>
                                            <p class="mt-1 text-xs text-slate-500" x-text="selectedTeamMemberKbk('{{ $roleKey }}')"></p>
                                            <p class="mt-1 text-xs font-medium text-amber-700" x-show="kbkBerbeda('{{ $roleKey }}')" style="display: none">KBK berbeda dari KBK usulan ({{ $usulan->kbk?->nama }}).</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-2">
                                            <button type="button" @click="selectedRole = '{{ $roleKey }}'" class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-200">
                                                Tetapkan
                                            </button>
                                            <button type="button" @click.stop="clearTeamMember('{{ $roleKey }}')" class="inline-flex items-center rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-100">
                                                Reset
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr),220px]">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search Dosen</label>
                                    <input type="text" x-model="teamSearch" placeholder="Cari nama dosen..." class="w-full rounded-xl border-slate-200 text-sm text-slate-700 focus:border-sky-500 focus:ring-sky-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Filter KBK</label>
                                    <select x-model="teamKbkFilter" class="w-full rounded-xl border-slate-200 text-sm text-slate-700 focus:border-sky-500 focus:ring-sky-500">
                                        <option value="">Semua KBK</option>
                                        @foreach($teamKbkOptions as $kbkName)
                                            <option value="{{ $kbkName }}">{{ $kbkName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="overflow-hidden rounded-2xl border border-slate-200">
                                <div class="max-h-[30rem] overflow-auto">
                                    <table class="min-w-full divide-y divide-slate-200">
                                        <thead class="sticky top-0 bg-slate-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Dosen</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">KBK</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">PU</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">PP</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">P1</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">P2</th>
                                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Total</th>
                                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 bg-white">
                                            @foreach($teamWorkloadList as $dosen)
                                                <tr
                                                    x-show="matchesTeamOption({ name: @js($dosen->name), kbk: @js($dosen->kbk?->nama ?? 'Belum ditetapkan') })"
                                                    x-bind:class="isSelectedAnywhere('{{ $dosen->id }}') ? 'bg-sky-50' : ''"
                                                >
                                                    <td class="px-4 py-3 align-top">
                                                        <div class="text-sm font-semibold text-slate-900">{{ $dosen->name }}</div>
                                                        <div class="mt-1 text-xs text-slate-500">{{ $dosen->kualifikasiLabel() }}</div>
                                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                                            @if(in_array($dosen->id, $currentTeamIds, true))
                                                                <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-1 text-[11px] font-semibold text-sky-800">Tim saat ini</span>
                                                            @endif
                                                            <template x-if="isSelectedAnywhere('{{ $dosen->id }}')">
                                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">Dipilih</span>
                                                            </template>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-slate-600">{{ $dosen->kbk?->nama ?? 'Belum ditetapkan' }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->pembimbing_utama_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->pembimbing_pendamping_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->penguji_satu_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm text-slate-700">{{ $dosen->penguji_dua_count }}</td>
                                                    <td class="px-4 py-3 text-center text-sm font-semibold text-sky-700">{{ $dosen->team_total_count }}</td>
                                                    <td class="px-4 py-3 text-right">
                                                        <button type="button" @click="assignTeamMember('{{ $dosen->id }}')" :disabled="alasanTidakLayak('{{ $dosen->id }}') !== null" class="disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-400 disabled:hover:bg-transparent inline-flex items-center rounded-lg border border-sky-200 px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">
                                                            Pilih untuk Slot Aktif
                                                        </button>
                                                        <p class="mt-1 text-xs text-slate-500" x-show="alasanTidakLayak('{{ $dosen->id }}')" x-text="alasanTidakLayak('{{ $dosen->id }}')" style="display: none"></p>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr x-show="filteredTeamCount() === 0">
                                                <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada dosen yang cocok dengan pencarian atau filter KBK.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                                <button type="button" @click="resetAllTeamMembers()" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                    Reset Semua
                                </button>
                                <button type="submit" :disabled="!isTeamComplete()" class="inline-flex items-center justify-center rounded-xl bg-sky-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-sky-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                                    Simpan Perubahan Tim
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            @endif

            @if($activeReview)
                <section class="rounded-[24px] border border-amber-200 bg-white p-6 shadow-sm">
                    <div class="mx-auto max-w-none">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Reviewer Aktif</h3>
                                <p class="mt-1 text-sm text-slate-500">Reviewer ini sedang memegang assignment aktif untuk usulan ini.</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Assigned</span>
                        </div>

                        <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-900">{{ $activeReview->reviewer->name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $activeReview->reviewer->kbk?->nama ?? 'KBK belum ditetapkan' }}</p>
                            <p class="mt-2 text-xs text-slate-500">Assigned {{ optional($activeReview->assigned_at)->translatedFormat('d M Y H:i') }}</p>
                        </div>

                        <form action="{{ route('koordinator.usulan.cancel-review', $usulan) }}" method="POST" class="mt-5">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-amber-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-amber-600">
                                Batalkan dan Reassign
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            @if($usulan->status === 'submitted' || (!$activeReview && $usulan->needsReassign()))
                <section class="rounded-[24px] border border-rose-200 bg-white p-6 shadow-sm">
                    <div class="mx-auto max-w-none">
                        <h3 class="text-lg font-semibold text-rose-700">Reject Final</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Gunakan jika usulan memang perlu ditolak secara final oleh koordinator, termasuk setelah masuk tahap reassign tanpa reviewer aktif.
                        </p>

                        @error('alasan_penolakan')
                            <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
                        @enderror

                        <form action="{{ route('koordinator.usulan.reject', $usulan) }}" method="POST" class="mt-5 space-y-4">
                            @csrf
                            <textarea name="alasan_penolakan" rows="5" class="w-full rounded-2xl border-rose-200 text-sm text-slate-700 focus:border-rose-500 focus:ring-rose-500" placeholder="Masukkan alasan penolakan final">{{ old('alasan_penolakan') }}</textarea>
                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-rose-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-rose-700">
                                Tolak Final
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function detailUsulanPage(config) {
            return {
                reviewerId: config.reviewerId || '',
                reviewerOptions: config.reviewerOptions || [],
                team: config.team || {
                    pembimbing_utama_id: '',
                    pembimbing_pendamping_id: '',
                    penguji_1_id: '',
                    penguji_2_id: '',
                },
                teamOptions: config.teamOptions || [],
                selectedRole: config.selectedRole || 'pembimbing_utama_id',
                teamSearch: '',
                teamKbkFilter: '',
                roleLabels: {
                    pembimbing_utama_id: 'Pembimbing Utama',
                    pembimbing_pendamping_id: 'Pembimbing Pendamping',
                    penguji_1_id: 'Penguji 1',
                    penguji_2_id: 'Penguji 2',
                },
                get selectedReviewer() {
                    return this.reviewerOptions.find((item) => item.id === this.reviewerId) || null;
                },
                teamMember(role) {
                    const id = this.team[role];
                    return this.teamOptions.find((item) => item.id === id) || null;
                },
                selectedTeamMemberName(role) {
                    const member = this.teamMember(role);
                    return member ? member.name : 'Belum dipilih';
                },
                selectedTeamMemberKbk(role) {
                    const member = this.teamMember(role);
                    return member ? member.kbk : 'KBK belum tersedia';
                },
                kbkBerbeda(role) {
                    const member = this.teamMember(role);
                    return Boolean(member && config.usulanKbk && member.kbk !== config.usulanKbk);
                },
                alasanTidakLayak(id) {
                    return this.teamOptions.find((item) => item.id === id)?.alasan[this.selectedRole] ?? null;
                },
                assignTeamMember(id) {
                    this.team[this.selectedRole] = id;
                },
                clearTeamMember(role) {
                    this.team[role] = '';
                },
                resetAllTeamMembers() {
                    this.team.pembimbing_utama_id = '';
                    this.team.pembimbing_pendamping_id = '';
                    this.team.penguji_1_id = '';
                    this.team.penguji_2_id = '';
                },
                isSelectedAnywhere(id) {
                    return Object.values(this.team).includes(id);
                },
                matchesTeamOption(item) {
                    const search = (this.teamSearch || '').trim().toLowerCase();
                    const kbkFilter = this.teamKbkFilter || '';
                    const matchesSearch = search === '' || (item.name || '').toLowerCase().includes(search);
                    const matchesKbk = kbkFilter === '' || (item.kbk || '') === kbkFilter;

                    return matchesSearch && matchesKbk;
                },
                filteredTeamCount() {
                    return this.teamOptions.filter((item) => this.matchesTeamOption(item)).length;
                },
                isTeamComplete() {
                    return [
                        this.team.pembimbing_utama_id,
                        this.team.pembimbing_pendamping_id,
                        this.team.penguji_1_id,
                        this.team.penguji_2_id,
                    ].every(Boolean);
                },
                roleLabel(role) {
                    return this.roleLabels[role] || role;
                },
            };
        }
    </script>
@endpush
