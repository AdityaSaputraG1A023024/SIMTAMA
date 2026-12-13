<?php

namespace Tests\Feature\Dosen;

use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PenilaianTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class PenilaianTahapSemhasTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    public function test_admin_schedule_creation_generates_four_semhas_evaluators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSemhasContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.semhas.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-03',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Semhas',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect(route('admin.penjadwalan.semhas.index'));

        $jadwal = JadwalPendaftaran::query()->where('jenis', 'semhas')->firstOrFail();
        $penilaian = PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $penilaian);
        $this->assertEqualsCanonicalizing([
            PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            PenilaianTahap::ROLE_PEMBIMBING_PENDAMPING,
            PenilaianTahap::ROLE_PENGUJI_1,
            PenilaianTahap::ROLE_PENGUJI_2,
        ], $penilaian->pluck('peran')->all());
    }

    public function test_pembimbing_can_access_semhas_and_submit_catatan(): void
    {
        $context = $this->createScheduledSemhasContext();

        $this->actingAs($context['pembimbing_utama'])
            ->get(route('dosen.penilaian-tahap.index'))
            ->assertOk()
            ->assertSee('Semhas')
            ->assertSee($context['usulan']->judul);

        $this->actingAs($context['pembimbing_utama'])
            ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'semhas', 'usulan' => $context['usulan']]), [
                'catatan' => 'Catatan pembimbing utama semhas',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penilaian_tahap', [
            'created_from_jadwal_id' => JadwalPendaftaran::query()->where('jenis', 'semhas')->firstOrFail()->id,
            'dosen_id' => $context['pembimbing_utama']->id,
            'peran' => PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            'status' => null,
            'catatan' => 'Catatan pembimbing utama semhas',
        ]);
    }

    public function test_semhas_ditetapkan_penguji_satu_sebagai_minor_atau_major(): void
    {
        $context = $this->createScheduledSemhasContext();
        $tetapkan = fn (string $dosen, string $keputusan) => $this->actingAs($context[$dosen])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'semhas', 'usulan' => $context['usulan']]), ['keputusan' => $keputusan]);

        $tetapkan('penguji_1', 'minor')->assertSessionHasErrors('penilaian');

        foreach (['pembimbing_utama', 'pembimbing_pendamping', 'penguji_2', 'penguji_1'] as $peran) {
            $this->actingAs($context[$peran])
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'semhas', 'usulan' => $context['usulan']]), ['catatan' => "Catatan {$peran}"])
                ->assertRedirect();
        }

        $this->assertSame(0, HasilTahap::query()->where('tahap', 'semhas')->count());

        $tetapkan('penguji_1', 'ulang')->assertSessionHasErrors('keputusan');
        $tetapkan('penguji_2', 'major')->assertSessionHasErrors('hasil');
        $tetapkan('penguji_1', 'major')->assertSessionHasNoErrors()->assertRedirect();

        $hasil = HasilTahap::query()->where('tahap', 'semhas')->sole();
        $jadwal = JadwalPendaftaran::query()->where('jenis', 'semhas')->sole();
        $this->assertSame(['lulus', 'major', '2026-07-03'], [$hasil->status, $hasil->keputusan, $hasil->batas_waktu->toDateString()]);
        $this->assertSame(4, PenilaianTahap::query()->where('is_locked', true)->count());
        $this->assertSame(JadwalPendaftaran::PENILAIAN_SELESAI, $jadwal->status_penilaian);
        $this->assertSame(JadwalPendaftaran::STATUS_SCHEDULED, $jadwal->status);
    }

    private function createScheduledSemhasContext(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSemhasContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.semhas.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-03',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Semhas',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect();

        return $context;
    }

    private function createSemhasContext(): array
    {
        $pembimbingUtama = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Utama Semhas']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Pendamping Semhas']);
        $penguji1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 1 Semhas']);
        $penguji2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 2 Semhas']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Semhas']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021126',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL80',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'KBK semhas',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Penilaian Semhas',
            'deskripsi' => 'Deskripsi usulan semhas',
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

        $this->penuhiPrasyarat($usulan, 'semhas');

        return [
            'mahasiswa' => $mahasiswa,
            'usulan' => $usulan,
            'pembimbing_utama' => $pembimbingUtama,
            'pembimbing_pendamping' => $pembimbingPendamping,
            'penguji_1' => $penguji1,
            'penguji_2' => $penguji2,
        ];
    }
}
