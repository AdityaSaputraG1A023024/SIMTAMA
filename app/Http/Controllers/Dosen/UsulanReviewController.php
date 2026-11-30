<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\ReviewUsulanSkripsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsulanReviewController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $search = trim((string) $request->string('search'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        return view('dosen.review.index', [
            'activeReviews' => ReviewUsulanSkripsi::with(['usulanSkripsi.mahasiswa.user', 'usulanSkripsi.kbk'])
                ->where('reviewer_id', $user->id)
                ->active()
                ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
                ->when($search !== '', function ($query) use ($search) {
                    $query->whereHas('usulanSkripsi', function ($usulanQuery) use ($search) {
                        $usulanQuery
                            ->where('judul', 'like', "%{$search}%")
                            ->orWhere('deskripsi', 'like', "%{$search}%")
                            ->orWhereHas('kbk', function ($kbkQuery) use ($search) {
                                $kbkQuery
                                    ->where('nama', 'like', "%{$search}%")
                                    ->orWhere('kode', 'like', "%{$search}%");
                            })
                            ->orWhereHas('mahasiswa.user', function ($userQuery) use ($search) {
                                $userQuery
                                    ->where('name', 'like', "%{$search}%")
                                    ->orWhereHas('mahasiswa', function ($mahasiswaQuery) use ($search) {
                                        $mahasiswaQuery->where('npm', 'like', "%{$search}%");
                                    });
                            });
                    });
                })
                ->when($dateFrom !== '', fn ($query) => $query->whereDate('assigned_at', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($query) => $query->whereDate('assigned_at', '<=', $dateTo))
                ->latest('assigned_at')
                ->get(),
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function history(Request $request): View
    {
        $user = auth()->user();
        $search = trim((string) $request->string('search'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        return view('dosen.review.history', [
            'historyReviews' => ReviewUsulanSkripsi::with(['usulanSkripsi.mahasiswa.user', 'usulanSkripsi.kbk'])
                ->where('reviewer_id', $user->id)
                ->whereIn('status_review', ['approved', 'rejected', 'cancelled'])
                ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($reviewQuery) use ($search) {
                        $reviewQuery
                            ->where('status_review', 'like', "%{$search}%")
                            ->orWhere('catatan_reviewer', 'like', "%{$search}%")
                            ->orWhereHas('usulanSkripsi', function ($usulanQuery) use ($search) {
                                $usulanQuery
                                    ->where('judul', 'like', "%{$search}%")
                                    ->orWhere('deskripsi', 'like', "%{$search}%")
                                    ->orWhereHas('kbk', function ($kbkQuery) use ($search) {
                                        $kbkQuery
                                            ->where('nama', 'like', "%{$search}%")
                                            ->orWhere('kode', 'like', "%{$search}%");
                                    })
                                    ->orWhereHas('mahasiswa.user', function ($userQuery) use ($search) {
                                        $userQuery
                                            ->where('name', 'like', "%{$search}%")
                                            ->orWhereHas('mahasiswa', function ($mahasiswaQuery) use ($search) {
                                                $mahasiswaQuery->where('npm', 'like', "%{$search}%");
                                            });
                                    });
                            });
                    });
                })
                ->when($dateFrom !== '', function ($query) use ($dateFrom) {
                    $query->where(function ($dateQuery) use ($dateFrom) {
                        $dateQuery
                            ->whereDate('reviewed_at', '>=', $dateFrom)
                            ->orWhereDate('cancelled_at', '>=', $dateFrom);
                    });
                })
                ->when($dateTo !== '', function ($query) use ($dateTo) {
                    $query->where(function ($dateQuery) use ($dateTo) {
                        $dateQuery
                            ->whereDate('reviewed_at', '<=', $dateTo)
                            ->orWhereDate('cancelled_at', '<=', $dateTo);
                    });
                })
                ->latest('assigned_at')
                ->get(),
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function show(ReviewUsulanSkripsi $review): View
    {
        abort_unless($review->reviewer_id === auth()->id(), 403);
        $review->usulanSkripsi?->assertActive();

        $review->load([
            'usulanSkripsi.mahasiswa.user',
            'usulanSkripsi.kbk',
            'usulanSkripsi.documents',
            'assignedBy',
        ]);

        return view('dosen.review.show', [
            'review' => $review,
        ]);
    }

    public function submit(Request $request, ReviewUsulanSkripsi $review): RedirectResponse
    {
        abort_unless($review->reviewer_id === auth()->id(), 403);
        $review->usulanSkripsi?->assertActive();

        if (!$review->isAssigned()) {
            return redirect()
                ->route('dosen.review.show', $review)
                ->with('error', 'Assignment review ini sudah tidak aktif.');
        }

        $validated = $request->validate([
            'status_review' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_reviewer' => ['required', 'string', 'max:1000'],
        ]);

        $review->update([
            'status_review' => $validated['status_review'],
            'catatan_reviewer' => $validated['catatan_reviewer'],
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('dosen.review.index')
            ->with('success', 'Hasil review berhasil dikirim.');
    }
}
