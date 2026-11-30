<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DokumenUsulanSkripsi;
use App\Models\KBK;
use App\Models\Periode;
use App\Models\ResetUsulanRequest;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UsulanSkripsiController extends Controller
{
    public function create(): View
    {
        $mahasiswa = auth()->user()->mahasiswa;
        $kbkList = KBK::query()->orderBy('nama')->get();
        $submissionState = $this->resolveSubmissionState($mahasiswa);
        $draftUsulan = $submissionState['draftUsulan'];

        return view('mahasiswa.usulan.create', [
            'mahasiswa' => $mahasiswa,
            'kbkList' => $kbkList,
            'draftUsulan' => $draftUsulan,
            ...$submissionState,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = auth()->user()->mahasiswa;
        $submissionState = $this->resolveSubmissionState($mahasiswa);

        if (!$submissionState['canSubmit']) {
            return redirect()
                ->route('mahasiswa.usulan.create')
                ->with('error', $submissionState['blockedReason']);
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:3000'],
            'kbk_id' => ['required', 'exists:kbk,id'],
            'proposal_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'transkrip_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'krs_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        DB::transaction(function () use ($validated, $mahasiswa, $submissionState) {
            /** @var UsulanSkripsi|null $draftUsulan */
            $draftUsulan = $submissionState['draftUsulan'];

            if ($draftUsulan) {
                $draftUsulan->update([
                    'judul' => $validated['judul'],
                    'deskripsi' => $validated['deskripsi'],
                    'kbk_id' => $validated['kbk_id'],
                    'jalur' => $mahasiswa->jalur,
                    'status' => 'submitted',
                    'is_active' => true,
                    'submitted_at' => now(),
                    'approved_at' => null,
                    'team_assigned_at' => null,
                    'team_updated_at' => null,
                    'rejected_at' => null,
                    'alasan_penolakan' => null,
                    'catatan_koordinator' => null,
                    'pembimbing_utama_id' => null,
                    'pembimbing_pendamping_id' => null,
                    'penguji_1_id' => null,
                    'penguji_2_id' => null,
                ]);
                $usulan = $draftUsulan->fresh();
            } else {
                $usulan = UsulanSkripsi::create([
                    'mahasiswa_id' => $mahasiswa->id,
                    'judul' => $validated['judul'],
                    'deskripsi' => $validated['deskripsi'],
                    'kbk_id' => $validated['kbk_id'],
                    'jalur' => $mahasiswa->jalur,
                    'status' => 'submitted',
                    'is_active' => true,
                    'submitted_at' => now(),
                ]);
            }

            foreach ([
                'proposal' => $validated['proposal_pdf'],
                'transkrip' => $validated['transkrip_pdf'],
                'krs' => $validated['krs_pdf'],
            ] as $jenis => $file) {
                $path = $file->store("usulan-skripsi/{$mahasiswa->id}", 'public');

                DokumenUsulanSkripsi::create([
                    'usulan_skripsi_id' => $usulan->id,
                    'jenis_berkas' => $jenis,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_size' => $file->getSize(),
                ]);

                if ($jenis === 'proposal') {
                    $usulan->update(['file_proposal' => $path]);
                }
            }
        });

        return redirect()
            ->route('mahasiswa.usulan.index')
            ->with('success', 'Usulan skripsi berhasil dikirim dan masuk ke antrian review koordinator.');
    }

    public function index(): View
    {
        $mahasiswa = auth()->user()->mahasiswa;
        $usulanList = $mahasiswa->usulanSkripsi()
            ->where(function ($query) {
                $query->where('is_active', true)
                    ->orWhere('status', 'rejected');
            })
            ->with([
                'kbk',
                'documents',
                'pembimbingUtama',
                'pembimbingPendamping',
                'penguji1',
                'penguji2',
            ])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        return view('mahasiswa.usulan.index', [
            'mahasiswa' => $mahasiswa,
            'usulanList' => $usulanList,
            ...$this->resolveSubmissionState($mahasiswa),
        ]);
    }

    public function restart(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        $submissionState = $this->resolveSubmissionState($mahasiswa);
        $restartUsulan = $submissionState['restartableUsulan'];
        $approvedResetRequest = $submissionState['approvedResetRequest'];
        $approvedPindahJalurRequest = $submissionState['approvedPindahJalurRequest'];

        abort_if(
            !$restartUsulan || (!$approvedResetRequest && !$approvedPindahJalurRequest),
            403,
            'Tidak ada proses mulai ulang yang telah disetujui.'
        );

        DB::transaction(function () use ($mahasiswa, $restartUsulan, $approvedResetRequest) {
            UsulanSkripsi::query()
                ->where('mahasiswa_id', $mahasiswa->id)
                ->update(['is_active' => false]);

            UsulanSkripsi::create([
                'mahasiswa_id' => $mahasiswa->id,
                'judul' => $restartUsulan->restart_reason_code === 'pindah_jalur_disetujui'
                    ? 'Draft Pindah Jalur'
                    : 'Draft Usulan Baru',
                'deskripsi' => $restartUsulan->restart_reason_code === 'pindah_jalur_disetujui'
                    ? 'Draft usulan baru setelah pindah jalur.'
                    : 'Draft usulan baru setelah mahasiswa memulai ulang dari awal.',
                'kbk_id' => null,
                'jalur' => $mahasiswa->jalur,
                'status' => 'draft',
                'is_active' => true,
                'attempt_ke' => $restartUsulan->attempt_ke + 1,
            ]);

            $restartUsulan->update([
                'restart_started_at' => now(),
            ]);

            if ($approvedResetRequest) {
                $approvedResetRequest->update([
                    'status' => 'acknowledged',
                ]);
            }
        });

        return redirect()
            ->route('mahasiswa.usulan.create')
            ->with('success', 'Reset sudah dikonfirmasi. Draft baru sudah siap untuk dilanjutkan.');
    }

    private function resolveSubmissionState($mahasiswa): array
    {
        $periode = Periode::byJenis('pengajuan_usulan');
        $activeUsulan = ActiveThesis::activeUsulan($mahasiswa);
        $restartableUsulan = $mahasiswa->usulanSkripsi()
            ->where('status', 'cancelled')
            ->whereNotNull('restart_reason_code')
            ->whereNotNull('restart_ready_at')
            ->whereNull('restart_started_at')
            ->latest('restart_ready_at')
            ->latest('id')
            ->first();
        $pendingResetRequest = $restartableUsulan
            ? ResetUsulanRequest::query()
                ->with('approvedBy')
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('usulan_lama_id', $restartableUsulan->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first()
            : null;
        $approvedResetRequest = $restartableUsulan
            ? ResetUsulanRequest::query()
                ->with('approvedBy')
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('usulan_lama_id', $restartableUsulan->id)
                ->where('status', 'disetujui')
                ->latest('id')
                ->first()
            : null;
        $approvedPindahJalurRequest = $restartableUsulan
            ? $mahasiswa->pindahJalurRequests()
                ->with('approvedBy')
                ->where('usulan_lama_id', $restartableUsulan->id)
                ->where('status', 'disetujui')
                ->latest('id')
                ->first()
            : null;
        $hasApprovedRestartConfirmation = (bool) ($approvedResetRequest || $approvedPindahJalurRequest);
        $canRequestReset = $restartableUsulan
            && in_array($restartableUsulan->restart_reason_code, [
                'sempro_gagal',
                'sidang_gagal_dua_kali',
                'evaluasi_publikasi_gagal_dua_kali',
            ], true)
            && !$pendingResetRequest
            && !$approvedResetRequest;

        if (!$mahasiswa->hasSelectedJalur()) {
            return [
                'canSubmit' => false,
                'blockedReason' => 'Silakan pilih jalur skripsi terlebih dahulu sebelum mengajukan usulan.',
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => null,
                'restartableUsulan' => $restartableUsulan,
                'pendingResetRequest' => $pendingResetRequest,
                'approvedResetRequest' => $approvedResetRequest,
                'approvedPindahJalurRequest' => $approvedPindahJalurRequest,
                'canRequestReset' => $canRequestReset,
                'hasApprovedRestartConfirmation' => $hasApprovedRestartConfirmation,
                'periode' => $periode,
            ];
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return [
                'canSubmit' => false,
                'blockedReason' => 'Periode pengajuan usulan saat ini belum aktif.',
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => null,
                'restartableUsulan' => $restartableUsulan,
                'pendingResetRequest' => $pendingResetRequest,
                'approvedResetRequest' => $approvedResetRequest,
                'approvedPindahJalurRequest' => $approvedPindahJalurRequest,
                'canRequestReset' => $canRequestReset,
                'hasApprovedRestartConfirmation' => $hasApprovedRestartConfirmation,
                'periode' => $periode,
            ];
        }

        if ($activeUsulan && $activeUsulan->isDraft()) {
            return [
                'canSubmit' => true,
                'blockedReason' => null,
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => $activeUsulan,
                'restartableUsulan' => null,
                'pendingResetRequest' => null,
                'approvedResetRequest' => null,
                'approvedPindahJalurRequest' => null,
                'canRequestReset' => false,
                'hasApprovedRestartConfirmation' => false,
                'periode' => $periode,
            ];
        }

        if ($activeUsulan) {
            return [
                'canSubmit' => false,
                'blockedReason' => 'Anda masih memiliki usulan aktif yang sedang diproses atau sudah disetujui.',
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => null,
                'restartableUsulan' => null,
                'pendingResetRequest' => null,
                'approvedResetRequest' => null,
                'approvedPindahJalurRequest' => null,
                'canRequestReset' => false,
                'hasApprovedRestartConfirmation' => false,
                'periode' => $periode,
            ];
        }

        if ($restartableUsulan) {
            return [
                'canSubmit' => false,
                'blockedReason' => $hasApprovedRestartConfirmation
                    ? 'Reset sudah disetujui. Klik OK, lanjutkan dari halaman status usulan untuk membuat draft baru.'
                    : ($pendingResetRequest
                        ? 'Permintaan reset sedang menunggu keputusan koordinator.'
                        : $restartableUsulan->restartReasonMessage()),
                'activeUsulan' => null,
                'draftUsulan' => null,
                'restartableUsulan' => $restartableUsulan,
                'pendingResetRequest' => $pendingResetRequest,
                'approvedResetRequest' => $approvedResetRequest,
                'approvedPindahJalurRequest' => $approvedPindahJalurRequest,
                'canRequestReset' => $canRequestReset,
                'hasApprovedRestartConfirmation' => $hasApprovedRestartConfirmation,
                'periode' => $periode,
            ];
        }

        return [
            'canSubmit' => true,
            'blockedReason' => null,
            'activeUsulan' => null,
            'draftUsulan' => null,
            'restartableUsulan' => null,
            'pendingResetRequest' => null,
            'approvedResetRequest' => null,
            'approvedPindahJalurRequest' => null,
            'canRequestReset' => false,
            'hasApprovedRestartConfirmation' => false,
            'periode' => $periode,
        ];
    }
}
