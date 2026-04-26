<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TopikSkripsi;
use App\Models\KBK;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopikSkripsiController extends Controller
{
    /**
     * Display list of all topik (dari semua dosen)
     */
    public function index(Request $request): View
    {
        $query = TopikSkripsi::with(['kbk', 'dosen']);

        // Filter berdasarkan KBK
        if ($request->filled('kbk_id')) {
            $query->where('kbk_id', $request->kbk_id);
        }

        // Filter berdasarkan Dosen
        if ($request->filled('dosen_id')) {
            $query->where('dosen_id', $request->dosen_id);
        }

        // Search berdasarkan judul
        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        $topikList = $query->latest('created_at')->paginate(15);

        // Get KBK list untuk filter
        $kbkList = KBK::query()->orderBy('nama')->get();

        return view('admin.topik-skripsi.index', compact('topikList', 'kbkList'));
    }

    /**
     * Show detail topik
     */
    public function show(TopikSkripsi $topikSkripsi): View
    {
        $topikSkripsi->load(['kbk', 'dosen']);

        return view('admin.topik-skripsi.show', compact('topikSkripsi'));
    }

    /**
     * Delete topik (untuk moderasi)
     */
    public function destroy(TopikSkripsi $topikSkripsi): RedirectResponse
    {
        $topikSkripsi->delete();

        return redirect()->route('admin.topik-skripsi.index')
            ->with('success', 'Topik skripsi berhasil dihapus!');
    }
}
