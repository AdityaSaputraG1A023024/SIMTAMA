<?php

namespace App\Support;

use App\Models\Mahasiswa;
use App\Models\ResetUsulanRequest;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResetUsulanWorkflow
{
    public static function eligibleUsulanFor(Mahasiswa $mahasiswa): ?UsulanSkripsi
    {
        return $mahasiswa->usulanSkripsi()
            ->where('status', 'cancelled')
            ->whereNotNull('restart_reason_code')
            ->whereNotNull('restart_ready_at')
            ->whereNull('restart_started_at')
            ->whereIn('restart_reason_code', [
                'sempro_gagal',
                'sidang_gagal_dua_kali',
                'evaluasi_publikasi_gagal_dua_kali',
            ])
            ->latest('restart_ready_at')
            ->latest('id')
            ->first();
    }

    public static function createRequest(Mahasiswa $mahasiswa, string $alasan): ResetUsulanRequest
    {
        $usulan = self::eligibleUsulanFor($mahasiswa);

        if (!$usulan) {
            throw ValidationException::withMessages([
                'alasan' => 'Belum ada usulan gagal yang dapat diajukan reset.',
            ]);
        }

        $existingRequest = ResetUsulanRequest::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('usulan_lama_id', $usulan->id)
            ->whereIn('status', ['pending', 'disetujui'])
            ->latest('id')
            ->first();

        if ($existingRequest) {
            throw ValidationException::withMessages([
                'alasan' => $existingRequest->status === 'pending'
                    ? 'Permintaan reset masih menunggu keputusan koordinator.'
                    : 'Permintaan reset sudah disetujui. Silakan lanjutkan dari halaman status usulan.',
            ]);
        }

        return ResetUsulanRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'alasan' => $alasan,
            'status' => 'pending',
        ]);
    }

    public static function approve(ResetUsulanRequest $requestModel, User $koordinator): ResetUsulanRequest
    {
        self::ensureKoordinator($koordinator);

        return DB::transaction(function () use ($requestModel, $koordinator) {
            $request = ResetUsulanRequest::query()
                ->whereKey($requestModel->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'Permintaan reset ini sudah diproses.',
                ]);
            }

            $usulan = UsulanSkripsi::query()
                ->whereKey($request->usulan_lama_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $usulan->status !== 'cancelled'
                || blank($usulan->restart_reason_code)
                || blank($usulan->restart_ready_at)
                || filled($usulan->restart_started_at)
            ) {
                throw ValidationException::withMessages([
                    'request' => 'Usulan lama tidak lagi valid untuk diproses reset.',
                ]);
            }

            $request->update([
                'status' => 'disetujui',
                'disetujui_oleh' => $koordinator->id,
            ]);

            return $request->fresh(['mahasiswa', 'usulanLama', 'approvedBy']);
        });
    }

    public static function reject(ResetUsulanRequest $requestModel, User $koordinator): ResetUsulanRequest
    {
        self::ensureKoordinator($koordinator);

        return DB::transaction(function () use ($requestModel, $koordinator) {
            $request = ResetUsulanRequest::query()
                ->whereKey($requestModel->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'Permintaan reset ini sudah diproses.',
                ]);
            }

            $request->update([
                'status' => 'ditolak',
                'disetujui_oleh' => $koordinator->id,
            ]);

            return $request->fresh(['mahasiswa', 'usulanLama', 'approvedBy']);
        });
    }

    private static function ensureKoordinator(User $user): void
    {
        if (!$user->isKoordinator()) {
            throw ValidationException::withMessages([
                'request' => 'Hanya koordinator yang dapat memproses permintaan reset.',
            ]);
        }
    }
}
