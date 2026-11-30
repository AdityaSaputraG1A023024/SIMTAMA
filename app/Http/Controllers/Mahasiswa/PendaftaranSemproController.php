<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\Periode;
use App\Models\PersyaratanBerkas;
use App\Services\BerkasRequirementService;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PendaftaranSemproController extends Controller
{
    public function __construct(
        private readonly BerkasRequirementService $berkasRequirementService,
    ) {
    }

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestActiveUsulan();
        $periode = Periode::byJenis('pendaftaran_sempro');

        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMPRO);
        $canSubmit = $this->canSubmit($usulan, $periode, $stageData);
        $blockReason = $this->blockReason($usulan, $periode, $stageData);

        return view('mahasiswa.pendaftaran.sempro.status', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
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
        $periode = Periode::byJenis('pendaftaran_sempro');
        $stageData = $this->berkasRequirementService->resolveStageData($usulan, PersyaratanBerkas::TAHAP_SEMPRO);

        $canSubmit = $this->canSubmit($usulan, $periode, $stageData);
        $blockReason = $this->blockReason($usulan, $periode, $stageData);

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

        if (!$this->canSubmit($usulan, $periode, $stageData)) {
            return redirect()
                ->route('mahasiswa.pendaftaran.sempro.status')
                ->with('error', $this->blockReason($usulan, $periode, $stageData));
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

        foreach ($stageData['requirements'] as $requirement) {
            $currentItem = $stageData['items']->get($requirement->id);
            if ($currentItem && $currentItem->status !== 'rejected') {
                continue;
            }

            $file = $validated[$requirement->kode];
            $path = $file->store($this->berkasRequirementService->uploadDirectory(PersyaratanBerkas::TAHAP_SEMPRO)."/{$mahasiswa->id}", 'public');
            $existing = $this->berkasRequirementService->matchExistingUpload($usulan, $requirement);

            if ($existing && $existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }

            if ($existing) {
                $existing->update([
                    'persyaratan_berkas_id' => $requirement->id,
                    'nama_berkas' => $requirement->nama,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_size' => $file->getSize(),
                    'status' => 'pending',
                    'catatan_admin' => null,
                    'uploaded_at' => now(),
                    'validated_at' => null,
                ]);
                continue;
            }

            BerkasMahasiswa::create([
                'mahasiswa_id' => $mahasiswa->id,
                'usulan_skripsi_id' => $usulan->id,
                'jenis_berkas' => PersyaratanBerkas::TAHAP_SEMPRO,
                'persyaratan_berkas_id' => $requirement->id,
                'nama_berkas' => $requirement->nama,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'status' => 'pending',
                'catatan_admin' => null,
                'uploaded_at' => now(),
                'validated_at' => null,
            ]);
        }

        return redirect()
            ->route('mahasiswa.pendaftaran.sempro.status')
            ->with('success', 'Berkas pendaftaran sempro berhasil dikirim.');
    }

    private function canSubmit($usulan, ?Periode $periode, array $stageData): bool
    {
        if (!$usulan || !$usulan->isApproved() || !$usulan->hasCompleteTeam()) {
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

    private function blockReason($usulan, ?Periode $periode, array $stageData): string
    {
        if (!$usulan || !$usulan->isApproved() || !$usulan->hasCompleteTeam()) {
            return 'Pendaftaran sempro hanya tersedia jika usulan sudah approved dan pembimbing sudah ditetapkan.';
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return 'Periode pendaftaran sempro belum dibuka.';
        }

        if ($stageData['requirements']->isEmpty()) {
            return 'Belum ada requirement berkas aktif untuk sempro.';
        }

        if ($stageData['has_pending']) {
            return 'Masih ada berkas sempro yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.';
        }

        if ($stageData['missing']->isEmpty() && $stageData['rejected']->isEmpty()) {
            return 'Semua berkas sempro aktif sudah disetujui.';
        }

        return '';
    }
}
