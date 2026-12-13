<?php

namespace Tests\Feature;

use App\Models\BerkasMahasiswa;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalStatusFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_penjadwalan_status_done_without_using_rescheduled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSchedulingContext();

        $response = $this->actingAs($admin)->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
            'tanggal' => '2026-04-15',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Ujian 1',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ]);

        $response->assertRedirect(route('admin.penjadwalan.sempro.index'));

        $jadwal = JadwalPendaftaran::query()->firstOrFail();
        $this->assertSame(JadwalPendaftaran::STATUS_DONE, $jadwal->status);
        $this->assertNotNull($jadwal->scheduled_at);

        $response = $this->actingAs($admin)->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
            'tanggal' => '2026-04-18',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'ruang' => 'Ruang Ujian 2',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ]);

        $response->assertRedirect(route('admin.penjadwalan.sempro.index'));

        $jadwal->refresh();

        $this->assertSame(JadwalPendaftaran::STATUS_DONE, $jadwal->status);
        $this->assertSame('2026-04-18', $jadwal->tanggal?->format('Y-m-d'));
        $this->assertDatabaseHas('jadwal_pendaftaran_log', [
            'jadwal_pendaftaran_id' => $jadwal->id,
            'old_status' => JadwalPendaftaran::STATUS_DONE,
            'new_status' => JadwalPendaftaran::STATUS_DONE,
        ]);
    }

    public function test_admin_cannot_publish_schedule_without_tanggal_and_jam(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSchedulingContext();

        $response = $this->actingAs($admin)->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
            'tanggal' => '',
            'jam_mulai' => '',
            'jam_selesai' => '',
            'ruang' => '',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ]);

        $response->assertSessionHasErrors('tanggal');

        $jadwal = JadwalPendaftaran::query()->firstOrFail();

        $this->assertSame(JadwalPendaftaran::STATUS_PENDING, $jadwal->status);
        $this->assertNull($jadwal->tanggal);
        $this->assertNull($jadwal->jam_mulai);
        $this->assertNull($jadwal->jam_selesai);
        $this->assertNull($jadwal->ruang);
        $this->assertNull($jadwal->scheduled_at);
    }

    public function test_admin_cannot_schedule_same_lecturers_during_an_existing_stage(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSchedulingContext();
        $existing = $this->createJadwalForStatus($context, JadwalPendaftaran::STATUS_DONE, 'Jadwal semhas', now(), 'semhas');
        $this->assertNotNull($context['mahasiswa']->latestApprovedUsulanWithTeam());
        $this->assertDatabaseHas('jadwal_pendaftaran', ['id' => $existing->id, 'status' => JadwalPendaftaran::STATUS_DONE]);
        $response = $this->actingAs($admin)
            ->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
                'tanggal' => '2026-04-20',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'ruang' => 'Ruang Ujian',
                'status' => JadwalPendaftaran::STATUS_DONE,
            ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseMissing('jadwal_pendaftaran', [
            'mahasiswa_id' => $context['mahasiswa']->id,
            'jenis' => 'sempro',
            'tanggal' => '2026-04-20',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ]);
    }

    public function test_mahasiswa_and_dosen_only_see_visible_jadwal_statuses(): void
    {
        $context = $this->createSchedulingContext();
        $mahasiswaUser = $context['mahasiswa_user'];
        $dosen = $context['pembimbing_utama'];

        $pending = $this->createJadwalForStatus($context, JadwalPendaftaran::STATUS_PENDING, 'Judul Pending', now()->subHours(1), 'sempro');
        $done = $this->createJadwalForStatus($context, JadwalPendaftaran::STATUS_DONE, 'Judul Done', now()->subHours(4), 'semhas');
        $cancelled = $this->createJadwalForStatus($context, JadwalPendaftaran::STATUS_CANCELLED, 'Judul Cancelled', now()->subHours(3), 'sidang');
        $scheduled = $this->createJadwalForStatus($context, JadwalPendaftaran::STATUS_SCHEDULED, 'Judul Scheduled', now(), 'evaluasi_publikasi');

        foreach ([$done, $cancelled, $scheduled] as $jadwal) {
            $this->assertDatabaseHas('jadwal_pendaftaran', ['id' => $jadwal->id]);
        }
        $this->assertDatabaseHas('jadwal_pendaftaran', ['id' => $pending->id, 'status' => JadwalPendaftaran::STATUS_PENDING]);

        $mahasiswaResponse = $this->actingAs($mahasiswaUser)->get(route('mahasiswa.jadwal.index'));
        $mahasiswaResponse->assertOk();
        $mahasiswaResponse->assertDontSee('Judul Pending');
        $this->assertSame(
            [$scheduled->id, $cancelled->id, $done->id],
            $mahasiswaResponse->viewData('jadwalList')->pluck('id')->all()
        );

        $this->actingAs($mahasiswaUser)
            ->get(route('mahasiswa.jadwal.show', $pending))
            ->assertForbidden();

        $this->actingAs($mahasiswaUser)
            ->get(route('mahasiswa.jadwal.show', $scheduled))
            ->assertOk();

        $dosenResponse = $this->actingAs($dosen)->get(route('dosen.jadwal.index'));
        $dosenResponse->assertOk();
        $dosenResponse->assertDontSee('Judul Pending');
        $this->assertSame(
            [$scheduled->id, $cancelled->id, $done->id],
            $dosenResponse->viewData('jadwalList')->pluck('id')->all()
        );

        $this->actingAs($dosen)
            ->get(route('dosen.jadwal.show', $pending))
            ->assertForbidden();

        $this->actingAs($dosen)
            ->get(route('dosen.jadwal.show', $scheduled))
            ->assertOk();
    }

    public function test_admin_cannot_update_scheduled_jadwal_anymore(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSchedulingContext();

        $jadwal = JadwalPendaftaran::create([
            'mahasiswa_id' => $context['mahasiswa']->id,
            'usulan_skripsi_id' => $context['usulan']->id,
            'jenis' => 'sempro',
            'status' => JadwalPendaftaran::STATUS_SCHEDULED,
            'tanggal' => '2026-04-20',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Ujian',
            'pembimbing_utama' => $context['pembimbing_utama']->name,
            'pembimbing_pendamping' => $context['pembimbing_pendamping']->name,
            'penguji_1' => $context['penguji_1']->name,
            'penguji_2' => $context['penguji_2']->name,
            'scheduled_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.penjadwalan.sempro.update', $context['mahasiswa']), [
            'tanggal' => '2026-04-22',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'ruang' => 'Ruang Ujian Baru',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertForbidden();

        $jadwal->refresh();

        $this->assertSame(JadwalPendaftaran::STATUS_SCHEDULED, $jadwal->status);
        $this->assertSame('2026-04-20', $jadwal->tanggal?->format('Y-m-d'));
    }

    public function test_dosen_detail_uses_formal_fallbacks_when_schedule_details_are_empty(): void
    {
        $context = $this->createSchedulingContext();

        $jadwal = JadwalPendaftaran::create([
            'mahasiswa_id' => $context['mahasiswa']->id,
            'usulan_skripsi_id' => $context['usulan']->id,
            'jenis' => 'sempro',
            'status' => JadwalPendaftaran::STATUS_DONE,
            'tanggal' => null,
            'jam_mulai' => null,
            'jam_selesai' => null,
            'ruang' => null,
            'pembimbing_utama' => $context['pembimbing_utama']->name,
            'pembimbing_pendamping' => $context['pembimbing_pendamping']->name,
            'penguji_1' => $context['penguji_1']->name,
            'penguji_2' => $context['penguji_2']->name,
            'scheduled_at' => now(),
        ]);

        $response = $this->actingAs($context['pembimbing_utama'])
            ->get(route('dosen.jadwal.show', $jadwal));

        $response->assertOk();
        $response->assertSee('Informasi Jadwal');
        $response->assertSee('Tanggal');
        $response->assertSee('Jam');
        $response->assertSee('Catatan Operasional');
    }

    private function createSchedulingContext(): array
    {
        $pembimbingUtama = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Utama']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pendamping']);
        $penguji1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 1']);
        $penguji2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 2']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Jadwal']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021099',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL99',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'KBK pengujian',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Judul Dasar',
            'deskripsi' => 'Deskripsi usulan',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'submitted_at' => now()->subDays(10),
            'approved_at' => now()->subDays(7),
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $penguji1->id,
            'penguji_2_id' => $penguji2->id,
        ]);

        BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'sempro',
            'nama_berkas' => 'Berkas Sempro',
            'file_path' => 'sempro/test.pdf',
            'file_name' => 'test.pdf',
            'file_size' => 128,
            'status' => 'approved',
            'uploaded_at' => now(),
        ]);

        return [
            'mahasiswa' => $mahasiswa,
            'mahasiswa_user' => $mahasiswaUser,
            'usulan' => $usulan,
            'pembimbing_utama' => $pembimbingUtama,
            'pembimbing_pendamping' => $pembimbingPendamping,
            'penguji_1' => $penguji1,
            'penguji_2' => $penguji2,
        ];
    }

    private function createJadwalForStatus(array $context, string $status, string $judul, $updatedAt, string $jenis = 'sempro'): JadwalPendaftaran
    {
        $jadwal = JadwalPendaftaran::create([
            'mahasiswa_id' => $context['mahasiswa']->id,
            'usulan_skripsi_id' => $context['usulan']->id,
            'jenis' => $jenis,
            'status' => $status,
            'tanggal' => '2026-04-20',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Ujian',
            'pembimbing_utama' => $context['pembimbing_utama']->name,
            'pembimbing_pendamping' => $context['pembimbing_pendamping']->name,
            'penguji_1' => $context['penguji_1']->name,
            'penguji_2' => $context['penguji_2']->name,
            'scheduled_at' => in_array($status, [
                JadwalPendaftaran::STATUS_DONE,
                JadwalPendaftaran::STATUS_SCHEDULED,
            ], true) ? now() : null,
        ]);

        $jadwal->forceFill([
            'updated_at' => $updatedAt,
            'created_at' => $updatedAt,
        ])->saveQuietly();

        return $jadwal;
    }
}
