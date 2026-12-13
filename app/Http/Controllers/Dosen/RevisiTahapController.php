<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\PersetujuanRevisi;
use App\Models\RevisiTahap;
use App\Services\RevisiTahapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RevisiTahapController extends Controller
{
    public function __construct(private readonly RevisiTahapService $service) {}

    public function index(Request $request): View
    {
        $dosen = $request->user();
        $hanyaMenunggu = ! $request->boolean('semua');

        return view('dosen.revisi.index', [
            'daftar' => RevisiTahap::query()
                ->untukDosen($dosen, $hanyaMenunggu)
                ->with(['hasilTahap.usulanSkripsi.mahasiswa.user', 'persetujuan.pemutus'])
                ->latest('diunggah_at')
                ->paginate(10)
                ->withQueryString(),
            'hanyaMenunggu' => $hanyaMenunggu,
            'dosen' => $dosen,
            'service' => $this->service,
        ]);
    }

    public function update(Request $request, RevisiTahap $revisi): RedirectResponse
    {
        $data = $request->validateWithBag("revisi{$revisi->id}", [
            'status' => ['required', Rule::in([PersetujuanRevisi::DISETUJUI, PersetujuanRevisi::DIKEMBALIKAN])],
            'catatan' => ['nullable', 'required_if:status,'.PersetujuanRevisi::DIKEMBALIKAN, 'string', 'max:2000'],
        ], ['catatan.required_if' => 'Catatan wajib diisi bila revisi dikembalikan.']);

        $this->service->putuskan($revisi, $request->user(), $data['status'], $data['catatan'] ?? null);

        return back()->with('success', $data['status'] === PersetujuanRevisi::DISETUJUI ? 'Revisi disetujui.' : 'Revisi dikembalikan ke mahasiswa.');
    }
}
