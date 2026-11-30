<?php

namespace Tests\Feature\Dosen;

use App\Models\BerkasMahasiswa;
use App\Models\HasilTahap;
use App\Models\JadwalPendaftaran;
use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\PenilaianTahap;
use App\Models\User;
use App\Models\UsulanSkripsi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianTahapSemhasTest extends TestCase
{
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

        $jadwal = JadwalPendaftaran::query()->firstOrFail();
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
            'created_from_jadwal_id' => JadwalPendaftaran::query()->firstOrFail()->id,
            'dosen_id' => $context['pembimbing_utama']->id,
            'peran' => PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            'status' => null,
            'catatan' => 'Catatan pembimbing utama semhas',
        ]);
    }

    public function test_semhas_auto_finalizes_after_all_four_submit(): void
    {
        $context = $this->createScheduledSemhasContext();

        foreach ([
            $context['pembimbing_utama'],
            $context['pembimbing_pendamping'],
            $context['penguji_2'],
        ] as $dosen) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'semhas', 'usulan' => $context['usulan']]), [
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->assertSame(0, HasilTahap::query()->where('tahap', 'semhas')->count());
        $this->assertSame(0, PenilaianTahap::query()->where('is_locked', true)->count());

        $this->actingAs($context['penguji_1'])
            ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'semhas', 'usulan' => $context['usulan']]), [
                'catatan' => 'Catatan Penguji 1 Semhas',
            ])
            ->assertRedirect();

        $jadwal = JadwalPendaftaran::query()->firstOrFail()->fresh();

        $this->assertDatabaseHas('hasil_tahap', [
            'usulan_skripsi_id' => $context['usulan']->id,
            'tahap' => 'semhas',
            'status' => 'lulus',
            'ditentukan_oleh' => $context['penguji_1']->id,
        ]);
        $this->assertSame(4, PenilaianTahap::query()->where('is_locked', true)->count());
        $this->assertSame(JadwalPendaftaran::PENILAIAN_SELESAI, $jadwal->status_penilaian);
        $this->assertSame(JadwalPendaftaran::STATUS_SCHEDULED, $jadwal->status);
    }

    public function test_semhas_manual_finalization_is_blocked_after_auto_flow(): void
    {
        $context = $this->createScheduledSemhasContext();

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'semhas', 'usulan' => $context['usulan']]), [
                'catatan' => 'Tidak boleh manual',
            ])
            ->assertForbidden();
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

        BerkasMahasiswa::create([
            'mahasiswa_id' => $mahasiswa->id,
            'usulan_skripsi_id' => $usulan->id,
            'jenis_berkas' => 'semhas',
            'nama_berkas' => 'Berkas Semhas',
            'file_path' => 'semhas/test.pdf',
            'file_name' => 'test.pdf',
            'file_size' => 512,
            'status' => 'approved',
            'uploaded_at' => now(),
        ]);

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
