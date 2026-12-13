<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\ActiveThesis;
use App\Support\GantiJudulWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GantiJudulController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $usulan = ActiveThesis::guardActive($request->user()->mahasiswa->latestActiveUsulan());

        $data = $request->validateWithBag('gantiJudul', [
            'judul_baru' => ['required', 'string', 'max:255', Rule::notIn([$usulan->judul])],
            'alasan' => ['required', 'string', 'max:2000'],
        ], ['judul_baru.not_in' => 'Judul baru harus berbeda dari judul sekarang.']);

        GantiJudulWorkflow::ajukan($usulan, $data['judul_baru'], $data['alasan']);

        return back()->with('success', 'Permohonan ganti judul dikirim ke kedua pembimbing.');
    }
}
