<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\KBK;
use App\Models\User;
use App\Models\UsulanSkripsi;
use App\Support\UsulanReviewWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsulanReviewController extends Controller
{
    public function pending(Request $request): View
    {
        $query = $this->pendingBaseQuery($request);
        $summaryScope = clone $query;

        $usulanList = $this->applySorting(
            $this->applyPendingStatusFilter($query, $request->string('status_filter')->toString()),
            $request,
            'submitted_at',
            [
                'submitted_at' => 'usulan_skripsi.submitted_at',
                'mahasiswa' => 'users.name',
                'npm' => 'mahasiswa.npm',
                'judul' => 'usulan_skripsi.judul',
                'kbk' => 'kbk.nama',
            ]
        )->paginate($this->resolvePerPage($request))->withQueryString();

        return view('koordinator.usulan.pending', [
            'usulanList' => $usulanList,
            'summary' => $this->buildSummary(
                $summaryScope,
                fn (Builder $builder) => $builder->doesntHave('reviews'),
                fn (Builder $builder) => $builder->whereHas('reviews', fn (Builder $reviewQuery) => $reviewQuery->where('status_review', 'assigned'))
            ),
            ...$this->tableViewData($request),
        ]);
    }

    public function reassign(Request $request): View
    {
        $query = $this->reassignBaseQuery($request);
        $summaryScope = clone $query;

        $usulanList = $this->applySorting(
            $this->applyReassignStatusFilter($query, $request->string('status_filter')->toString()),
            $request,
            'submitted_at',
            [
                'submitted_at' => 'usulan_skripsi.submitted_at',
                'mahasiswa' => 'users.name',
                'npm' => 'mahasiswa.npm',
                'judul' => 'usulan_skripsi.judul',
                'kbk' => 'kbk.nama',
            ]
        )->paginate($this->resolvePerPage($request))->withQueryString();

        return view('koordinator.usulan.reassign', [
            'usulanList' => $usulanList,
            'summary' => $this->buildSummary(
                $summaryScope,
                fn (Builder $builder) => $builder->whereHas('latestReview', fn (Builder $reviewQuery) => $reviewQuery->whereIn('status_review', ['rejected', 'cancelled'])),
                fn (Builder $builder) => $builder->whereHas('latestReview', fn (Builder $reviewQuery) => $reviewQuery->where('status_review', 'assigned'))
            ),
            ...$this->tableViewData($request),
        ]);
    }

    public function approved(Request $request): View
    {
        $query = $this->approvedBaseQuery($request);
        $summaryScope = clone $query;

        $usulanList = $this->applySorting(
            $this->applyApprovedStatusFilter($query, $request->string('status_filter')->toString()),
            $request,
            'submitted_at',
            [
                'submitted_at' => 'usulan_skripsi.submitted_at',
                'mahasiswa' => 'users.name',
                'npm' => 'mahasiswa.npm',
                'judul' => 'usulan_skripsi.judul',
                'kbk' => 'kbk.nama',
            ]
        )->paginate($this->resolvePerPage($request))->withQueryString();

        return view('koordinator.usulan.approved', [
            'usulanList' => $usulanList,
            'summary' => $this->buildSummary(
                $summaryScope,
                fn (Builder $builder) => $builder->where(function (Builder $statusScope) {
                    $statusScope
                        ->where('usulan_skripsi.status', '!=', 'approved')
                        ->orWhereNull('usulan_skripsi.pembimbing_utama_id')
                        ->orWhereNull('usulan_skripsi.pembimbing_pendamping_id')
                        ->orWhereNull('usulan_skripsi.penguji_1_id')
                        ->orWhereNull('usulan_skripsi.penguji_2_id');
                }),
                fn (Builder $builder) => $builder->where('usulan_skripsi.status', 'approved')
                    ->whereNotNull('usulan_skripsi.pembimbing_utama_id')
                    ->whereNotNull('usulan_skripsi.pembimbing_pendamping_id')
                    ->whereNotNull('usulan_skripsi.penguji_1_id')
                    ->whereNotNull('usulan_skripsi.penguji_2_id')
            ),
            ...$this->tableViewData($request),
        ]);
    }

    public function show(UsulanSkripsi $usulan): View
    {
        $usulan->load([
            'mahasiswa.user',
            'kbk',
            'documents',
            'reviews.reviewer',
            'reviews.assignedBy',
            'pembimbingUtama',
            'pembimbingPendamping',
            'penguji1',
            'penguji2',
        ]);

        $dosenWorkloadList = User::query()
            ->dosenDanKoordinator()
            ->with('kbk')
            ->withCount([
                'assignedUsulanReviews as reviewer_aktif_count' => fn ($query) => $query->where('status_review', 'assigned')->whereHas('usulanSkripsi', fn($q) => $q->where('is_active', true)),
                'assignedUsulanReviews as reviewer_selesai_count' => fn ($query) => $query->whereIn('status_review', ['approved', 'rejected'])->whereHas('usulanSkripsi', fn($q) => $q->where('is_active', true)),
                'pembimbingUtamaUsulan as pembimbing_utama_count' => fn($query) => $query->where('is_active', true),
                'pembimbingPendampingUsulan as pembimbing_pendamping_count' => fn($query) => $query->where('is_active', true),
                'pengujiSatuUsulan as penguji_satu_count' => fn($query) => $query->where('is_active', true),
                'pengujiDuaUsulan as penguji_dua_count' => fn($query) => $query->where('is_active', true),
                'bimbinganDosen as bimbingan_total_count',
            ])
            ->orderBy('name')
            ->get()
            ->map(function (User $dosen) {
                $dosen->reviewer_total_count = $dosen->reviewer_aktif_count
                    + $dosen->reviewer_selesai_count;

                $dosen->team_total_count = $dosen->pembimbing_utama_count
                    + $dosen->pembimbing_pendamping_count;

                $dosen->total_beban_count = $dosen->reviewer_total_count
                    + $dosen->team_total_count
                    + $dosen->bimbingan_total_count;

                return $dosen;
            })
            ->sortBy([
                ['reviewer_aktif_count', 'asc'],
                ['total_beban_count', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        return view('koordinator.usulan.show', [
            'usulan' => $usulan,
            'dosenList' => User::dosenDanKoordinator()->orderBy('name')->get(),
            'dosenWorkloadList' => $dosenWorkloadList,
            'reviewerWorkloadList' => $dosenWorkloadList,
            'teamWorkloadList' => $dosenWorkloadList,
            'activeReview' => $usulan->reviews()->active()->latest('assigned_at')->latest('id')->first(),
            'latestReview' => $usulan->reviews()->latest('assigned_at')->latest('id')->first(),
        ]);
    }

    public function assignReviewer(Request $request, UsulanSkripsi $usulan): RedirectResponse
    {
        $validated = $request->validate([
            'reviewer_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['dosen', 'koordinator'])),
            ],
        ]);

        $reviewer = User::findOrFail($validated['reviewer_id']);

        UsulanReviewWorkflow::assignReviewer($usulan, $reviewer, $request->user());

        return redirect()
            ->route('koordinator.usulan.show', $usulan)
            ->with('success', 'Reviewer berhasil ditugaskan.');
    }

    public function cancelReview(UsulanSkripsi $usulan): RedirectResponse
    {
        UsulanReviewWorkflow::cancelActiveReview($usulan);

        return redirect()
            ->route('koordinator.usulan.show', $usulan)
            ->with('success', 'Assignment reviewer aktif dibatalkan. Usulan siap di-reassign.');
    }

    public function reject(Request $request, UsulanSkripsi $usulan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        UsulanReviewWorkflow::finalizeRejection($usulan, $validated['alasan_penolakan']);

        return redirect()
            ->route('koordinator.usulan.pending')
            ->with('success', 'Usulan berhasil ditolak final.');
    }

    public function finalizeApproval(Request $request, UsulanSkripsi $usulan): RedirectResponse
    {
        $validated = $this->validateTeamRequest($request);
        $request->validate(
            ['kesesuaian' => ['accepted']],
            ['kesesuaian.accepted' => 'Konfirmasi kesesuaian judul dengan KBK dan visi-misi program studi terlebih dahulu.'],
        );

        UsulanReviewWorkflow::finalizeApproval(
            $usulan,
            User::findOrFail($validated['pembimbing_utama_id']),
            User::findOrFail($validated['pembimbing_pendamping_id']),
            User::findOrFail($validated['penguji_1_id']),
            User::findOrFail($validated['penguji_2_id'])
        );

        return redirect()
            ->route('koordinator.usulan.approved')
            ->with('success', 'Usulan berhasil disetujui dan tim dosen telah ditetapkan.');
    }

    public function updateTeam(Request $request, UsulanSkripsi $usulan): RedirectResponse
    {
        $validated = $this->validateTeamRequest($request);

        UsulanReviewWorkflow::updateApprovedTeam(
            $usulan,
            User::findOrFail($validated['pembimbing_utama_id']),
            User::findOrFail($validated['pembimbing_pendamping_id']),
            User::findOrFail($validated['penguji_1_id']),
            User::findOrFail($validated['penguji_2_id'])
        );

        return redirect()
            ->route('koordinator.usulan.show', $usulan)
            ->with('success', 'Tim dosen berhasil diperbarui.');
    }

    private function validateTeamRequest(Request $request): array
    {
        return $request->validate([
            'pembimbing_utama_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['dosen', 'koordinator']))],
            'pembimbing_pendamping_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['dosen', 'koordinator']))],
            'penguji_1_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['dosen', 'koordinator']))],
            'penguji_2_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['dosen', 'koordinator']))],
        ]);
    }

    private function tableViewData(Request $request, bool $withKbkFilter = true): array
    {
        return [
            'filters' => [
                'search' => $request->string('search')->toString(),
                'date_from' => trim($request->string('date_from')->toString()),
                'date_to' => trim($request->string('date_to')->toString()),
                'status_filter' => Arr::get($this->resolveStatusFilter($request), 'value'),
                'kbk_filter' => $withKbkFilter ? $request->string('kbk_filter')->toString() : '',
                'sort_by' => $request->string('sort_by')->toString(),
                'sort_direction' => $request->string('sort_direction')->toString(),
                'per_page' => $this->resolvePerPage($request),
            ],
            'statusOptions' => [
                'all' => 'Semua Status',
                'waiting' => 'Waiting',
                'done' => 'Done',
            ],
            'perPageOptions' => [10, 25, 50, 100],
            'kbkOptions' => $withKbkFilter ? KBK::query()->orderBy('nama')->get() : collect(),
            'withKbkFilter' => $withKbkFilter,
        ];
    }

    private function buildSummary(Builder $baseQuery, callable $waitingScope, callable $doneScope): array
    {
        return [
            'total' => (clone $baseQuery)->count(),
            'waiting' => $waitingScope(clone $baseQuery)->count(),
            'done' => $doneScope(clone $baseQuery)->count(),
        ];
    }

    private function pendingBaseQuery(Request $request): Builder
    {
        $query = UsulanSkripsi::query()
            ->select('usulan_skripsi.*')
            ->with(['mahasiswa.user', 'kbk', 'reviews.reviewer'])
            ->join('mahasiswa', 'mahasiswa.id', '=', 'usulan_skripsi.mahasiswa_id')
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->leftJoin('kbk', 'kbk.id', '=', 'usulan_skripsi.kbk_id')
            ->whereNotNull('usulan_skripsi.submitted_at')
            ->whereNotIn('usulan_skripsi.status', ['approved', 'rejected', 'cancelled'])
            ->whereDoesntHave('reviews', fn (Builder $reviewQuery) => $reviewQuery->whereIn('status_review', ['rejected', 'cancelled', 'approved']));

        return $this->applyCommonFilters($query, $request);
    }

    private function reassignBaseQuery(Request $request): Builder
    {
        $query = UsulanSkripsi::query()
            ->select('usulan_skripsi.*')
            ->with(['mahasiswa.user', 'kbk', 'reviews.reviewer'])
            ->join('mahasiswa', 'mahasiswa.id', '=', 'usulan_skripsi.mahasiswa_id')
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->leftJoin('kbk', 'kbk.id', '=', 'usulan_skripsi.kbk_id')
            ->whereNotIn('usulan_skripsi.status', ['approved', 'rejected', 'cancelled'])
            ->whereHas('reviews', fn (Builder $reviewQuery) => $reviewQuery->whereIn('status_review', ['rejected', 'cancelled']))
            ->whereHas('latestReview', fn (Builder $reviewQuery) => $reviewQuery->whereIn('status_review', ['rejected', 'cancelled', 'assigned']));

        return $this->applyCommonFilters($query, $request);
    }

    private function approvedBaseQuery(Request $request): Builder
    {
        $query = UsulanSkripsi::query()
            ->select('usulan_skripsi.*')
            ->with([
                'mahasiswa.user',
                'kbk',
                'reviews.reviewer',
                'pembimbingUtama',
                'pembimbingPendamping',
                'penguji1',
                'penguji2',
            ])
            ->join('mahasiswa', 'mahasiswa.id', '=', 'usulan_skripsi.mahasiswa_id')
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->leftJoin('kbk', 'kbk.id', '=', 'usulan_skripsi.kbk_id')
            ->where(function (Builder $builder) {
                $builder
                    ->where('usulan_skripsi.status', 'approved')
                    ->orWhereHas('reviews', fn (Builder $reviewQuery) => $reviewQuery->where('status_review', 'approved'));
            })
            ->where('usulan_skripsi.status', '!=', 'cancelled');

        return $this->applyCommonFilters($query, $request);
    }

    private function applyCommonFilters(Builder $query, Request $request, bool $withKbkFilter = true): Builder
    {
        $search = trim($request->string('search')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());
        $kbkFilter = $request->string('kbk_filter')->toString();

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%")
                    ->orWhere('usulan_skripsi.judul', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('usulan_skripsi.submitted_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('usulan_skripsi.submitted_at', '<=', $dateTo);
        }

        if ($withKbkFilter && $kbkFilter !== '') {
            $query->where('usulan_skripsi.kbk_id', $kbkFilter);
        }

        return $query;
    }

    private function applyPendingStatusFilter(Builder $query, string $statusFilter): Builder
    {
        return match ($this->resolveStatusFilterValue($statusFilter)) {
            'waiting' => $query->doesntHave('reviews'),
            'done' => $query->whereHas('reviews', fn (Builder $reviewQuery) => $reviewQuery->where('status_review', 'assigned')),
            default => $query,
        };
    }

    private function applyReassignStatusFilter(Builder $query, string $statusFilter): Builder
    {
        return match ($this->resolveStatusFilterValue($statusFilter)) {
            'waiting' => $query->whereHas('latestReview', fn (Builder $reviewQuery) => $reviewQuery->whereIn('status_review', ['rejected', 'cancelled'])),
            'done' => $query->whereHas('latestReview', fn (Builder $reviewQuery) => $reviewQuery->where('status_review', 'assigned')),
            default => $query,
        };
    }

    private function applyApprovedStatusFilter(Builder $query, string $statusFilter): Builder
    {
        return match ($this->resolveStatusFilterValue($statusFilter)) {
            'waiting' => $query->where(function (Builder $builder) {
                $builder
                    ->where('usulan_skripsi.status', '!=', 'approved')
                    ->orWhereNull('usulan_skripsi.pembimbing_utama_id')
                    ->orWhereNull('usulan_skripsi.pembimbing_pendamping_id')
                    ->orWhereNull('usulan_skripsi.penguji_1_id')
                    ->orWhereNull('usulan_skripsi.penguji_2_id');
            }),
            'done' => $query->where('usulan_skripsi.status', 'approved')
                ->whereNotNull('usulan_skripsi.pembimbing_utama_id')
                ->whereNotNull('usulan_skripsi.pembimbing_pendamping_id')
                ->whereNotNull('usulan_skripsi.penguji_1_id')
                ->whereNotNull('usulan_skripsi.penguji_2_id'),
            default => $query,
        };
    }

    private function applySorting(Builder $query, Request $request, string $defaultSort, array $sortMap): Builder
    {
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = strtolower($request->string('sort_direction')->toString()) === 'asc' ? 'asc' : 'desc';

        if (!array_key_exists($sortBy, $sortMap)) {
            $sortBy = $defaultSort;
        }

        return $query
            ->orderBy($sortMap[$sortBy], $sortDirection)
            ->orderBy('usulan_skripsi.id', 'desc');
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->integer('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }

    private function resolveStatusFilter(Request $request): array
    {
        $value = $this->resolveStatusFilterValue($request->string('status_filter')->toString());

        return ['value' => $value];
    }

    private function resolveStatusFilterValue(string $statusFilter): string
    {
        return in_array($statusFilter, ['all', 'waiting', 'done'], true) ? $statusFilter : 'all';
    }
}
