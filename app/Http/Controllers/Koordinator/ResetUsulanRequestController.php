<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\ResetUsulanRequest;
use App\Support\ResetUsulanWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResetUsulanRequestController extends Controller
{
    public function approve(Request $request, ResetUsulanRequest $resetUsulanRequest): RedirectResponse
    {
        ResetUsulanWorkflow::approve($resetUsulanRequest, $request->user());

        return redirect()
            ->route('koordinator.mahasiswa.show', $resetUsulanRequest->mahasiswa_id)
            ->with('success', 'Permintaan reset disetujui. Mahasiswa akan melihat konfirmasi sebelum draft baru diaktifkan.');
    }

    public function reject(Request $request, ResetUsulanRequest $resetUsulanRequest): RedirectResponse
    {
        ResetUsulanWorkflow::reject($resetUsulanRequest, $request->user());

        return redirect()
            ->route('koordinator.mahasiswa.show', $resetUsulanRequest->mahasiswa_id)
            ->with('success', 'Permintaan reset ditolak.');
    }
}
