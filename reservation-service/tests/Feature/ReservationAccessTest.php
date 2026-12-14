<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use Cotton\Jwt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReservationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_creates_owned_keep_and_admin_can_filter_the_book_by_date(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $legacy = Reservation::create([
            'sku' => 'KAOS-02', 'qty' => 1, 'reseller_name' => 'Keep CP1',
            'status' => 'reserved', 'expires_at' => now()->addDays(3),
        ]);
        $token = Jwt::user($staff->id, 'staf');
        Http::preventStrayRequests();
        Http::fake(['http://inventory-service/api/stock/KAOS-01' => Http::response(['available' => 30])]);
        $keep = $this->withToken($token)->postJson('/api/reservations', [
            'sku' => 'KAOS-01', 'qty' => 2, 'reseller_name' => 'Reseller CP2', 'user_id' => $admin->id,
        ])->assertCreated()->json('id');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.$token));
        $this->assertDatabaseHas('reservations', ['id' => $keep, 'user_id' => $staff->id]);
        $this->assertDatabaseHas('integration_outbox', ['topic' => 'reservation.created']);
        $this->getJson('/api/reservations')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $keep);
        $this->getJson("/api/reservations/$keep")->assertOk();
        $this->getJson("/api/reservations/{$legacy->id}")->assertNotFound();
        $this->patchJson("/api/reservations/$keep/pay")->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json');

        $this->withToken(Jwt::user($admin->id, 'admin'))->getJson('/api/reservations')->assertJsonCount(2);
        $today = now()->toDateString();
        $this->getJson("/api/reservations?from=$today&to=$today")->assertOk()->assertJsonCount(2);
        $this->getJson('/api/reservations?to=2000-01-01')->assertOk()->assertJsonCount(0);
        $this->getJson('/api/reservations?from=2026-12-31&to=2026-12-01')->assertUnprocessable();
    }
}
