<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use App\Models\Pengumuman;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'informasiList' => Informasi::query()
                ->with('creator')
                ->latest()
                ->take(3)
                ->get(),
            'pengumumanList' => Pengumuman::query()
                ->with('creator')
                ->where('is_public', true)
                ->latest()
                ->take(3)
                ->get(),
        ]);
    }
}
