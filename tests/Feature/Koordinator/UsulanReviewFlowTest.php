<?php

namespace Tests\Feature\Koordinator;

use App\Models\DokumenUsulanSkripsi;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\ReviewUsulanSkripsi;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UsulanReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_koordinator_can_assign_reviewer_and_usulan_moves_to_under_review(): void
    {
        [$koordinator, $reviewer, $usulan] = $this->createUsulanContext();

        $response = $this->actingAs($koordinator)->post(route('koordinator.usulan.assign-reviewer', $usulan), [
            'reviewer_id' => $reviewer->id,
        ]);

        $response->assertRedirect(route('koordinator.usulan.show', $usulan));
        $this->assertDatabaseHas('review_usulan_skripsi', [
            'usulan_skripsi_id' => $usulan->id,
            'reviewer_id' => $reviewer->id,
            'status_review' => 'assigned',
        ]);
        $this->assertSame('under_review', $usulan->fresh()->status);
    }

    public function test_reviewer_can_reject_and_usulan_enters_reassign_bucket_without_final_reject(): void
    {
        [$koordinator, $reviewer, $usulan] = $this->createAssignedReviewContext();

        $response = $this->actingAs($reviewer)->post(route('dosen.review.submit', $usulan->reviews()->first()), [
            'status_review' => 'rejected',
            'catatan_reviewer' => 'Metodologi perlu diperbaiki.',
        ]);

        $response->assertRedirect(route('dosen.review.index'));
        $this->assertDatabaseHas('review_usulan_skripsi', [
            'usulan_skripsi_id' => $usulan->id,
            'status_review' => 'rejected',
            'catatan_reviewer' => 'Metodologi perlu diperbaiki.',
        ]);
        $this->assertSame('under_review', $usulan->fresh()->status);
        $this->assertTrue($usulan->fresh()->needsReassign());
    }

    public function test_koordinator_can_reassign_after_reviewer_reject_and_history_is_kept(): void
    {
        [$koordinator, $reviewer, $usulan, $newReviewer] = $this->createAssignedReviewContext(withSecondReviewer: true);

        $review = $usulan->reviews()->first();
        $review->update([
            'status_review' => 'rejected',
            'catatan_reviewer' => 'Perlu revisi tujuan penelitian.',
            'reviewed_at' => now(),
        ]);

        $response = $this->actingAs($koordinator)->post(route('koordinator.usulan.assign-reviewer', $usulan), [
            'reviewer_id' => $newReviewer->id,
        ]);

        $response->assertRedirect(route('koordinator.usulan.show', $usulan));
        $this->assertDatabaseCount('review_usulan_skripsi', 2);
        $this->assertDatabaseHas('review_usulan_skripsi', [
            'reviewer_id' => $reviewer->id,
            'status_review' => 'rejected',
        ]);
        $this->assertDatabaseHas('review_usulan_skripsi', [
            'reviewer_id' => $newReviewer->id,
            'status_review' => 'assigned',
        ]);
    }

    public function test_koordinator_can_finalize_approval_after_reviewer_approves(): void
    {
        [$koordinator, $reviewer, $usulan, $dosen2, $dosen3, $dosen4] = $this->createApprovedReviewContext();

        $response = $this->actingAs($koordinator)->post(route('koordinator.usulan.approve', $usulan), [
            'kesesuaian' => '1',
            'pembimbing_utama_id' => $reviewer->id,
            'pembimbing_pendamping_id' => $dosen2->id,
            'penguji_1_id' => $dosen3->id,
            'penguji_2_id' => $dosen4->id,
        ]);

        $response->assertRedirect(route('koordinator.usulan.approved'));
        $usulan->refresh();

        $this->assertSame('approved', $usulan->status);
        $this->assertSame($reviewer->id, $usulan->pembimbing_utama_id);
        $this->assertSame($dosen2->id, $usulan->pembimbing_pendamping_id);
        $this->assertSame($dosen3->id, $usulan->penguji_1_id);
        $this->assertSame($dosen4->id, $usulan->penguji_2_id);
    }

    public function test_koordinator_cannot_reject_final_while_under_review_is_active(): void
    {
        [$koordinator, $reviewer, $usulan] = $this->createAssignedReviewContext();

        $response = $this->actingAs($koordinator)
            ->from(route('koordinator.usulan.show', $usulan))
            ->post(route('koordinator.usulan.reject', $usulan), [
                'alasan_penolakan' => 'Ditolak saat review aktif.',
            ]);

        $response->assertSessionHasErrors('review');
        $this->assertSame('under_review', $usulan->fresh()->status);
    }

    public function test_koordinator_can_preview_usulan_document(): void
    {
        Storage::fake('public');

        [$koordinator, , $usulan] = $this->createUsulanContext();
        $document = $this->createDocument($usulan);

        $response = $this->actingAs($koordinator)->get(route('usulan-documents.preview', $document));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_usulan_detail_does_not_show_penilaian_tahap_link(): void
    {
        [$koordinator, , $usulan] = $this->createUsulanContext();

        $response = $this->actingAs($koordinator)->get(route('koordinator.usulan.show', $usulan));

        $response->assertOk();
        $response->assertDontSee('Lihat Penilaian Tahap');
    }

    public function test_assigned_reviewer_can_download_usulan_document(): void
    {
        Storage::fake('public');

        [, $reviewer, $usulan] = $this->createAssignedReviewContext();
        $document = $this->createDocument($usulan);

        $response = $this->actingAs($reviewer)->get(route('usulan-documents.download', $document));

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    public function test_unrelated_dosen_cannot_access_usulan_document(): void
    {
        Storage::fake('public');

        [, , $usulan] = $this->createAssignedReviewContext();
        $unrelatedDosen = User::factory()->create(['role' => 'dosen']);
        $document = $this->createDocument($usulan);

        $this->actingAs($unrelatedDosen)
            ->get(route('usulan-documents.preview', $document))
            ->assertForbidden();
    }

    public function test_pending_page_keeps_usulan_visible_with_done_status_after_reviewer_assignment(): void
    {
        [$koordinator, $reviewer, $usulan] = $this->createAssignedReviewContext();

        $response = $this->actingAs($koordinator)->get(route('koordinator.usulan.pending'));

        $response->assertOk();
        $response->assertSee($usulan->judul);
        $response->assertSee('done', false);
        $response->assertSee($usulan->mahasiswa->user->name);
        $response->assertSee($usulan->mahasiswa->npm);
    }

    public function test_reassign_page_marks_waiting_then_done_after_new_assignment(): void
    {
        [$koordinator, $reviewer, $usulan, $newReviewer] = $this->createAssignedReviewContext(withSecondReviewer: true);

        $usulan->reviews()->first()->update([
            'status_review' => 'rejected',
            'catatan_reviewer' => 'Perlu revisi.',
            'reviewed_at' => now(),
        ]);

        $waitingResponse = $this->actingAs($koordinator)->get(route('koordinator.usulan.reassign'));
        $waitingResponse->assertOk();
        $waitingResponse->assertSee($usulan->judul);
        $waitingResponse->assertSee('waiting', false);

        $this->actingAs($koordinator)->post(route('koordinator.usulan.assign-reviewer', $usulan), [
            'reviewer_id' => $newReviewer->id,
        ]);

        $doneResponse = $this->actingAs($koordinator)->get(route('koordinator.usulan.reassign', [
            'status_filter' => 'done',
        ]));
        $doneResponse->assertOk();
        $doneResponse->assertSee($usulan->judul);
        $doneResponse->assertSee('done', false);
    }

    public function test_approved_page_marks_waiting_and_done_based_on_team_completion(): void
    {
        [$koordinator, $reviewer, $usulan, $dosen2, $dosen3, $dosen4] = $this->createApprovedReviewContext();

        $waitingResponse = $this->actingAs($koordinator)->get(route('koordinator.usulan.approved', [
            'status_filter' => 'waiting',
        ]));

        $waitingResponse->assertOk();
        $waitingResponse->assertSee($usulan->judul);
        $waitingResponse->assertSee('waiting', false);

        $this->actingAs($koordinator)->post(route('koordinator.usulan.approve', $usulan), [
            'kesesuaian' => '1',
            'pembimbing_utama_id' => $reviewer->id,
            'pembimbing_pendamping_id' => $dosen2->id,
            'penguji_1_id' => $dosen3->id,
            'penguji_2_id' => $dosen4->id,
        ]);

        $doneResponse = $this->actingAs($koordinator)->get(route('koordinator.usulan.approved', [
            'status_filter' => 'done',
        ]));

        $doneResponse->assertOk();
        $doneResponse->assertSee($usulan->judul);
        $doneResponse->assertSee('done', false);
    }

    public function test_koordinator_can_update_team_for_approved_usulan_without_changing_status(): void
    {
        [$koordinator, $reviewer, $usulan, $dosen2, $dosen3, $dosen4] = $this->createApprovedReviewContext();

        $this->actingAs($koordinator)->post(route('koordinator.usulan.approve', $usulan), [
            'kesesuaian' => '1',
            'pembimbing_utama_id' => $reviewer->id,
            'pembimbing_pendamping_id' => $dosen2->id,
            'penguji_1_id' => $dosen3->id,
            'penguji_2_id' => $dosen4->id,
        ]);

        $replacement = User::factory()->create(['role' => 'dosen']);

        $response = $this->actingAs($koordinator)->put(route('koordinator.usulan.update-team', $usulan), [
            'pembimbing_utama_id' => $replacement->id,
            'pembimbing_pendamping_id' => $dosen2->id,
            'penguji_1_id' => $dosen3->id,
            'penguji_2_id' => $dosen4->id,
        ]);

        $response->assertRedirect(route('koordinator.usulan.show', $usulan));
        $usulan->refresh();

        $this->assertSame('approved', $usulan->status);
        $this->assertSame($replacement->id, $usulan->pembimbing_utama_id);
        $this->assertNotNull($usulan->team_updated_at);
    }

    public function test_koordinator_table_supports_search_filter_and_rows_per_page(): void
    {
        [$koordinator] = $this->createUsulanContext();

        $reviewer = User::factory()->create(['role' => 'dosen']);
        $kbk2 = KBK::create([
            'kode' => 'AI',
            'nama' => 'Kecerdasan Buatan',
            'deskripsi' => 'AI',
            'is_active' => true,
            'urutan' => 2,
        ]);

        foreach (range(1, 11) as $index) {
            $mahasiswaUser = User::factory()->create([
                'role' => 'mahasiswa',
                'name' => "Mahasiswa {$index}",
            ]);

            $mahasiswa = Mahasiswa::create([
                'user_id' => $mahasiswaUser->id,
                'npm' => 'C1A0216'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'angkatan' => '2021',
                'jalur' => 'reguler',
                'jalur_selected_at' => now(),
            ]);

            $usulan = UsulanSkripsi::create([
                'mahasiswa_id' => $mahasiswa->id,
                'judul' => $index === 11 ? 'Machine Learning Terapan' : "Judul Biasa {$index}",
                'deskripsi' => 'Deskripsi usulan.',
                'kbk_id' => $index === 11 ? $kbk2->id : KBK::first()->id,
                'jalur' => 'reguler',
                'status' => 'submitted',
                'submitted_at' => now()->addMinutes($index),
            ]);

            if ($index <= 3) {
                ReviewUsulanSkripsi::create([
                    'usulan_skripsi_id' => $usulan->id,
                    'reviewer_id' => $reviewer->id,
                    'assigned_by' => $koordinator->id,
                    'status_review' => 'assigned',
                    'assigned_at' => now(),
                ]);

                $usulan->update(['status' => 'under_review']);
            }
        }

        $response = $this->actingAs($koordinator)->get(route('koordinator.usulan.pending', [
            'search' => 'Machine Learning',
            'status_filter' => 'waiting',
            'kbk_filter' => $kbk2->id,
            'per_page' => 10,
            'sort_by' => 'judul',
            'sort_direction' => 'asc',
        ]));

        $response->assertOk();
        $response->assertSee('Machine Learning Terapan');
        $response->assertDontSee('Judul Biasa 1');
        $this->assertSame(10, $response->viewData('usulanList')->perPage());
    }

    private function createUsulanContext(): array
    {
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $reviewer = User::factory()->create(['role' => 'dosen']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'C1A021501',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'RPL',
            'is_active' => true,
            'urutan' => 1,
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Skripsi Test',
            'deskripsi' => 'Deskripsi usulan.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        return [$koordinator, $reviewer, $usulan];
    }

    private function createAssignedReviewContext(bool $withSecondReviewer = false): array
    {
        [$koordinator, $reviewer, $usulan] = $this->createUsulanContext();

        ReviewUsulanSkripsi::create([
            'usulan_skripsi_id' => $usulan->id,
            'reviewer_id' => $reviewer->id,
            'assigned_by' => $koordinator->id,
            'status_review' => 'assigned',
            'assigned_at' => now(),
        ]);

        $usulan->update(['status' => 'under_review']);

        if (!$withSecondReviewer) {
            return [$koordinator, $reviewer, $usulan];
        }

        $newReviewer = User::factory()->create(['role' => 'dosen']);

        return [$koordinator, $reviewer, $usulan, $newReviewer];
    }

    private function createApprovedReviewContext(): array
    {
        [$koordinator, $reviewer, $usulan] = $this->createUsulanContext();

        ReviewUsulanSkripsi::create([
            'usulan_skripsi_id' => $usulan->id,
            'reviewer_id' => $reviewer->id,
            'assigned_by' => $koordinator->id,
            'status_review' => 'approved',
            'catatan_reviewer' => 'Layak dilanjutkan.',
            'assigned_at' => now()->subDay(),
            'reviewed_at' => now(),
        ]);

        $usulan->update(['status' => 'under_review']);

        return [
            $koordinator,
            $reviewer,
            $usulan,
            User::factory()->create(['role' => 'dosen']),
            User::factory()->create(['role' => 'dosen']),
            User::factory()->create(['role' => 'dosen']),
        ];
    }

    private function createDocument(UsulanSkripsi $usulan): DokumenUsulanSkripsi
    {
        Storage::disk('public')->put("usulan-skripsi/{$usulan->mahasiswa_id}/proposal.pdf", 'dummy pdf');

        return DokumenUsulanSkripsi::create([
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'proposal',
            'file_path' => "usulan-skripsi/{$usulan->mahasiswa_id}/proposal.pdf",
            'file_name' => 'proposal.pdf',
            'file_size' => strlen('dummy pdf'),
        ]);
    }
}
