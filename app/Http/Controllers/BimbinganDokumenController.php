<?php

namespace App\Http\Controllers;

use App\Models\Bimbingan;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BimbinganDokumenController extends Controller
{
    public function preview(Bimbingan $bimbingan): Response|BinaryFileResponse
    {
        $this->authorizeAccess($bimbingan);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($bimbingan->file_lampiran), 404);

        return response()->file($disk->path($bimbingan->file_lampiran), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($bimbingan->file_lampiran).'"',
        ]);
    }

    public function download(Bimbingan $bimbingan): StreamedResponse|BinaryFileResponse
    {
        $this->authorizeAccess($bimbingan);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($bimbingan->file_lampiran), 404);

        return $disk->download($bimbingan->file_lampiran, basename($bimbingan->file_lampiran));
    }

    private function authorizeAccess(Bimbingan $bimbingan): void
    {
        $user = auth()->user();

        if ($user->isAdmin() || $user->isKoordinator()) {
            return;
        }

        if ($user->isMahasiswa() && $bimbingan->mahasiswa?->user_id === $user->id) {
            return;
        }

        if ($user->isDosen() && $bimbingan->dosen_id === $user->id) {
            return;
        }

        abort(403);
    }
}
