<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictApiTest extends TestCase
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

    public function test_user_bisa_melihat_daftar_district_dan_relasi_city(): void
    {
        District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.02',
            'name' => 'Kecamatan Cakranegara',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/districts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', '52.71.01')
            ->assertJsonPath('data.0.city.code', '52.71')
            ->assertJsonPath('data.0.city.province.code', 'NTB');
    }

    public function test_daftar_district_dalam_satu_city(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$this->city->id}/districts")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', '52.71.01');
    }

    public function test_user_biasa_tidak_boleh_menambah_mengubah_menghapus_district(): void
    {
        $payload = [
            'city_id' => $this->city->id,
            'code' => '52.71.02',
            'name' => 'Kecamatan Cakranegara',
        ];

        $this->actingAs($this->user, 'api')->postJson('/api/districts', $payload)->assertForbidden();
        $this->actingAs($this->user, 'api')->patchJson("/api/districts/{$this->district->id}", ['name' => 'Lain'])->assertForbidden();
        $this->actingAs($this->user, 'api')->deleteJson("/api/districts/{$this->district->id}")->assertForbidden();

        $this->assertDatabaseMissing('districts', ['code' => '52.71.02']);
        $this->assertDatabaseHas('districts', ['id' => $this->district->id, 'name' => 'Kecamatan Ampenan', 'deleted_at' => null]);
    }

    public function test_operator_mendapat_201_saat_menambah_district(): void
    {
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '52.71.02',
                'name' => 'Kecamatan Cakranegara',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '52.71.02');

        $this->assertDatabaseHas('districts', ['code' => '52.71.02']);
    }

    public function test_admin_bisa_menghapus_district(): void
    {
        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/districts/{$this->district->id}")
            ->assertNoContent();

        $this->assertSoftDeleted($this->district);
    }

    public function test_endpoint_district_menolak_request_tanpa_token(): void
    {
        $this->getJson('/api/districts')->assertUnauthorized();
        $this->getJson("/api/cities/{$this->city->id}/districts")->assertUnauthorized();
    }
}
