<?php

namespace App\Reservations;

use Illuminate\Support\Facades\DB;

class StockNotifications
{
    public function record(string $topic, array $event): void
    {
        DB::transaction(function () use ($topic, $event) {
            $processed = DB::table('processed_events')->insertOrIgnore(['event_id' => $event['event_id']]);
            if ($processed) {
                DB::table('inventory_notifications')->insert([
                    'event_id' => $event['event_id'],
                    'topic' => $topic,
                    'payload' => json_encode($event, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
        });
    }
}
