<?php

use App\Http\Controllers\AirportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Map Explorer (Home)
Route::get('/', [AirportController::class, 'index'])->name('home');

// Airport Detail Page
Route::get('/airport/{icao}', [AirportController::class, 'show'])->name('airports.show');

// Airports Index (list view)
Route::get('/airports', [AirportController::class, 'index'])->name('airports.index');

// Aircraft Placeholder
Route::get('/aircraft', function () {
    return view('aircraft.index');
})->name('aircraft.index');

/*
|--------------------------------------------------------------------------
| API Routes (JSON endpoints for map)
|--------------------------------------------------------------------------
*/

Route::prefix('api')->group(function () {
    // Get airports for map rendering
    Route::get('/airports', [AirportController::class, 'apiAirports'])->name('api.airports');

    // Search airports
    Route::get('/airports/search', [AirportController::class, 'apiSearch'])->name('api.airports.search');
});