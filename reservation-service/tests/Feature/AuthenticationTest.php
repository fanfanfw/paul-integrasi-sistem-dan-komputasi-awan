<?php

namespace Tests\Feature;

use App\Models\User;
use Cotton\Jwt;
use Firebase\JWT\JWT as Library;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_demo_password_is_bcrypt_and_logout_revokes_only_the_active_token(): void
    {
        $account = User::where('email', 'admin@demo')->firstOrFail();
        $this->assertSame('bcrypt', password_get_info($account->password)['algoName']);
        $token = $this->postJson('/api/login', ['email' => 'admin@demo', 'password' => 'Cotton-Demo-2026!'])
            ->assertOk()->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('token_type', 'Bearer')->assertJsonPath('expires_in', 3600)
            ->assertJsonMissingPath('user.password')->json('access_token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', 'admin@demo');
        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/reservations')->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('detail', 'Sesi sudah ditutup');
        $this->withToken(Jwt::user($account->id, 'admin'))->getJson('/api/me')->assertOk();
    }

    public function test_bad_credentials_and_missing_or_invalid_tokens_return_problem_details(): void
    {
        $this->postJson('/api/login', ['email' => 'staf@demo', 'password' => 'salah'])
            ->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('detail', 'Email atau password salah')->assertJsonMissingPath('access_token');
        $this->getJson('/api/reservations')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
        $this->withToken('e2JhZH0.YmFk.invalid')->getJson('/api/me')->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('detail', 'Token tidak valid');
    }

    public function test_expired_token_returns_401(): void
    {
        $account = User::where('email', 'staf@demo')->firstOrFail();
        $token = Jwt::user($account->id, 'staf');
        Library::$timestamp = time() + Jwt::TTL;
        try {
            $this->withToken($token)->getJson('/api/reservations')->assertUnauthorized()
                ->assertHeader('Content-Type', 'application/problem+json')
                ->assertJsonPath('detail', 'Sesi kedaluwarsa. Silakan masuk kembali.');
        } finally {
            Library::$timestamp = null;
        }
    }
}
