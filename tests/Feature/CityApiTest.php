<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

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
    }

    public function test_user_bisa_melihat_daftar_city_dan_relasi_province(): void
    {
        City::create(['province_id' => $this->province->id, 'code' => '52.72', 'name' => 'Kota Bima']);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', '52.71')
            ->assertJsonPath('data.0.province.code', 'NTB');
    }

    public function test_daftar_city_dalam_satu_province(): void
    {
        $provinceLain = Province::create(['code' => 'NTT', 'name' => 'Nusa Tenggara Timur']);
        City::create(['province_id' => $provinceLain->id, 'code' => '53.71', 'name' => 'Kota Kupang']);

        $this->actingAs($this->user, 'api')
            ->getJson("/api/provinces/{$this->province->id}/cities")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', '52.71');
    }

    public function test_user_biasa_tidak_boleh_menambah_mengubah_menghapus_city(): void
    {
        $payload = [
            'province_id' => $this->province->id,
            'code' => '52.72',
            'name' => 'Kota Bima',
        ];

        $this->actingAs($this->user, 'api')->postJson('/api/cities', $payload)->assertForbidden();
        $this->actingAs($this->user, 'api')->patchJson("/api/cities/{$this->city->id}", ['name' => 'Lain'])->assertForbidden();
        $this->actingAs($this->user, 'api')->deleteJson("/api/cities/{$this->city->id}")->assertForbidden();

        $this->assertDatabaseMissing('cities', ['code' => '52.72']);
        $this->assertDatabaseHas('cities', ['id' => $this->city->id, 'name' => 'Kota Mataram', 'deleted_at' => null]);
    }

    public function test_admin_dan_operator_mendapat_201_saat_menambah_city(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '52.72',
                'name' => 'Kota Bima',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '52.72');

        $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '52.73',
                'name' => 'Kabupaten Dompu',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('cities', ['code' => '52.72']);
        $this->assertDatabaseHas('cities', ['code' => '52.73']);
    }

    public function test_city_yang_masih_punya_district_tidak_bisa_dihapus(): void
    {
        District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.01',
            'name' => 'Kecamatan Ampenan',
        ]);

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertStatus(409)
            ->assertJson(['message' => 'City still has districts.']);

        $this->assertDatabaseHas('cities', ['id' => $this->city->id, 'deleted_at' => null]);
    }

    public function test_admin_bisa_menghapus_city_tanpa_district(): void
    {
        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertNoContent();

        $this->assertSoftDeleted($this->city);
    }

    public function test_validasi_city_gagal_dibalas_422(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', ['province_id' => 9999, 'code' => '52.71', 'name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['province_id', 'code', 'name']);
    }

    public function test_endpoint_city_menolak_request_tanpa_token(): void
    {
        $this->getJson('/api/cities')->assertUnauthorized();
        $this->getJson("/api/provinces/{$this->province->id}/cities")->assertUnauthorized();
    }
}
