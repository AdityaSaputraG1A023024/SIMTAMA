<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Services\BerkasRequirementService;
use App\Services\BerkasUploadService;
use App\Services\PrasyaratTahapService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranSemproController extends Controller
{
    public function __construct(
        private readonly BerkasRequirementService $berkasRequirementService,
        private readonly BerkasUploadService $berkasUploadService,
        private readonly PrasyaratTahapService $prasyaratTahapService,
    ) {
    }

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_sempro');

        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMPRO);
        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_SEMPRO);
        $canSubmit = $blockReason === null;

        return view('mahasiswa.pendaftaran.sempro.status', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'periode' => $periode,
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'finalStatus' => $stageData['status'],
            'hasilTerakhir' => $usulan ? ActiveThesis::latestStageResult($usulan, PersyaratanBerkas::TAHAP_SEMPRO) : null,
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
        ]);
    }

    public function create(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_sempro');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMPRO);

        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_SEMPRO);
        $canSubmit = $blockReason === null;

        return view('mahasiswa.pendaftaran.sempro.create', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'periode' => $periode,
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_sempro');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMPRO);

        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_SEMPRO);

        if ($blockReason !== null) {
            return redirect()
                ->route('mahasiswa.pendaftaran.sempro.status')
                ->with('error', $blockReason);
        }

        ActiveThesis::guardActive($usulan);

        $validated = $request->validate($this->berkasRequirementService->uploadRules($stageData));

        $this->berkasUploadService->storeStageUploads(
            $mahasiswa, $usulan, PersyaratanBerkas::TAHAP_SEMPRO,
            $stageData['requirements'], $stageData['items'], $validated,
        );

        return redirect()
            ->route('mahasiswa.pendaftaran.sempro.status')
            ->with('success', 'Berkas pendaftaran sempro berhasil dikirim.');
    }
}
