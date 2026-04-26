<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\PindahJalurWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PindahJalurRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;

        $validated = $request->validate([
            'jalur_baru' => ['required', 'in:reguler,publikasi'],
            'alasan' => ['required', 'string', 'max:2000'],
        ]);

        PindahJalurWorkflow::createRequest(
            $mahasiswa,
            $validated['jalur_baru'],
            $validated['alasan']
        );

        return redirect()
            ->route('mahasiswa.jalur.pilih')
            ->with('success', 'Permintaan pindah jalur berhasil dikirim dan menunggu keputusan koordinator.');
    }
}
