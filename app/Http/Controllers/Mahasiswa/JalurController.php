<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\PindahJalurWorkflow;
use Illuminate\Http\Request;

class JalurController extends Controller
{
    /**
     * Tampilkan halaman pilih jalur
     */
    public function pilih()
    {
        $mahasiswa = auth()->user()->mahasiswa;

        if (! $mahasiswa->isEligibleForTa()) {
            return redirect()->route('mahasiswa.eligibility.index')
                ->with('warning', 'Silakan cek kelayakan Tugas Akhir terlebih dahulu sebelum memilih jalur.');
        }

        $mahasiswa->load([
            'pindahJalurRequests' => fn ($query) => $query
                ->with(['usulanLama', 'approvedBy'])
                ->latest('id'),
        ]);
        $eligibility = PindahJalurWorkflow::eligibilityFor($mahasiswa);

        return view('mahasiswa.jalur.pilih', [
            'mahasiswa' => $mahasiswa,
            'canRequestPindahJalur' => $eligibility['eligible'],
            'pindahJalurBlockedReason' => $eligibility['reason'],
            'activeUsulan' => $eligibility['activeUsulan'],
            'pendingPindahJalurRequest' => $eligibility['pendingRequest'],
            'latestApprovedPindahJalurRequest' => $mahasiswa->pindahJalurRequests
                ->firstWhere('status', 'disetujui'),
        ]);
    }

    /**
     * Simpan pilihan jalur
     */
    public function simpan(Request $request)
    {
        $mahasiswa = auth()->user()->mahasiswa;

        if (! $mahasiswa->isEligibleForTa()) {
            return redirect()->route('mahasiswa.eligibility.index')
                ->with('warning', 'Silakan cek kelayakan Tugas Akhir terlebih dahulu sebelum memilih jalur.');
        }

        // Jika sudah pilih jalur, tidak bisa ganti
        if ($mahasiswa->hasSelectedJalur()) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Anda sudah memilih jalur dan tidak dapat mengubahnya.');
        }

        $validated = $request->validate([
            'jalur' => 'required|in:reguler,publikasi',
        ]);

        $mahasiswa->update([
            'jalur' => $validated['jalur'],
            'jalur_selected_at' => now(),
        ]);

        return redirect()->route('mahasiswa.dashboard')
            ->with('success', 'Jalur ' . ucfirst($validated['jalur']) . ' berhasil dipilih!');
    }
}
