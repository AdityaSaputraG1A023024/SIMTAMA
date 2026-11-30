<?php

namespace Tests\Feature;

use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\ResetUsulanRequest;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetUsulanRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_create_pending_reset_request_for_restartable_usulan(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createRestartableUsulanContext();

        $response = $this->actingAs($user)->post(route('mahasiswa.reset-usulan-requests.store'), [
            'alasan' => 'Saya sudah memahami hasil gagal dan ingin mengulang dari awal.',
        ]);

        $response->assertRedirect(route('mahasiswa.usulan.index'));
        $this->assertDatabaseHas('reset_usulan_requests', [
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'status' => 'pending',
        ]);
    }

    public function test_mahasiswa_cannot_create_duplicate_pending_reset_request(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createRestartableUsulanContext();

        ResetUsulanRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'alasan' => 'Request pertama.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->from(route('mahasiswa.usulan.index'))
            ->post(route('mahasiswa.reset-usulan-requests.store'), [
                'alasan' => 'Request kedua.',
            ]);

        $response->assertSessionHasErrors('alasan');
        $this->assertDatabaseCount('reset_usulan_requests', 1);
    }

    public function test_approved_reset_shows_confirmation_before_creating_new_draft(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createRestartableUsulanContext();
        $koordinator = User::factory()->create(['role' => 'koordinator']);

        $requestModel = ResetUsulanRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'alasan' => 'Perlu reset.',
            'status' => 'pending',
        ]);

        $this->actingAs($koordinator)
            ->post(route('koordinator.reset-usulan-requests.approve', $requestModel))
            ->assertRedirect(route('koordinator.mahasiswa.show', $mahasiswa));

        $requestModel->refresh();

        $this->assertSame('disetujui', $requestModel->status);
        $this->assertDatabaseMissing('usulan_skripsi', [
            'mahasiswa_id' => $mahasiswa->id,
            'status' => 'draft',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('mahasiswa.usulan.index'));

        $response->assertOk();
        $response->assertSee('Reset sudah disetujui');
        $response->assertSee('OK, lanjutkan');
    }

    public function test_mahasiswa_can_acknowledge_approved_reset_and_create_new_draft(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createRestartableUsulanContext();

        $requestModel = ResetUsulanRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'alasan' => 'Perlu reset.',
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($user)->post(route('mahasiswa.usulan.restart'));

        $response->assertRedirect(route('mahasiswa.usulan.create'));

        $usulan->refresh();
        $requestModel->refresh();

        $draft = UsulanSkripsi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'draft')
            ->where('is_active', true)
            ->first();

        $this->assertNotNull($draft);
        $this->assertSame($usulan->attempt_ke + 1, $draft->attempt_ke);
        $this->assertNotNull($usulan->restart_started_at);
        $this->assertSame('acknowledged', $requestModel->status);
    }

    private function createRestartableUsulanContext(): array
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $user->id,
            'npm' => 'C1A021950' . $user->id,
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RST' . $user->id,
            'nama' => 'Reset Workflow ' . $user->id,
            'deskripsi' => 'KBK reset',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Gagal Sempro',
            'deskripsi' => 'Usulan lama yang siap di-reset.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'cancelled',
            'is_active' => false,
            'attempt_ke' => 1,
            'submitted_at' => now()->subDays(5),
            'restart_reason_code' => 'sempro_gagal',
            'restart_ready_at' => now()->subHour(),
            'restart_started_at' => null,
        ]);

        return [$user, $mahasiswa, $usulan];
    }
}
