<?php

namespace Tests\Feature\Koordinator;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KoordinatorDosenAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_koordinator_dashboard_shows_dosen_sections_and_actions(): void
    {
        $koordinator = User::factory()->create([
            'role' => 'koordinator',
            'is_active' => true,
        ]);

        $response = $this->actingAs($koordinator)->get(route('koordinator.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Koordinator');
        $response->assertSee('Distribusi Beban Dosen');
        $response->assertSee('Review Usulan');
        $response->assertSee('Riwayat Review');
        $response->assertSee('Validasi Bimbingan');
        $response->assertSee('Manajemen Topik');
        $response->assertSee('Peran Anda Sebagai Dosen');
        $response->assertSee('Review Aktif Anda');
        $response->assertSee('Agenda Personal Dosen');
    }

    public function test_koordinator_can_access_dosen_routes_with_personal_scope(): void
    {
        $koordinator = User::factory()->create([
            'role' => 'koordinator',
            'is_active' => true,
        ]);

        $this->actingAs($koordinator)
            ->get(route('dosen.review.index'))
            ->assertOk()
            ->assertSee('Aktivitas Dosen')
            ->assertSee('Review Usulan')
            ->assertSee('Pending')
            ->assertDontSee('Bimbingan dan Topik');
        $this->actingAs($koordinator)->get(route('dosen.review.history'))->assertOk();
        $this->actingAs($koordinator)->get(route('dosen.jadwal.index'))->assertOk();
        $this->actingAs($koordinator)->get(route('dosen.bimbingan.index'))->assertOk();
        $this->actingAs($koordinator)->get(route('dosen.topik-skripsi.index'))->assertOk();
    }
}
