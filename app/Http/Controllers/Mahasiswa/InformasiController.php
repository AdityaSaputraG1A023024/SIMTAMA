<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Informasi;

class InformasiController extends Controller
{
    public function index(Request $request)
    {
        $mahasiswa = auth()->user()->mahasiswa;
        $search = trim((string) $request->string('search'));

        $informasi = Informasi::with('creator')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('judul', 'like', '%' . $search . '%')
                        ->orWhere('isi', 'like', '%' . $search . '%')
                        ->orWhere('kategori', 'like', '%' . $search . '%')
                        ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                            $creatorQuery->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('mahasiswa.informasi.index', compact('mahasiswa', 'informasi', 'search'));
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
