<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicPengumumanController extends Controller
{
    public function index(): View
    {
        $pengumumanList = Pengumuman::query()
            ->with('creator')
            ->where('is_public', true)
            ->latest()
            ->paginate(9);

        return view('public.pengumuman.index', compact('pengumumanList'));
    }

    public function show(Pengumuman $pengumuman): View
    {
        abort_unless($pengumuman->is_public, 404);

        $pengumuman->load('creator');

        return view('public.pengumuman.show', compact('pengumuman'));
    }

    public function previewFile(Pengumuman $pengumuman): BinaryFileResponse|RedirectResponse
    {
        abort_unless($pengumuman->is_public, 404);

        if (!$pengumuman->hasFile()) {
            return redirect()->route('public.pengumuman.show', $pengumuman)
                ->with('error', 'File tidak ditemukan.');
        }

        $disk = Storage::disk('public');

        if (!$pengumuman->file_path || !$disk->exists($pengumuman->file_path)) {
            return redirect()->route('public.pengumuman.show', $pengumuman)
                ->with('error', 'File attachment tidak ditemukan di storage.');
        }

        return response()->file($disk->path($pengumuman->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pengumuman->file_name . '"',
        ]);
    }

    public function downloadFile(Pengumuman $pengumuman): BinaryFileResponse|RedirectResponse
    {
        abort_unless($pengumuman->is_public, 404);

        if (!$pengumuman->hasFile()) {
            return redirect()->route('public.pengumuman.show', $pengumuman)
                ->with('error', 'File tidak ditemukan.');
        }

        $disk = Storage::disk('public');

        if (!$pengumuman->file_path || !$disk->exists($pengumuman->file_path)) {
            return redirect()->route('public.pengumuman.show', $pengumuman)
                ->with('error', 'File attachment tidak ditemukan di storage.');
        }

        return response()->download($disk->path($pengumuman->file_path), $pengumuman->file_name);
    }
}
