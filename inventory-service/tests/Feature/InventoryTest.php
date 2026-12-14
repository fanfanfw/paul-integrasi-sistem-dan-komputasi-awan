<?php

namespace Tests\Feature;

use App\Stock\JubelioStock;
use App\Stock\StockChanges;
use Cotton\Jwt;
use Cotton\Outbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withToken(Jwt::user(1, 'admin'));
    }

    public function test_lists_seed_products_and_reads_available_stock(): void
    {
        $this->getJson('/api/products')->assertOk()->assertJsonCount(10);
        $this->getJson('/api/stock/KAOS-01')->assertOk()->assertJsonPath('available', 30);
        $this->getJson('/api/stock/MISSING')
            ->assertNotFound()->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'instance']);
    }

    public function test_transfer_moves_stock_and_reports_crossing_the_minimum(): void
    {
        $publisher = $this->spy(Outbox::class);

        $this->postJson('/api/transfers', ['sku' => 'KAOS-01', 'qty' => 7, 'from' => 'A', 'to' => 'B'])
            ->assertCreated()->assertJsonPath('stock.stock_a', 3)
            ->assertJsonPath('stock.stock_b', 27)->assertJsonPath('stock.available', 30);

        $this->assertDatabaseHas('transfers', ['sku' => 'KAOS-01', 'qty' => 7]);
        $publisher->shouldHaveReceived('event')->with('stock.transferred', \Mockery::type('array'))->once();
        $publisher->shouldHaveReceived('event')->with('stock.below_minimum', \Mockery::on(
            fn (array $event) => $event['stock_a'] === 3 && $event['min_stock_a'] === 4
        ))->once();
        $publisher->shouldNotHaveReceived('enqueue');
    }

    public function test_transfer_rejects_invalid_input_and_insufficient_warehouse_stock(): void
    {
        $input = ['sku' => 'KAOS-01', 'qty' => 11, 'from' => 'A', 'to' => 'B'];

        $this->postJson('/api/transfers', ['to' => 'A'] + $input)
            ->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
        $this->postJson('/api/transfers', $input)
            ->assertConflict()->assertHeader('Content-Type', 'application/problem+json');
        $this->assertDatabaseCount('transfers', 0);
        $this->assertDatabaseHas('products', ['sku' => 'KAOS-01', 'stock_a' => 10, 'stock_b' => 20]);
    }

    public function test_duplicate_event_is_ignored_and_payment_reduces_physical_stock(): void
    {
        $stock = app(StockChanges::class);
        $event = [
            'event_id' => (string) Str::uuid(), 'sku' => 'KAOS-01', 'qty' => 12,
            'reservation_id' => 1, 'reseller_name' => 'Reseller Demo',
        ];
        $stock->applyReservation('reservation.created', $event);
        $stock->applyReservation('reservation.created', $event);
        $this->getJson('/api/stock/KAOS-01')->assertJsonPath('available', 18);
        $this->assertDatabaseCount('processed_events', 1);

        $stock->applyReservation('reservation.paid', ['event_id' => (string) Str::uuid()] + $event);
        $this->getJson('/api/stock/KAOS-01')
            ->assertJsonPath('stock_a', 0)->assertJsonPath('stock_b', 18)
            ->assertJsonPath('reserved_qty', 0)->assertJsonPath('available', 18);
        $this->assertDatabaseCount('integration_outbox', 2);
        $this->assertDatabaseHas('integration_outbox', ['topic' => 'jubelio.sync']);
        $this->assertDatabaseHas('integration_outbox', ['topic' => 'stock.below_minimum']);
    }

    public function test_updates_simulator_with_retry(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://jubelio-mock/api/stock/KAOS-01' => Http::sequence()
                ->pushStatus(503)->pushStatus(503)->pushStatus(200),
        ]);

        app(JubelioStock::class)->sync(['sku' => 'KAOS-01', 'available' => 28]);

        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request->method() === 'PUT' && $request->data() === ['available' => 28]);
    }
}
