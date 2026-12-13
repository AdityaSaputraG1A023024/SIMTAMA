<?php

namespace App\Services;

use App\Models\BerkasMahasiswa;
use App\Models\Mahasiswa;
use App\Models\PersyaratanBerkas;
use App\Models\UsulanSkripsi;
use App\Support\ActiveThesis;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BerkasUploadService
{
    public function __construct(private readonly BerkasRequirementService $requirements) {}

    /**
     * Store all required uploads as one logical submission. New files are removed
     * if any database write fails; replaced files are deleted only after commit.
     */
    public function storeStageUploads(
        Mahasiswa $mahasiswa,
        UsulanSkripsi $usulan,
        string $stage,
        Collection $requirements,
        Collection $items,
        array $validatedFiles,
    ): void {
        ActiveThesis::guardActive($usulan);
        $disk = Storage::disk('public');
        $stagedPaths = [];
        $replacedPaths = [];

        try {
            foreach ($requirements as $requirement) {
                $current = $items->get($requirement->id);
                if ($current && $current->status !== BerkasRequirementService::STATUS_REJECTED) {
                    continue;
                }

                $file = $validatedFiles[$requirement->kode] ?? null;
                if (!$file && !$current && !$requirement->wajib) {
                    continue;
                }
                if (!$file) {
                    throw new RuntimeException("File {$requirement->kode} tidak ditemukan pada data tervalidasi.");
                }

                $path = $file->store($this->requirements->uploadDirectory($stage)."/{$mahasiswa->id}", 'public');
                if (!$path) {
                    throw new RuntimeException("Gagal menyimpan file {$requirement->kode}.");
                }
                $stagedPaths[$requirement->id] = $path;
            }

            DB::transaction(function () use ($mahasiswa, $usulan, $stage, $requirements, $validatedFiles, $stagedPaths, &$replacedPaths) {
                foreach ($requirements as $requirement) {
                    if (!isset($stagedPaths[$requirement->id])) {
                        continue;
                    }

                    $file = $validatedFiles[$requirement->kode];
                    $existing = $this->requirements->matchExistingUpload($usulan, $requirement);
                    if ($existing?->file_path) {
                        $replacedPaths[] = $existing->file_path;
                    }

                    $data = [
                        'mahasiswa_id' => $mahasiswa->id,
                        'usulan_skripsi_id' => $usulan->id,
                        'jenis_berkas' => $stage,
                        'persyaratan_berkas_id' => $requirement->id,
                        'nama_berkas' => $requirement->nama,
                        'file_path' => $stagedPaths[$requirement->id],
                        'file_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'status' => BerkasRequirementService::STATUS_PENDING,
                        'catatan_admin' => null,
                        'uploaded_at' => now(),
                        'validated_at' => null,
                    ];

                    if ($existing) {
                        $existing->update($data);
                    } else {
                        BerkasMahasiswa::create($data);
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($stagedPaths) {
                $disk->delete(array_values($stagedPaths));
            }
            throw $exception;
        }

        $obsoletePaths = array_values(array_diff(array_unique($replacedPaths), array_values($stagedPaths)));
        if ($obsoletePaths) {
            $disk->delete($obsoletePaths);
        }
    }
}
