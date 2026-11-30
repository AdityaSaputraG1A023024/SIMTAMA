<?php

namespace Tests\Feature;

use App\Models\BerkasMahasiswa;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PindahJalurRequest;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PindahJalurRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_create_pending_request_from_approved_active_usulan(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createApprovedUsulanContext();

        $response = $this->actingAs($user)->post(route('mahasiswa.pindah-jalur-requests.store'), [
            'jalur_baru' => 'publikasi',
            'alasan' => 'Penelitian reguler tidak dapat dilanjutkan.',
        ]);

        $response->assertRedirect(route('mahasiswa.jalur.pilih'));
        $this->assertDatabaseHas('pindah_jalur_requests', [
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'status' => 'pending',
        ]);
    }

    public function test_mahasiswa_cannot_create_second_pending_request(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createApprovedUsulanContext();

        PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'alasan' => 'Request pertama.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->from(route('mahasiswa.jalur.pilih'))
            ->post(route('mahasiswa.pindah-jalur-requests.store'), [
                'jalur_baru' => 'publikasi',
                'alasan' => 'Request kedua.',
            ]);

        $response->assertSessionHasErrors('jalur_baru');
        $this->assertDatabaseCount('pindah_jalur_requests', 1);
    }

    public function test_mahasiswa_cannot_request_when_active_usulan_is_not_approved(): void
    {
        [$user, $mahasiswa] = $this->createApprovedUsulanContext(status: 'under_review');

        $response = $this->actingAs($user)
            ->from(route('mahasiswa.jalur.pilih'))
            ->post(route('mahasiswa.pindah-jalur-requests.store'), [
                'jalur_baru' => 'publikasi',
                'alasan' => 'Ingin pindah.',
            ]);

        $response->assertSessionHasErrors('jalur_baru');
        $this->assertDatabaseMissing('pindah_jalur_requests', [
            'mahasiswa_id' => $mahasiswa->id,
        ]);
    }

    public function test_mahasiswa_cannot_request_pindah_jalur_after_submitting_sempro(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createApprovedUsulanContext();

        BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'nama_berkas' => 'Berkas Sempro',
            'file_path' => 'sempro/test.pdf',
            'file_name' => 'test.pdf',
            'file_size' => 1024,
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('mahasiswa.jalur.pilih'))
            ->post(route('mahasiswa.pindah-jalur-requests.store'), [
                'jalur_baru' => 'publikasi',
                'alasan' => 'Ingin pindah setelah sempro.',
            ]);

        $response->assertSessionHasErrors('jalur_baru');
        $this->assertDatabaseCount('pindah_jalur_requests', 0);
    }

    public function test_only_koordinator_can_approve_request(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createApprovedUsulanContext();
        $dosen = User::factory()->create(['role' => 'dosen']);

        $request = PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'alasan' => 'Pindah jalur.',
            'status' => 'pending',
        ]);

        $this->actingAs($dosen)
            ->post(route('koordinator.pindah-jalur-requests.approve', $request))
            ->assertForbidden();
    }

    public function test_koordinator_can_approve_request_and_mark_manual_restart_as_ready(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createApprovedUsulanContext();
        $koordinator = User::factory()->create(['role' => 'koordinator']);

        $request = PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'alasan' => 'Perlu pindah jalur.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($koordinator)
            ->post(route('koordinator.pindah-jalur-requests.approve', $request));

        $response->assertRedirect(route('koordinator.mahasiswa.show', $mahasiswa));

        $mahasiswa->refresh();
        $usulan->refresh();
        $request->refresh();

        $this->assertSame('publikasi', $mahasiswa->jalur);
        $this->assertSame('cancelled', $usulan->status);
        $this->assertFalse($usulan->is_active);
        $this->assertSame('disetujui', $request->status);
        $this->assertSame($koordinator->id, $request->disetujui_oleh);

        $this->assertSame(0, UsulanSkripsi::query()->where('mahasiswa_id', $mahasiswa->id)->where('is_active', true)->count());
        $this->assertDatabaseHas('usulan_skripsi', [
            'id' => $usulan->id,
            'status' => 'cancelled',
            'restart_reason_code' => 'pindah_jalur_disetujui',
        ]);
        $this->assertNotNull($usulan->restart_ready_at);
        $this->assertNull($usulan->restart_started_at);
    }

    public function test_koordinator_can_reject_request_without_creating_new_draft(): void
    {
        [$user, $mahasiswa, $usulan] = $this->createApprovedUsulanContext();
        $koordinator = User::factory()->create(['role' => 'koordinator']);

        $request = PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $usulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'alasan' => 'Perlu pindah jalur.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($koordinator)
            ->post(route('koordinator.pindah-jalur-requests.reject', $request));

        $response->assertRedirect(route('koordinator.mahasiswa.show', $mahasiswa));

        $mahasiswa->refresh();
        $usulan->refresh();
        $request->refresh();

        $this->assertSame('reguler', $mahasiswa->jalur);
        $this->assertSame('approved', $usulan->status);
        $this->assertTrue($usulan->is_active);
        $this->assertSame('ditolak', $request->status);
        $this->assertDatabaseMissing('usulan_skripsi', [
            'mahasiswa_id' => $mahasiswa->id,
            'status' => 'draft',
            'jalur' => 'publikasi',
        ]);
    }

    public function test_submit_from_create_page_updates_existing_active_draft_instead_of_creating_new_record(): void
    {
        Storage::fake('public');

        [$user, $mahasiswa, $oldUsulan] = $this->createApprovedUsulanContext();
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $this->createActivePeriode();

        $request = PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $oldUsulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'alasan' => 'Pindah jalur.',
            'status' => 'pending',
        ]);

        $this->actingAs($koordinator)->post(route('koordinator.pindah-jalur-requests.approve', $request));

        $oldUsulan->refresh();

        $this->actingAs($user)
            ->post(route('mahasiswa.usulan.restart'))
            ->assertRedirect(route('mahasiswa.usulan.create'));

        $draft = UsulanSkripsi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'draft')
            ->where('is_active', true)
            ->firstOrFail();

        $newKbk = KBK::create([
            'kode' => 'AI' . $mahasiswa->id,
            'nama' => 'Artificial Intelligence ' . $mahasiswa->id,
            'deskripsi' => 'KBK baru setelah pindah jalur',
        ]);

        $response = $this->actingAs($user)->post(route('mahasiswa.usulan.store'), [
            'judul' => 'Usulan Jalur Baru',
            'deskripsi' => 'Deskripsi jalur baru.',
            'kbk_id' => $newKbk->id,
            'proposal_pdf' => UploadedFile::fake()->create('proposal.pdf', 200, 'application/pdf'),
            'transkrip_pdf' => UploadedFile::fake()->create('transkrip.pdf', 200, 'application/pdf'),
            'krs_pdf' => UploadedFile::fake()->create('krs.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect(route('mahasiswa.usulan.index'));

        $draft->refresh();
        $oldUsulan->refresh();

        $this->assertSame('submitted', $draft->status);
        $this->assertTrue($draft->is_active);
        $this->assertSame('Usulan Jalur Baru', $draft->judul);
        $this->assertSame($newKbk->id, $draft->kbk_id);
        $this->assertSame(2, UsulanSkripsi::query()->where('mahasiswa_id', $mahasiswa->id)->count());
        $this->assertDatabaseCount('dokumen_usulan_skripsi', 3);
        $this->assertNotNull($oldUsulan->restart_started_at);
    }

    public function test_mahasiswa_can_start_manual_restart_from_status_page(): void
    {
        [$user, $mahasiswa, $oldUsulan] = $this->createApprovedUsulanContext();
        $koordinator = User::factory()->create(['role' => 'koordinator']);

        $request = PindahJalurRequest::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_lama_id' => $oldUsulan->id,
            'jalur_lama' => 'reguler',
            'jalur_baru' => 'publikasi',
            'alasan' => 'Pindah jalur.',
            'status' => 'pending',
        ]);

        $this->actingAs($koordinator)->post(route('koordinator.pindah-jalur-requests.approve', $request));

        $response = $this->actingAs($user)->post(route('mahasiswa.usulan.restart'));

        $response->assertRedirect(route('mahasiswa.usulan.create'));

        $oldUsulan->refresh();

        $draft = UsulanSkripsi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'draft')
            ->where('is_active', true)
            ->first();

        $this->assertNotNull($draft);
        $this->assertSame('publikasi', $draft->jalur);
        $this->assertNotNull($oldUsulan->restart_started_at);
    }

    private function createApprovedUsulanContext(string $status = 'approved'): array
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $user->id,
            'npm' => 'C1A021900' . $user->id,
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL' . $user->id,
            'nama' => 'Rekayasa Perangkat Lunak ' . $user->id,
            'deskripsi' => 'KBK test',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Usulan Lama',
            'deskripsi' => 'Usulan lama yang aktif.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => $status,
            'is_active' => true,
            'submitted_at' => now()->subDays(3),
            'approved_at' => $status === 'approved' ? now()->subDay() : null,
        ]);

        return [$user, $mahasiswa, $usulan];
    }

    private function createActivePeriode(): void
    {
        Periode::create([
            'jenis' => 'pengajuan_usulan',
            'is_open' => true,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'kuota' => 10,
            'catatan' => 'Periode aktif',
        ]);
    }
}
