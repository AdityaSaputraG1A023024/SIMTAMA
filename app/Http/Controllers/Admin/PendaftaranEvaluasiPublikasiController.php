<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\Mahasiswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranEvaluasiPublikasiController extends Controller
{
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
                    ->whereColumn('berkas_mahasiswa.mahasiswa_id', 'mahasiswa.id')
                    ->where('jenis_berkas', 'evaluasi_publikasi'),
                'latest_evaluasi_uploaded_at'
            )
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->whereHas('berkas', fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi'))
            ->with(['user'])
            ->withCount([
                'berkas as evaluasi_total' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi'),
                'berkas as evaluasi_pending' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'pending'),
                'berkas as evaluasi_approved' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'approved'),
                'berkas as evaluasi_rejected' => fn ($q) => $q->where('jenis_berkas', 'evaluasi_publikasi')->where('status', 'rejected'),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $query->whereHas('berkas', function ($berkasQuery) use ($dateFrom, $dateTo) {
                $berkasQuery->where('jenis_berkas', 'evaluasi_publikasi');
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
        $berkas = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis_berkas', 'evaluasi_publikasi')
            ->get()
            ->keyBy('nama_berkas');

        abort_if($berkas->isEmpty(), 404);

        $berkasItems = $this->berkasItems();
        $finalStatus = $this->resolveFinalStatus($berkas);

        return view('admin.pendaftaran.evaluasi-publikasi.show', [
            'mahasiswa' => $mahasiswa->load('user'),
            'berkasItems' => $berkasItems,
            'berkas' => $berkas,
            'finalStatus' => $finalStatus,
        ]);
    }

    public function validateAll(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $berkasQuery = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis_berkas', 'evaluasi_publikasi');

        abort_if(!$berkasQuery->exists(), 404);

        $updatedCount = $berkasQuery->where('status', 'pending')
            ->update([
                'status' => 'approved',
                'catatan_admin' => null,
                'validated_at' => now(),
            ]);

        $this->ensureJadwalIfApproved($mahasiswa);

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

        $this->ensureJadwalIfApproved($berkas->mahasiswa);

        return back()->with('success', 'Status berkas berhasil diperbarui.');
    }

    private function berkasItems(): array
    {
        return [
            'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi',
            'LoA (Letter of Acceptance)',
            'Korespondensi Jurnal',
            'Bukti Pembayaran UKT Terakhir (Asli)',
            'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)',
            'Surat bebas pinjam alat Lab Komputer Informatika',
            'Transkrip nilai sementara',
            'KRS Terakhir',
            'Fotokopi KTM',
            'Surat pernyataan keorisinalitas Judul Skripsi',
            'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris',
            'Surat pernyataan bebas matakuliah bermaterai',
            'Hasil Turnitin dan GKM',
            'Naskah',
        ];
    }

    private function resolveFinalStatus($berkas): string
    {
        $hasRejected = $berkas->contains(fn ($item) => $item->status === 'rejected');
        if ($hasRejected) {
            return 'rejected';
        }

        $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
        if ($hasPending) {
            return 'pending';
        }

        return 'approved';
    }

    private function ensureJadwalIfApproved(Mahasiswa $mahasiswa): void
    {
        $berkas = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis_berkas', 'evaluasi_publikasi')
            ->get();

        if ($berkas->isEmpty()) {
            return;
        }

        $hasRejected = $berkas->contains(fn ($item) => $item->status === 'rejected');
        $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
        if ($hasRejected || $hasPending) {
            return;
        }

        $latest = $berkas->sortByDesc('uploaded_at')->first() ?? $berkas->sortByDesc('id')->first();
        if (!$latest) {
            return;
        }

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        JadwalPendaftaran::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $latest->usulan_skripsi_id,
                'jenis' => 'evaluasi_publikasi',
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
}
