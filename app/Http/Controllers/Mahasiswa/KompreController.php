<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\KBK;
use App\Services\KompreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KompreController extends Controller
{
    public function __construct(private readonly KompreService $kompreService) {}

    public function index(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;

        return view('mahasiswa.kompre.index', [
            'mahasiswa' => $mahasiswa,
            'riwayat' => $mahasiswa->kompre()->with(['kbk', 'penguji'])->orderByDesc('percobaan')->get(),
            'alasanBlokir' => $this->kompreService->alasanBlokir($mahasiswa),
            'kbkList' => KBK::orderBy('nama')->get(),
            'usulan' => $mahasiswa->latestActiveUsulan(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;

        if ($alasan = $this->kompreService->alasanBlokir($mahasiswa)) {
            return back()->with('warning', $alasan);
        }

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kbk_id' => ['required', 'exists:kbk,id'],
            'formulir' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'transkrip' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [], [
            'judul' => 'judul atau tema skripsi',
            'kbk_id' => 'KBK',
            'formulir' => 'formulir pendaftaran',
            'transkrip' => 'transkrip atau KHS',
        ]);

        $this->kompreService->daftar($mahasiswa, $data);

        return redirect()->route('mahasiswa.kompre.index')->with('success', 'Pendaftaran Kompre berhasil dikirim.');
    }
}
