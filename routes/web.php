<?php

use App\Http\Controllers\AffectedOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FactoryController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MarketplaceOrderController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\ProductionDeliveryController;
use App\Http\Controllers\RecoveryPlanController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\SupplyNetworkController;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get   ('/login',                                                  [AuthController::class, 'showLogin']                               )->name('login');
    Route::post  ('/login',                                                  [AuthController::class, 'login']                                   )->middleware('throttle:8,1');
    Route::post  ('/login/demo',                                             [AuthController::class, 'demoLogin']                               )->middleware('throttle:8,1')->name('login.demo');
});
Route::post  ('/logout',                                                 [AuthController::class, 'logout']                                  )->middleware('auth')->name('logout');
Route::redirect('/invoice-review/sign-in', '/login');

Route::middleware(['auth', RequireWorkspace::class.':scgence'])->group(function () {
    Route::prefix('/')->group(function () {
        Route::get   ('/',                                                       [OverviewController::class, 'index']                               )->name('overview');
    });

    Route::prefix('simulations')->name('simulations.')->group(function () {
        Route::get   ('/',                                                       [SimulationController::class, 'index']                             )->name('index');
        Route::post  ('/',                                                       [SimulationController::class, 'store']                             )->name('store');
        Route::delete('/{run}',                                                  [SimulationController::class, 'destroy']                           )->whereNumber('run')->name('destroy');
    });

    Route::prefix('recovery-plans')->name('recovery-plans.')->group(function () {
        Route::get   ('/',                                                       [RecoveryPlanController::class, 'index']                           )->name('index');
    });

    Route::prefix('affected-orders')->name('affected-orders.')->group(function () {
        Route::get   ('/',                                                       [AffectedOrderController::class, 'index']                          )->name('index');
    });

    Route::prefix('supply-network')->name('supply-network.')->group(function () {
        Route::get   ('/',                                                       [SupplyNetworkController::class, 'index']                          )->name('index');
    });

    Route::prefix('marketplace')->name('marketplace.')->group(function () {
        Route::get   ('/orders',                                                 [MarketplaceOrderController::class, 'index']                       )->name('orders.index');
        Route::get   ('/order-statuses',                                         [MarketplaceOrderController::class, 'statuses']                    )->name('orders.statuses');
        Route::get   ('/orders/{purchase}',                                      [MarketplaceOrderController::class, 'show']                        )->whereNumber('purchase')->name('orders.show');
        Route::get   ('/',                                                       [MarketplaceController::class, 'index']                            )->name('index');
        Route::post  ('/',                                                       [MarketplaceController::class, 'store']                            )->name('store');
    });

});

Route::middleware(['auth', RequireWorkspace::class.':production'])->prefix('production')->name('production.')->group(function () {
    Route::get   ('/',                                                       [FactoryController::class, 'index']                                )->name('factory');
    Route::get   ('/delivery',                                               [ProductionDeliveryController::class, 'index']                     )->name('delivery');
    Route::post  ('/delivery',                                               [ProductionDeliveryController::class, 'store']                     )->name('dispatch');
});

require __DIR__.'/invoice-review.php';
