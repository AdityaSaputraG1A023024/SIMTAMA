<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\TopikSkripsi;
use App\Models\KBK;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopikSkripsiController extends Controller
{
    /**
     * Display list of topik (hanya milik dosen yang login)
     */
    public function index(): View
    {
        $topikList = TopikSkripsi::with(['kbk', 'dosen'])
            ->where('dosen_id', auth()->id())
            ->latest('created_at')
            ->paginate(15);

        return view('dosen.topik-skripsi.index', compact('topikList'));
    }

    /**
     * Show form untuk membuat topik baru
     */
    public function create(): View
    {
        $kbkList = KBK::query()->orderBy('nama')->get();

        return view('dosen.topik-skripsi.create', compact('kbkList'));
    }

    /**
     * Store topik baru ke database
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'kbk_id' => ['required', 'exists:kbk,id'],
            'kuota' => ['nullable', 'integer', 'min:1'],
        ]);

        TopikSkripsi::create([
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'kbk_id' => $validated['kbk_id'],
            'dosen_id' => auth()->id(),
            'kuota' => $validated['kuota'] ?? null,
        ]);

        return redirect()->route('dosen.topik-skripsi.index')
            ->with('success', 'Topik skripsi berhasil ditambahkan!');
    }

    /**
     * Show detail topik
     */
    public function show(TopikSkripsi $topikSkripsi): View
    {
        // Cek authorization (hanya bisa lihat topik sendiri)
        if ($topikSkripsi->dosen_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke topik ini.');
        }

        $topikSkripsi->load(['kbk', 'dosen']);

        return view('dosen.topik-skripsi.show', compact('topikSkripsi'));
    }

    /**
     * Show form untuk edit topik
     */
    public function edit(TopikSkripsi $topikSkripsi): View
    {
        // Cek authorization (hanya bisa edit topik sendiri)
        if ($topikSkripsi->dosen_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk mengedit topik ini.');
        }

        $kbkList = KBK::query()->orderBy('nama')->get();

        return view('dosen.topik-skripsi.edit', compact('topikSkripsi', 'kbkList'));
    }

    /**
     * Update topik
     */
    public function update(Request $request, TopikSkripsi $topikSkripsi): RedirectResponse
    {
        // Cek authorization
        if ($topikSkripsi->dosen_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk mengedit topik ini.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'kbk_id' => ['required', 'exists:kbk,id'],
            'kuota' => ['nullable', 'integer', 'min:1'],
        ]);

        $topikSkripsi->update([
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'kbk_id' => $validated['kbk_id'],
            'kuota' => $validated['kuota'] ?? null,
        ]);

        return redirect()->route('dosen.topik-skripsi.index')
            ->with('success', 'Topik skripsi berhasil diupdate!');
    }

    /**
     * Delete topik
     */
    public function destroy(TopikSkripsi $topikSkripsi): RedirectResponse
    {
        // Cek authorization
        if ($topikSkripsi->dosen_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus topik ini.');
        }

        $topikSkripsi->delete();

        return redirect()->route('dosen.topik-skripsi.index')
            ->with('success', 'Topik skripsi berhasil dihapus!');
    }
}
