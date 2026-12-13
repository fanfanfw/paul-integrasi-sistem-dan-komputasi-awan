<?php

namespace App\Stock;

use Illuminate\Support\Facades\Http;

class JubelioStock
{
    public function sync(array $payload): void
    {
        Http::acceptJson()
            ->timeout(3)
            ->retry(3, 250)
            ->put(rtrim(config('services.jubelio.url'), '/').'/api/stock/'.rawurlencode($payload['sku']), [
                'available' => $payload['available'],
            ])->throw();
    }
}
