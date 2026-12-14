<?php

namespace App\Stock;

use Cotton\Jwt;
use Illuminate\Support\Facades\Http;

class JubelioStock
{
    public function sync(array $payload): void
    {
        Http::acceptJson()
            ->withToken(Jwt::forJubelio())
            ->timeout(3)
            ->retry(3, 250)
            ->put(rtrim(config('services.jubelio.url'), '/').'/api/stock/'.rawurlencode($payload['sku']), [
                'available' => $payload['available'],
            ])->throw();
    }
}
