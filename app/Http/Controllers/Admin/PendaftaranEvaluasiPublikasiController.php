<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use App\Models\PersyaratanBerkas;
use App\Models\UsulanSkripsi;
use App\Services\BerkasRequirementService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranEvaluasiPublikasiController extends Controller
{
    public function __construct(
        private readonly BerkasRequirementService $berkasRequirementService,
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());
        $statusFilter = $this->resolveStatus($request->string('status')->toString());
        $sortBy = $request->string('sort_by')->toString() ?: 'name';
        $sortDir = strtolower($request->string('sort_direction')->toString()) === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->integer('per_page'), [10, 25, 50], true) ? (int) $request->integer('per_page') : 10;

        $query = Mahasiswa::query()
            ->select('mahasiswa.*')
            ->selectSub(
                BerkasMahasiswa::query()
                    ->selectRaw('MAX(uploaded_at)')
                    ->join('usulan_skripsi', 'usulan_skripsi.id', '=', 'berkas_mahasiswa.usulan_skripsi_id')
                    ->whereColumn('usulan_skripsi.mahasiswa_id', 'mahasiswa.id')
                    ->where('usulan_skripsi.is_active', true)
                    ->where('jenis_berkas', 'evaluasi_publikasi'),
                'latest_evaluasi_uploaded_at'
            )
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->whereHas('berkas', fn ($q) => $q
                ->where('jenis_berkas', 'evaluasi_publikasi')
                ->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)))
            ->with(['user'])
            ->withCount([
                'berkas as evaluasi_total' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as evaluasi_pending' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'pending')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as evaluasi_approved' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'approved')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as evaluasi_rejected' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'rejected')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $query->whereHas('berkas', function ($berkasQuery) use ($dateFrom, $dateTo) {
                $berkasQuery->where('jenis_berkas', 'evaluasi_publikasi')
                    ->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true));
                if ($dateFrom !== '') {
                    $berkasQuery->whereDate('uploaded_at', '>=', $dateFrom);
                }
                if ($dateTo !== '') {
                    $berkasQuery->whereDate('uploaded_at', '<=', $dateTo);
                }
            });
        }

        if ($statusFilter === 'approved') {
            $query->havingRaw('evaluasi_pending = 0 AND evaluasi_rejected = 0 AND evaluasi_total > 0');
        } elseif ($statusFilter === 'rejected') {
            $query->havingRaw('evaluasi_rejected > 0');
        } elseif ($statusFilter === 'pending') {
            $query->havingRaw('evaluasi_pending > 0 AND evaluasi_rejected = 0');
        }

        $allowedSort = [
            'name' => 'users.name',
            'npm' => 'mahasiswa.npm',
            'updated_at' => 'latest_evaluasi_uploaded_at',
        ];
        $sortColumn = $allowedSort[$sortBy] ?? 'users.name';

        $mahasiswaList = $query
            ->orderBy($sortColumn, $sortDir)
            ->orderBy('mahasiswa.id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.pendaftaran.evaluasi-publikasi.index', [
            'mahasiswaList' => $mahasiswaList,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'status' => $statusFilter,
                'sort_by' => $sortBy,
                'sort_direction' => $sortDir,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function show(Request $request, Mahasiswa $mahasiswa): View
    {
        $usulan = $this->activeUsulanOrFail($mahasiswa);
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);
        abort_if($stageData['items']->filter()->isEmpty() && $stageData['history']->isEmpty(), 404);

        return view('admin.pendaftaran.evaluasi-publikasi.show', [
            'mahasiswa' => $mahasiswa->load('user'),
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'finalStatus' => $stageData['status'],
            'canValidateAll' => $stageData['items']->filter(fn ($item) => $item && $item->status !== 'approved')->isNotEmpty()
                || $stageData['history']->contains(fn ($item) => $item->status !== 'approved'),
        ]);
    }

    public function validateAll(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $usulan = $this->activeUsulanOrFail($mahasiswa);
        $berkasQuery = ActiveThesis::stageBerkasQuery($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);
        abort_if(!$berkasQuery->exists(), 404);

        $updatedCount = $berkasQuery->where('status', 'pending')
            ->update([
                'status' => 'approved',
                'catatan_admin' => null,
                'validated_at' => now(),
            ]);

        $this->ensureJadwalIfApproved($mahasiswa, $usulan);

        return back()->with(
            $updatedCount > 0 ? 'success' : 'info',
            $updatedCount > 0
                ? 'Semua berkas pending berhasil divalidasi.'
                : 'Tidak ada berkas pending untuk divalidasi.'
        );
    }

    public function updateBerkas(Request $request, BerkasMahasiswa $berkas): RedirectResponse
    {
        abort_unless($berkas->jenis_berkas === 'evaluasi_publikasi', 404);
        ActiveThesis::guardActive($berkas->usulanSkripsi);

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === 'rejected' && empty($validated['catatan_admin'])) {
            return back()
                ->withErrors(['catatan_admin' => 'Catatan wajib diisi jika berkas ditolak.'])
                ->withInput();
        }

        $berkas->update([
            'status' => $validated['status'],
            'catatan_admin' => $validated['catatan_admin'],
            'validated_at' => now(),
        ]);

        $this->ensureJadwalIfApproved($berkas->mahasiswa, $berkas->usulanSkripsi);

        return back()->with('success', 'Status berkas berhasil diperbarui.');
    }

    private function ensureJadwalIfApproved(Mahasiswa $mahasiswa, UsulanSkripsi $usulan): void
    {
        ActiveThesis::guardActive($usulan);
        if (!$mahasiswa->isJalurPublikasi() || !ActiveThesis::hasFinalizedStage($usulan, 'sempro')) {
            return;
        }
        if (!$this->berkasRequirementService->stageIsFullyApproved($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI)) {
            return;
        }

        if (!$usulan->isApproved() || !$usulan->hasCompleteTeam()) {
            return;
        }

        JadwalPendaftaran::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis' => PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI,
            ],
            [
                'status' => 'pending',
                'scheduled_at' => null,
                'pembimbing_utama' => $usulan?->pembimbingUtama?->name,
                'pembimbing_pendamping' => $usulan?->pembimbingPendamping?->name,
                'penguji_1' => $usulan?->penguji1?->name,
                'penguji_2' => $usulan?->penguji2?->name,
            ]
        );
    }

    private function resolveStatus(string $value): string
    {
        return in_array($value, ['all', 'pending', 'approved', 'rejected'], true) ? $value : 'all';
    }

    private function activeUsulanOrFail(Mahasiswa $mahasiswa): UsulanSkripsi
    {
        $usulan = $mahasiswa->latestActiveUsulan();
        abort_unless($usulan, 404);

        return $usulan;
    }
}
