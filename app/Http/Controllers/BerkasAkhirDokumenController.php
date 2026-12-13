<?php

namespace App\Http\Controllers;

use App\Models\BerkasAkhir;
use App\Services\AdministrasiAkhirService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasAkhirDokumenController extends Controller
{
    public function __invoke(BerkasAkhir $berkasAkhir): StreamedResponse
    {
        $user = auth()->user();
        $mahasiswa = $berkasAkhir->usulanSkripsi->mahasiswa;
        abort_unless($user->isAdmin() || $user->isKoordinator() || $mahasiswa->user_id === $user->id, 403);

        $disk = Storage::disk(AdministrasiAkhirService::DISK);
        abort_unless($disk->exists($berkasAkhir->file_path), 404);

        return $disk->response($berkasAkhir->file_path, "{$berkasAkhir->jenis}-{$mahasiswa->npm}.pdf");
    }
}
