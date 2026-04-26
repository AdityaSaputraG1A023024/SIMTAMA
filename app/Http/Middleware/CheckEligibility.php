<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckEligibility
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check() || ! auth()->user()->isMahasiswa()) {
            return $next($request);
        }

        $mahasiswa = auth()->user()->mahasiswa;

        if (! $mahasiswa || ! $mahasiswa->is_eligible_ta) {
            return redirect()
                ->route('mahasiswa.eligibility.index')
                ->with('warning', 'Silakan cek kelayakan Tugas Akhir terlebih dahulu sebelum memilih jalur.');
        }

        return $next($request);
    }
}
