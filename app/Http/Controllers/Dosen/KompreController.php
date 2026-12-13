<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KomprePendaftaran;
use App\Services\KompreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KompreController extends Controller
{
    public function index(Request $request): View
    {
        return view('dosen.kompre.index', [
            'daftar' => KomprePendaftaran::query()
                ->with(['mahasiswa.user', 'kbk'])
                ->where('penguji_id', $request->user()->id)
                ->whereIn('status', [KomprePendaftaran::STATUS_DIJADWALKAN, KomprePendaftaran::STATUS_SELESAI])
                ->orderByDesc('tanggal')
                ->paginate(15),
        ]);
    }

    public function nilai(Request $request, KomprePendaftaran $kompre, KompreService $kompreService): RedirectResponse
    {
        abort_unless((int) $kompre->penguji_id === $request->user()->id, 403);

        // Bag terpisah per ujian karena satu halaman memuat banyak form nilai.
        $data = $request->validateWithBag("kompre{$kompre->id}", [
            'nilai_klaster_2' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'catatan_penguji' => ['nullable', 'string', 'max:1000'],
        ], [], ['nilai_klaster_2' => 'nilai klaster 2', 'catatan_penguji' => 'catatan']);

        $kompreService->simpanNilai($kompre, 2, $data['nilai_klaster_2'], $data['catatan_penguji'] ?? null);

        return back()->with('success', 'Nilai klaster 2 berhasil disimpan.');
    }
}
