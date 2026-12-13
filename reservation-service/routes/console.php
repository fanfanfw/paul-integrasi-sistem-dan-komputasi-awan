<?php

use App\Reservations\Keeps;
use App\Reservations\StockNotifications;
use Cotton\EventWorker;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('events:consume', function (EventWorker $worker, StockNotifications $notifications) {
    $this->info('Mendengarkan reservation.inventory');
    $worker->run('reservation.inventory', $notifications->record(...));
})->purpose('Konsumsi notifikasi stok dan terbitkan event keep');

Artisan::command('reservations:expire', function (Keeps $keeps) {
    $this->info('Reservasi kedaluwarsa: '.$keeps->expire());
})->purpose('Akhiri keep yang sudah lewat tiga hari');

Schedule::command('reservations:expire')->everyMinute();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
