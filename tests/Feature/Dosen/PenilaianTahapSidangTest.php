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

class PenilaianTahapSidangTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    public function test_admin_schedule_creation_generates_four_sidang_evaluators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSidangContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.sidang.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-10',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'ruang' => 'Ruang Sidang',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect(route('admin.penjadwalan.sidang.index'));

        $jadwal = JadwalPendaftaran::query()->where('jenis', 'sidang')->firstOrFail();
        $penilaian = PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->get();

        $this->assertSame(1, $jadwal->attempt_ke);
        $this->assertCount(4, $penilaian);
        $this->assertEqualsCanonicalizing([
            PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            PenilaianTahap::ROLE_PEMBIMBING_PENDAMPING,
            PenilaianTahap::ROLE_PENGUJI_1,
            PenilaianTahap::ROLE_PENGUJI_2,
        ], $penilaian->pluck('peran')->all());
    }

    public function test_all_four_sidang_evaluators_must_submit_before_finalization(): void
    {
        $context = $this->createScheduledSidangContext();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sidang', 'usulan' => $context['usulan']]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sidang', 'usulan' => $context['usulan']]), [
                'keputusan' => 'minor',
                'catatan' => '',
            ])
            ->assertSessionHasErrors('penilaian');
    }

    public function test_sidang_conflict_requires_decision_note_and_failed_first_attempt_locks_old_jadwal(): void
    {
        $context = $this->createScheduledSidangContext();
        $jadwal = JadwalPendaftaran::query()->where('jenis', 'sidang')->firstOrFail();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
            [$context['penguji_1'], 'gagal'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sidang', 'usulan' => $context['usulan']]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sidang', 'usulan' => $context['usulan']]), [
                'keputusan' => 'ulang',
                'catatan' => '',
            ])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sidang', 'usulan' => $context['usulan']]), [
                'keputusan' => 'ulang',
                'catatan' => 'Keputusan sidang percobaan pertama',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('hasil_tahap', [
            'usulan_skripsi_id' => $context['usulan']->id,
            'tahap' => 'sidang',
            'status' => 'gagal',
            'percobaan_ke' => 1,
        ]);

        $jadwal->refresh();
        $this->assertSame(4, PenilaianTahap::query()->count());
        $this->assertSame(4, PenilaianTahap::query()->whereNotNull('submitted_at')->count());
        $this->assertSame(4, PenilaianTahap::query()->where('is_locked', true)->count());
        $this->assertSame(JadwalPendaftaran::STATUS_SCHEDULED, $jadwal->status);
        $this->assertSame(JadwalPendaftaran::PENILAIAN_SELESAI, $jadwal->status_penilaian);

        $this->actingAs($context['pembimbing_utama'])
            ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwal->id]), [
                'status' => 'gagal',
                'catatan' => 'Mencoba submit ulang',
            ])
            ->assertForbidden();
    }

    public function test_admin_reschedule_creates_new_sidang_jadwal_and_new_penilaian_set(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createScheduledSidangContext();
        $jadwalPertama = JadwalPendaftaran::query()->where('jenis', 'sidang')->firstOrFail();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
            [$context['penguji_1'], 'gagal'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwalPertama->id]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwalPertama->id]), [
                'keputusan' => 'ulang',
                'catatan' => 'Keputusan sidang percobaan pertama',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.penjadwalan.sidang.edit', $context['mahasiswa']))
            ->assertForbidden();

        $this->setujuiSemuaBerkas($context['usulan'], 'sidang');

        $this->get(route('admin.penjadwalan.sidang.index'))->assertOk()->assertSee($context['mahasiswa']->npm);

        $this->actingAs($admin)->post(route('admin.penjadwalan.sidang.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-17',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Sidang 2',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect(route('admin.penjadwalan.sidang.index'));

        $this->assertSame(2, JadwalPendaftaran::query()->where('jenis', 'sidang')->count());
        $this->assertDatabaseHas('jadwal_pendaftaran', [
            'id' => $jadwalPertama->id,
            'attempt_ke' => 1,
            'status' => JadwalPendaftaran::STATUS_SCHEDULED,
        ]);
        $this->assertDatabaseHas('jadwal_pendaftaran', [
            'mahasiswa_id' => $context['mahasiswa']->id,
            'usulan_skripsi_id' => $context['usulan']->id,
            'jenis' => 'sidang',
            'attempt_ke' => 2,
            'status' => JadwalPendaftaran::STATUS_DONE,
        ]);
        $this->assertSame(8, PenilaianTahap::query()->count());
    }

    public function test_mahasiswa_diminta_mendaftar_kembali_setelah_sidang_ulang(): void
    {
        $context = $this->createScheduledSidangContext();
        $jadwal = JadwalPendaftaran::query()->where('jenis', 'sidang')->firstOrFail();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
            [$context['penguji_1'], 'gagal'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwal->id]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwal->id]), [
                'keputusan' => 'ulang',
                'catatan' => 'Keputusan sidang percobaan pertama',
            ])
            ->assertRedirect();

        $this->actingAs($context['usulan']->mahasiswa->user)
            ->get(route('mahasiswa.pendaftaran.sidang.status'))
            ->assertOk()
            ->assertSee('Daftar kembali dengan mengunggah ulang semua berkas')
            ->assertSee('percobaan ke-1', false);
    }

    public function test_dosen_can_see_separate_sidang_attempt_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createScheduledSidangContext();
        $jadwalPertama = JadwalPendaftaran::query()->where('jenis', 'sidang')->firstOrFail();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
            [$context['penguji_1'], 'gagal'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwalPertama->id]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'sidang', 'usulan' => $context['usulan'], 'jadwal' => $jadwalPertama->id]), [
                'keputusan' => 'ulang',
                'catatan' => 'Keputusan sidang percobaan pertama',
            ])
            ->assertRedirect();

        $this->setujuiSemuaBerkas($context['usulan'], 'sidang');
        $this->actingAs($admin)->post(route('admin.penjadwalan.sidang.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-17',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Sidang 2',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect();

        $response = $this->actingAs($context['penguji_1'])
            ->get(route('dosen.penilaian-tahap.index'));

        $response->assertOk()
            ->assertSee('Percobaan ke-1')
            ->assertSee('Percobaan ke-2');
    }

    private function createScheduledSidangContext(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createSidangContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.sidang.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-10',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'ruang' => 'Ruang Sidang',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect();

        return $context;
    }

    private function createSidangContext(): array
    {
        $pembimbingUtama = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Utama Sidang']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Pendamping Sidang']);
        $penguji1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 1 Sidang']);
        $penguji2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 2 Sidang']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Sidang']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021124',
            'angkatan' => '2021',
            'jalur' => 'reguler',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL78',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'KBK sidang',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Penilaian Sidang',
            'deskripsi' => 'Deskripsi usulan sidang',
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

        $this->penuhiPrasyarat($usulan, 'sidang');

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
