<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\CitySeeder;
use Database\Seeders\DistrictSeeder;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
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
            'name' => 'Mataram',
        ]);
    }

    public function test_city_created_tercatat_dengan_semua_kolom(): void
    {
        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '52.72',
                'name' => 'Kota Bima',
            ])
            ->assertCreated();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.created', $lines[0]['message']);

        $context = $lines[0]['context'];
        $this->assertSame($this->admin->id, $context['user_id']);
        $this->assertEqualsCanonicalizing(['province_id', 'code', 'name'], array_keys($context['changes']));
        $this->assertEquals(['old' => null, 'new' => '52.72'], $context['changes']['code']);
        $this->assertEquals(['old' => null, 'new' => 'Kota Bima'], $context['changes']['name']);
        $this->assertEquals(['old' => null, 'new' => $this->province->id], $context['changes']['province_id']);
    }

    public function test_city_updated_hanya_mencatat_kolom_yang_berubah(): void
    {
        $log = $this->captureLog('audit');

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/cities/{$this->city->id}", ['name' => 'Kota Mataram'])
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.updated', $lines[0]['message']);

        $context = $lines[0]['context'];
        $this->assertSame($this->operator->id, $context['user_id']);
        $this->assertSame($this->city->id, $context['id']);
        $this->assertSame(['name' => ['old' => 'Mataram', 'new' => 'Kota Mataram']], $context['changes']);
    }

    public function test_city_deleted_mencatat_semua_kolom_dengan_new_null(): void
    {
        $city = City::create([
            'province_id' => $this->province->id,
            'code' => '52.72',
            'name' => 'Kota Bima',
        ]);

        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/cities/{$city->id}")
            ->assertNoContent();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.deleted', $lines[0]['message']);

        $context = $lines[0]['context'];
        $this->assertSame($this->admin->id, $context['user_id']);
        $this->assertSame($city->id, $context['id']);
        $this->assertEqualsCanonicalizing(['province_id', 'code', 'name'], array_keys($context['changes']));
        $this->assertEquals(['old' => '52.72', 'new' => null], $context['changes']['code']);
        $this->assertEquals(['old' => 'Kota Bima', 'new' => null], $context['changes']['name']);
    }

    public function test_province_created_updated_deleted_tercatat(): void
    {
        $log = $this->captureLog('audit');

        $id = $this->actingAs($this->admin, 'api')
            ->postJson('/api/provinces', ['code' => 'NTT', 'name' => 'Nusa Tenggara Timur'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/provinces/{$id}", ['name' => 'Nusa Tenggara Timur Baru'])
            ->assertOk();

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$id}")
            ->assertNoContent();

        $lines = $this->logLines($log);
        $this->assertCount(3, $lines);
        $this->assertSame('province.created', $lines[0]['message']);
        $this->assertSame('province.updated', $lines[1]['message']);
        $this->assertSame('province.deleted', $lines[2]['message']);

        $this->assertEquals(['old' => null, 'new' => 'NTT'], $lines[0]['context']['changes']['code']);
        $this->assertSame(
            ['name' => ['old' => 'Nusa Tenggara Timur', 'new' => 'Nusa Tenggara Timur Baru']],
            $lines[1]['context']['changes']
        );
        $this->assertEquals(['old' => 'Nusa Tenggara Timur Baru', 'new' => null], $lines[2]['context']['changes']['name']);
        $this->assertSame($this->admin->id, $lines[1]['context']['user_id']);
    }

    public function test_district_created_updated_deleted_tercatat(): void
    {
        $log = $this->captureLog('audit');

        $id = $this->actingAs($this->admin, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '52.71.01',
                'name' => 'Kecamatan Ampenan',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->admin, 'api')
            ->patchJson("/api/districts/{$id}", ['name' => 'Kecamatan Ampenan Baru'])
            ->assertOk();

        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/districts/{$id}")
            ->assertNoContent();

        $lines = $this->logLines($log);
        $this->assertCount(3, $lines);
        $this->assertSame('district.created', $lines[0]['message']);
        $this->assertSame('district.updated', $lines[1]['message']);
        $this->assertSame('district.deleted', $lines[2]['message']);

        $this->assertEquals(['old' => null, 'new' => $this->city->id], $lines[0]['context']['changes']['city_id']);
        $this->assertSame(
            ['name' => ['old' => 'Kecamatan Ampenan', 'new' => 'Kecamatan Ampenan Baru']],
            $lines[1]['context']['changes']
        );
        $this->assertEquals(['old' => 'Kecamatan Ampenan Baru', 'new' => null], $lines[2]['context']['changes']['name']);
    }

    public function test_restore_city_menulis_tepat_satu_baris_restored(): void
    {
        $this->city->delete();

        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.restored', $lines[0]['message']);

        $changes = $lines[0]['context']['changes'];
        $this->assertEqualsCanonicalizing(['province_id', 'code', 'name'], array_keys($changes));
        $this->assertEquals(['old' => null, 'new' => '52.71'], $changes['code']);
        $this->assertEquals(['old' => null, 'new' => 'Mataram'], $changes['name']);
    }

    public function test_restore_district_menulis_tepat_satu_baris_restored(): void
    {
        $district = District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.01',
            'name' => 'Kecamatan Ampenan',
        ]);
        $district->delete();

        $log = $this->captureLog('audit');

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('district.restored', $lines[0]['message']);
        $this->assertEquals(['old' => null, 'new' => '52.71.01'], $lines[0]['context']['changes']['code']);
    }

    public function test_request_yang_ditolak_tidak_menulis_audit_log(): void
    {
        $log = $this->captureLog('audit');

        // 403: user biasa tidak boleh menambah city
        $this->actingAs($this->user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '52.72',
                'name' => 'Kota Bima',
            ])
            ->assertForbidden();

        // 422: validasi gagal
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', ['province_id' => 9999, 'code' => '', 'name' => ''])
            ->assertUnprocessable();

        // 409: province masih punya city
        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$this->province->id}")
            ->assertStatus(409);

        $this->assertCount(0, $this->logLines($log));
    }

    public function test_seeder_tidak_menulis_audit_log(): void
    {
        $log = $this->captureLog('audit');

        // kosongkan data dari setUp supaya seeder bisa jalan dari nol
        District::query()->forceDelete();
        City::query()->forceDelete();
        Province::withTrashed()->forceDelete();

        $this->seed(ProvinceSeeder::class);
        $this->seed(CitySeeder::class);
        $this->seed(DistrictSeeder::class);

        $this->assertCount(0, $this->logLines($log));
    }

    public function test_audit_log_memuat_request_id_yang_sama_dengan_header(): void
    {
        $log = $this->captureLog('audit');

        $response = $this->actingAs($this->admin, 'api')
            ->patchJson("/api/cities/{$this->city->id}", ['name' => 'Kota Mataram'])
            ->assertOk();

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame($response->headers->get('X-Request-Id'), $lines[0]['extra']['request_id']);
    }

    public function test_perubahan_di_luar_request_mencatat_user_id_null(): void
    {
        $log = $this->captureLog('audit');

        // seperti perubahan lewat php artisan tinker: tidak ada user yang login
        $this->city->update(['name' => 'Kota Mataram']);

        $lines = $this->logLines($log);
        $this->assertCount(1, $lines);
        $this->assertSame('city.updated', $lines[0]['message']);
        $this->assertNull($lines[0]['context']['user_id']);
    }
}
