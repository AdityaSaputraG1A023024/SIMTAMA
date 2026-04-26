<?php

namespace App\Support;

use App\Models\BerkasMahasiswa;
use App\Models\Mahasiswa;
use App\Models\PindahJalurRequest;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PindahJalurWorkflow
{
    public static function eligibilityFor(Mahasiswa $mahasiswa): array
    {
        $pendingRequest = $mahasiswa->pindahJalurRequests()->pending()->latest('id')->first();
        $activeUsulanList = $mahasiswa->usulanSkripsi()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get();
        $activeUsulan = $activeUsulanList->first();

        if (!$mahasiswa->hasSelectedJalur()) {
            return [
                'eligible' => false,
                'reason' => 'Pilih jalur skripsi terlebih dahulu sebelum mengajukan pindah jalur.',
                'activeUsulan' => $activeUsulan,
                'pendingRequest' => $pendingRequest,
            ];
        }

        if ($pendingRequest) {
            return [
                'eligible' => false,
                'reason' => 'Masih ada permintaan pindah jalur yang menunggu keputusan koordinator.',
                'activeUsulan' => $activeUsulan,
                'pendingRequest' => $pendingRequest,
            ];
        }

        if ($activeUsulanList->count() !== 1) {
            return [
                'eligible' => false,
                'reason' => 'Permintaan pindah jalur hanya tersedia bila mahasiswa memiliki tepat satu usulan aktif.',
                'activeUsulan' => $activeUsulan,
                'pendingRequest' => null,
            ];
        }

        if (!$activeUsulan || !$activeUsulan->isApproved()) {
            return [
                'eligible' => false,
                'reason' => 'Pindah jalur hanya dapat diajukan setelah usulan aktif disetujui.',
                'activeUsulan' => $activeUsulan,
                'pendingRequest' => null,
            ];
        }

        $hasSubmittedSempro = BerkasMahasiswa::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis_berkas', 'sempro')
            ->exists();

        if ($hasSubmittedSempro) {
            return [
                'eligible' => false,
                'reason' => 'Pindah jalur hanya dapat diajukan sebelum mahasiswa mengajukan sempro.',
                'activeUsulan' => $activeUsulan,
                'pendingRequest' => null,
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
            'activeUsulan' => $activeUsulan,
            'pendingRequest' => null,
        ];
    }

    public static function createRequest(Mahasiswa $mahasiswa, string $jalurBaru, string $alasan): PindahJalurRequest
    {
        $eligibility = self::eligibilityFor($mahasiswa);

        if (!$eligibility['eligible']) {
            throw ValidationException::withMessages([
                'jalur_baru' => $eligibility['reason'],
            ]);
        }

        if ($jalurBaru === $mahasiswa->jalur) {
            throw ValidationException::withMessages([
                'jalur_baru' => 'Jalur baru harus berbeda dengan jalur aktif saat ini.',
            ]);
        }

        /** @var UsulanSkripsi $usulanLama */
        $usulanLama = $eligibility['activeUsulan'];

        return PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulanLama->id,
            'jalur_lama' => $mahasiswa->jalur,
            'jalur_baru' => $jalurBaru,
            'alasan' => $alasan,
            'status' => 'pending',
        ]);
    }

    public static function approve(PindahJalurRequest $requestModel, User $koordinator): PindahJalurRequest
    {
        self::ensureKoordinator($koordinator);

        return DB::transaction(function () use ($requestModel, $koordinator) {
            $request = PindahJalurRequest::query()
                ->whereKey($requestModel->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'Permintaan pindah jalur ini sudah diproses.',
                ]);
            }

            $mahasiswa = Mahasiswa::query()
                ->whereKey($request->mahasiswa_id)
                ->lockForUpdate()
                ->firstOrFail();

            $usulanLama = UsulanSkripsi::query()
                ->whereKey($request->usulan_lama_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$usulanLama->is_active || !$usulanLama->isApproved()) {
                throw ValidationException::withMessages([
                    'request' => 'Usulan lama tidak lagi valid untuk dipindahkan.',
                ]);
            }

            UsulanSkripsi::query()
                ->where('mahasiswa_id', $mahasiswa->id)
                ->update(['is_active' => false]);

            $usulanLama->update([
                'status' => 'cancelled',
                'is_active' => false,
            ]);

            $mahasiswa->update([
                'jalur' => $request->jalur_baru,
                'jalur_selected_at' => now(),
            ]);

            UsulanSkripsi::create([
                'mahasiswa_id' => $mahasiswa->id,
                'judul' => 'Draft Pindah Jalur',
                'deskripsi' => 'Draft usulan baru setelah pindah jalur.',
                'kbk_id' => $usulanLama->kbk_id,
                'jalur' => $request->jalur_baru,
                'status' => 'draft',
                'is_active' => true,
            ]);

            $request->update([
                'status' => 'disetujui',
                'disetujui_oleh' => $koordinator->id,
            ]);

            return $request->fresh(['mahasiswa', 'usulanLama', 'approvedBy']);
        });
    }

    public static function reject(PindahJalurRequest $requestModel, User $koordinator): PindahJalurRequest
    {
        self::ensureKoordinator($koordinator);

        return DB::transaction(function () use ($requestModel, $koordinator) {
            $request = PindahJalurRequest::query()
                ->whereKey($requestModel->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'Permintaan pindah jalur ini sudah diproses.',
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
                'request' => 'Hanya koordinator yang dapat memproses permintaan pindah jalur.',
            ]);
        }
    }
}
