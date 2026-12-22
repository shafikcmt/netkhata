<?php

use App\Domain\Access\Role;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Collect;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\LineTaskController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\Super;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', fn (Request $request) => redirect(match ($request->user()->role) {
        Role::SuperAdmin => '/super',
        Role::IspAdmin => '/admin',
        Role::Collector => '/collect',
        Role::Customer => '/me',
    }))->name('dashboard');

    Route::get('receipt/{payment}', ReceiptController::class)->middleware('role:isp_admin,collector,customer')->name('receipt');

    $crud = function (string $path, string $controller) {
        Route::get($path, [$controller, 'index'])->name("$path.index");
        Route::post($path, [$controller, 'store']);
        Route::put("$path/{id}", [$controller, 'update'])->whereNumber('id');
        Route::delete("$path/{id}", [$controller, 'destroy'])->whereNumber('id');
    };

    Route::prefix('super')->middleware('role:super_admin')->group(function () use ($crud) {
        Route::get('/', [Super\CompanyController::class, 'dashboard']);
        Route::get('companies', [Super\CompanyController::class, 'index']);
        Route::post('companies', [Super\CompanyController::class, 'store']);
        Route::put('companies/{company}', [Super\CompanyController::class, 'update']);
        Route::put('companies/{company}/password', [Super\CompanyController::class, 'password']);
        Route::post('companies/{company}/fees', [Super\CompanyController::class, 'fee']);
        $crud('plans', Super\PlanController::class);
    });

    Route::prefix('admin')->middleware('role:isp_admin')->group(function () use ($crud) {
        Route::get('/', Admin\DashboardController::class);
        Route::get('customers/import', [Admin\CustomerFileController::class, 'form']);
        Route::post('customers/import', [Admin\CustomerFileController::class, 'store']);
        Route::get('customers/sample.csv', [Admin\CustomerFileController::class, 'sample']);
        Route::get('customers/export.csv', [Admin\CustomerFileController::class, 'export']);
        Route::resource('customers', Admin\CustomerController::class)->except('destroy')->names('admin.customers');
        Route::post('customers/{customer}/bill', [Admin\CustomerController::class, 'bill']);
        Route::post('customers/{customer}/line', [Admin\CustomerController::class, 'line']);
        Route::post('customers/{customer}/payments', [Admin\BillingController::class, 'store']);
        Route::get('invoices', [Admin\BillingController::class, 'invoices']);
        Route::post('invoices', [Admin\BillingController::class, 'generate']);
        Route::get('payments', [Admin\BillingController::class, 'payments']);
        Route::put('payments/{payment}', [Admin\BillingController::class, 'review']);
        Route::post('payments/{payment}/void', [Admin\BillingController::class, 'void']);
        Route::put('invoices/{invoice}', [Admin\BillingController::class, 'amount']);
        Route::get('reports', Admin\ReportController::class);
        Route::get('settings', [Admin\SettingController::class, 'edit']);
        Route::put('settings', [Admin\SettingController::class, 'update']);
        $crud('zones', Admin\ZoneController::class);
        $crud('packages', Admin\PackageController::class);
        $crud('routers', Admin\RouterController::class);
        $crud('staff', Admin\StaffController::class);
        $crud('expenses', Admin\ExpenseController::class);
        Route::post('routers/{id}/test', [Admin\RouterController::class, 'test'])->middleware('throttle:10,1');
    });

    $work = function (string $prefix) {
        Route::get("$prefix/tasks", [LineTaskController::class, 'index']);
        Route::put("$prefix/tasks/{id}", [LineTaskController::class, 'done']);
        Route::post("$prefix/tasks/{id}", [LineTaskController::class, 'retry']);
        Route::get("$prefix/complaints", [ComplaintController::class, 'index']);
        Route::put("$prefix/complaints/{id}", [ComplaintController::class, 'resolve']);
    };
    Route::middleware('role:isp_admin')->group(fn () => $work('admin'));
    Route::middleware('role:collector')->group(function () use ($work) {
        Route::get('collect', [Collect\HomeController::class, 'index']);
        Route::post('collect/customers/{customer}', [Collect\HomeController::class, 'collect']);
        $work('collect');
    });

    Route::prefix('me')->middleware('role:customer')->group(function () {
        Route::get('/', [Portal\HomeController::class, 'index'])->name('portal.home');
        Route::post('payments', [Portal\HomeController::class, 'report']);
        Route::post('complaints', [Portal\HomeController::class, 'complain']);
        Route::post('bkash', [Portal\BkashController::class, 'start'])->middleware('throttle:10,1');
        Route::get('bkash/callback', [Portal\BkashController::class, 'callback'])->name('portal.bkash.callback');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
