<?php

namespace Tests\Feature;

use App\Models\GantiJudul;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\ReviewUsulanSkripsi;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KualifikasiTimDanGantiJudulTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: array<string, mixed>, 1: bool, 2: bool}> kualifikasi, layak PU/Penguji 1, layak PP/Penguji 2 */
    public static function kualifikasi(): array
    {
        return [
            'lektor homebase' => [['jabatan_akademik' => 'lektor', 'pendidikan_terakhir' => 'S2', 'homebase_informatika' => true], true, true],
            'asisten ahli S2' => [['jabatan_akademik' => 'asisten_ahli', 'pendidikan_terakhir' => 'S2', 'homebase_informatika' => true], false, true],
            'asisten ahli S3' => [['jabatan_akademik' => 'asisten_ahli', 'pendidikan_terakhir' => 'S3', 'homebase_informatika' => true], true, true],
            'guru besar luar homebase' => [['jabatan_akademik' => 'guru_besar', 'pendidikan_terakhir' => 'S3', 'homebase_informatika' => false], false, true],
            'belum diisi' => [['jabatan_akademik' => null, 'pendidikan_terakhir' => 'S3', 'homebase_informatika' => true], false, false],
        ];
    }

    #[DataProvider('kualifikasi')]
    public function test_syarat_peran_tim(array $kualifikasi, bool $utama, bool $pendamping): void
    {
        $dosen = new User($kualifikasi);

        foreach (['pembimbing_utama_id', 'penguji_1_id'] as $peran) {
            $this->assertSame($utama, $dosen->alasanTidakLayak($peran) === null);
        }
        foreach (['pembimbing_pendamping_id', 'penguji_2_id'] as $peran) {
            $this->assertSame($pendamping, $dosen->alasanTidakLayak($peran) === null);
        }
    }

    public function test_persetujuan_menolak_tim_tidak_layak_dan_mewajibkan_konfirmasi_kesesuaian(): void
    {
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $usulan = $this->usulan(['status' => 'under_review']);
        $tim = $usulan->only(['pembimbing_utama_id', 'pembimbing_pendamping_id', 'penguji_1_id', 'penguji_2_id']);
        $usulan->update(array_fill_keys(array_keys($tim), null));
        ReviewUsulanSkripsi::create([
            'usulan_skripsi_id' => $usulan->id, 'reviewer_id' => $tim['penguji_1_id'], 'assigned_by' => $koordinator->id,
            'status_review' => 'approved', 'assigned_at' => now(), 'reviewed_at' => now(),
        ]);
        $penguji1 = User::findOrFail($tim['penguji_1_id']);
        $penguji1->update(['jabatan_akademik' => 'asisten_ahli']);
        $this->actingAs($koordinator);

        $this->get(route('koordinator.usulan.show', $usulan))->assertOk()->assertSee('Asisten Ahli, S2');
        $this->post(route('koordinator.usulan.approve', $usulan), $tim)->assertSessionHasErrors('kesesuaian');
        $this->post(route('koordinator.usulan.approve', $usulan), [...$tim, 'kesesuaian' => 1])->assertSessionHasErrors('assignment');
        $this->assertSame('under_review', $usulan->fresh()->status);

        $penguji1->update(['pendidikan_terakhir' => 'S3']);
        $this->post(route('koordinator.usulan.approve', $usulan), [...$tim, 'kesesuaian' => 1])->assertSessionHasNoErrors();
        $this->assertSame('approved', $usulan->fresh()->status);

        // Anggota lama yang datanya belum lengkap tidak menghalangi penggantian anggota lain.
        $penguji1->update(['jabatan_akademik' => null]);
        $pengganti = User::factory()->create(['role' => 'dosen']);
        $this->put(route('koordinator.usulan.update-team', $usulan), [...$tim, 'penguji_2_id' => $pengganti->id])->assertSessionHasNoErrors();
        $this->assertSame($pengganti->id, $usulan->fresh()->penguji_2_id);
    }

    public function test_admin_mengisi_kualifikasi_dosen(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'jabatan_akademik' => null, 'homebase_informatika' => false]);
        $data = ['name' => $dosen->name, 'email' => $dosen->email, 'username' => $dosen->username, 'role' => 'dosen', 'is_active' => 1];
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.dosen.edit', $dosen))->assertOk()->assertSee('Jabatan Akademik');
        $this->get(route('admin.dosen.create'))->assertOk()->assertSee('Jabatan Akademik');
        $this->put(route('admin.dosen.update', $dosen), [...$data, 'jabatan_akademik' => 'rektor'])->assertSessionHasErrors('jabatan_akademik');
        $this->put(route('admin.dosen.update', $dosen), [...$data, 'jabatan_akademik' => 'lektor', 'pendidikan_terakhir' => 'S3', 'homebase_informatika' => 1])
            ->assertSessionHasNoErrors();

        $this->assertNull($dosen->fresh()->alasanTidakLayak('pembimbing_utama_id'));
    }

    public function test_judul_berubah_setelah_kedua_pembimbing_setuju(): void
    {
        $usulan = $this->usulan();
        $permohonan = $this->ajukan($usulan, 'Judul Baru');

        // Hanya satu permohonan berjalan.
        $this->post(route('mahasiswa.ganti-judul.store'), ['judul_baru' => 'Judul Lain', 'alasan' => 'Alasan'])->assertForbidden();

        $this->putuskan($permohonan, $usulan->penguji1, 1)->assertForbidden();
        $this->actingAs($usulan->pembimbingUtama)->get(route('dosen.ganti-judul.index'))->assertOk()->assertSee('Judul Baru');
        $this->putuskan($permohonan, $usulan->pembimbingUtama, 1)->assertSessionHasNoErrors();
        $this->get(route('dosen.ganti-judul.index'))->assertDontSee('Judul Baru');
        $this->assertSame('Judul Lama', $usulan->fresh()->judul);

        $this->putuskan($permohonan, $usulan->pembimbingPendamping, 1)->assertSessionHasNoErrors();
        $this->assertSame('Judul Baru', $usulan->fresh()->judul);
        $this->assertSame(['Judul Lama', 'disetujui'], [$permohonan->fresh()->judul_lama, $permohonan->fresh()->status]);

        $this->actingAs($usulan->mahasiswa->user)->get(route('mahasiswa.usulan.index'))->assertOk()->assertSee('Judul Lama');
    }

    public function test_satu_penolakan_menutup_permohonan_dan_mahasiswa_dapat_mengajukan_lagi(): void
    {
        $usulan = $this->usulan();
        $permohonan = $this->ajukan($usulan, 'Judul Baru');

        $this->putuskan($permohonan, $usulan->pembimbingUtama, 1);
        $this->putuskan($permohonan, $usulan->pembimbingPendamping, 0)->assertSessionHasErrors('catatan', null, "gantiJudul{$permohonan->id}");
        $this->putuskan($permohonan, $usulan->pembimbingPendamping, 0, 'Terlalu luas')->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $permohonan->fresh()->status);
        $this->assertSame('Judul Lama', $usulan->fresh()->judul);
        $this->ajukan($usulan, 'Judul Lebih Sempit');
    }

    private function ajukan(UsulanSkripsi $usulan, string $judul): GantiJudul
    {
        $this->actingAs($usulan->mahasiswa->user)
            ->post(route('mahasiswa.ganti-judul.store'), ['judul_baru' => $judul, 'alasan' => 'Ruang lingkup berubah'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        return GantiJudul::query()->latest('id')->firstOrFail();
    }

    private function putuskan(GantiJudul $permohonan, User $dosen, int $setuju, ?string $catatan = null)
    {
        return $this->actingAs($dosen)->post(route('dosen.ganti-judul.update', $permohonan), ['setuju' => $setuju, 'catatan' => $catatan]);
    }

    private function usulan(array $ubahan = []): UsulanSkripsi
    {
        $dosen = User::factory()->count(4)->create(['role' => 'dosen']);
        $mahasiswa = Mahasiswa::create([
            'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
            'npm' => 'G1A022002', 'angkatan' => '2022', 'jalur' => 'reguler', 'jalur_selected_at' => now(),
        ]);

        return UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id, 'judul' => 'Judul Lama', 'deskripsi' => 'Deskripsi',
            'kbk_id' => KBK::create(['kode' => 'GJ1', 'nama' => 'KBK Judul'])->id, 'jalur' => 'reguler',
            'status' => 'approved', 'is_active' => true, 'submitted_at' => now(), 'approved_at' => now(),
            'pembimbing_utama_id' => $dosen[0]->id, 'pembimbing_pendamping_id' => $dosen[1]->id,
            'penguji_1_id' => $dosen[2]->id, 'penguji_2_id' => $dosen[3]->id,
            ...$ubahan,
        ]);
    }
}
