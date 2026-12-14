<?php

namespace Tests\Feature;

use Cotton\Jwt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_token_can_update_stock_but_cannot_read_admin_logs(): void
    {
        $this->getJson('/api/sync-log')->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
        $this->withToken(Jwt::user(1, 'staf'))->getJson('/api/sync-log')->assertForbidden();
        $this->putJson('/api/stock/KAOS-01', ['available' => 28])->assertForbidden();
        $this->withToken(Jwt::forJubelio())->putJson('/api/stock/KAOS-01', ['available' => 28])->assertOk();
        $this->getJson('/api/sync-log')->assertUnauthorized();
        $this->withToken(Jwt::user(2, 'admin'))->getJson('/api/sync-log')
            ->assertOk()->assertJsonPath('stocks.0.available', 28);
    }
}
