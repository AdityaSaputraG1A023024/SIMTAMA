<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Informasi;
use Illuminate\Support\Facades\Auth;

class InformasiController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->string('search'));
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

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
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->get();

        return view('admin.informasi.index', compact('informasi', 'search', 'dateFrom', 'dateTo'));
    }

    public function create()
    {
        return view('admin.informasi.create');
    }

    public function show(Informasi $informasi)
    {
        $informasi->load('creator');

        return view('admin.informasi.show', compact('informasi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required',
            'kategori' => 'required|string|max:255',
            'file' => 'nullable|file|mimes:pdf|max:10240'
        ]);

        $filePath = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('informasi', 'public');
        }

        Informasi::create([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'kategori' => trim($validated['kategori']),
            'file' => $filePath,
            'created_by' => Auth::id()
        ]);

        return redirect()->route('admin.informasi.index')
            ->with('success', 'Informasi berhasil ditambahkan');
    }

    public function edit(Informasi $informasi)
    {
        return view('admin.informasi.edit', compact('informasi'));
    }

    public function update(Request $request, Informasi $informasi)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required',
            'kategori' => 'required|string|max:255',
            'file' => 'nullable|file|mimes:pdf|max:10240'
        ]);

        $filePath = $informasi->file;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('informasi', 'public');
        }

        $informasi->update([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'kategori' => trim($validated['kategori']),
            'file' => $filePath
        ]);

        return redirect()->route('admin.informasi.index')
            ->with('success', 'Informasi berhasil diperbarui');
    }

    public function destroy(Informasi $informasi)
    {
        $informasi->delete();

        return redirect()->route('admin.informasi.index')
            ->with('success', 'Informasi berhasil dihapus');
    }

    public function downloadFile(Informasi $informasi)
    {
        if (!$informasi->file) {
            return redirect()->back()->with('error', 'File tidak tersedia');
        }

        return response()->download(storage_path('app/public/' . $informasi->file), basename($informasi->file));
    }
}
