<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\ResetUsulanWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResetUsulanRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:2000'],
        ]);

        ResetUsulanWorkflow::createRequest($mahasiswa, $validated['alasan']);

        return redirect()
            ->route('mahasiswa.usulan.index')
            ->with('success', 'Permintaan reset berhasil dikirim dan menunggu keputusan koordinator.');
    }
}
