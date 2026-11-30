<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Services\PenilaianTahapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HasilTahapController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $service)
    {
    }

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
            'usulanSkripsi.penilaianTahap.dosen',
            'penentu',
        ]);

        abort_if($hasilTahap->usulanSkripsi?->mahasiswa_id !== $mahasiswa->id, 403);

        $jadwal = JadwalPendaftaran::query()
            ->with('penilaianTahap.dosen')
            ->where('usulan_skripsi_id', $hasilTahap->usulan_skripsi_id)
            ->where('jenis', $hasilTahap->tahap)
            ->when(
                in_array($hasilTahap->tahap, ['sidang', 'evaluasi_publikasi'], true) && $hasilTahap->percobaan_ke,
                fn ($query) => $query->where('attempt_ke', $hasilTahap->percobaan_ke),
                fn ($query) => $query->latest('id')
            )
            ->latest('id')
            ->first();

        $penilaianList = $jadwal
            ? $jadwal->penilaianTahap->sortBy('peran')->values()
            : collect();

        return view('mahasiswa.hasil-tahap.show', [
            'mahasiswa' => $mahasiswa,
            'hasilTahap' => $hasilTahap,
            'penilaianList' => $penilaianList,
            'stageLabel' => $this->service->stageLabel($hasilTahap->tahap),
        ]);
    }
}
