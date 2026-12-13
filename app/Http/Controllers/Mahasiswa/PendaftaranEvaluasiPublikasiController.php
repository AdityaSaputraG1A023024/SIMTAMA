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

class PendaftaranEvaluasiPublikasiController extends Controller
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
        $periode = Periode::byJenis('evaluasi_publikasi');

        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);
        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);
        $canSubmit = $blockReason === null;

        return view('mahasiswa.pendaftaran.evaluasi-publikasi.status', [
            'mahasiswa' => $mahasiswa,
            'periode' => $periode,
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'finalStatus' => $stageData['status'],
            'hasilTerakhir' => $usulan ? ActiveThesis::latestStageResult($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI) : null,
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
        ]);
    }

    public function create(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('evaluasi_publikasi');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);

        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);
        $canSubmit = $blockReason === null;

        return view('mahasiswa.pendaftaran.evaluasi-publikasi.create', [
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
        $periode = Periode::byJenis('evaluasi_publikasi');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);

        $blockReason = $this->prasyaratTahapService->alasanBlokirPendaftaran($mahasiswa, $usulan, $periode, $stageData, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);

        if ($blockReason !== null) {
            return redirect()
                ->route('mahasiswa.pendaftaran.evaluasi-publikasi.status')
                ->with('error', $blockReason);
        }

        ActiveThesis::guardActive($usulan);

        $validated = $request->validate($this->berkasRequirementService->uploadRules($stageData));

        $this->berkasUploadService->storeStageUploads(
            $mahasiswa, $usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI,
            $stageData['requirements'], $stageData['items'], $validated,
        );

        return redirect()
            ->route('mahasiswa.pendaftaran.evaluasi-publikasi.status')
            ->with('success', 'Berkas sidang publikasi berhasil dikirim.');
    }
}
