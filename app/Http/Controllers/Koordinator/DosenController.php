<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Models\KBK;
use App\Models\ReviewUsulanSkripsi;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim($request->string('search')->toString()),
            'kbk_filter' => $request->string('kbk_filter')->toString(),
            'sort_by' => $request->string('sort_by')->toString() ?: 'name',
            'sort_direction' => strtolower($request->string('sort_direction')->toString()) === 'asc' ? 'asc' : 'desc',
            'per_page' => $this->resolvePerPage($request),
        ];

        $query = User::query()
            ->select('users.*')
            ->dosenDanKoordinator()
            ->with('kbk')
            ->withCount([
                'assignedUsulanReviews as reviewer_aktif_count' => fn ($q) => $q->where('status_review', 'assigned')->whereHas('usulanSkripsi', fn($subQ) => $subQ->where('is_active', true)),
                'assignedUsulanReviews as reviewer_selesai_count' => fn ($q) => $q->whereIn('status_review', ['approved', 'rejected'])->whereHas('usulanSkripsi', fn($subQ) => $subQ->where('is_active', true)),
                'pembimbingUtamaUsulan as pembimbing_utama_count' => fn($q) => $q->where('is_active', true),
                'pembimbingPendampingUsulan as pembimbing_pendamping_count' => fn($q) => $q->where('is_active', true),
                'pengujiSatuUsulan as penguji_satu_count' => fn($q) => $q->where('is_active', true),
                'pengujiDuaUsulan as penguji_dua_count' => fn($q) => $q->where('is_active', true),
                'bimbinganDosen as bimbingan_total_count',
                'bimbinganDosen as bimbingan_pending_count' => fn ($q) => $q->where('status', 'pending'),
                'bimbinganDosen as bimbingan_approved_count' => fn ($q) => $q->where('status', 'approved'),
            ]);

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.username', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        if ($filters['kbk_filter'] !== '') {
            $query->where('users.kbk_id', $filters['kbk_filter']);
        }

        $this->applySorting($query, $filters['sort_by'], $filters['sort_direction']);

        $dosenList = $query
            ->paginate($filters['per_page'])
            ->withQueryString();

        return view('koordinator.dosen.index', [
            'dosenList' => $dosenList,
            'filters' => $filters,
            'kbkOptions' => KBK::query()->orderBy('nama')->get(),
            'perPageOptions' => [10, 25, 50, 100],
        ]);
    }

    public function show(User $user): View
    {
        abort_unless($user->isDosen() || $user->isKoordinator(), 404);

        $user->load('kbk');
        $summary = $this->buildSummary($user);

        $reviewHistory = ReviewUsulanSkripsi::query()
            ->with(['usulanSkripsi.mahasiswa.user', 'usulanSkripsi.kbk'])
            ->where('reviewer_id', $user->id)
            ->latest('assigned_at')
            ->latest('id')
            ->get();

        $bimbinganList = Bimbingan::query()
            ->with(['mahasiswa.user', 'usulanSkripsi'])
            ->where('dosen_id', $user->id)
            ->latest('tanggal_bimbingan')
            ->latest('id')
            ->get();

        $penugasanList = UsulanSkripsi::query()
            ->with(['mahasiswa.user', 'kbk'])
            ->where(function ($query) use ($user) {
                $query
                    ->where('pembimbing_utama_id', $user->id)
                    ->orWhere('pembimbing_pendamping_id', $user->id)
                    ->orWhere('penguji_1_id', $user->id)
                    ->orWhere('penguji_2_id', $user->id);
            })
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        return view('koordinator.dosen.show', [
            'dosen' => $user,
            'summary' => $summary,
            'reviewHistory' => $reviewHistory,
            'bimbinganList' => $bimbinganList,
            'penugasanList' => $penugasanList,
        ]);
    }

    private function buildSummary(User $dosen): array
    {
        $reviewerAktif = ReviewUsulanSkripsi::where('reviewer_id', $dosen->id)
            ->where('status_review', 'assigned')
            ->count();

        $reviewerSelesai = ReviewUsulanSkripsi::where('reviewer_id', $dosen->id)
            ->whereIn('status_review', ['approved', 'rejected'])
            ->count();

        $pembimbingUtama = UsulanSkripsi::where('pembimbing_utama_id', $dosen->id)->count();
        $pembimbingPendamping = UsulanSkripsi::where('pembimbing_pendamping_id', $dosen->id)->count();
        $pengujiTotal = UsulanSkripsi::where('penguji_1_id', $dosen->id)
            ->orWhere('penguji_2_id', $dosen->id)
            ->count();
        $bimbinganTotal = Bimbingan::where('dosen_id', $dosen->id)->count();
        $bimbinganPending = Bimbingan::where('dosen_id', $dosen->id)->where('status', 'pending')->count();
        $bimbinganApproved = Bimbingan::where('dosen_id', $dosen->id)->where('status', 'approved')->count();

        return [
            'reviewer_aktif' => $reviewerAktif,
            'reviewer_selesai' => $reviewerSelesai,
            'pembimbing_utama' => $pembimbingUtama,
            'pembimbing_pendamping' => $pembimbingPendamping,
            'penguji_total' => $pengujiTotal,
            'bimbingan_total' => $bimbinganTotal,
            'bimbingan_pending' => $bimbinganPending,
            'bimbingan_approved' => $bimbinganApproved,
            'total_beban' => $pembimbingUtama + $pembimbingPendamping,
        ];
    }

    private function applySorting($query, string $sortBy, string $direction): void
    {
        $allowed = [
            'name' => 'users.name',
            'reviewer_aktif' => 'reviewer_aktif_count',
            'total_beban' => 'total_beban',
        ];

        $column = $allowed[$sortBy] ?? 'users.name';

        if ($column === 'total_beban') {
            $query->orderByRaw(
                '(pembimbing_utama_count + pembimbing_pendamping_count) ' . $direction
            )->orderBy('users.name');
            return;
        }

        $query->orderBy($column, $direction)->orderBy('users.name');
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->integer('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
