<?php

namespace Tests\Feature;

use App\Models\Informasi;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_latest_informasi_and_public_pengumuman(): void
    {
        $admin = User::create([
            'name' => 'Admin SIMTAMA',
            'username' => 'admin001',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $informasi = Informasi::create([
            'judul' => 'Syarat Seminar Proposal',
            'isi' => 'Informasi syarat seminar proposal.',
            'kategori' => 'syarat',
            'created_by' => $admin->id,
        ]);

        $publicPengumuman = Pengumuman::create([
            'judul' => 'Pengumuman Publik',
            'isi' => 'Isi pengumuman publik.',
            'is_public' => true,
            'created_by' => $admin->id,
        ]);

        Pengumuman::create([
            'judul' => 'Pengumuman Internal',
            'isi' => 'Tidak boleh tampil di landing.',
            'is_public' => false,
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('Info dan Syarat');
        $response->assertSee('Pengumuman');
        $response->assertSee($informasi->judul);
        $response->assertSee($publicPengumuman->judul);
        $response->assertDontSee('Pengumuman Internal');
    }

    public function test_guest_can_open_public_informasi_pages(): void
    {
        $admin = User::create([
            'name' => 'Admin SIMTAMA',
            'username' => 'admin001',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $informasi = Informasi::create([
            'judul' => 'Info Akademik',
            'isi' => 'Isi informasi akademik.',
            'kategori' => 'info',
            'created_by' => $admin->id,
        ]);

        $this->get(route('public.informasi.index'))
            ->assertOk()
            ->assertSee($informasi->judul);

        $this->get(route('public.informasi.show', $informasi))
            ->assertOk()
            ->assertSee($informasi->judul)
            ->assertSee($informasi->isi);
    }

    public function test_guest_can_only_open_public_pengumuman(): void
    {
        $admin = User::create([
            'name' => 'Admin SIMTAMA',
            'username' => 'admin001',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $publicPengumuman = Pengumuman::create([
            'judul' => 'Pengumuman Terbuka',
            'isi' => 'Isi pengumuman terbuka.',
            'is_public' => true,
            'created_by' => $admin->id,
        ]);

        $privatePengumuman = Pengumuman::create([
            'judul' => 'Pengumuman Rahasia',
            'isi' => 'Tidak boleh diakses guest.',
            'is_public' => false,
            'created_by' => $admin->id,
        ]);

        $this->get(route('public.pengumuman.index'))
            ->assertOk()
            ->assertSee($publicPengumuman->judul)
            ->assertDontSee($privatePengumuman->judul);

        $this->get(route('public.pengumuman.show', $publicPengumuman))
            ->assertOk()
            ->assertSee($publicPengumuman->judul);

        $this->get(route('public.pengumuman.show', $privatePengumuman))
            ->assertNotFound();
    }
}
