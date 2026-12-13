<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\GantiJudul;
use App\Support\GantiJudulWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GantiJudulController extends Controller
{
    public function index(Request $request): View
    {
        return view('dosen.ganti-judul.index', [
            'daftar' => GantiJudul::query()
                ->menungguPembimbing($request->user())
                ->with('usulanSkripsi.mahasiswa.user')
                ->oldest()
                ->paginate(10),
        ]);
    }

    public function update(Request $request, GantiJudul $gantiJudul): RedirectResponse
    {
        $data = $request->validateWithBag("gantiJudul{$gantiJudul->id}", [
            'setuju' => ['required', 'boolean'],
            'catatan' => ['nullable', 'required_if:setuju,0', 'string', 'max:2000'],
        ], ['catatan.required_if' => 'Catatan wajib diisi bila permohonan ditolak.']);

        GantiJudulWorkflow::putuskan($gantiJudul, $request->user(), $request->boolean('setuju'), $data['catatan'] ?? null);

        return back()->with('success', $request->boolean('setuju') ? 'Ganti judul disetujui.' : 'Ganti judul ditolak.');
    }
}
