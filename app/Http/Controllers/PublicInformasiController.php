<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicInformasiController extends Controller
{
    public function index(): View
    {
        $informasiList = Informasi::query()
            ->with('creator')
            ->latest()
            ->paginate(9);

        return view('public.informasi.index', compact('informasiList'));
    }

    public function show(Informasi $informasi): View
    {
        $informasi->load('creator');

        return view('public.informasi.show', compact('informasi'));
    }

    public function downloadFile(Informasi $informasi)
    {
        if (!$informasi->file) {
            return redirect()->route('public.informasi.show', $informasi)
                ->with('error', 'File tidak tersedia.');
        }

        return response()->download(
            storage_path('app/public/' . $informasi->file),
            basename($informasi->file)
        );
    }
}
