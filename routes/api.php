<?php

use App\Http\Controllers\Api\V1\CategoryController as CategoryApiController;
use App\Http\Controllers\Api\V1\MeController as MeApiController;
use App\Http\Controllers\Api\V1\ProductController as ProductApiController;
use App\Http\Controllers\Api\V1\PurchaseController as PurchaseApiController;
use App\Http\Controllers\Api\V1\SaleController as SaleApiController;
use App\Http\Controllers\Api\V1\TokenController as TokenApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/me', [MeApiController::class, 'show'])->name('api.v1.me');
    Route::get('/outlets', [MeApiController::class, 'outlets'])->name('api.v1.outlets');
    Route::get('/tokens', [TokenApiController::class, 'index'])->name('api.v1.tokens.index');
    Route::post('/tokens', [TokenApiController::class, 'store'])->name('api.v1.tokens.store');
    Route::delete('/tokens/{id}', [TokenApiController::class, 'destroy'])->name('api.v1.tokens.destroy');
    Route::get('/products', [ProductApiController::class, 'index'])->name('api.v1.products.index');
    Route::get('/products/{product}', [ProductApiController::class, 'show'])->name('api.v1.products.show');
    Route::get('/categories', [CategoryApiController::class, 'index'])->name('api.v1.categories.index');
    Route::get('/sales', [SaleApiController::class, 'index'])->name('api.v1.sales.index');
    Route::get('/sales/{sale}', [SaleApiController::class, 'show'])->name('api.v1.sales.show');
    Route::post('/sales', [SaleApiController::class, 'store'])->name('api.v1.sales.store');
    Route::post('/sales/{sale}/void', [SaleApiController::class, 'void'])->name('api.v1.sales.void');
    Route::get('/purchases', [PurchaseApiController::class, 'index'])->name('api.v1.purchases.index');
    Route::get('/purchases/{purchase}', [PurchaseApiController::class, 'show'])->name('api.v1.purchases.show');
    Route::post('/purchases', [PurchaseApiController::class, 'store'])->name('api.v1.purchases.store');
});
