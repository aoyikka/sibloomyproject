<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FlowerController;
use App\Http\Controllers\Admin\InventoryAdjustmentController;
use App\Http\Controllers\Admin\OccasionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'admin', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('/admin/categories', CategoryController::class)
        ->except('show')
        ->names('admin.categories');
    Route::resource('/admin/occasions', OccasionController::class)
        ->except('show')
        ->names('admin.occasions');
    Route::resource('/admin/flowers', FlowerController::class)
        ->except('show')
        ->names('admin.flowers');
    Route::get('/admin/flowers/{flower}', [FlowerController::class, 'show'])->name('admin.flowers.show');
    Route::patch('/admin/flowers/{flower}/toggle-active', [FlowerController::class, 'toggleActive'])
        ->name('admin.flowers.toggle-active');
    Route::get('/admin/flowers/{flower}/adjust-stock', [InventoryAdjustmentController::class, 'create'])
        ->name('admin.flowers.adjust-stock');
    Route::post('/admin/flowers/{flower}/adjust-stock', [InventoryAdjustmentController::class, 'store'])
        ->name('admin.flowers.adjust-stock.store');
    Route::get('/admin/inventory-adjustments', [InventoryAdjustmentController::class, 'index'])
        ->name('admin.inventory-adjustments.index');
    Route::resource('/admin/products', ProductController::class)
        ->except('show')
        ->names('admin.products');
    Route::get('/admin/products/{product}', [ProductController::class, 'show'])->name('admin.products.show');
    Route::patch('/admin/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])
        ->name('admin.products.toggle-active');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
