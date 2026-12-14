<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $host = $request->getHost() === '127.0.0.1' ? '127.0.0.1' : 'localhost';

    return redirect()->away('http://'.$host.':'.config('services.reservation.port').'/#sinkron');
});
