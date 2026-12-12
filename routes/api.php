<?php

use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\AdminCourierController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['message' => 'pong']));

// Publik (tanpa login), dibatasi supaya password tidak bisa ditebak berulang
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);
Route::get('/categories', [ProductController::class, 'categories']);

// Dipanggil Midtrans (dijaga tanda tangan, bukan login)
Route::post('/midtrans/notification', [PaymentController::class, 'notification']);

// Harus login
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store']);
    Route::put('/cart/{item}', [CartController::class, 'update']);
    Route::delete('/cart/{item}', [CartController::class, 'destroy']);

    Route::get('/shipping/options', [OrderController::class, 'shippingOptions']);
    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);

    Route::post('/orders/{order}/pay', [PaymentController::class, 'pay']);
    Route::post('/orders/{order}/pay-direct', [PaymentController::class, 'payDirect']);
    Route::post('/orders/{order}/sync', [PaymentController::class, 'sync']);
    Route::post('/orders/{order}/cancel', [PaymentController::class, 'cancel']);
    Route::post('/orders/{order}/received', [OrderActionController::class, 'received']);
});

// Harus login DAN admin
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/ping', fn () => response()->json(['message' => 'halo admin']));

    // Pesanan, pembayaran, pengiriman
    Route::get('/summary', [AdminOrderController::class, 'summary']);
    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
    Route::put('/orders/{order}/shipping', [AdminOrderController::class, 'updateShipping']);
    Route::post('/orders/{order}/cancel', [OrderActionController::class, 'adminCancel']);
    Route::post('/orders/{order}/refund', [OrderActionController::class, 'adminRefund']);
    Route::get('/payments', [AdminOrderController::class, 'payments']);

    // Kurir dan tarif ongkir
    Route::get('/couriers', [AdminCourierController::class, 'index']);
    Route::post('/couriers', [AdminCourierController::class, 'store']);
    Route::put('/couriers/{courier}', [AdminCourierController::class, 'update']);
    Route::delete('/couriers/{courier}', [AdminCourierController::class, 'destroy']);

    // Kategori
    Route::get('/categories', [AdminCatalogController::class, 'categories']);
    Route::post('/categories', [AdminCatalogController::class, 'storeCategory']);
    Route::put('/categories/{category}', [AdminCatalogController::class, 'updateCategory']);
    Route::delete('/categories/{category}', [AdminCatalogController::class, 'destroyCategory']);

    // Produk
    Route::get('/products', [AdminCatalogController::class, 'products']);
    Route::post('/products', [AdminCatalogController::class, 'storeProduct']);
    Route::post('/products/{product}', [AdminCatalogController::class, 'updateProduct']);
    Route::delete('/products/{product}', [AdminCatalogController::class, 'destroyProduct']);

    // Rasa dan stok (POST dipakai dashboard supaya unggahan foto terbaca)
    Route::post('/products/{product}/variants', [AdminCatalogController::class, 'storeVariant']);
    Route::post('/variants/{variant}', [AdminCatalogController::class, 'updateVariant']);
    Route::put('/variants/{variant}', [AdminCatalogController::class, 'updateVariant']);
    Route::delete('/variants/{variant}', [AdminCatalogController::class, 'destroyVariant']);
});