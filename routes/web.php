<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchasePaymentController;
use App\Http\Controllers\PurchaseReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierDebtController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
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

    Route::get('/pelanggan/{pelanggan}/riwayat-poin', [CustomerController::class, 'pointHistory'])
        ->middleware('permission:pelanggan-kelola')
        ->name('pelanggan.riwayat-poin');

    Route::get('/promo', [PromoController::class, 'index'])
        ->middleware('permission:promo-lihat')
        ->name('promo.index');

    Route::middleware('permission:promo-kelola')->group(function () {
        Route::post('/promo', [PromoController::class, 'store'])->name('promo.store');
        Route::put('/promo/{promo}', [PromoController::class, 'update'])->name('promo.update');
        Route::delete('/promo/{promo}', [PromoController::class, 'destroy'])->name('promo.destroy');
    });

    Route::resource('pemasok', SupplierController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:supplier-kelola');

    Route::resource('pengguna', UserController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:pengguna-kelola')
        ->parameters(['pengguna' => 'pengguna']);

    Route::resource('outlet', OutletController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:outlet-kelola');

    Route::resource('gudang', WarehouseController::class)
        ->except(['create', 'edit', 'show'])
        ->middleware('permission:gudang-kelola');

    Route::middleware('permission:shift-akses')->group(function () {
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::post('/shift', [ShiftController::class, 'store'])->name('shift.store');
        Route::post('/shift/{shift}/tutup', [ShiftController::class, 'close'])->name('shift.close');
    });

    Route::middleware('permission:kasir-akses')->group(function () {
        Route::get('/kasir', [CashierController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/produk', [CashierController::class, 'searchProducts'])->name('kasir.produk');
        Route::post('/kasir', [CashierController::class, 'store'])->name('kasir.store');
        Route::post('/kasir/cek-promo', [CashierController::class, 'checkPromo'])->name('kasir.cek-promo');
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

    Route::get('/stok', [StockController::class, 'index'])
        ->middleware('permission:stok-lihat')
        ->name('stok.index');

    Route::middleware('permission:transfer-kelola')->group(function () {
        Route::get('/transfer/buat', [StockTransferController::class, 'create'])->name('transfer.create');
        Route::post('/transfer', [StockTransferController::class, 'store'])->name('transfer.store');
        Route::post('/transfer/{transfer}/kirim', [StockTransferController::class, 'send'])->name('transfer.send');
        Route::post('/transfer/{transfer}/terima', [StockTransferController::class, 'receive'])->name('transfer.receive');
        Route::post('/transfer/{transfer}/batal', [StockTransferController::class, 'cancel'])->name('transfer.cancel');
    });

    Route::middleware('permission:opname-kelola')->group(function () {
        Route::get('/opname/buat', [StockOpnameController::class, 'create'])->name('opname.create');
        Route::post('/opname', [StockOpnameController::class, 'store'])->name('opname.store');
        Route::post('/opname/{opname}/selesaikan', [StockOpnameController::class, 'complete'])->name('opname.complete');
        Route::post('/opname/{opname}/batal', [StockOpnameController::class, 'cancel'])->name('opname.cancel');
    });

    Route::middleware('permission:stok-lihat')->group(function () {
        Route::get('/transfer', [StockTransferController::class, 'index'])->name('transfer.index');
        Route::get('/transfer/{transfer}', [StockTransferController::class, 'show'])->name('transfer.show');
        Route::get('/opname', [StockOpnameController::class, 'index'])->name('opname.index');
        Route::get('/opname/{opname}', [StockOpnameController::class, 'show'])->name('opname.show');
    });

    Route::middleware('permission:pembelian-lihat')->group(function () {
        Route::get('/pembelian', [PurchaseController::class, 'index'])->name('pembelian.index');
        Route::get('/pembelian/{pembelian}', [PurchaseController::class, 'show'])->name('pembelian.show')->whereNumber('pembelian');
    });

    Route::middleware('permission:pembelian-kelola')->group(function () {
        Route::get('/pembelian/buat', [PurchaseController::class, 'create'])->name('pembelian.create');
        Route::post('/pembelian', [PurchaseController::class, 'store'])->name('pembelian.store');
        Route::post('/pembelian/{pembelian}/pesan', [PurchaseController::class, 'order'])->name('pembelian.order');
        Route::post('/pembelian/{pembelian}/batal', [PurchaseController::class, 'cancel'])->name('pembelian.cancel');
        Route::get('/pembelian/{pembelian}/terima', [PurchaseReceiptController::class, 'create'])->name('penerimaan.create');
        Route::post('/pembelian/{pembelian}/terima', [PurchaseReceiptController::class, 'store'])->name('penerimaan.store');
    });

    Route::middleware('permission:log-lihat')->group(function () {
        Route::get('/log', [ActivityLogController::class, 'index'])->name('log.index');
    });

    Route::middleware('permission:laporan-lihat')->group(function () {
        Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export', [ReportController::class, 'export'])->name('laporan.export');
    });

    Route::middleware('permission:hutang-kelola')->group(function () {
        Route::get('/hutang', [SupplierDebtController::class, 'index'])->name('hutang.index');
        Route::post('/pembelian/{pembelian}/bayar', [PurchasePaymentController::class, 'store'])->name('pembelian.bayar');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/tokens', [ApiTokenController::class, 'store'])->name('profile.tokens.store');
    Route::delete('/profile/tokens/{id}', [ApiTokenController::class, 'destroy'])->name('profile.tokens.destroy');
});

require __DIR__.'/auth.php';
