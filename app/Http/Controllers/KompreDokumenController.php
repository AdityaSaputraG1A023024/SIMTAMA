<?php

namespace App\Http\Controllers;

use App\Models\KomprePendaftaran;
use App\Services\KompreService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KompreDokumenController extends Controller
{
    public function __invoke(KomprePendaftaran $kompre, string $jenis): StreamedResponse
    {
        $user = auth()->user();
        abort_unless(
            $user->isAdmin()
                || $user->isKoordinator()
                || (int) $kompre->penguji_id === $user->id
                || $kompre->mahasiswa->user_id === $user->id,
            403,
        );

        $path = $kompre->{"file_{$jenis}"};
        $disk = Storage::disk(KompreService::DISK);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, "{$jenis}-kompre-{$kompre->mahasiswa->npm}.pdf");
    }
}
