<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenjadwalanPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_penjadwalan_print_preview_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kaprodi = User::factory()->create(['role' => 'koordinator', 'name' => 'Kaprodi Test']);
        $this->createJadwal('sempro', 'Sistem Informasi Akademik');

        $response = $this->actingAs($admin)->get(route('admin.penjadwalan.print', [
            'jenis' => 'sempro',
        ]));

        $response->assertOk();
        $response->assertSee('Preview Print Jadwal');
        $response->assertSee('Sempro + Semhas');
        $response->assertSee('Nama Kaprodi / Penandatangan');
        $response->assertSee($kaprodi->name);
    }

    public function test_penjadwalan_pdf_follows_active_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kaprodi = User::factory()->create(['role' => 'koordinator', 'name' => 'Kaprodi Test']);
        $this->createJadwal('sempro', 'Machine Learning Terapan', 'G1A021010', '2026-02-10');
        $this->createJadwal('sidang', 'Jaringan Komputer Lanjut', 'G1A021011', '2026-03-12');

        $previewResponse = $this->actingAs($admin)->get(route('admin.penjadwalan.print', [
            'jenis' => 'sempro',
            'search' => 'Machine Learning',
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-28',
        ]));

        $previewResponse->assertOk();
        $previewResponse->assertSee('Sempro + Semhas');
        $previewResponse->assertSee('1 baris akan masuk ke template seminar dengan kolom Seminar.');
        $previewResponse->assertDontSee('Sidang Reguler + Sidang Publikasi');

        $response = $this->actingAs($admin)->post(route('admin.penjadwalan.print.generate'), [
            'jenis' => 'sempro',
            'search' => 'Machine Learning',
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-28',
            'kaprodi_id' => $kaprodi->id,
            'catatan_sempro_semhas' => 'Catatan sempro semhas',
            'catatan_sidang_evaluasi' => 'Catatan sidang evaluasi',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_penjadwalan_pdf_can_be_generated_when_schedule_details_are_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kaprodi = User::factory()->create(['role' => 'koordinator', 'name' => 'Kaprodi Test']);
        $this->createJadwal('sempro', 'Sistem Informasi Tanpa Detail', 'G1A021012', null, [
            'tanggal' => null,
            'jam_mulai' => null,
            'jam_selesai' => null,
            'ruang' => null,
            'status' => JadwalPendaftaran::STATUS_DONE,
            'scheduled_at' => now(),
        ]);

        $previewResponse = $this->actingAs($admin)->get(route('admin.penjadwalan.print', [
            'jenis' => 'sempro',
            'search' => 'Tanpa Detail',
        ]));

        $previewResponse->assertOk();
        $previewResponse->assertSee('Preview Print Jadwal');

        $response = $this->actingAs($admin)->post(route('admin.penjadwalan.print.generate'), [
            'jenis' => 'sempro',
            'search' => 'Tanpa Detail',
            'kaprodi_id' => $kaprodi->id,
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    private function createJadwal(
        string $jenis,
        string $judul,
        string $npm = 'G1A021001',
        ?string $tanggal = null,
        array $overrides = []
    ): JadwalPendaftaran
    {
        $pu = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PU']);
        $pp = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PP']);
        $p1 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen P1']);
        $p2 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen P2']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Test']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => $npm,
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL'.fake()->unique()->numerify('##'),
            'nama' => 'KBK '.fake()->unique()->word(),
            'deskripsi' => 'Deskripsi KBK',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => $judul,
            'deskripsi' => 'Deskripsi usulan.',
            'kbk_id' => $kbk->id,
            'jalur' => 'reguler',
            'status' => 'approved',
            'submitted_at' => now()->subDays(7),
            'approved_at' => now()->subDays(5),
            'pembimbing_utama_id' => $pu->id,
            'pembimbing_pendamping_id' => $pp->id,
            'penguji_1_id' => $p1->id,
            'penguji_2_id' => $p2->id,
        ]);

        return JadwalPendaftaran::create(array_merge([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis' => $jenis,
            'status' => 'done',
            'tanggal' => $tanggal ?? now()->addDays(3)->toDateString(),
            'jam_mulai' => now()->setTime(9, 0),
            'jam_selesai' => now()->setTime(11, 0),
            'ruang' => 'Ruang Sidang',
            'pembimbing_utama' => $pu->name,
            'pembimbing_pendamping' => $pp->name,
            'penguji_1' => $p1->name,
            'penguji_2' => $p2->name,
            'scheduled_at' => now(),
        ], $overrides));
    }
}
