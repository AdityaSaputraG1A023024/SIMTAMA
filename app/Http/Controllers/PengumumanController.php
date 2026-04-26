<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\RedirectResponse;

class PengumumanController extends Controller
{
    /**
     * Display list of pengumuman untuk current user
     */
    public function index(): View
    {
        $user = auth()->user();
        $mahasiswa = $user->isMahasiswa() ? $user->mahasiswa : null;

        // Get pengumuman yang ditujukan untuk user ini
        // Jika admin, lihat semua. Jika tidak, lihat yang recipient-nya cocok
        $pengumumanList = Pengumuman::forUser($user)
            ->latest('created_at')
            ->paginate(15);

        return view('pengumuman.index', compact('pengumumanList', 'mahasiswa'));
    }

    /**
     * Show detail pengumuman
     */
    public function show(Pengumuman $pengumuman): View
    {
        $user = auth()->user();
        $mahasiswa = $user->isMahasiswa() ? $user->mahasiswa : null;

        // Cek apakah user ini adalah recipient dari pengumuman ini
        if (!$pengumuman->isReceivedBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke pengumuman ini.');
        }

        $pengumuman->load('creator');

        return view('pengumuman.show', compact('pengumuman', 'mahasiswa'));
    }

    /**
     * Preview file attachment
     */
    public function previewFile(Pengumuman $pengumuman): BinaryFileResponse|RedirectResponse
    {
        $user = auth()->user();

        // Cek otorisasi
        if (!$pengumuman->isReceivedBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        if (!$pengumuman->hasFile()) {
            return redirect()->route('pengumuman.show', $pengumuman)
                ->with('error', 'File tidak ditemukan!');
        }

        $disk = Storage::disk('public');
        $filePath = $pengumuman->file_path;
        $fileName = $pengumuman->file_name;

        if (!$filePath || !$disk->exists($filePath)) {
            return redirect()->route('pengumuman.show', $pengumuman)
                ->with('error', 'File attachment tidak ditemukan di storage!');
        }

        return response()->file($disk->path($filePath), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Download file attachment
     */
    public function downloadFile(Pengumuman $pengumuman): BinaryFileResponse|RedirectResponse
    {
        $user = auth()->user();

        // Cek otorisasi
        if (!$pengumuman->isReceivedBy($user)) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        if (!$pengumuman->hasFile()) {
            return redirect()->route('pengumuman.show', $pengumuman)
                ->with('error', 'File tidak ditemukan!');
        }

        $disk = Storage::disk('public');
        $filePath = $pengumuman->file_path;
        $fileName = $pengumuman->file_name;

        if (!$filePath || !$disk->exists($filePath)) {
            return redirect()->route('pengumuman.show', $pengumuman)
                ->with('error', 'File attachment tidak ditemukan di storage!');
        }

        return response()->download($disk->path($filePath), $fileName);
    }
}