<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreEligibilityRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EligibilityController extends Controller
{
    private const QUESTIONS = [
        'is_active_student',
        'passed_methodology_course',
        'minimum_gpa',
        'minimum_credits',
        'minimum_concentration_credits',
    ];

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
            'questions' => $this->questions(),
        ]);
    }

    public function store(StoreEligibilityRequest $request): RedirectResponse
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
                ->route('mahasiswa.eligibility.index')
                ->withInput()
                ->with('error', 'Anda belum memenuhi syarat untuk mengambil Tugas Akhir');
        }

        return redirect()
            ->route('mahasiswa.jalur.pilih')
            ->with('success', 'Kelayakan Anda telah dikonfirmasi. Silakan pilih jalur Tugas Akhir.');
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
