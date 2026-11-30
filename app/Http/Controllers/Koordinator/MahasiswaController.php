<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function index(Request $request): View
    {
        $jalurFilter = $this->resolveJalurFilter($request->string('jalur')->toString());
        $progressFilter = $this->resolveProgressFilter($request->string('progress')->toString());
        $perPage = $this->resolvePerPage($request);

        $query = Mahasiswa::query()
            ->with(['user', 'dosenPA'])
            ->withCount([
                'usulanSkripsi as usulan_total_count' => fn ($builder) => $builder->where('is_active', true),
                'usulanSkripsi as usulan_approved_count' => fn ($builder) => $builder->where('is_active', true)->where('status', 'approved'),
                'bimbingan as bimbingan_total_count' => fn ($builder) => $builder->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as sempro_total_count' => fn ($builder) => $builder->where('jenis_berkas', 'sempro')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as semhas_total_count' => fn ($builder) => $builder->where('jenis_berkas', 'semhas')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as sidang_total_count' => fn ($builder) => $builder->where('jenis_berkas', 'sidang')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
                'berkas as evaluasi_total_count' => fn ($builder) => $builder->where('jenis_berkas', 'evaluasi_publikasi')->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true)),
            ]);

        $search = trim($request->string('search')->toString());

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('npm', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($jalurFilter !== 'all') {
            if ($jalurFilter === 'belum_pilih') {
                $query->whereNull('jalur');
            } else {
                $query->where('jalur', $jalurFilter);
            }
        }

        $this->applyProgressFilter($query, $progressFilter);

        $mahasiswaList = $query
            ->orderByDesc('angkatan')
            ->orderBy('npm')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Mahasiswa $mahasiswa) {
                $mahasiswa->progress_stage = $this->determineProgressStage($mahasiswa);

                return $mahasiswa;
            });

        return view('koordinator.mahasiswa.index', [
            'mahasiswaList' => $mahasiswaList,
            'filters' => [
                'search' => $search,
                'jalur' => $jalurFilter,
                'progress' => $progressFilter,
                'per_page' => $perPage,
            ],
            'jalurOptions' => [
                'all' => 'Semua Jalur',
                'reguler' => 'Reguler',
                'publikasi' => 'Publikasi',
                'belum_pilih' => 'Belum Pilih Jalur',
            ],
            'progressOptions' => [
                'all' => 'Semua Progress',
                'belum_mulai' => 'Belum Mulai',
                'usulan' => 'Usulan Skripsi',
                'bimbingan' => 'Bimbingan',
                'sempro' => 'Seminar Proposal',
                'semhas' => 'Seminar Hasil',
                'sidang' => 'Sidang Skripsi',
                'evaluasi_publikasi' => 'Evaluasi Publikasi',
            ],
            'perPageOptions' => [10, 25, 50],
        ]);
    }

    public function show(Mahasiswa $mahasiswa): View
    {
        $mahasiswa->load([
            'user',
            'dosenPA',
            'pindahJalurRequests' => fn ($builder) => $builder
                ->with(['usulanLama.kbk', 'approvedBy'])
                ->latest('id'),
            'resetUsulanRequests' => fn ($builder) => $builder
                ->with(['usulanLama.kbk', 'approvedBy'])
                ->latest('id'),
            'usulanSkripsi' => fn ($builder) => $builder
                ->where('is_active', true)
                ->with([
                    'kbk',
                    'reviews.reviewer',
                    'pembimbingUtama',
                    'pembimbingPendamping',
                    'penguji1',
                    'penguji2',
                ])
                ->latest('submitted_at')
                ->latest('id'),
            'bimbingan' => fn ($builder) => $builder
                ->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true))
                ->with('dosen')
                ->latest('tanggal_bimbingan')
                ->latest('id'),
            'berkas' => fn ($builder) => $builder
                ->whereHas('usulanSkripsi', fn ($usulanQuery) => $usulanQuery->where('is_active', true))
                ->latest('uploaded_at')
                ->latest('id'),
        ]);

        $berkasByJenis = $mahasiswa->berkas->groupBy('jenis_berkas');
        $jadwalByJenis = JadwalPendaftaran::query()
            ->whereHas('usulanSkripsi', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id)->where('is_active', true))
            ->latest('tanggal')
            ->latest('jam_mulai')
            ->get()
            ->keyBy('jenis');

        $progressItems = collect([
            'sempro' => 'Seminar Proposal',
            'semhas' => 'Seminar Hasil',
            'sidang' => 'Sidang Skripsi',
            'evaluasi_publikasi' => 'Evaluasi Publikasi',
        ])->map(function (string $label, string $jenis) use ($berkasByJenis, $jadwalByJenis) {
            $summary = $this->buildBerkasSummary($berkasByJenis->get($jenis, collect()), $label);
            $summary['jenis'] = $jenis;
            $summary['jadwal'] = $jadwalByJenis->get($jenis);

            return $summary;
        })->values();

        $latestUsulan = $mahasiswa->usulanSkripsi->first();
        $progressStage = $this->determineProgressStage($mahasiswa);

        return view('koordinator.mahasiswa.show', [
            'mahasiswa' => $mahasiswa,
            'progressStage' => $progressStage,
            'latestUsulan' => $latestUsulan,
            'progressItems' => $progressItems,
            'summary' => [
                'usulan_total' => $mahasiswa->usulanSkripsi->count(),
                'bimbingan_total' => $mahasiswa->bimbingan->count(),
                'bimbingan_pending' => $mahasiswa->bimbingan->where('status', 'pending')->count(),
                'bimbingan_approved' => $mahasiswa->bimbingan->where('status', 'approved')->count(),
                'jadwal_done' => $jadwalByJenis->where('status', 'done')->count(),
            ],
        ]);
    }

    private function determineProgressStage(Mahasiswa $mahasiswa): array
    {
        $stageMap = [
            'evaluasi_publikasi' => ['label' => 'Evaluasi Publikasi', 'tone' => 'blue'],
            'sidang' => ['label' => 'Sidang Skripsi', 'tone' => 'rose'],
            'semhas' => ['label' => 'Seminar Hasil', 'tone' => 'emerald'],
            'sempro' => ['label' => 'Seminar Proposal', 'tone' => 'amber'],
            'bimbingan' => ['label' => 'Bimbingan', 'tone' => 'indigo'],
            'usulan' => ['label' => 'Usulan Skripsi', 'tone' => 'sky'],
            'belum_mulai' => ['label' => 'Belum Mulai', 'tone' => 'gray'],
        ];

        $key = match (true) {
            ($mahasiswa->evaluasi_total_count ?? 0) > 0 => 'evaluasi_publikasi',
            ($mahasiswa->sidang_total_count ?? 0) > 0 => 'sidang',
            ($mahasiswa->semhas_total_count ?? 0) > 0 => 'semhas',
            ($mahasiswa->sempro_total_count ?? 0) > 0 => 'sempro',
            ($mahasiswa->bimbingan_total_count ?? 0) > 0 || ($mahasiswa->usulan_approved_count ?? 0) > 0 => 'bimbingan',
            ($mahasiswa->usulan_total_count ?? 0) > 0 => 'usulan',
            default => 'belum_mulai',
        };

        return [
            'key' => $key,
            'label' => $stageMap[$key]['label'],
            'tone' => $stageMap[$key]['tone'],
        ];
    }

    private function buildBerkasSummary(Collection $berkas, string $label): array
    {
        $total = $berkas->count();
        $pending = $berkas->where('status', 'pending')->count();
        $approved = $berkas->where('status', 'approved')->count();
        $rejected = $berkas->where('status', 'rejected')->count();

        if ($total === 0) {
            $status = 'belum_ajukan';
            $statusLabel = 'Belum Ajukan';
            $tone = 'gray';
        } elseif ($rejected > 0) {
            $status = 'rejected';
            $statusLabel = 'Perlu Revisi';
            $tone = 'red';
        } elseif ($pending > 0) {
            $status = 'pending';
            $statusLabel = 'Sedang Diverifikasi';
            $tone = 'amber';
        } else {
            $status = 'approved';
            $statusLabel = 'Disetujui';
            $tone = 'green';
        }

        return [
            'label' => $label,
            'status' => $status,
            'status_label' => $statusLabel,
            'tone' => $tone,
            'total' => $total,
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'last_uploaded_at' => $berkas->max('uploaded_at'),
        ];
    }

    private function resolveJalurFilter(string $jalur): string
    {
        return in_array($jalur, ['all', 'reguler', 'publikasi', 'belum_pilih'], true) ? $jalur : 'all';
    }

    private function resolveProgressFilter(string $progress): string
    {
        return in_array($progress, ['all', 'belum_mulai', 'usulan', 'bimbingan', 'sempro', 'semhas', 'sidang', 'evaluasi_publikasi'], true)
            ? $progress
            : 'all';
    }

    private function applyProgressFilter(Builder $query, string $progressFilter): void
    {
        match ($progressFilter) {
            'usulan' => $query->havingRaw('usulan_total_count > 0 AND usulan_approved_count = 0 AND bimbingan_total_count = 0 AND sempro_total_count = 0 AND semhas_total_count = 0 AND sidang_total_count = 0 AND evaluasi_total_count = 0'),
            'bimbingan' => $query->havingRaw('(bimbingan_total_count > 0 OR usulan_approved_count > 0) AND sempro_total_count = 0 AND semhas_total_count = 0 AND sidang_total_count = 0 AND evaluasi_total_count = 0'),
            'sempro' => $query->havingRaw('sempro_total_count > 0 AND semhas_total_count = 0 AND sidang_total_count = 0 AND evaluasi_total_count = 0'),
            'semhas' => $query->havingRaw('semhas_total_count > 0 AND sidang_total_count = 0 AND evaluasi_total_count = 0'),
            'sidang' => $query->havingRaw('sidang_total_count > 0 AND evaluasi_total_count = 0'),
            'evaluasi_publikasi' => $query->havingRaw('evaluasi_total_count > 0'),
            'belum_mulai' => $query->havingRaw('usulan_total_count = 0 AND bimbingan_total_count = 0 AND sempro_total_count = 0 AND semhas_total_count = 0 AND sidang_total_count = 0 AND evaluasi_total_count = 0'),
            default => null,
        };
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->integer('per_page', 10);

        return in_array($perPage, [10, 25, 50], true) ? $perPage : 10;
    }
}
