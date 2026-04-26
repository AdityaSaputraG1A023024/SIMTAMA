<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\Periode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PendaftaranSemproController extends Controller
{
    private const BERKAS_ITEMS = [
        'rekomendasi' => 'Rekomendasi Koordinator/PU/PP',
        'bukti_ukt' => 'Bukti Bayar UKT',
        'krs_terakhir' => 'KRS Terakhir',
        'lembar_hadir' => 'Lembar Menghadiri Sempro (15 tanda tangan)',
        'naskah_proposal' => 'Naskah Proposal Disetujui',
    ];

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        $periode = Periode::byJenis('pendaftaran_sempro');

        $berkas = $this->getSemproBerkas($mahasiswa->id);
        $finalStatus = $this->resolveFinalStatus($berkas);
        $canSubmit = $this->canSubmit($mahasiswa, $periode, $berkas);
        $blockReason = $this->blockReason($mahasiswa, $periode, $berkas);

        return view('mahasiswa.pendaftaran.sempro.status', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'periode' => $periode,
            'berkasItems' => self::BERKAS_ITEMS,
            'berkas' => $berkas,
            'finalStatus' => $finalStatus,
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
        ]);
    }

    public function create(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        $periode = Periode::byJenis('pendaftaran_sempro');
        $berkas = $this->getSemproBerkas($mahasiswa->id);
        $rejectedLabels = $this->getRejectedLabels($berkas);

        $canSubmit = $this->canSubmit($mahasiswa, $periode, $berkas);
        $blockReason = $this->blockReason($mahasiswa, $periode, $berkas);

        return view('mahasiswa.pendaftaran.sempro.create', [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'periode' => $periode,
            'berkasItems' => self::BERKAS_ITEMS,
            'berkas' => $berkas,
            'rejectedLabels' => $rejectedLabels,
            'canSubmit' => $canSubmit,
            'blockReason' => $blockReason,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        $usulan = $mahasiswa->latestApprovedUsulanWithTeam();
        $periode = Periode::byJenis('pendaftaran_sempro');
        $berkas = $this->getSemproBerkas($mahasiswa->id);

        if (!$this->canSubmit($mahasiswa, $periode, $berkas)) {
            return redirect()
                ->route('mahasiswa.pendaftaran.sempro.status')
                ->with('error', $this->blockReason($mahasiswa, $periode, $berkas));
        }

        $rules = [];
        $rejectedLabels = $this->getRejectedLabels($berkas);
        $hasExisting = $berkas->isNotEmpty();

        foreach (self::BERKAS_ITEMS as $key => $label) {
            if (!$hasExisting) {
                $rules[$key] = ['required', 'file', 'mimes:pdf', 'max:10240'];
                continue;
            }

            if (in_array($label, $rejectedLabels, true)) {
                $rules[$key] = ['required', 'file', 'mimes:pdf', 'max:10240'];
            } else {
                $rules[$key] = ['prohibited'];
            }
        }

        $validated = $request->validate($rules);

        foreach (self::BERKAS_ITEMS as $input => $label) {
            if ($hasExisting && !in_array($label, $rejectedLabels, true)) {
                continue;
            }

            $file = $validated[$input];
            $path = $file->store("sempro/{$mahasiswa->id}", 'public');

            $existing = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
                ->where('jenis_berkas', 'sempro')
                ->where('nama_berkas', $label)
                ->first();

            if ($existing && $existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }

            BerkasMahasiswa::updateOrCreate(
                [
                    'mahasiswa_id' => $mahasiswa->id,
                    'jenis_berkas' => 'sempro',
                    'nama_berkas' => $label,
                ],
                [
                    'usulan_skripsi_id' => $usulan->id,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_size' => $file->getSize(),
                    'status' => 'pending',
                    'catatan_admin' => null,
                    'uploaded_at' => now(),
                    'validated_at' => null,
                ]
            );
        }

        return redirect()
            ->route('mahasiswa.pendaftaran.sempro.status')
            ->with('success', 'Berkas pendaftaran sempro berhasil dikirim.');
    }

    private function getSemproBerkas(int $mahasiswaId)
    {
        return BerkasMahasiswa::where('mahasiswa_id', $mahasiswaId)
            ->where('jenis_berkas', 'sempro')
            ->get()
            ->keyBy('nama_berkas');
    }

    private function resolveFinalStatus($berkas): string
    {
        if ($berkas->isEmpty()) {
            return 'none';
        }

        $hasRejected = $berkas->contains(fn ($item) => $item->status === 'rejected');
        if ($hasRejected) {
            return 'rejected';
        }

        $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
        if ($hasPending) {
            return 'pending';
        }

        return 'approved';
    }

    private function canSubmit($mahasiswa, ?Periode $periode, $berkas): bool
    {
        if (!$mahasiswa->latestApprovedUsulanWithTeam()) {
            return false;
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return false;
        }

        if ($berkas->isEmpty()) {
            return true;
        }

        $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
        if ($hasPending) {
            return false;
        }

        return $berkas->contains(fn ($item) => $item->status === 'rejected');
    }

    private function blockReason($mahasiswa, ?Periode $periode, $berkas): string
    {
        if (!$mahasiswa->latestApprovedUsulanWithTeam()) {
            return 'Pendaftaran sempro hanya tersedia jika usulan sudah approved dan pembimbing sudah ditetapkan.';
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return 'Periode pendaftaran sempro belum dibuka.';
        }

        if (!$berkas->isEmpty()) {
            $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
            if ($hasPending) {
                return 'Masih ada berkas sempro yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.';
            }

            $hasRejected = $berkas->contains(fn ($item) => $item->status === 'rejected');
            if (!$hasRejected) {
                return 'Semua berkas sempro sudah disetujui.';
            }
        }

        return '';
    }

    private function getRejectedLabels($berkas): array
    {
        return $berkas
            ->filter(fn ($item) => $item->status === 'rejected')
            ->pluck('nama_berkas')
            ->values()
            ->all();
    }
}
