<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreEligibilityRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EnrollmentProcessController extends Controller
{
    public function show(): View|RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;

        // Eligibility baru dianggap selesai setelah diverifikasi admin.
        if ($mahasiswa->is_eligible_ta && $mahasiswa->hasSelectedJalur()) {
            return redirect()
                ->route('mahasiswa.dashboard')
                ->with('success', 'Anda sudah menyelesaikan proses pendaftaran Tugas Akhir.');
        }

        return view('mahasiswa.enrollment-process', [
            'mahasiswa' => $mahasiswa,
            'questions' => StoreEligibilityRequest::QUESTIONS,
        ]);
    }

    public function checkEligibility(StoreEligibilityRequest $request): RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;
        if ($mahasiswa->eligible_checked_at && !$mahasiswa->eligibility_verified_at) {
            return redirect()->route('mahasiswa.enrollment-process.show')
                ->with('info', 'Pernyataan eligibility Anda masih menunggu verifikasi admin.');
        }
        if ($mahasiswa->isEligibleForTa()) {
            return redirect()->route('mahasiswa.enrollment-process.show')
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
            ->route('mahasiswa.enrollment-process.show')
            ->with('success', 'Pernyataan kelayakan berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function selectJalur(): RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;

        if (! $mahasiswa->isEligibleForTa()) {
            return redirect()->route('mahasiswa.enrollment-process.show')
                ->with('warning', 'Silakan selesaikan tahap eligibility terlebih dahulu.');
        }

        // Jika sudah pilih jalur, tidak bisa ganti
        if ($mahasiswa->hasSelectedJalur()) {
            return redirect()->route('mahasiswa.enrollment-process.show')
                ->with('error', 'Anda sudah memilih jalur dan tidak dapat mengubahnya.');
        }

        $validated = request()->validate([
            'jalur' => 'required|in:reguler,publikasi',
        ]);

        $mahasiswa->update([
            'jalur' => $validated['jalur'],
            'jalur_selected_at' => now(),
        ]);

        return redirect()->route('mahasiswa.enrollment-process.show')
            ->with('success', 'Jalur ' . ucfirst($validated['jalur']) . ' berhasil dipilih! Anda sekarang dapat melanjutkan ke tahap berikutnya: Pengajuan Topik Skripsi.');
    }
}
