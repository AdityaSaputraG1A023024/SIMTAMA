<?php

namespace App\Support;

use App\Models\ReviewUsulanSkripsi;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Validation\ValidationException;

class UsulanReviewWorkflow
{
    public static function assignReviewer(UsulanSkripsi $usulan, User $reviewer, User $koordinator): ReviewUsulanSkripsi
    {
        self::ensureReviewerIsDosen($reviewer);

        if ($usulan->reviews()->active()->exists()) {
            throw ValidationException::withMessages([
                'reviewer_id' => 'Usulan ini masih memiliki reviewer aktif.',
            ]);
        }

        $review = $usulan->reviews()->create([
            'reviewer_id' => $reviewer->id,
            'assigned_by' => $koordinator->id,
            'status_review' => 'assigned',
            'assigned_at' => now(),
        ]);

        $usulan->update([
            'status' => 'under_review',
            'is_active' => true,
        ]);

        return $review;
    }

    public static function cancelActiveReview(UsulanSkripsi $usulan): ReviewUsulanSkripsi
    {
        $review = $usulan->reviews()->active()->latest('assigned_at')->latest('id')->first();

        if (!$review) {
            throw ValidationException::withMessages([
                'review' => 'Tidak ada reviewer aktif untuk usulan ini.',
            ]);
        }

        $review->update([
            'status_review' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        $usulan->update([
            'status' => 'under_review',
            'is_active' => true,
        ]);

        return $review;
    }

    public static function finalizeApproval(
        UsulanSkripsi $usulan,
        User $pembimbingUtama,
        User $pembimbingPendamping,
        User $penguji1,
        User $penguji2
    ): void {
        self::validateTeamMembers($usulan, $pembimbingUtama, $pembimbingPendamping, $penguji1, $penguji2);

        $usulan->update([
            'status' => 'approved',
            'is_active' => true,
            'approved_at' => $usulan->approved_at ?? now(),
            'alasan_penolakan' => null,
        ]);

        self::syncApprovedTeam($usulan, $pembimbingUtama, $pembimbingPendamping, $penguji1, $penguji2, true);
    }

    public static function updateApprovedTeam(
        UsulanSkripsi $usulan,
        User $pembimbingUtama,
        User $pembimbingPendamping,
        User $penguji1,
        User $penguji2
    ): void {
        if (!$usulan->isApproved()) {
            throw ValidationException::withMessages([
                'usulan' => 'Tim dosen hanya dapat diubah pada usulan yang sudah approved.',
            ]);
        }

        self::validateTeamMembers($usulan, $pembimbingUtama, $pembimbingPendamping, $penguji1, $penguji2);
        self::syncApprovedTeam($usulan, $pembimbingUtama, $pembimbingPendamping, $penguji1, $penguji2, false);
    }

    public static function finalizeRejection(UsulanSkripsi $usulan, string $reason): void
    {
        if ($usulan->reviews()->active()->exists()) {
            throw ValidationException::withMessages([
                'review' => 'Usulan yang sedang direview tidak dapat ditolak final.',
            ]);
        }

        $usulan->update([
            'status' => 'rejected',
            'is_active' => false,
            'alasan_penolakan' => $reason,
            'rejected_at' => now(),
        ]);
    }

    private static function validateTeamMembers(
        UsulanSkripsi $usulan,
        User $pembimbingUtama,
        User $pembimbingPendamping,
        User $penguji1,
        User $penguji2
    ): void {
        foreach ([$pembimbingUtama, $pembimbingPendamping, $penguji1, $penguji2] as $dosen) {
            self::ensureReviewerIsDosen($dosen);
        }

        $ids = [
            $pembimbingUtama->id,
            $pembimbingPendamping->id,
            $penguji1->id,
            $penguji2->id,
        ];

        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages([
                'assignment' => 'Pembimbing dan penguji harus dipilih dari dosen yang berbeda.',
            ]);
        }

        $tidakLayak = collect([
            'pembimbing_utama_id' => ['Pembimbing Utama', $pembimbingUtama],
            'pembimbing_pendamping_id' => ['Pembimbing Pendamping', $pembimbingPendamping],
            'penguji_1_id' => ['Penguji 1', $penguji1],
            'penguji_2_id' => ['Penguji 2', $penguji2],
        ])
            // Anggota yang sudah menjabat peran ini tidak diperiksa ulang saat anggota lain diganti.
            ->reject(fn (array $item, string $kolom) => $usulan->isApproved() && (int) $usulan->{$kolom} === $item[1]->id)
            ->map(fn (array $item, string $kolom) => [$item, $item[1]->alasanTidakLayak($kolom)])
            ->filter(fn (array $hasil) => $hasil[1] !== null)
            ->map(fn (array $hasil) => "{$hasil[0][1]->name} tidak dapat menjadi {$hasil[0][0]}: {$hasil[1]}.");

        if ($tidakLayak->isNotEmpty()) {
            throw ValidationException::withMessages(['assignment' => $tidakLayak->implode(' ')]);
        }

        if (!$usulan->isApproved() && !$usulan->reviews()->where('status_review', 'approved')->exists()) {
            throw ValidationException::withMessages([
                'review' => 'Usulan belum memiliki hasil review approve dari dosen reviewer.',
            ]);
        }
    }

    private static function syncApprovedTeam(
        UsulanSkripsi $usulan,
        User $pembimbingUtama,
        User $pembimbingPendamping,
        User $penguji1,
        User $penguji2,
        bool $setAssignedAt
    ): void
    {
        $usulan->update([
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $penguji1->id,
            'penguji_2_id' => $penguji2->id,
            'team_assigned_at' => $setAssignedAt ? now() : ($usulan->team_assigned_at ?? now()),
            'team_updated_at' => now(),
        ]);
    }

    private static function ensureReviewerIsDosen(User $user): void
    {
        if (!$user->isDosen()) {
            throw ValidationException::withMessages([
                'reviewer_id' => 'User yang dipilih harus memiliki role dosen.',
            ]);
        }
    }
}
