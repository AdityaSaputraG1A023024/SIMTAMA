<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenjadwalanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);

        $jadwalList = $this->buildFilteredQuery($filters)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.penjadwalan.index', [
            'jadwalList' => $jadwalList,
            'filters' => $filters,
        ]);
    }

    public function previewPrint(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $jadwalList = $this->buildFilteredQuery($filters)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();
        $grouped = $this->groupPrintData($jadwalList);

        return view('admin.penjadwalan.print-preview', [
            'filters' => $filters,
            'grouped' => $grouped,
            'summary' => [
                'total' => $jadwalList->count(),
                'sempro_semhas' => $grouped['sempro_semhas']->count(),
                'sidang_evaluasi' => $grouped['sidang_evaluasi']->count(),
            ],
            'kaprodiOptions' => $this->kaprodiOptions(),
            'defaultKaprodiId' => $this->defaultKaprodiId(),
            'defaultCatatanTambahan' => $this->defaultCatatanTambahan(),
        ]);
    }

    public function print(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string'],
            'jenis' => ['nullable', 'string'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'kaprodi_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', ['dosen', 'koordinator'])),
            ],
            'catatan_sempro_semhas' => ['nullable', 'string', 'max:2000'],
            'catatan_sidang_evaluasi' => ['nullable', 'string', 'max:2000'],
        ]);

        $filters = $this->resolveFilters(new Request($validated));
        $jadwalList = $this->buildFilteredQuery($filters)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();
        $kaprodi = User::query()
            ->whereIn('role', ['dosen', 'koordinator'])
            ->findOrFail((int) $validated['kaprodi_id']);
        $grouped = $this->groupPrintData($jadwalList);

        $pdf = Pdf::loadView('admin.penjadwalan.pdf', [
            'filters' => $filters,
            'sections' => $this->buildPdfSections($grouped),
            'kaprodi' => $kaprodi,
            'printedAt' => now(),
            'notesBySection' => [
                'sempro_semhas' => trim((string) ($validated['catatan_sempro_semhas'] ?? '')),
                'sidang_evaluasi' => trim((string) ($validated['catatan_sidang_evaluasi'] ?? '')),
            ],
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('daftar-jadwal.pdf');
    }

    private function buildFilteredQuery(array $filters): Builder
    {
        $query = JadwalPendaftaran::query()
            ->whereIn('status', $this->publishedStatuses())
            ->with([
                'mahasiswa.user',
                'usulanSkripsi.pembimbingUtama',
                'usulanSkripsi.pembimbingPendamping',
                'usulanSkripsi.penguji1',
                'usulanSkripsi.penguji2',
            ]);

        if ($filters['jenis'] !== 'all') {
            $query->where('jenis', $filters['jenis']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function (Builder $builder) use ($search) {
                $builder->whereHas('mahasiswa.user', function (Builder $userQuery) use ($search) {
                    $userQuery->where('users.name', 'like', "%{$search}%");
                })
                ->orWhereHas('mahasiswa', function (Builder $mahasiswaQuery) use ($search) {
                    $mahasiswaQuery->where('npm', 'like', "%{$search}%");
                })
                ->orWhereHas('usulanSkripsi', function (Builder $usulanQuery) use ($search) {
                    $usulanQuery->where('judul', 'like', "%{$search}%");
                });
            });
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('tanggal', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('tanggal', '<=', $filters['date_to']);
        }

        return $query;
    }

    private function resolveFilters(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $jenis = $request->string('jenis')->toString();
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());

        return [
            'search' => $search,
            'jenis' => array_key_exists($jenis, $this->jenisOptions()) ? $jenis : 'all',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    private function jenisOptions(): array
    {
        return [
            'all' => 'Semua',
            'sempro' => 'Sempro',
            'semhas' => 'Semhas',
            'sidang' => 'Sidang',
            'evaluasi_publikasi' => 'Evaluasi Publikasi',
        ];
    }

    private function groupPrintData(Collection $jadwalList): array
    {
        return [
            'sempro_semhas' => $jadwalList->filter(fn (JadwalPendaftaran $jadwal) => in_array($jadwal->jenis, ['sempro', 'semhas'], true))->values(),
            'sidang_evaluasi' => $jadwalList->filter(fn (JadwalPendaftaran $jadwal) => in_array($jadwal->jenis, ['sidang', 'evaluasi_publikasi'], true))->values(),
        ];
    }

    private function buildPdfSections(array $grouped): array
    {
        return array_values(array_filter([
            $grouped['sempro_semhas']->isNotEmpty() ? [
                'key' => 'sempro_semhas',
                'title' => $this->buildSectionTitle($grouped['sempro_semhas'], 'JADWAL SEMINAR HASIL & SEMPRO'),
                'show_seminar_column' => true,
                'items' => $grouped['sempro_semhas'],
            ] : null,
            $grouped['sidang_evaluasi']->isNotEmpty() ? [
                'key' => 'sidang_evaluasi',
                'title' => $this->buildSectionTitle($grouped['sidang_evaluasi'], 'JADWAL SIDANG'),
                'show_seminar_column' => false,
                'items' => $grouped['sidang_evaluasi'],
            ] : null,
        ]));
    }

    private function buildSectionTitle(Collection $items, string $prefix): string
    {
        $referenceDate = $items->first()?->tanggal ?? now();

        return $prefix.' '.strtoupper($referenceDate->locale('id')->translatedFormat('F')).' TAHUN '.$referenceDate->format('Y');
    }

    private function publishedStatuses(): array
    {
        return [
            JadwalPendaftaran::STATUS_DONE,
            JadwalPendaftaran::STATUS_RESCHEDULED,
            JadwalPendaftaran::STATUS_SCHEDULED,
        ];
    }

    private function defaultCatatanTambahan(): string
    {
        return implode(PHP_EOL, [
            'Berkas sudah diberikan ke dosen (4 orang)',
            'H-3, jika tidak memberikan berkas di H-3',
            'Ujian skripsi di tunda ke minggu berikutnya',
        ]);
    }

    private function kaprodiOptions(): Collection
    {
        return User::query()
            ->whereIn('role', ['dosen', 'koordinator'])
            ->orderBy('name')
            ->get();
    }

    private function defaultKaprodiId(): ?int
    {
        return User::query()
            ->where('role', 'koordinator')
            ->orderBy('name')
            ->value('id')
            ?? User::query()
                ->whereIn('role', ['dosen', 'koordinator'])
                ->orderBy('name')
                ->value('id');
    }
}
