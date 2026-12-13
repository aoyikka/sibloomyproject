<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\BouquetCapacityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiyAdditionalPricingController;
use App\Http\Controllers\Admin\FlowerController;
use App\Http\Controllers\Admin\InventoryAdjustmentController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OccasionController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\BouquetRecommendationController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\OrderTrackingController;
use App\Http\Controllers\Customer\PageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('customer.home');
Route::get('/shop', [PageController::class, 'shop'])->name('customer.shop');
Route::get('/bouquet-recommendation', [BouquetRecommendationController::class, 'create'])->name('customer.recommendations.create');
Route::post('/bouquet-recommendation', [BouquetRecommendationController::class, 'store'])->name('customer.recommendations.store');
Route::get('/products/{product}', [PageController::class, 'showProduct'])->name('customer.products.show');
Route::get('/diy-bouquet', [PageController::class, 'diy'])->name('customer.diy');
Route::get('/track-order', [PageController::class, 'track'])->name('customer.track');
Route::post('/track-order', [OrderTrackingController::class, 'verify'])
    ->middleware('throttle:5,1')
    ->name('customer.track.verify');
Route::get('/track-order/details', [OrderTrackingController::class, 'show'])->name('customer.track.result');
Route::get('/about-us', [PageController::class, 'about'])->name('customer.about');
Route::get('/cart', [CartController::class, 'index'])->name('customer.cart');
Route::post('/cart/products/{product}', [CartController::class, 'storeProduct'])->name('customer.cart.products.store');
Route::patch('/cart/products/{product}', [CartController::class, 'updateProduct'])->name('customer.cart.products.update');
Route::post('/cart/flowers/{flower}', [CartController::class, 'storeFlowerStem'])->name('customer.cart.flowers.store');
Route::patch('/cart/flowers/{flower}', [CartController::class, 'updateFlowerStem'])->name('customer.cart.flowers.update');
Route::post('/cart/diy', [CartController::class, 'storeDiy'])->name('customer.cart.diy.store');
Route::delete('/cart/items/{itemKey}', [CartController::class, 'removeItem'])->name('customer.cart.items.destroy');
Route::get('/checkout', [CheckoutController::class, 'create'])->name('customer.checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('customer.checkout.store');
Route::get('/checkout/success/{orderCode}', [CheckoutController::class, 'success'])->name('customer.checkout.success');
Route::get('/payment-methods/{paymentMethod}/qris', [CheckoutController::class, 'downloadQris'])
    ->name('customer.payment-methods.qris.download');

Route::middleware(['auth', 'admin', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/admin/reports/sales', SalesReportController::class)->name('admin.reports.sales');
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
    Route::get('/admin/orders', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/admin/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show');
    Route::post('/admin/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('admin.orders.confirm');
    Route::post('/admin/orders/{order}/reject', [OrderController::class, 'reject'])->name('admin.orders.reject');
    Route::post('/admin/orders/{order}/start-processing', [OrderController::class, 'startProcessing'])->name('admin.orders.start-processing');
    Route::post('/admin/orders/{order}/ready-for-pickup', [OrderController::class, 'markReadyForPickup'])->name('admin.orders.ready-for-pickup');
    Route::post('/admin/orders/{order}/complete', [OrderController::class, 'complete'])->name('admin.orders.complete');
    Route::get('/admin/bouquet-capacity', [BouquetCapacityController::class, 'index'])->name('admin.bouquet-capacity.index');
    Route::put('/admin/bouquet-capacity/default', [BouquetCapacityController::class, 'updateDefault'])->name('admin.bouquet-capacity.default.update');
    Route::get('/admin/bouquet-capacity/overrides/create', [BouquetCapacityController::class, 'create'])->name('admin.bouquet-capacity.overrides.create');
    Route::post('/admin/bouquet-capacity/overrides', [BouquetCapacityController::class, 'store'])->name('admin.bouquet-capacity.overrides.store');
    Route::get('/admin/bouquet-capacity/overrides/{dailyBouquetCapacity}/edit', [BouquetCapacityController::class, 'edit'])->name('admin.bouquet-capacity.overrides.edit');
    Route::put('/admin/bouquet-capacity/overrides/{dailyBouquetCapacity}', [BouquetCapacityController::class, 'update'])->name('admin.bouquet-capacity.overrides.update');
    Route::delete('/admin/bouquet-capacity/overrides/{dailyBouquetCapacity}', [BouquetCapacityController::class, 'destroy'])->name('admin.bouquet-capacity.overrides.destroy');
    Route::get('/admin/diy-additional-pricing', [DiyAdditionalPricingController::class, 'index'])->name('admin.diy-additional-pricing.index');
    Route::get('/admin/diy-additional-pricing/create', [DiyAdditionalPricingController::class, 'create'])->name('admin.diy-additional-pricing.create');
    Route::post('/admin/diy-additional-pricing', [DiyAdditionalPricingController::class, 'store'])->name('admin.diy-additional-pricing.store');
    Route::get('/admin/diy-additional-pricing/{tier}/edit', [DiyAdditionalPricingController::class, 'edit'])->name('admin.diy-additional-pricing.edit');
    Route::put('/admin/diy-additional-pricing/{tier}', [DiyAdditionalPricingController::class, 'update'])->name('admin.diy-additional-pricing.update');
    Route::delete('/admin/diy-additional-pricing/{tier}', [DiyAdditionalPricingController::class, 'destroy'])->name('admin.diy-additional-pricing.destroy');
    Route::resource('/admin/payment-methods', PaymentMethodController::class)
        ->except('show')
        ->names('admin.payment-methods');
    Route::patch('/admin/payment-methods/{payment_method}/toggle-active', [PaymentMethodController::class, 'toggleActive'])
        ->name('admin.payment-methods.toggle-active');
    Route::get('/admin/payments', [PaymentController::class, 'index'])->name('admin.payments.index');
    Route::get('/admin/payments/{payment}', [PaymentController::class, 'show'])->name('admin.payments.show');
    Route::get('/admin/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('admin.payments.proof');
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
