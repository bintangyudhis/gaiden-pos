<?php

use App\Http\Controllers\Api\V1\CategoryController as CategoryApiController;
use App\Http\Controllers\Api\V1\ProductController as ProductApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/products', [ProductApiController::class, 'index'])->name('api.v1.products.index');
    Route::get('/products/{product}', [ProductApiController::class, 'show'])->name('api.v1.products.show');
    Route::get('/categories', [CategoryApiController::class, 'index'])->name('api.v1.categories.index');
});
