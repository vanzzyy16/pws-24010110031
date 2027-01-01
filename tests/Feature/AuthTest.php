<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(): User
    {
        return User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'user123',
        ]);
    }

    public function test_login_berhasil_mengembalikan_token(): void
    {
        $this->buatUser();

        $response = $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'user123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in'])
            ->assertJsonPath('token_type', 'bearer');
    }

    public function test_email_salah_dan_password_salah_dibalas_sama(): void
    {
        $this->buatUser();

        $emailSalah = $this->postJson('/api/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'user123',
        ]);
        $passwordSalah = $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'salah',
        ]);

        $emailSalah->assertUnauthorized();
        $passwordSalah->assertUnauthorized();
        $this->assertSame($emailSalah->json(), $passwordSalah->json());
    }

    public function test_endpoint_terlindungi_menolak_request_tanpa_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/provinces')->assertUnauthorized();
    }

    public function test_token_tidak_berlaku_setelah_logout(): void
    {
        $this->buatUser();

        $token = $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'user123',
        ])->json('access_token');

        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }
}
