<?php

namespace Tests\Feature;

use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProvinceApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);

        Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        Province::create(['code' => 'NTT', 'name' => 'Nusa Tenggara Timur']);
    }

    public function test_user_bisa_melihat_daftar_province(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson('/api/provinces')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'NTB');
    }

    public function test_detail_yang_tidak_ada_dibalas_404(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson('/api/provinces/999')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);
    }

    public function test_user_biasa_tidak_boleh_menambah_province(): void
    {
        $this->actingAs($this->user, 'api')
            ->postJson('/api/provinces', ['code' => 'BLI', 'name' => 'Bali'])
            ->assertForbidden();

        $this->assertDatabaseMissing('provinces', ['code' => 'BLI']);
    }

    public function test_admin_bisa_menambah_province(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'BLI', 'name' => 'Bali'])
            ->assertCreated()
            ->assertJsonPath('data.code', 'BLI');

        $this->assertDatabaseHas('provinces', ['code' => 'BLI', 'name' => 'Bali']);
    }

    public function test_validasi_gagal_dibalas_422(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'NTB', 'name' => 'Duplikat'])
            ->assertJsonValidationErrors(['code']);
    }

    public function test_put_wajib_lengkap_patch_boleh_sebagian(): void
    {
        $province = Province::where('code', 'NTB')->first();

        $this->actingAs($this->admin, 'api')
            ->putJson("/api/provinces/{$province->id}", ['name' => 'NTB Baru'])
            ->assertJsonValidationErrors(['code']);

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/provinces/{$province->id}", ['name' => 'NTB Baru'])
            ->assertOk()
            ->assertJsonPath('data.code', 'NTB')
            ->assertJsonPath('data.name', 'NTB Baru');
    }

    public function test_admin_bisa_menghapus_province(): void
    {
        $province = Province::where('code', 'NTT')->first();

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$province->id}")
            ->assertNoContent();

        $this->assertSoftDeleted($province);
    }
}
