<?php

use App\Http\Controllers\SessionController;
use App\Models\Reservation;
use App\Reservations\Keeps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:10,1');
Route::get('/me', [SessionController::class, 'show'])->middleware('jwt');
Route::post('/logout', [SessionController::class, 'logout'])->middleware('jwt');

Route::get('/reservations', function (Request $request) {
    $dates = $request->validate([
        'from' => ['nullable', 'date_format:Y-m-d'],
        'to' => ['nullable', 'date_format:Y-m-d'],
    ]);
    $from = $dates['from'] ?? null;
    $to = $dates['to'] ?? null;
    if ($from !== null && $to !== null && $from > $to) {
        throw ValidationException::withMessages(['to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
    }

    return Reservation::visibleTo($request->attributes->get('jwt'))
        ->when($from, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
        ->when($to, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
        ->latest('id')->get();
})->middleware('jwt');

Route::get('/reservations/{id}', function (Request $request, string $id) {
    return Reservation::visibleTo($request->attributes->get('jwt'))->findOrFail($id);
})->whereNumber('id')->middleware('jwt');

Route::post('/reservations', function (Request $request, Keeps $keeps) {
    $data = $request->validate([
        'sku' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/'],
        'qty' => ['required', 'integer:strict', 'between:1,1000000'],
        'reseller_name' => ['required', 'string', 'max:120'],
    ]);

    return response()->json($keeps->create($data, $request->bearerToken(), (int) $request->attributes->get('jwt')->sub), 201);
})->middleware('jwt');

Route::patch('/reservations/{id}/pay', fn (string $id, Keeps $keeps) => $keeps->finish($id, 'paid'))
    ->whereNumber('id')->middleware(['jwt', 'role:admin']);

Route::patch('/reservations/{id}/cancel', fn (string $id, Keeps $keeps) => $keeps->finish($id, 'cancelled'))
    ->whereNumber('id')->middleware(['jwt', 'role:admin']);
