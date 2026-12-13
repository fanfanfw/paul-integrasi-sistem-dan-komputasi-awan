<?php

namespace App\Stock;

use App\Models\Product;
use Cotton\Outbox;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockChanges
{
    public function __construct(private Outbox $outbox) {}

    public function transfer(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $product = Product::query()->lockForUpdate()->findOrFail($data['sku']);
            $from = 'stock_'.strtolower($data['from']);
            $to = 'stock_'.strtolower($data['to']);
            abort_if($product->{$from} < $data['qty'], 409, 'Stok gudang asal tidak cukup');

            $stockA = $product->stock_a;
            $product->{$from} -= $data['qty'];
            $product->{$to} += $data['qty'];
            $product->save();

            $id = DB::table('transfers')->insertGetId($data + ['created_at' => now()]);
            $event = $data + ['reservation_id' => null, 'reseller_name' => null, 'transfer_id' => $id];
            $this->outbox->event('stock.transferred', $event);
            $this->notifyBelowMinimum($product, $stockA, $event);

            return ['id' => $id, 'stock' => $product];
        });
    }

    public function applyReservation(string $topic, array $event): void
    {
        DB::transaction(function () use ($topic, $event) {
            $processed = DB::table('processed_events')->insertOrIgnore(['event_id' => $event['event_id']]);
            if (! $processed) {
                return;
            }

            $product = Product::query()->lockForUpdate()->findOrFail($event['sku']);
            $before = $product->available;
            $stockA = $product->stock_a;
            $qty = $event['qty'];

            $product->reserved_qty += $topic === 'reservation.created' ? $qty : -$qty;
            if ($product->reserved_qty < 0) {
                throw new RuntimeException('Jumlah keep yang dilepas melebihi stok reservasi.');
            }
            if ($topic === 'reservation.paid') {
                if ($product->stock_a + $product->stock_b < $qty) {
                    throw new RuntimeException('Stok fisik tidak cukup untuk keep yang dibayar.');
                }
                $takenFromA = min($stockA, $qty);
                $product->stock_a -= $takenFromA;
                $product->stock_b -= $qty - $takenFromA;
            }
            $product->save();

            if ($before !== $product->available) {
                $this->outbox->enqueue('jubelio.sync', ['sku' => $product->sku, 'available' => $product->available]);
            }
            $this->notifyBelowMinimum($product, $stockA, $event);
        });
    }

    private function notifyBelowMinimum(Product $product, int $stockA, array $event): void
    {
        if ($stockA >= $product->min_stock_a && $product->stock_a < $product->min_stock_a) {
            $this->outbox->event('stock.below_minimum', [
                'sku' => $product->sku,
                'qty' => $event['qty'],
                'reservation_id' => $event['reservation_id'],
                'reseller_name' => $event['reseller_name'],
                'stock_a' => $product->stock_a,
                'min_stock_a' => $product->min_stock_a,
            ]);
        }
    }
}
