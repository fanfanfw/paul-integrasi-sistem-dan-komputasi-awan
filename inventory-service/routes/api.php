<?php

use App\Http\Controllers\ProductController;
use App\Stock\StockChanges;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index'])->middleware('jwt');

Route::get('/stock/{sku}', [ProductController::class, 'show'])
    ->where('sku', '[A-Z0-9][A-Z0-9_-]{0,63}')->middleware('jwt');

Route::post('/products', [ProductController::class, 'store'])->middleware(['jwt', 'role:admin']);
Route::patch('/products/{sku}', [ProductController::class, 'update'])
    ->where('sku', '[A-Z0-9][A-Z0-9_-]{0,63}')->middleware(['jwt', 'role:admin']);

Route::post('/transfers', function (Request $request, StockChanges $stock) {
    $data = $request->validate([
        'sku' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/'],
        'from' => ['required', 'string', 'in:A,B'],
        'to' => ['required', 'string', 'in:A,B', 'different:from'],
        'qty' => ['required', 'integer:strict', 'between:1,1000000'],
    ]);

    return response()->json($stock->transfer($data), 201);
})->middleware(['jwt', 'role:admin']);
