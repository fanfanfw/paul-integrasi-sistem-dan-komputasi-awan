<?php

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/sync-log', function () {
    return [
        'stocks' => DB::table('marketplace_stock')->orderBy('sku')->get()->map(function ($row) {
            $row->updated_at = CarbonImmutable::parse($row->updated_at, 'UTC')->toISOString();

            return $row;
        }),
        'logs' => DB::table('sync_logs')->latest('id')->limit(30)->get()->map(function ($row) {
            $row->created_at = CarbonImmutable::parse($row->created_at, 'UTC')->toISOString();

            return $row;
        }),
    ];
})->middleware(['jwt', 'role:admin']);

Route::put('/stock/{sku}', function (Request $request, string $sku) {
    $request->merge(['sku' => $sku]);
    $data = $request->validate([
        'sku' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/'],
        'available' => ['required', 'integer:strict'],
    ]);

    DB::transaction(function () use ($data) {
        $time = now();
        DB::table('marketplace_stock')->upsert([$data + ['updated_at' => $time]], ['sku'], ['available', 'updated_at']);
        DB::table('sync_logs')->insert($data + ['created_at' => $time]);
    });

    return $data;
})->middleware(['jwt:sync', 'role:admin,service']);
