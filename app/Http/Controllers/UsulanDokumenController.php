<?php

namespace App\Http\Controllers;

use App\Models\DokumenUsulanSkripsi;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsulanDokumenController extends Controller
{
    public function preview(DokumenUsulanSkripsi $document): Response|BinaryFileResponse
    {
        $this->authorizeDocumentAccess($document);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($document->file_path), 404);

        return response()->file($disk->path($document->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$document->file_name.'"',
        ]);
    }

    public function download(DokumenUsulanSkripsi $document): StreamedResponse|BinaryFileResponse
    {
        $this->authorizeDocumentAccess($document);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($document->file_path), 404);

        return $disk->download($document->file_path, $document->file_name);
    }

    private function authorizeDocumentAccess(DokumenUsulanSkripsi $document): void
    {
        $user = auth()->user();
        $usulan = $document->usulanSkripsi()->with(['mahasiswa.user', 'reviews'])->firstOrFail();

        if ($user->isAdmin() || $user->isKoordinator()) {
            return;
        }

        if ($user->isMahasiswa() && $usulan->mahasiswa?->user_id === $user->id) {
            return;
        }

        if ($user->isDosen()) {
            $isReviewer = $usulan->reviews->contains(fn ($review) => $review->reviewer_id === $user->id);
            $isAssignedLecturer = in_array($user->id, [
                $usulan->pembimbing_utama_id,
                $usulan->pembimbing_pendamping_id,
                $usulan->penguji_1_id,
                $usulan->penguji_2_id,
            ], true);

            if ($isReviewer || $isAssignedLecturer) {
                return;
            }
        }

        abort(403);
    }
}
