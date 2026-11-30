<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\PindahJalurRequest;
use App\Support\PindahJalurWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PindahJalurRequestController extends Controller
{
    public function approve(Request $request, PindahJalurRequest $pindahJalurRequest): RedirectResponse
    {
        PindahJalurWorkflow::approve($pindahJalurRequest, $request->user());

        return redirect()
            ->route('koordinator.mahasiswa.show', $pindahJalurRequest->mahasiswa_id)
            ->with('success', 'Permintaan pindah jalur disetujui. Mahasiswa perlu menekan tombol mulai ulang dari awal untuk membuat draft baru.');
    }

    public function reject(Request $request, PindahJalurRequest $pindahJalurRequest): RedirectResponse
    {
        PindahJalurWorkflow::reject($pindahJalurRequest, $request->user());

        return redirect()
            ->route('koordinator.mahasiswa.show', $pindahJalurRequest->mahasiswa_id)
            ->with('success', 'Permintaan pindah jalur ditolak.');
    }
}
