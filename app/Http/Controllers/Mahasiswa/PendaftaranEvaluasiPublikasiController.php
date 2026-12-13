<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Services\BerkasRequirementService;
use App\Services\BerkasUploadService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranEvaluasiPublikasiController extends Controller
{
    public function __construct(
        private readonly BerkasRequirementService $berkasRequirementService,
        private readonly BerkasUploadService $berkasUploadService,
    ) {
    }

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('evaluasi_publikasi');

        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI);
        $canSubmit = $this->canSubmit($mahasiswa, $usulan, $periode, $stageData);
        $blockReason = $this->blockReason($mahasiswa, $usulan, $periode, $stageData);

        return view('mahasiswa.pendaftaran.evaluasi-publikasi.status', [
            'mahasiswa' => $mahasiswa,
            'periode' => $periode,
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'finalStatus' => $stageData['status'],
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

        $canSubmit = $this->canSubmit($mahasiswa, $usulan, $periode, $stageData);
        $blockReason = $this->blockReason($mahasiswa, $usulan, $periode, $stageData);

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

        if (!$this->canSubmit($mahasiswa, $usulan, $periode, $stageData)) {
            return redirect()
                ->route('mahasiswa.pendaftaran.evaluasi-publikasi.status')
                ->with('error', $this->blockReason($mahasiswa, $usulan, $periode, $stageData));
        }

        ActiveThesis::guardActive($usulan);

        $rules = [];
        foreach ($stageData['requirements'] as $requirement) {
            $currentItem = $stageData['items']->get($requirement->id);
            $rules[$requirement->kode] = !$currentItem || $currentItem->status === 'rejected'
                ? ['required', 'file', 'mimes:pdf', 'max:10240']
                : ['prohibited'];
        }

        $validated = $request->validate($rules);

        $this->berkasUploadService->storeStageUploads(
            $mahasiswa, $usulan, PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI,
            $stageData['requirements'], $stageData['items'], $validated,
        );

        return redirect()
            ->route('mahasiswa.pendaftaran.evaluasi-publikasi.status')
            ->with('success', 'Berkas evaluasi publikasi berhasil dikirim.');
    }

    private function canSubmit($mahasiswa, $usulan, ?Periode $periode, array $stageData): bool
    {
        if (!$mahasiswa->isJalurPublikasi()) {
            return false;
        }

        if (!$usulan || !$usulan->isApproved() || !$usulan->hasCompleteTeam()) {
            return false;
        }

        if (!ActiveThesis::hasFinalizedStage($usulan, 'sempro')) {
            return false;
        }

        if (!$periode || !$periode->isAvailableForJalur($mahasiswa->jalur) || !$periode->isCurrentlyOpen()) {
            return false;
        }

        if ($stageData['requirements']->isEmpty()) {
            return false;
        }

        if ($stageData['has_pending']) {
            return false;
        }

        if ($stageData['items']->filter()->isEmpty()) {
            return true;
        }

        return $stageData['missing']->isNotEmpty() || $stageData['rejected']->isNotEmpty();
    }

    private function blockReason($mahasiswa, $usulan, ?Periode $periode, array $stageData): string
    {
        if (!$mahasiswa->isJalurPublikasi()) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia untuk jalur publikasi.';
        }

        if (!$usulan || !$usulan->isApproved() || !$usulan->hasCompleteTeam()) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia jika usulan sudah approved dan pembimbing sudah ditetapkan.';
        }

        if (!ActiveThesis::hasFinalizedStage($usulan, 'sempro')) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia setelah hasil sempro pada usulan aktif difinalisasi.';
        }

        if ($periode && !$periode->isAvailableForJalur($mahasiswa->jalur)) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia untuk mahasiswa jalur publikasi.';
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return 'Periode evaluasi publikasi belum dibuka.';
        }

        if ($stageData['requirements']->isEmpty()) {
            return 'Belum ada requirement berkas aktif untuk evaluasi publikasi.';
        }

        if ($stageData['has_pending']) {
            return 'Masih ada berkas evaluasi publikasi yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.';
        }

        if ($stageData['missing']->isEmpty() && $stageData['rejected']->isEmpty()) {
            return 'Semua berkas evaluasi publikasi aktif sudah disetujui.';
        }

        return '';
    }
}
