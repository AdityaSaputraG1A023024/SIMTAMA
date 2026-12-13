<?php

namespace App\Services;

use App\Models\BerkasMahasiswa;
use App\Models\PersyaratanBerkas;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;
use Illuminate\Support\Collection;

class BerkasRequirementService
{
    public const STATUS_NONE = 'none';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public function stageLabels(): array
    {
        return [
            PersyaratanBerkas::TAHAP_SEMPRO => 'Sempro',
            PersyaratanBerkas::TAHAP_SEMHAS => 'Semhas',
            PersyaratanBerkas::TAHAP_SIDANG => 'Sidang',
            PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI => 'Sidang Publikasi',
        ];
    }

    public function groupedRequirements(): Collection
    {
        return PersyaratanBerkas::query()
            ->orderByRaw("
                CASE tahap
                    WHEN 'sempro' THEN 1
                    WHEN 'semhas' THEN 2
                    WHEN 'sidang' THEN 3
                    WHEN 'evaluasi_publikasi' THEN 4
                    ELSE 99
                END
            ")
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('tahap');
    }

    public function requirementsForStage(string $tahap, ?string $jalur = null): Collection
    {
        return PersyaratanBerkas::query()
            ->tahap($tahap)
            ->untukJalur($jalur)
            ->active()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function resolveStageData(?UsulanSkripsi $usulan, string $tahap): array
    {
        $requirements = $this->requirementsForStage($tahap, $usulan?->jalur);

        if (!$usulan) {
            return [
                'requirements' => $requirements,
                'items' => collect(),
                'history' => collect(),
                'status' => self::STATUS_NONE,
                'missing' => $requirements,
                'rejected' => collect(),
                'has_pending' => false,
            ];
        }

        $records = ActiveThesis::stageBerkasQuery($usulan, $tahap)
            ->with('persyaratanBerkas')
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->get();

        $matchedRecordIds = [];
        $items = $requirements->mapWithKeys(function (PersyaratanBerkas $requirement) use ($records, &$matchedRecordIds) {
            $record = $records->first(function (BerkasMahasiswa $item) use ($requirement) {
                if ((int) $item->persyaratan_berkas_id === (int) $requirement->id) {
                    return true;
                }

                return $item->persyaratan_berkas_id === null && $item->nama_berkas === $requirement->nama;
            });

            if ($record) {
                $matchedRecordIds[] = $record->id;
            }

            return [$requirement->id => $record];
        });

        $history = $records
            ->reject(fn (BerkasMahasiswa $item) => in_array($item->id, $matchedRecordIds, true))
            ->values();

        $presentItems = $items->filter();
        $missing = $requirements->filter(fn (PersyaratanBerkas $requirement) => $requirement->wajib && !$items->get($requirement->id));
        $rejected = $presentItems->filter(fn (BerkasMahasiswa $item) => $item->status === self::STATUS_REJECTED);
        $hasPending = $presentItems->contains(fn (BerkasMahasiswa $item) => $item->status === self::STATUS_PENDING);

        return [
            'requirements' => $requirements,
            'items' => $items,
            'history' => $history,
            'status' => $this->resolveFinalStatus($requirements, $items),
            'missing' => $missing,
            'rejected' => $rejected,
            'has_pending' => $hasPending,
        ];
    }

    public function resolveFinalStatus(Collection $requirements, Collection $items): string
    {
        if ($requirements->isEmpty()) {
            return self::STATUS_NONE;
        }

        $presentItems = $items->filter();
        if ($presentItems->isEmpty()) {
            return self::STATUS_NONE;
        }

        if ($presentItems->contains(fn (BerkasMahasiswa $item) => $item->status === self::STATUS_REJECTED)) {
            return self::STATUS_REJECTED;
        }

        if ($presentItems->contains(fn (BerkasMahasiswa $item) => $item->status === self::STATUS_PENDING)) {
            return self::STATUS_PENDING;
        }

        if ($requirements->contains(fn (PersyaratanBerkas $requirement) => $requirement->wajib && !$items->get($requirement->id))) {
            return self::STATUS_NONE;
        }

        return self::STATUS_APPROVED;
    }

    /**
     * Aturan validasi form unggah: hanya berkas yang belum ada atau ditolak yang boleh dikirim.
     *
     * @return array<string, array<int, string>>
     */
    public function uploadRules(array $stageData): array
    {
        return $stageData['requirements']->mapWithKeys(function (PersyaratanBerkas $requirement) use ($stageData) {
            $item = $stageData['items']->get($requirement->id);

            if ($item && $item->status !== self::STATUS_REJECTED) {
                return [$requirement->kode => ['prohibited']];
            }

            return [$requirement->kode => [$item || $requirement->wajib ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:10240']];
        })->all();
    }

    public function stageIsFullyApproved(?UsulanSkripsi $usulan, string $tahap): bool
    {
        $data = $this->resolveStageData($usulan, $tahap);

        return $data['status'] === self::STATUS_APPROVED;
    }

    public function matchExistingUpload(UsulanSkripsi $usulan, PersyaratanBerkas $requirement): ?BerkasMahasiswa
    {
        return ActiveThesis::stageBerkasQuery($usulan, $requirement->tahap)
            ->where(function ($query) use ($requirement) {
                $query->where('persyaratan_berkas_id', $requirement->id)
                    ->orWhere(function ($fallbackQuery) use ($requirement) {
                        $fallbackQuery->whereNull('persyaratan_berkas_id')
                            ->where('nama_berkas', $requirement->nama);
                    });
            })
            ->latest('uploaded_at')
            ->latest('id')
            ->first();
    }

    public function uploadDirectory(string $tahap): string
    {
        return match ($tahap) {
            PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI => 'evaluasi-publikasi',
            default => $tahap,
        };
    }
}
