<?php

use App\Http\Controllers\CashierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard-access')
        ->name('dashboard');

    Route::resource('kategori', CategoryController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:kategori-kelola')
        ->parameters(['kategori' => 'kategori']);

    Route::resource('satuan', UnitController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:satuan-kelola');

    Route::resource('produk', ProductController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:produk-kelola');

    Route::resource('pelanggan', CustomerController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:pelanggan-kelola');

    Route::resource('pemasok', SupplierController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:supplier-kelola');

    Route::resource('outlet', OutletController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:outlet-kelola');

    Route::resource('gudang', WarehouseController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:gudang-kelola');

    Route::middleware('permission:kasir-akses')->group(function () {
        Route::get('/kasir', [CashierController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/produk', [CashierController::class, 'searchProducts'])->name('kasir.produk');
        Route::post('/kasir', [CashierController::class, 'store'])->name('kasir.store');
        Route::post('/kasir/tahan', [CashierController::class, 'hold'])->name('kasir.hold');
        Route::post('/kasir/{sale}/selesaikan', [CashierController::class, 'completeHeld'])->name('kasir.complete');
        Route::delete('/kasir/{sale}', [CashierController::class, 'destroyHeld'])->name('kasir.destroy-held');
    });

    Route::middleware('permission:penjualan-lihat')->group(function () {
        Route::get('/penjualan', [SaleController::class, 'index'])->name('penjualan.index');
        Route::get('/penjualan/{penjualan}', [SaleController::class, 'show'])->name('penjualan.show');
        Route::get('/penjualan/{penjualan}/struk', [SaleController::class, 'receipt'])->name('penjualan.struk');
    });

    Route::post('/penjualan/{penjualan}/batal', [SaleController::class, 'void'])
        ->middleware('permission:penjualan-batalkan')
        ->name('penjualan.void');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
