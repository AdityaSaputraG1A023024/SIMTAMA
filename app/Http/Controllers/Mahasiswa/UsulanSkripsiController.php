<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DokumenUsulanSkripsi;
use App\Models\KBK;
use App\Models\Periode;
use App\Models\UsulanSkripsi;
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

    private function resolveSubmissionState($mahasiswa): array
    {
        $periode = Periode::byJenis('pengajuan_usulan');
        $activeUsulan = $mahasiswa->latestActiveUsulan();

        if (!$mahasiswa->hasSelectedJalur()) {
            return [
                'canSubmit' => false,
                'blockedReason' => 'Silakan pilih jalur skripsi terlebih dahulu sebelum mengajukan usulan.',
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => null,
                'periode' => $periode,
            ];
        }

        if (!$periode || !$periode->isCurrentlyOpen()) {
            return [
                'canSubmit' => false,
                'blockedReason' => 'Periode pengajuan usulan saat ini belum aktif.',
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => null,
                'periode' => $periode,
            ];
        }

        if ($activeUsulan && $activeUsulan->isDraft()) {
            return [
                'canSubmit' => true,
                'blockedReason' => null,
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => $activeUsulan,
                'periode' => $periode,
            ];
        }

        if ($activeUsulan) {
            return [
                'canSubmit' => false,
                'blockedReason' => 'Anda masih memiliki usulan aktif yang sedang diproses atau sudah disetujui.',
                'activeUsulan' => $activeUsulan,
                'draftUsulan' => null,
                'periode' => $periode,
            ];
        }

        return [
            'canSubmit' => true,
            'blockedReason' => null,
            'activeUsulan' => null,
            'draftUsulan' => null,
            'periode' => $periode,
        ];
    }
}
