<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CartItemController;
use App\Http\Controllers\Api\CheckoutController;

/*
|--------------------------------------------------------------------------
| Cart Service API Routes
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| CART CRUD
|--------------------------------------------------------------------------
*/

Route::post('/carts', [CartController::class, 'create']);
Route::get('/carts', [CartController::class, 'index']);
Route::get('/carts/{id}', [CartController::class, 'show']);
Route::delete('/carts/{id}', [CartController::class, 'destroy']);

/*
|--------------------------------------------------------------------------
| CART ITEMS CRUD
|--------------------------------------------------------------------------
*/

Route::post('/cart/items', [CartItemController::class, 'store']);
Route::put('/cart/items/{id}', [CartItemController::class, 'update']);
Route::delete('/cart/items/{id}', [CartItemController::class, 'destroy']);

/*
|--------------------------------------------------------------------------
| CART ACTIONS
|--------------------------------------------------------------------------
*/

Route::delete('/carts/{id}/clear', [CartController::class, 'clear']);

Route::post('/cart/checkout/{id}', [
    CheckoutController::class,
    'checkout'
]);
