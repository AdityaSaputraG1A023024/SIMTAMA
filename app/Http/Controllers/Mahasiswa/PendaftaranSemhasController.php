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

class PendaftaranSemhasController extends Controller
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
        $periode = Periode::byJenis('pendaftaran_semhas');

        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMHAS);
        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_SEMHAS);
        $canSubmit = $blockReason === null;

        return view('mahasiswa.pendaftaran.semhas.status', [
            'mahasiswa' => $mahasiswa,
            'periode' => $periode,
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'finalStatus' => $stageData['status'],
            'hasilTerakhir' => $usulan ? ActiveThesis::latestStageResult($usulan, PersyaratanBerkas::TAHAP_SEMHAS) : null,
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
        ]);
    }

    public function create(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_semhas');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMHAS);

        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_SEMHAS);
        $canSubmit = $blockReason === null;

        return view('mahasiswa.pendaftaran.semhas.create', [
            'mahasiswa' => $mahasiswa,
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
        $periode = Periode::byJenis('pendaftaran_semhas');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMHAS);

        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_SEMHAS);

        if ($blockReason !== null) {
            return redirect()
                ->route('mahasiswa.pendaftaran.semhas.status')
                ->with('error', $blockReason);
        }

        ActiveThesis::guardActive($usulan);

        $validated = $request->validate($this->berkasRequirementService->uploadRules($stageData));

        $this->berkasUploadService->storeStageUploads(
            $mahasiswa, $usulan, PersyaratanBerkas::TAHAP_SEMHAS,
            $stageData['requirements'], $stageData['items'], $validated,
        );

        return redirect()
            ->route('mahasiswa.pendaftaran.semhas.status')
            ->with('success', 'Berkas pendaftaran semhas berhasil dikirim.');
    }
}
