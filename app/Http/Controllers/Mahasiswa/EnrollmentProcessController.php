<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreEligibilityRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EnrollmentProcessController extends Controller
{
    private const QUESTIONS = [
        'is_active_student',
        'passed_methodology_course',
        'minimum_gpa',
        'minimum_credits',
        'minimum_concentration_credits',
    ];

    public function show(): View|RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;

        // Jika sudah selesai kedua step, arahkan ke dashboard
        if ($mahasiswa->is_eligible_ta && $mahasiswa->hasSelectedJalur()) {
            return redirect()
                ->route('mahasiswa.dashboard')
                ->with('success', 'Anda sudah menyelesaikan proses pendaftaran Tugas Akhir.');
        }

        return view('mahasiswa.enrollment-process', [
            'mahasiswa' => $mahasiswa,
            'questions' => $this->questions(),
        ]);
    }

    public function checkEligibility(StoreEligibilityRequest $request): RedirectResponse
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $validated = $request->validated();

        $isEligible = collect(self::QUESTIONS)
            ->every(fn (string $field) => ($validated[$field] ?? null) === 'ya');

        $mahasiswa->update([
            'is_eligible_ta' => $isEligible,
            'eligible_checked_at' => now(),
        ]);

        if (! $isEligible) {
            return redirect()
                ->route('mahasiswa.enrollment-process.show')
                ->withInput()
                ->with('error', 'Anda belum memenuhi syarat untuk mengambil Tugas Akhir. Silakan perbaiki jawaban Anda dan coba kembali.');
        }

        return redirect()
            ->route('mahasiswa.enrollment-process.show')
            ->with('success', 'Kelayakan Anda telah dikonfirmasi. Silakan pilih jalur Tugas Akhir pada tahap berikutnya.');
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

    private function questions(): array
    {
        return [
            'is_active_student' => 'Apakah Anda mahasiswa aktif?',
            'passed_methodology_course' => 'Apakah Anda telah lulus Mata Kuliah Metodologi Penelitian dengan nilai minimal C?',
            'minimum_gpa' => 'Apakah IPK Anda minimal 2.75?',
            'minimum_credits' => 'Apakah Anda telah menempuh minimal 120 SKS?',
            'minimum_concentration_credits' => 'Apakah Anda telah mengambil minimal 12 SKS mata kuliah konsentrasi?',
        ];
    }
}
