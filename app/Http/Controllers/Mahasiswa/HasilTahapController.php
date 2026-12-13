<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\HasilTahap;
use App\Services\PenilaianTahapService;
use App\Services\RevisiTahapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HasilTahapController extends Controller
{
    public function __construct(
        private readonly PenilaianTahapService $service,
        private readonly RevisiTahapService $revisiService,
    ) {}

    public function index(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;

        $hasilList = HasilTahap::query()
            ->with([
                'usulanSkripsi',
                'penentu',
            ])
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('mahasiswa.hasil-tahap.index', [
            'mahasiswa' => $mahasiswa,
            'hasilList' => $hasilList,
            'service' => $this->service,
        ]);
    }

    public function show(Request $request, HasilTahap $hasilTahap): View
    {
        $mahasiswa = $request->user()->mahasiswa;

        $hasilTahap->load([
            'usulanSkripsi.mahasiswa.user',
            'usulanSkripsi.penguji1',
            'usulanSkripsi.penguji2',
            'penentu',
            'revisi.persetujuan',
        ]);

        abort_if($hasilTahap->usulanSkripsi?->mahasiswa_id !== $mahasiswa->id, 403);

        $jadwal = $hasilTahap->jadwal();

        $penilaianList = $jadwal
            ? $jadwal->penilaianTahap->sortBy('peran')->values()
            : collect();

        return view('mahasiswa.hasil-tahap.show', [
            'mahasiswa' => $mahasiswa,
            'hasilTahap' => $hasilTahap,
            'bisaUnggahRevisi' => $this->revisiService->bisaDiunggah($hasilTahap),
            'penilaianList' => $penilaianList,
            'stageLabel' => $this->service->stageLabel($hasilTahap->tahap),
        ]);
    }
}
