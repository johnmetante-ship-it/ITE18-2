<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [ApiController::class, 'register']);
Route::post('/login', [ApiController::class, 'login']);
Route::get('/destinations', [ApiController::class, 'destinations']);
Route::get('/marketplace', [ApiController::class, 'marketplace']);

Route::middleware('api.token')->group(function () {
    Route::get('/me', [ApiController::class, 'me']);
    Route::put('/profile', [ApiController::class, 'updateProfile']);
    Route::delete('/account', [ApiController::class, 'deleteAccount']);
    Route::post('/logout', [ApiController::class, 'logout']);

    Route::post('/destinations', [ApiController::class, 'storeDestination']);
    Route::get('/saved', [ApiController::class, 'saved']);
    Route::post('/saved/{destinationId}', [ApiController::class, 'toggleSaved']);

    Route::post('/marketplace', [ApiController::class, 'storeMarketplaceItem']);
    Route::get('/marketplace/my', [ApiController::class, 'myMarketplaceItems']);
    Route::delete('/marketplace/{itemId}', [ApiController::class, 'unlistMarketplaceItem']);
    Route::get('/orders', [ApiController::class, 'orders']);
    Route::get('/cart', [ApiController::class, 'cart']);
    Route::put('/cart', [ApiController::class, 'updateCart']);
    Route::delete('/cart/{itemId}', [ApiController::class, 'removeCart']);
    Route::post('/checkout', [ApiController::class, 'checkout']);

    Route::get('/bookings', [ApiController::class, 'bookings']);
    Route::post('/bookings', [ApiController::class, 'storeBooking']);
});
