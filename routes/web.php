<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\Auth\AdminVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\PinController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EventLogController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductNameController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/beranda');
Route::post('bahasa', LocaleController::class)->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:30,1');
    Route::get('login/verifikasi', [AdminVerificationController::class, 'show'])->name('admin-verification.show');
    Route::post('login/verifikasi', [AdminVerificationController::class, 'store'])->middleware('throttle:10,1')->name('admin-verification.store');
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('lupa-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.send');
    Route::get('lupa-password/kode', [PasswordResetController::class, 'code'])->name('password.code');
    Route::post('lupa-password/kode', [PasswordResetController::class, 'verify'])->middleware('throttle:10,1')->name('password.verify');
    Route::get('password-baru', [PasswordResetController::class, 'edit'])->name('password.edit');
    Route::put('password-baru', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('pin', [PinController::class, 'show'])->name('pin.show');
    Route::post('pin', [PinController::class, 'store'])->name('pin.store');
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'active', 'pin'])->group(function () {
    Route::get('beranda', DashboardController::class)->name('dashboard');
    Route::get('berkas/{folder}/{file}', FileController::class)
        ->where(['folder' => '[a-z]+', 'file' => '[A-Za-z0-9]+\.[a-z]+'])->name('files.show');

    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profil/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::prefix('master')->name('master.')->group(function () {
        foreach (['suppliers' => SupplierController::class, 'categories' => CategoryController::class, 'product-names' => ProductNameController::class] as $path => $controller) {
            $parameter = ['suppliers' => 'supplier', 'categories' => 'category', 'product-names' => 'product'][$path];
            Route::get($path, [$controller, 'index'])->middleware('access:master')->name("{$path}.index");
            Route::post($path, [$controller, 'store'])->middleware('access:master,create')->name("{$path}.store");
            Route::put("{$path}/{{$parameter}}", [$controller, 'update'])->middleware('access:master,update')->name("{$path}.update");
            Route::delete("{$path}/{{$parameter}}", [$controller, 'destroy'])->middleware('access:master,delete')->name("{$path}.destroy");
        }

        Route::get('employees', [EmployeeController::class, 'index'])->middleware('access:master')->name('employees.index');
        Route::put('employees/{employee}', [EmployeeController::class, 'update'])->middleware('access:master,update')->name('employees.update');
    });

    Route::prefix('gudang')->name('products.')->controller(ProductController::class)->group(function () {
        Route::middleware('access:products')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('riwayat', 'history')->name('history');
            Route::get('riwayat/unduh', 'exportHistory')->name('history.export');
            Route::get('unduh', 'export')->name('export');
            Route::get('label', 'labels')->name('labels');
        });
        Route::middleware('access:products,create')->group(function () {
            Route::get('tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });
        Route::post('impor', 'import')->middleware(['access:products,create', 'access:products,update'])->name('import');
        Route::get('{product}/edit', 'edit')->middleware('access:products,update')->name('edit');
        Route::put('{product}', 'update')->middleware('access:products,update')->name('update');
        Route::delete('{product}', 'destroy')->middleware('access:products,delete')->name('destroy');
    });

    Route::prefix('pembelian')->name('purchases.')->controller(PurchaseController::class)->group(function () {
        Route::middleware('access:purchases,create')->group(function () {
            Route::get('tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('impor', 'import')->name('import');
        });
        Route::middleware('access:purchases')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('unduh', 'export')->name('export');
            Route::get('{purchase}', 'show')->name('show');
        });
        Route::middleware('access:purchases,update')->group(function () {
            Route::get('{purchase}/edit', 'edit')->name('edit');
            Route::put('{purchase}', 'update')->name('update');
            Route::post('{purchase}/terima', 'receive')->name('receive');
            Route::post('{purchase}/batal', 'cancel')->name('cancel');
        });
        Route::delete('{purchase}', 'destroy')->middleware('access:purchases,delete')->name('destroy');
    });

    Route::prefix('kasir')->name('pos.')->controller(PosController::class)->group(function () {
        Route::middleware('access:pos')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('barang', 'products')->name('products');
            Route::get('struk/{sale}', 'receipt')->name('receipt');
        });
        Route::middleware('access:pos,create')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::post('buka', 'open')->name('open');
            Route::post('tutup', 'close')->name('close');
        });
    });

    Route::prefix('transaksi')->name('sales.')->controller(SaleController::class)->group(function () {
        Route::middleware('access:sales')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('unduh', 'export')->name('export');
            Route::get('{sale}', 'show')->name('show');
        });
        Route::delete('{sale}', 'destroy')->middleware('access:sales,delete')->name('destroy');
    });

    Route::prefix('akuntansi')->name('accounting.')->controller(AccountingController::class)->group(function () {
        Route::get('/', 'index')->middleware('access:accounting')->name('index');
        Route::get('tambah', 'create')->middleware('access:accounting,create')->name('create');
        Route::post('/', 'store')->middleware('access:accounting,create')->name('store');
        Route::get('{entry}', 'show')->middleware('access:accounting')->name('show');
        Route::get('{entry}/edit', 'edit')->middleware('access:accounting,update')->name('edit');
        Route::put('{entry}', 'update')->middleware('access:accounting,update')->name('update');
        Route::delete('{entry}', 'destroy')->middleware('access:accounting,delete')->name('destroy');
    });

    Route::get('laporan', [ReportController::class, 'index'])->middleware('access:reports')->name('reports.index');
    Route::get('laporan/unduh', [ReportController::class, 'export'])->middleware('access:reports')->name('reports.export');

    Route::get('log', [EventLogController::class, 'index'])->middleware('access:logs')->name('logs.index');
    Route::delete('log', [EventLogController::class, 'clear'])->middleware('access:logs,delete')->name('logs.clear');
    Route::delete('log/{log}', [EventLogController::class, 'destroy'])->middleware('access:logs,delete')->name('logs.destroy');

    Route::get('pengaturan', [SettingController::class, 'edit'])->middleware('access:settings')->name('settings.edit');
    Route::put('pengaturan', [SettingController::class, 'update'])->middleware('access:settings,update')->name('settings.update');

    Route::middleware('admin')->group(function () {
        Route::get('database/ekspor', [BackupController::class, 'export'])->name('backup.export');
        Route::post('database/impor', [BackupController::class, 'import'])->name('backup.import');

        Route::prefix('pengguna')->name('users.')->controller(UserController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{employee}/edit', 'edit')->name('edit');
            Route::put('{employee}', 'update')->name('update');
            Route::patch('{employee}/status', 'status')->name('status');
            Route::delete('{employee}/pendaftaran', 'reject')->name('reject');
            Route::delete('{employee}', 'destroy')->name('destroy');
        });
    });
});
