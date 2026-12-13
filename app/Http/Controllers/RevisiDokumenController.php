<?php

namespace App\Http\Controllers;

use App\Models\RevisiTahap;
use App\Services\RevisiTahapService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevisiDokumenController extends Controller
{
    public function __invoke(RevisiTahap $revisi, RevisiTahapService $service): StreamedResponse
    {
        $user = auth()->user();
        $usulan = $revisi->hasilTahap->usulanSkripsi;
        abort_unless(
            $user->isAdmin()
                || $user->isKoordinator()
                || $usulan->mahasiswa->user_id === $user->id
                || $service->peranDosen($usulan, $user) !== null,
            403,
        );

        $disk = Storage::disk(RevisiTahapService::DISK);
        abort_unless($disk->exists($revisi->file_path), 404);

        return $disk->response($revisi->file_path, "revisi-{$revisi->hasilTahap->tahap}-{$usulan->mahasiswa->npm}.pdf");
    }
}
