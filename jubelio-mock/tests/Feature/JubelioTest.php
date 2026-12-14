<?php

namespace Tests\Feature;

use Cotton\Jwt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JubelioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withToken(Jwt::user(1, 'admin'));
    }

    public function test_updates_latest_stock_and_shows_sync_logs(): void
    {
        $this->getJson('/api/sync-log')->assertOk()->assertJsonCount(0, 'stocks');
        $this->putJson('/api/stock/KAOS-01', ['available' => 28])
            ->assertOk()->assertExactJson(['sku' => 'KAOS-01', 'available' => 28]);
        $this->putJson('/api/stock/KAOS-01', ['available' => 30])->assertOk();
        $this->assertDatabaseCount('marketplace_stock', 1);
        $this->assertDatabaseHas('marketplace_stock', ['sku' => 'KAOS-01', 'available' => 30]);
        $this->assertDatabaseCount('sync_logs', 2);

        $this->getJson('/api/sync-log')->assertOk()
            ->assertJsonPath('stocks.0.sku', 'KAOS-01')->assertJsonPath('stocks.0.available', 30)
            ->assertJsonPath('logs.1.available', 28);
    }

    public function test_invalid_payload_does_not_alter_stock(): void
    {
        $this->putJson('/api/stock/KAOS-01', ['available' => 'dua'])
            ->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
        $this->assertDatabaseCount('marketplace_stock', 0);
        $this->assertDatabaseCount('sync_logs', 0);
    }
}
