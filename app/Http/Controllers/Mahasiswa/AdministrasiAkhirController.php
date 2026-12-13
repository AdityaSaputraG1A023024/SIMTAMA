<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\BerkasAkhir;
use App\Services\AdministrasiAkhirService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdministrasiAkhirController extends Controller
{
    public function __construct(private readonly AdministrasiAkhirService $service) {}

    public function index(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();

        return view('mahasiswa.administrasi-akhir.index', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'terkunci' => $usulan ? $this->service->alasanTerkunci($usulan) : 'Administrasi akhir dibuka setelah Anda lulus sidang.',
            'daftar' => BerkasAkhir::daftar($mahasiswa->jalur),
            'berkas' => $usulan?->berkasAkhir->keyBy('jenis') ?? collect(),
        ]);
    }

    public function store(Request $request, string $jenis): RedirectResponse
    {
        $usulan = ActiveThesis::guardActive($request->user()->mahasiswa->latestActiveUsulan());
        abort_unless($this->service->bisaDiunggah($usulan, $jenis), 403, 'Berkas ini tidak dapat diunggah saat ini.');

        $request->validateWithBag($jenis, ['file' => ['required', 'file', 'mimes:pdf', 'max:20480']]);
        $this->service->unggah($usulan, $jenis, $request->file('file'));

        return back()->with('success', 'Berkas dikirim dan menunggu pemeriksaan admin.');
    }
}
