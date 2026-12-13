<?php

use App\Reservations\Keeps;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('reservations:expire', function (Keeps $keeps) {
    $this->info('Reservasi kedaluwarsa: '.$keeps->expire());
})->purpose('Akhiri keep yang sudah lewat tiga hari');

Schedule::command('reservations:expire')->everyMinute();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
