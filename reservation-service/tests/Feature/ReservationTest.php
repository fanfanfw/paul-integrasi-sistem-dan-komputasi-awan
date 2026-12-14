<?php

namespace Tests\Feature;

use App\Models\User;
use Cotton\Jwt;
use Cotton\Outbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['sku' => 'KAOS-01', 'qty' => 2, 'reseller_name' => 'Reseller Demo'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withToken(Jwt::user(User::factory()->create(['role' => 'admin'])->id, 'admin'));
        Http::preventStrayRequests();
    }

    public function test_creates_a_keep_and_allows_payment_only_once(): void
    {
        $publisher = $this->spy(Outbox::class);
        Http::fake(['http://inventory-service/api/stock/KAOS-01' => Http::response(['available' => 30])]);

        $id = $this->postJson('/api/reservations', self::INPUT)
            ->assertCreated()->assertJsonPath('status', 'reserved')->json('id');
        $this->getJson('/api/reservations')->assertOk()->assertJsonPath('0.id', $id);
        $this->patchJson("/api/reservations/$id/pay")->assertOk()->assertJsonPath('status', 'paid');
        $this->patchJson("/api/reservations/$id/pay")->assertConflict();

        Http::assertSentCount(1);
        $payload = self::INPUT + ['reservation_id' => $id];
        $publisher->shouldHaveReceived('event')->with('reservation.created', \Mockery::subset($payload))->once();
        $publisher->shouldHaveReceived('event')->with('reservation.paid', \Mockery::subset($payload))->once();
    }

    public function test_cancels_an_active_keep_and_expires_an_overdue_keep(): void
    {
        $publisher = $this->spy(Outbox::class);
        Http::fake(['http://inventory-service/api/stock/KAOS-01' => Http::response(['available' => 30])]);
        $cancelId = $this->postJson('/api/reservations', self::INPUT)->assertCreated()->json('id');
        $expireId = $this->postJson('/api/reservations', self::INPUT)->assertCreated()->json('id');
        $this->patchJson("/api/reservations/$cancelId/cancel")->assertOk()->assertJsonPath('status', 'cancelled');

        $this->travel(3)->days();
        $this->patchJson("/api/reservations/$expireId/pay")->assertConflict();
        $this->artisan('reservations:expire')->expectsOutput('Reservasi kedaluwarsa: 1')->assertSuccessful();
        $this->artisan('reservations:expire')->expectsOutput('Reservasi kedaluwarsa: 0')->assertSuccessful();
        $this->assertDatabaseHas('reservations', ['id' => $expireId, 'status' => 'expired']);
        $publisher->shouldHaveReceived('event')->with('reservation.cancelled', \Mockery::type('array'))->once();
        $publisher->shouldHaveReceived('event')->with('reservation.expired', \Mockery::type('array'))->once();
    }

    public function test_rejects_keep_if_stock_is_insufficient(): void
    {
        Http::fake(['http://inventory-service/api/stock/KAOS-01' => Http::response(['available' => 1])]);

        $this->postJson('/api/reservations', self::INPUT)
            ->assertConflict()->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'about:blank', 'title' => 'Conflict', 'status' => 409,
                'detail' => 'Stok tidak cukup', 'instance' => '/api/reservations',
            ]);
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('integration_outbox', 0);
    }

    public function test_returns_problem_details_for_unknown_stock_invalid_input_and_unavailable_inventory(): void
    {
        Http::fake(['http://inventory-service/api/stock/KAOS-01' => Http::sequence()->pushStatus(404)->pushStatus(503)]);

        $this->postJson('/api/reservations', ['qty' => 0] + self::INPUT)
            ->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
        $this->postJson('/api/reservations', self::INPUT)
            ->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
        $this->postJson('/api/reservations', self::INPUT)
            ->assertServiceUnavailable()->assertHeader('Content-Type', 'application/problem+json');
        $this->patchJson('/api/reservations/999/pay')
            ->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
        Http::assertSentCount(2);
    }
}
