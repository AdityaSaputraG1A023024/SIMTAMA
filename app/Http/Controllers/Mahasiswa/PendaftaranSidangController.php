<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Services\BerkasRequirementService;
use App\Services\BerkasUploadService;
use App\Services\PenilaianTahapService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranSidangController extends Controller
{
    public function __construct(
        private readonly PenilaianTahapService $penilaianTahapService,
        private readonly BerkasRequirementService $berkasRequirementService,
        private readonly BerkasUploadService $berkasUploadService,
    ) {
    }

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_sidang');

        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SIDANG);
        $canSubmit = $this->canSubmit($mahasiswa, $usulan, $periode, $stageData);
        $blockReason = $this->blockReason($mahasiswa, $usulan, $periode, $stageData);
        $latestSidangResult = $usulan ? $this->penilaianTahapService->finalResult($usulan, 'sidang') : null;
        $latestSidangJadwal = $usulan
            ? JadwalPendaftaran::query()
                ->where('usulan_skripsi_id', $usulan->id)
                ->where('jenis', 'sidang')
                ->orderByDesc('attempt_ke')
                ->orderByDesc('id')
                ->first()
            : null;
        $waitingRetakeSchedule = $latestSidangResult
            && $latestSidangResult->status === 'gagal'
            && (int) ($latestSidangResult->percobaan_ke ?? 0) === 1
            && (!$latestSidangJadwal || ($latestSidangJadwal->attempt_ke ?? 1) <= 1);

        return view('mahasiswa.pendaftaran.sidang.status', [
            'mahasiswa' => $mahasiswa,
            'periode' => $periode,
            'requirements' => $stageData['requirements'],
            'berkasByRequirement' => $stageData['items'],
            'historyBerkas' => $stageData['history'],
            'finalStatus' => $stageData['status'],
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
            'latestSidangResult' => $latestSidangResult,
            'waitingRetakeSchedule' => $waitingRetakeSchedule,
        ]);
    }

    public function create(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_sidang');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SIDANG);

        $canSubmit = $this->canSubmit($mahasiswa, $usulan, $periode, $stageData);
        $blockReason = $this->blockReason($mahasiswa, $usulan, $periode, $stageData);

        return view('mahasiswa.pendaftaran.sidang.create', [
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
        $periode = Periode::byJenis('pendaftaran_sidang');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SIDANG);

        if (!$this->canSubmit($mahasiswa, $usulan, $periode, $stageData)) {
            return redirect()
                ->route('mahasiswa.pendaftaran.sidang.status')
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
            $mahasiswa, $usulan, PersyaratanBerkas::TAHAP_SIDANG,
            $stageData['requirements'], $stageData['items'], $validated,
        );

        return redirect()
            ->route('mahasiswa.pendaftaran.sidang.status')
            ->with('success', 'Berkas pendaftaran sidang berhasil dikirim.');
    }

    private function canSubmit($mahasiswa, $usulan, ?Periode $periode, array $stageData): bool
    {
        if ($periode && !$periode->isAvailableForJalur($mahasiswa->jalur)) {
            return false;
        }

        if (!$usulan || !$usulan->isApproved() || !ActiveThesis::hasFinalizedStage($usulan, 'semhas')) {
            return false;
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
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
        if ($periode && !$periode->isAvailableForJalur($mahasiswa->jalur)) {
            return 'Pendaftaran sidang hanya tersedia untuk mahasiswa jalur reguler.';
        }

        if (!$usulan || !$usulan->isApproved() || !ActiveThesis::hasFinalizedStage($usulan, 'semhas')) {
            return 'Pendaftaran sidang hanya tersedia jika semhas pada usulan aktif sudah dievaluasi.';
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return 'Periode pendaftaran sidang belum dibuka.';
        }

        if ($stageData['requirements']->isEmpty()) {
            return 'Belum ada requirement berkas aktif untuk sidang.';
        }

        if ($stageData['has_pending']) {
            return 'Masih ada berkas sidang yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.';
        }

        if ($stageData['missing']->isEmpty() && $stageData['rejected']->isEmpty()) {
            return 'Semua berkas sidang aktif sudah disetujui.';
        }

        return '';
    }
}
