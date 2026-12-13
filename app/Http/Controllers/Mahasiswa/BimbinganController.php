<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Services\PrasyaratTahapService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BimbinganController extends Controller
{
    public function index(Request $request, PrasyaratTahapService $prasyaratTahapService): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        $query = Bimbingan::with(['dosen', 'usulanSkripsi'])
            ->when($usulan, fn ($builder) => $builder->where('usulan_skripsi_id', $usulan->id), fn ($builder) => $builder->whereRaw('1 = 0'));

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

        $tahapBerikutnya = $usulan ? $prasyaratTahapService->tahapBerikutnya($usulan) : null;

        return view('mahasiswa.bimbingan.index', [
            'progres' => $tahapBerikutnya ? [
                'tahap' => $prasyaratTahapService->label($tahapBerikutnya),
                'jumlah' => $prasyaratTahapService->hitungBimbingan($usulan, $tahapBerikutnya),
            ] : null,
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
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

    public function create(Request $request): View|RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        // Jika belum eligible, tampilkan halaman info bukan-eligible
        if (!$usulan) {
            return view('mahasiswa.bimbingan.not-eligible', [
                'mahasiswa' => $mahasiswa,
            ]);
        }

        return view('mahasiswa.bimbingan.create', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'pembimbingUtama' => $usulan->pembimbingUtama,
            'pembimbingPendamping' => $usulan->pembimbingPendamping,
        ]);
    }

    public function show(Request $request, Bimbingan $bimbingan): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($bimbingan->mahasiswa_id === $mahasiswa->id, 403);
        ActiveThesis::guardActive($bimbingan->usulanSkripsi);

        $bimbingan->load(['dosen', 'usulanSkripsi']);

        return view('mahasiswa.bimbingan.show', [
            'mahasiswa' => $mahasiswa,
            'bimbingan' => $bimbingan,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        // Jika belum eligible, redirect to create yang menampilkan halaman info
        if (!$usulan) {
            return redirect()->route('mahasiswa.bimbingan.create');
        }

        $validated = $request->validate([
            'tanggal_bimbingan' => ['required', 'date'],
            'jenis_pembimbing' => ['required', Rule::in(['PU', 'PP'])],
            'topik' => ['required', 'string', 'max:1000'],
            'hasil_bimbingan' => ['required', 'string', 'max:3000'],
            'file_lampiran' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $dosenId = $validated['jenis_pembimbing'] === 'PU'
            ? $usulan->pembimbing_utama_id
            : $usulan->pembimbing_pendamping_id;

        $path = $validated['file_lampiran']->store("bimbingan/{$mahasiswa->id}", 'public');

        Bimbingan::create([
            'usulan_skripsi_id' => $usulan->id,
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenId,
            'jenis_pembimbing' => $validated['jenis_pembimbing'],
            'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
            'topik' => $validated['topik'],
            'hasil_bimbingan' => $validated['hasil_bimbingan'],
            'file_lampiran' => $path,
            'status' => 'pending',
        ]);

        return redirect()->route('mahasiswa.bimbingan.index')
            ->with('success', 'Bimbingan berhasil dikirim dan menunggu validasi dosen.');
    }

    public function edit(Request $request, Bimbingan $bimbingan): View|RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($bimbingan->mahasiswa_id === $mahasiswa->id, 403);
        abort_if($bimbingan->status !== 'pending', 403);
        ActiveThesis::guardActive($bimbingan->usulanSkripsi);

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();

        return view('mahasiswa.bimbingan.edit', [
            'bimbingan' => $bimbingan,
            'usulan' => $usulan,
            'pembimbingUtama' => $usulan?->pembimbingUtama,
            'pembimbingPendamping' => $usulan?->pembimbingPendamping,
        ]);
    }

    public function update(Request $request, Bimbingan $bimbingan): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($bimbingan->mahasiswa_id === $mahasiswa->id, 403);
        abort_if($bimbingan->status !== 'pending', 403);
        ActiveThesis::guardActive($bimbingan->usulanSkripsi);

        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        abort_unless($usulan, 403);

        $validated = $request->validate([
            'tanggal_bimbingan' => ['required', 'date'],
            'jenis_pembimbing' => ['required', Rule::in(['PU', 'PP'])],
            'topik' => ['required', 'string', 'max:1000'],
            'hasil_bimbingan' => ['required', 'string', 'max:3000'],
            'file_lampiran' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $dosenId = $validated['jenis_pembimbing'] === 'PU'
            ? $usulan->pembimbing_utama_id
            : $usulan->pembimbing_pendamping_id;

        $data = [
            'jenis_pembimbing' => $validated['jenis_pembimbing'],
            'dosen_id' => $dosenId,
            'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
            'topik' => $validated['topik'],
            'hasil_bimbingan' => $validated['hasil_bimbingan'],
        ];

        if ($request->hasFile('file_lampiran')) {
            if ($bimbingan->file_lampiran) {
                Storage::disk('public')->delete($bimbingan->file_lampiran);
            }
            $data['file_lampiran'] = $request->file('file_lampiran')->store("bimbingan/{$mahasiswa->id}", 'public');
        }

        $bimbingan->update($data);

        return redirect()->route('mahasiswa.bimbingan.index')
            ->with('success', 'Bimbingan berhasil diperbarui.');
    }

    public function destroy(Request $request, Bimbingan $bimbingan): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($bimbingan->mahasiswa_id === $mahasiswa->id, 403);
        abort_if($bimbingan->status !== 'pending', 403);
        ActiveThesis::guardActive($bimbingan->usulanSkripsi);

        if ($bimbingan->file_lampiran) {
            Storage::disk('public')->delete($bimbingan->file_lampiran);
        }

        $bimbingan->delete();

        return redirect()->route('mahasiswa.bimbingan.index')
            ->with('success', 'Bimbingan berhasil dihapus.');
    }

    private function resolveStatus(string $value): string
    {
        return in_array($value, ['pending', 'approved', 'rejected'], true) ? $value : 'all';
    }
}
