<?php

use App\Stock\JubelioStock;
use App\Stock\StockChanges;
use Cotton\EventWorker;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('events:consume', function (EventWorker $worker, StockChanges $stock, JubelioStock $jubelio) {
    $this->info('Mendengarkan inventory.reservation');
    $worker->run('inventory.reservation', $stock->applyReservation(...), $jubelio->sync(...));
})->purpose('Konsumsi event keep dan kirim perubahan stok Inventory');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
