<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckJalurSelected
{
    /**
     * Handle an incoming request.
     * 
     * Middleware ini akan BLOCK akses ke menu tertentu jika belum pilih jalur,
     * KECUALI dashboard dan pilih jalur.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip jika bukan mahasiswa
        if (!auth()->check() || !auth()->user()->isMahasiswa()) {
            return $next($request);
        }

        $mahasiswa = auth()->user()->mahasiswa;

        // Route yang BOLEH diakses tanpa pilih jalur
        $allowedRoutes = [
            'mahasiswa.dashboard',
            'mahasiswa.eligibility.index',
            'mahasiswa.eligibility.store',
            'mahasiswa.jalur.pilih',
            'mahasiswa.jalur.simpan',
        ];

        // Jika belum pilih jalur DAN bukan di allowed routes
        if ($mahasiswa && !$mahasiswa->hasSelectedJalur() && !$request->routeIs($allowedRoutes)) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('warning', 'Silakan pilih jalur skripsi terlebih dahulu untuk mengakses menu ini.');
        }

        return $next($request);
    }
}
