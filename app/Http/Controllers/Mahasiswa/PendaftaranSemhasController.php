<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\Periode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PendaftaranSemhasController extends Controller
{
    private const BERKAS_ITEMS = [
        'rekomendasi_semhas' => 'Surat Rekomendasi Semhas PU & PP',
        'berita_acara_sempro' => 'Berita Acara Sempro',
        'bukti_ukt' => 'Bukti pembayaran UKT terakhir',
        'krs_terakhir' => 'KRS terakhir',
        'lembar_hadir' => 'Lembar menghadiri Semhas (15 ttd)',
        'naskah_skripsi' => 'Naskah Skripsi',
    ];

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $periode = Periode::byJenis('pendaftaran_semhas');

        $berkas = $this->getSemhasBerkas($mahasiswa->id);
        $finalStatus = $this->resolveFinalStatus($berkas);
        $canSubmit = $this->canSubmit($mahasiswa, $periode, $berkas);
        $blockReason = $this->blockReason($mahasiswa, $periode, $berkas);

        return view('mahasiswa.pendaftaran.semhas.status', [
            'mahasiswa' => $mahasiswa,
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
        $periode = Periode::byJenis('pendaftaran_semhas');
        $berkas = $this->getSemhasBerkas($mahasiswa->id);
        $rejectedLabels = $this->getRejectedLabels($berkas);

        $canSubmit = $this->canSubmit($mahasiswa, $periode, $berkas);
        $blockReason = $this->blockReason($mahasiswa, $periode, $berkas);

        return view('mahasiswa.pendaftaran.semhas.create', [
            'mahasiswa' => $mahasiswa,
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
        $periode = Periode::byJenis('pendaftaran_semhas');
        $berkas = $this->getSemhasBerkas($mahasiswa->id);

        if (!$this->canSubmit($mahasiswa, $periode, $berkas)) {
            return redirect()
                ->route('mahasiswa.pendaftaran.semhas.status')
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
            $path = $file->store("semhas/{$mahasiswa->id}", 'public');

            $existing = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
                ->where('jenis_berkas', 'semhas')
                ->where('nama_berkas', $label)
                ->first();

            if ($existing && $existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }

            BerkasMahasiswa::updateOrCreate(
                [
                    'mahasiswa_id' => $mahasiswa->id,
                    'jenis_berkas' => 'semhas',
                    'nama_berkas' => $label,
                ],
                [
                    'usulan_skripsi_id' => $mahasiswa->latestApprovedUsulanWithTeam()?->id,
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
            ->route('mahasiswa.pendaftaran.semhas.status')
            ->with('success', 'Berkas pendaftaran semhas berhasil dikirim.');
    }

    private function getSemhasBerkas(int $mahasiswaId)
    {
        return BerkasMahasiswa::where('mahasiswa_id', $mahasiswaId)
            ->where('jenis_berkas', 'semhas')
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
        if (!$this->hasApprovedSempro($mahasiswa->id)) {
            return false;
        }

        if (!$periode || !$periode->isAvailableForJalur($mahasiswa->jalur) || !$periode->isCurrentlyOpen()) {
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
        if (!$this->hasApprovedSempro($mahasiswa->id)) {
            return 'Pendaftaran semhas hanya tersedia jika sempro sudah disetujui.';
        }

        if ($periode && !$periode->isAvailableForJalur($mahasiswa->jalur)) {
            return 'Pendaftaran semhas hanya tersedia untuk mahasiswa jalur reguler.';
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return 'Periode pendaftaran semhas belum dibuka.';
        }

        if (!$berkas->isEmpty()) {
            $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
            if ($hasPending) {
                return 'Masih ada berkas semhas yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.';
            }

            $hasRejected = $berkas->contains(fn ($item) => $item->status === 'rejected');
            if (!$hasRejected) {
                return 'Semua berkas semhas sudah disetujui.';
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

    private function hasApprovedSempro(int $mahasiswaId): bool
    {
        $sempro = BerkasMahasiswa::where('mahasiswa_id', $mahasiswaId)
            ->where('jenis_berkas', 'sempro')
            ->get();

        if ($sempro->isEmpty()) {
            return false;
        }

        $hasRejected = $sempro->contains(fn ($item) => $item->status === 'rejected');
        $hasPending = $sempro->contains(fn ($item) => $item->status === 'pending');

        return !$hasRejected && !$hasPending;
    }
}
