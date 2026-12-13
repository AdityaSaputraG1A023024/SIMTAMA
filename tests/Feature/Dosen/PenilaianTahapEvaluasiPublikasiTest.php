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
use Tests\Concerns\MemenuhiPrasyaratTahap;
use Tests\TestCase;

class PenilaianTahapEvaluasiPublikasiTest extends TestCase
{
    use MemenuhiPrasyaratTahap;
    use RefreshDatabase;

    public function test_admin_index_only_lists_students_ready_for_evaluasi_publikasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createEvaluasiPublikasiContext();

        $response = $this->actingAs($admin)->get(route('admin.penjadwalan.evaluasi-publikasi.index'));
        $response->assertOk();
        $this->assertTrue($response->viewData('mahasiswaList')->contains('id', $context['mahasiswa']->id));

        $berkas = BerkasMahasiswa::query()
            ->where('usulan_skripsi_id', $context['usulan']->id)
            ->firstOrFail();
        $berkas->delete();

        $response = $this->get(route('admin.penjadwalan.evaluasi-publikasi.index'));
        $this->assertFalse($response->viewData('mahasiswaList')->contains('id', $context['mahasiswa']->id));

        $this->setujuiSemuaBerkas($context['usulan'], 'evaluasi_publikasi');

        HasilTahap::query()
            ->where('usulan_skripsi_id', $context['usulan']->id)
            ->where('tahap', 'sempro')
            ->delete();

        $response = $this->get(route('admin.penjadwalan.evaluasi-publikasi.index'));
        $this->assertFalse($response->viewData('mahasiswaList')->contains('id', $context['mahasiswa']->id));
    }

    public function test_admin_schedule_creation_generates_four_evaluasi_publikasi_evaluators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createEvaluasiPublikasiContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.evaluasi-publikasi.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-15',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'ruang' => 'Ruang Evaluasi',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect(route('admin.penjadwalan.evaluasi-publikasi.index'));

        $jadwal = JadwalPendaftaran::query()->where('jenis', 'evaluasi_publikasi')->firstOrFail();
        $penilaian = PenilaianTahap::query()
            ->where('created_from_jadwal_id', $jadwal->id)
            ->get();

        $this->assertCount(4, $penilaian);
        $this->assertEqualsCanonicalizing([
            PenilaianTahap::ROLE_PEMBIMBING_UTAMA,
            PenilaianTahap::ROLE_PEMBIMBING_PENDAMPING,
            PenilaianTahap::ROLE_PENGUJI_1,
            PenilaianTahap::ROLE_PENGUJI_2,
        ], $penilaian->pluck('peran')->all());
    }

    public function test_hasil_ulang_mengunci_percobaan_pertama_tanpa_membatalkan_usulan(): void
    {
        $context = $this->createScheduledEvaluasiPublikasiContext();

        foreach ([
            [$context['pembimbing_utama'], 'lulus'],
            [$context['pembimbing_pendamping'], 'gagal'],
            [$context['penguji_2'], 'lulus'],
            [$context['penguji_1'], 'gagal'],
        ] as [$dosen, $status]) {
            $this->actingAs($dosen)
                ->put(route('dosen.penilaian-tahap.update', ['tahap' => 'evaluasi_publikasi', 'usulan' => $context['usulan']]), [
                    'status' => $status,
                    'catatan' => 'Catatan ' . $dosen->name,
                ])
                ->assertRedirect();
        }

        $this->actingAs($context['penguji_1'])
            ->post(route('dosen.hasil-tahap.store', ['tahap' => 'evaluasi_publikasi', 'usulan' => $context['usulan']]), [
                'keputusan' => 'ulang',
                'catatan' => 'Sidang publikasi percobaan pertama',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('hasil_tahap', [
            'usulan_skripsi_id' => $context['usulan']->id,
            'tahap' => 'evaluasi_publikasi',
            'status' => 'gagal',
            'percobaan_ke' => 1,
        ]);

        $this->assertTrue($context['usulan']->fresh()->is_active);
        $this->assertSame(4, PenilaianTahap::query()->where('is_locked', true)->count());

        $this->get(route('dosen.penilaian-tahap.index'))->assertOk()->assertSee('Ulang');
    }

    private function createScheduledEvaluasiPublikasiContext(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $context = $this->createEvaluasiPublikasiContext();

        $this->actingAs($admin)->post(route('admin.penjadwalan.evaluasi-publikasi.update', $context['mahasiswa']), [
            'tanggal' => '2026-05-15',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'ruang' => 'Ruang Evaluasi',
            'status' => JadwalPendaftaran::STATUS_DONE,
        ])->assertRedirect();

        return $context;
    }

    private function createEvaluasiPublikasiContext(): array
    {
        $pembimbingUtama = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Utama Evaluasi']);
        $pembimbingPendamping = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Pendamping Evaluasi']);
        $penguji1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 1 Evaluasi']);
        $penguji2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji 2 Evaluasi']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Evaluasi']);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'npm' => 'G1A021125',
            'angkatan' => '2021',
            'jalur' => 'publikasi',
            'jalur_selected_at' => now(),
        ]);

        $kbk = KBK::create([
            'kode' => 'RPL79',
            'nama' => 'Rekayasa Perangkat Lunak',
            'deskripsi' => 'KBK sidang publikasi',
        ]);

        $usulan = UsulanSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Sistem Penilaian Sidang Publikasi',
            'deskripsi' => 'Deskripsi usulan sidang publikasi',
            'kbk_id' => $kbk->id,
            'jalur' => 'publikasi',
            'status' => 'approved',
            'submitted_at' => now()->subDays(10),
            'approved_at' => now()->subDays(7),
            'pembimbing_utama_id' => $pembimbingUtama->id,
            'pembimbing_pendamping_id' => $pembimbingPendamping->id,
            'penguji_1_id' => $penguji1->id,
            'penguji_2_id' => $penguji2->id,
        ]);

        $this->penuhiPrasyarat($usulan, 'evaluasi_publikasi');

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
