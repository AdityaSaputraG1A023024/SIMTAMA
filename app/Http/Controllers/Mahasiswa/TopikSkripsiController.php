<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\TopikSkripsi;
use App\Models\KBK;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopikSkripsiController extends Controller
{
    /**
     * Display list of all topik (dari semua dosen)
     */
    public function index(Request $request): View
    {
        $mahasiswa = auth()->user()->mahasiswa;

        $query = TopikSkripsi::with(['kbk', 'dosen']);

        // Filter berdasarkan KBK jika ada
        if ($request->filled('kbk_id')) {
            $query->where('kbk_id', $request->kbk_id);
        }

        // Search berdasarkan judul
        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        $topikList = $query->latest('created_at')->paginate(15);

        // Get KBK list untuk filter
        $kbkList = KBK::query()->orderBy('nama')->get();

        return view('mahasiswa.topik-skripsi.index', compact('mahasiswa', 'topikList', 'kbkList'));
    }

    /**
     * Show detail topik (dengan kontak dosen)
     */
    public function show(TopikSkripsi $topikSkripsi): View
    {
        $mahasiswa = auth()->user()->mahasiswa;

        $topikSkripsi->load(['kbk', 'dosen']);

        return view('mahasiswa.topik-skripsi.show', compact('mahasiswa', 'topikSkripsi'));
    }
}
