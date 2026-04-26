<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\BerkasMahasiswa;
use App\Models\Periode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PendaftaranEvaluasiPublikasiController extends Controller
{
    private const BERKAS_ITEMS = [
        'surat_keterangan_syarat' => 'Surat keterangan telah melengkapi syarat ujian skripsi dari Koordinator Prodi',
        'loa' => 'LoA (Letter of Acceptance)',
        'korespondensi_jurnal' => 'Korespondensi Jurnal',
        'bukti_ukt' => 'Bukti Pembayaran UKT Terakhir (Asli)',
        'surat_rekomendasi_ujian' => 'Surat rekomendasi ujian skripsi dari PU & PP + Kartu Bimbingan (kertas kambing)',
        'surat_bebas_pinjam' => 'Surat bebas pinjam alat Lab Komputer Informatika',
        'transkrip_sementara' => 'Transkrip nilai sementara',
        'krs_terakhir' => 'KRS Terakhir',
        'fotokopi_ktm' => 'Fotokopi KTM',
        'surat_keorisinalitas' => 'Surat pernyataan keorisinalitas Judul Skripsi',
        'sertifikat_toefl' => 'Sertifikat TOEFL (Asli) minimal 427 dari UPT Bahasa Inggris',
        'surat_bebas_matkul' => 'Surat pernyataan bebas matakuliah bermaterai',
        'hasil_turnitin_gkm' => 'Hasil Turnitin dan GKM',
        'naskah' => 'Naskah',
    ];

    public function status(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $periode = Periode::byJenis('evaluasi_publikasi');

        $berkas = $this->getEvaluasiBerkas($mahasiswa->id);
        $finalStatus = $this->resolveFinalStatus($berkas);
        $canSubmit = $this->canSubmit($mahasiswa, $periode, $berkas);
        $blockReason = $this->blockReason($mahasiswa, $periode, $berkas);

        return view('mahasiswa.pendaftaran.evaluasi-publikasi.status', [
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
        $periode = Periode::byJenis('evaluasi_publikasi');
        $berkas = $this->getEvaluasiBerkas($mahasiswa->id);
        $rejectedLabels = $this->getRejectedLabels($berkas);

        $canSubmit = $this->canSubmit($mahasiswa, $periode, $berkas);
        $blockReason = $this->blockReason($mahasiswa, $periode, $berkas);

        return view('mahasiswa.pendaftaran.evaluasi-publikasi.create', [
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
        $periode = Periode::byJenis('evaluasi_publikasi');
        $berkas = $this->getEvaluasiBerkas($mahasiswa->id);

        if (!$this->canSubmit($mahasiswa, $periode, $berkas)) {
            return redirect()
                ->route('mahasiswa.pendaftaran.evaluasi-publikasi.status')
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
            $path = $file->store("evaluasi-publikasi/{$mahasiswa->id}", 'public');

            $existing = BerkasMahasiswa::where('mahasiswa_id', $mahasiswa->id)
                ->where('jenis_berkas', 'evaluasi_publikasi')
                ->where('nama_berkas', $label)
                ->first();

            if ($existing && $existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }

            BerkasMahasiswa::updateOrCreate(
                [
                    'mahasiswa_id' => $mahasiswa->id,
                    'jenis_berkas' => 'evaluasi_publikasi',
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
            ->route('mahasiswa.pendaftaran.evaluasi-publikasi.status')
            ->with('success', 'Berkas evaluasi publikasi berhasil dikirim.');
    }

    private function getEvaluasiBerkas(int $mahasiswaId)
    {
        return BerkasMahasiswa::where('mahasiswa_id', $mahasiswaId)
            ->where('jenis_berkas', 'evaluasi_publikasi')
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
        if (!$mahasiswa->isJalurPublikasi()) {
            return false;
        }

        if (!$mahasiswa->latestApprovedUsulanWithTeam()) {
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
        if (!$mahasiswa->isJalurPublikasi()) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia untuk jalur publikasi.';
        }

        if (!$mahasiswa->latestApprovedUsulanWithTeam()) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia jika usulan sudah approved dan pembimbing sudah ditetapkan.';
        }

        if ($periode && !$periode->isAvailableForJalur($mahasiswa->jalur)) {
            return 'Pendaftaran evaluasi publikasi hanya tersedia untuk mahasiswa jalur publikasi.';
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return 'Periode evaluasi publikasi belum dibuka.';
        }

        if (!$berkas->isEmpty()) {
            $hasPending = $berkas->contains(fn ($item) => $item->status === 'pending');
            if ($hasPending) {
                return 'Masih ada berkas evaluasi publikasi yang sedang diproses. Ajukan ulang hanya setelah semua berkas divalidasi.';
            }

            $hasRejected = $berkas->contains(fn ($item) => $item->status === 'rejected');
            if (!$hasRejected) {
                return 'Semua berkas evaluasi publikasi sudah disetujui.';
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
