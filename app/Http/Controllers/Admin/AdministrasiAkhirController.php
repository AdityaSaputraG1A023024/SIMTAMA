<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasAkhir;
use App\Models\UsulanSkripsi;
use App\Services\AdministrasiAkhirService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdministrasiAkhirController extends Controller
{
    public function __construct(private readonly AdministrasiAkhirService $service) {}

    public function index(): View
    {
        return view('admin.administrasi-akhir.index', [
            'daftar' => UsulanSkripsi::query()
                ->active()
                ->whereHas('berkasAkhir')
                ->with('mahasiswa.user')
                ->withCount(['berkasAkhir as menunggu_count' => fn ($query) => $query->where('status', BerkasAkhir::MENUNGGU)])
                ->orderByRaw('CASE WHEN selesai_at IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('menunggu_count')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function show(UsulanSkripsi $usulan): View
    {
        return view('admin.administrasi-akhir.show', [
            'usulan' => $usulan->load('mahasiswa.user'),
            'daftar' => BerkasAkhir::daftar($usulan->jalur),
            'berkas' => $usulan->berkasAkhir->keyBy('jenis'),
            'kekurangan' => $this->service->kekurangan($usulan),
        ]);
    }

    public function update(Request $request, BerkasAkhir $berkasAkhir): RedirectResponse
    {
        $data = $request->validateWithBag($berkasAkhir->jenis, [
            'status' => ['required', Rule::in([BerkasAkhir::DISETUJUI, BerkasAkhir::DITOLAK])],
            'catatan' => ['nullable', 'required_if:status,'.BerkasAkhir::DITOLAK, 'string', 'max:2000'],
        ], ['catatan.required_if' => 'Catatan wajib diisi bila berkas ditolak.']);

        $this->service->periksa($berkasAkhir, $data['status'], $data['catatan'] ?? null);

        return back()->with('success', "{$berkasAkhir->label()} {$data['status']}.");
    }

    public function selesai(UsulanSkripsi $usulan): RedirectResponse
    {
        $this->service->selesaikan($usulan);

        return back()->with('success', 'Skripsi dinyatakan selesai.');
    }
}
