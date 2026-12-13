<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

Route::get('/', function () {
    return view('stock-log', [
        'stocks' => DB::table('marketplace_stock')->orderBy('sku')->get(),
        'logs' => DB::table('sync_logs')->latest('id')->limit(30)->get(),
    ]);
});
