<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Services\PenilaianTahapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringTahapController extends Controller
{
    public function __construct(private readonly PenilaianTahapService $service)
    {
    }

    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $tahap = $request->string('tahap')->toString();

        $jadwalList = JadwalPendaftaran::query()
            ->with([
                'mahasiswa.user',
                'usulanSkripsi.penguji1',
                'usulanSkripsi.penguji2',
                'usulanSkripsi.penilaianTahap.dosen',
                'usulanSkripsi.hasilTahap.penentu',
            ])
            ->whereIn('jenis', PenilaianTahapService::TAHAP_OPTIONS)
            ->whereNotNull('usulan_skripsi_id')
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('is_active', true))
            ->when($tahap !== '' && in_array($tahap, PenilaianTahapService::TAHAP_OPTIONS, true), fn ($query) => $query->where('jenis', $tahap))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->whereHas('mahasiswa.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('mahasiswa', fn ($mahasiswaQuery) => $mahasiswaQuery->where('npm', 'like', "%{$search}%"))
                        ->orWhereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('judul', 'like', "%{$search}%"));
                });
            })
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.monitoring-tahap.index', [
            'jadwalList' => $jadwalList,
            'filters' => [
                'search' => $search,
                'tahap' => in_array($tahap, PenilaianTahapService::TAHAP_OPTIONS, true) ? $tahap : '',
            ],
            'service' => $this->service,
        ]);
    }

    public function show(HasilTahap $hasilTahap): View
    {
        $hasilTahap->load([
            'usulanSkripsi.mahasiswa.user',
            'usulanSkripsi.penguji1',
            'usulanSkripsi.penguji2',
            'usulanSkripsi.penilaianTahap.dosen',
            'penentu',
        ]);

        $penilaianList = $hasilTahap->usulanSkripsi?->penilaianTahap
            ?->where('tahap', $hasilTahap->tahap)
            ->sortBy('peran')
            ->values() ?? collect();

        return view('admin.monitoring-tahap.show', [
            'hasilTahap' => $hasilTahap,
            'penilaianList' => $penilaianList,
            'stageLabel' => $this->service->stageLabel($hasilTahap->tahap),
        ]);
    }
}
