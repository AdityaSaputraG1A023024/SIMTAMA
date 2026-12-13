<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreEligibilityRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EligibilityController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if ($mahasiswa->is_eligible_ta && $mahasiswa->hasSelectedJalur()) {
            return redirect()
                ->route('mahasiswa.jalur.pilih')
                ->with('success', 'Kelayakan Tugas Akhir Anda sudah tercatat.');
        }

        return view('mahasiswa.eligibility.index', [
            'mahasiswa' => $mahasiswa,
            'questions' => StoreEligibilityRequest::QUESTIONS,
        ]);
    }

    public function store(StoreEligibilityRequest $request): RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;
        if ($mahasiswa->eligible_checked_at && !$mahasiswa->eligibility_verified_at) {
            return redirect()->route('mahasiswa.eligibility.index')
                ->with('info', 'Pernyataan eligibility Anda masih menunggu verifikasi admin.');
        }
        if ($mahasiswa->isEligibleForTa()) {
            return redirect()->route('mahasiswa.eligibility.index')
                ->with('warning', 'Eligibility Anda sudah disetujui dan tidak dapat dikirim ulang.');
        }

        $mahasiswa->update([
            'is_eligible_ta' => false,
            'eligible_checked_at' => now(),
            'eligibility_answers' => $request->answers(),
            'eligibility_verified_at' => null,
            'eligibility_verified_by' => null,
        ]);

        return redirect()
            ->route('mahasiswa.eligibility.index')
            ->with('success', 'Pernyataan kelayakan berhasil dikirim dan menunggu verifikasi admin.');
    }
}
