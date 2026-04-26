<?php

namespace App\Http\Controllers;

use App\Models\BerkasMahasiswa;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasMahasiswaDokumenController extends Controller
{
    public function preview(BerkasMahasiswa $berkas): Response|BinaryFileResponse
    {
        $this->authorizeAccess($berkas);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($berkas->file_path), 404);

        return response()->file($disk->path($berkas->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($berkas->file_path).'"',
        ]);
    }

    public function download(BerkasMahasiswa $berkas): StreamedResponse|BinaryFileResponse
    {
        $this->authorizeAccess($berkas);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($berkas->file_path), 404);

        return $disk->download($berkas->file_path, basename($berkas->file_path));
    }

    private function authorizeAccess(BerkasMahasiswa $berkas): void
    {
        $user = auth()->user();

        if ($user->isAdmin() || $user->isKoordinator()) {
            return;
        }

        if ($user->isMahasiswa() && $berkas->mahasiswa?->user_id === $user->id) {
            return;
        }

        abort(403);
    }
}
