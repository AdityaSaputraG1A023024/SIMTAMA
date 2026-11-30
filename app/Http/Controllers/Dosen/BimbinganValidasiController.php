<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Models\Mahasiswa;
use App\Models\UsulanSkripsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BimbinganValidasiController extends Controller
{
    public function index(Request $request): View
    {
        $dosenId = $request->user()->id;

        $search = trim($request->string('search')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());
        $perPage = in_array((int) $request->integer('per_page'), [10, 25, 50], true) ? (int) $request->integer('per_page') : 10;

        $assignmentQuery = UsulanSkripsi::query()
            ->select('usulan_skripsi.*')
            ->active()
            ->join('mahasiswa', 'mahasiswa.id', '=', 'usulan_skripsi.mahasiswa_id')
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->with(['mahasiswa.user'])
            ->withCount([
                'bimbingan as pending_bimbingan_count' => fn ($q) => $q
                    ->where('dosen_id', $dosenId)
                    ->where('status', 'pending'),
                'bimbingan as total_bimbingan_count' => fn ($q) => $q->where('dosen_id', $dosenId),
            ])
            ->where(function ($query) use ($dosenId) {
                $query
                    ->where('usulan_skripsi.pembimbing_utama_id', $dosenId)
                    ->orWhere('usulan_skripsi.pembimbing_pendamping_id', $dosenId);
            });

        if ($search !== '') {
            $assignmentQuery->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.npm', 'like', "%{$search}%")
                    ->orWhere('mahasiswa.jalur', 'like', "%{$search}%")
                    ->orWhere('usulan_skripsi.judul', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '' || $dateTo !== '') {
            $assignmentQuery->whereHas('bimbingan', function ($query) use ($dosenId, $dateFrom, $dateTo) {
                $query->where('dosen_id', $dosenId);

                if ($dateFrom !== '') {
                    $query->whereDate('tanggal_bimbingan', '>=', $dateFrom);
                }

                if ($dateTo !== '') {
                    $query->whereDate('tanggal_bimbingan', '<=', $dateTo);
                }
            });
        }

        $assignmentList = $assignmentQuery
            ->orderBy('users.name')
            ->paginate($perPage)
            ->withQueryString();

        return view('dosen.bimbingan.index', [
            'assignmentList' => $assignmentList,
            'dosenId' => $dosenId,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function showMahasiswa(Request $request, Mahasiswa $mahasiswa): View
    {
        $dosenId = $request->user()->id;

        $assignedUsulan = UsulanSkripsi::query()
            ->active()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where(function ($query) use ($dosenId) {
                $query
                    ->where('pembimbing_utama_id', $dosenId)
                    ->orWhere('pembimbing_pendamping_id', $dosenId);
            })
            ->latest('submitted_at')
            ->latest('id')
            ->first();

        abort_unless($assignedUsulan, 403);

        $query = Bimbingan::with(['mahasiswa.user', 'usulanSkripsi'])
            ->where('dosen_id', $dosenId)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('usulan_skripsi_id', $assignedUsulan->id);

        $search = trim($request->string('search')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());
        $statusFilter = $this->resolveStatus($request->string('status')->toString());
        $sortBy = $request->string('sort_by')->toString() ?: 'tanggal_bimbingan';
        $sortDir = strtolower($request->string('sort_direction')->toString()) === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->integer('per_page'), [10, 25, 50], true) ? (int) $request->integer('per_page') : 10;

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('topik', 'like', "%{$search}%")
                    ->orWhere('hasil_bimbingan', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('tanggal_bimbingan', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('tanggal_bimbingan', '<=', $dateTo);
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $allowedSort = [
            'tanggal_bimbingan' => 'tanggal_bimbingan',
            'status' => 'status',
            'created_at' => 'created_at',
        ];
        $sortColumn = $allowedSort[$sortBy] ?? 'tanggal_bimbingan';

        $bimbinganList = $query
            ->orderBy($sortColumn, $sortDir)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('dosen.bimbingan.mahasiswa-show', [
            'mahasiswa' => $mahasiswa->load('user'),
            'assignedUsulan' => $assignedUsulan,
            'dosenRole' => $assignedUsulan->pembimbing_utama_id === $dosenId ? 'Pembimbing Utama' : 'Pembimbing Pendamping',
            'bimbinganList' => $bimbinganList,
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

    public function show(Request $request, Bimbingan $bimbingan): View
    {
        abort_unless($bimbingan->dosen_id === $request->user()->id, 403);
        $bimbingan->usulanSkripsi?->assertActive();

        $bimbingan->load(['mahasiswa.user', 'usulanSkripsi']);

        return view('dosen.bimbingan.show', [
            'bimbingan' => $bimbingan,
        ]);
    }

    public function approve(Request $request, Bimbingan $bimbingan): RedirectResponse
    {
        abort_unless($bimbingan->dosen_id === $request->user()->id, 403);
        abort_if($bimbingan->status !== 'pending', 403);
        $bimbingan->usulanSkripsi?->assertActive();

        $validated = $request->validate([
            'catatan_dosen' => ['required', 'string', 'max:2000'],
        ]);

        $bimbingan->update([
            'status' => 'approved',
            'catatan_dosen' => $validated['catatan_dosen'],
            'verified_at' => now(),
        ]);

        return redirect()->route('dosen.bimbingan.index')
            ->with('success', 'Bimbingan disetujui.');
    }

    public function reject(Request $request, Bimbingan $bimbingan): RedirectResponse
    {
        abort_unless($bimbingan->dosen_id === $request->user()->id, 403);
        abort_if($bimbingan->status !== 'pending', 403);
        $bimbingan->usulanSkripsi?->assertActive();

        $validated = $request->validate([
            'catatan_dosen' => ['required', 'string', 'max:2000'],
        ]);

        $bimbingan->update([
            'status' => 'rejected',
            'catatan_dosen' => $validated['catatan_dosen'],
            'verified_at' => now(),
        ]);

        return redirect()->route('dosen.bimbingan.index')
            ->with('success', 'Bimbingan ditolak.');
    }

    private function resolveStatus(string $status): string
    {
        return in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : 'all';
    }
}
