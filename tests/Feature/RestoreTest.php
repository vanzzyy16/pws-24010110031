<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    private District $district;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $this->province = Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        $this->city = City::create([
            'province_id' => $this->province->id,
            'code' => '52.71',
            'name' => 'Kota Mataram',
        ]);
        $this->district = District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.01',
            'name' => 'Kecamatan Ampenan',
        ]);
    }

    public function test_operator_dan_user_tidak_boleh_restore_city(): void
    {
        $this->city->delete();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertForbidden();

        $this->assertSoftDeleted($this->city);
    }

    public function test_operator_dan_user_tidak_boleh_restore_district(): void
    {
        $this->district->delete();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertForbidden();

        $this->assertSoftDeleted($this->district);
    }

    public function test_admin_bisa_restore_city(): void
    {
        $this->city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.code', '52.71');

        $this->assertDatabaseHas('cities', ['id' => $this->city->id, 'deleted_at' => null]);
    }

    public function test_admin_bisa_restore_district(): void
    {
        $this->district->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.code', '52.71.01');

        $this->assertDatabaseHas('districts', ['id' => $this->district->id, 'deleted_at' => null]);
    }

    public function test_restore_city_ditolak_409_jika_province_masih_terhapus(): void
    {
        $this->city->delete();
        $this->province->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertStatus(409)
            ->assertJson(['message' => 'Province is deleted.']);

        $this->assertSoftDeleted($this->city);
    }

    public function test_restore_district_ditolak_409_jika_city_masih_terhapus(): void
    {
        $this->district->delete();
        $this->city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertStatus(409)
            ->assertJson(['message' => 'City is deleted.']);

        $this->assertSoftDeleted($this->district);
    }

    public function test_restore_data_yang_tidak_ada_dibalas_404(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities/999/restore')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts/999/restore')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);
    }

    public function test_restore_menolak_request_tanpa_token(): void
    {
        $this->city->delete();

        $this->postJson("/api/cities/{$this->city->id}/restore")->assertUnauthorized();
        $this->postJson("/api/districts/{$this->district->id}/restore")->assertUnauthorized();
    }
}
