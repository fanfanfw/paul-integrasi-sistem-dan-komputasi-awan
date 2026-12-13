<?php

namespace Cotton;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Outbox
{
    public function event(string $topic, array $data): void
    {
        $this->enqueue($topic, [
            'event_id' => (string) Str::uuid(),
            'occurred_at' => now()->toIso8601String(),
        ] + $data);
    }

    public function enqueue(string $topic, array $data): void
    {
        DB::table('integration_outbox')->insert([
            'topic' => $topic,
            'payload' => json_encode($data, JSON_THROW_ON_ERROR),
        ]);
    }
}
