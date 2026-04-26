<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Informasi;

class InformasiController extends Controller
{
    public function index()
    {
        $mahasiswa = auth()->user()->mahasiswa;
        $informasi = Informasi::latest()->get();

        return view('mahasiswa.informasi.index', compact('mahasiswa', 'informasi'));
    }

    public function show(Informasi $informasi)
    {
        $mahasiswa = auth()->user()->mahasiswa;
        return view('mahasiswa.informasi.show', compact('mahasiswa', 'informasi'));
    }

    public function downloadFile(Informasi $informasi)
    {
        if (!$informasi->file) {
            return redirect()->back()->with('error', 'File tidak tersedia');
        }

        return response()->download(storage_path('app/public/' . $informasi->file), basename($informasi->file));
    }
}