<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\HasilTahap;
use App\Services\RevisiTahapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RevisiTahapController extends Controller
{
    public function store(Request $request, HasilTahap $hasilTahap, RevisiTahapService $service): RedirectResponse
    {
        abort_if($hasilTahap->usulanSkripsi->mahasiswa_id !== $request->user()->mahasiswa->id, 403);
        abort_unless($service->bisaDiunggah($hasilTahap), 403, 'Revisi tidak dapat diunggah saat ini.');

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->unggah($hasilTahap, $data['file'], $data['catatan'] ?? null);

        return back()->with('success', 'Revisi berhasil dikirim ke pembimbing dan penguji.');
    }
}
