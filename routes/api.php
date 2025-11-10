<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UmkmController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\CategoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public data routes
Route::get('/umkms', [UmkmController::class, 'index']);
Route::get('/umkms/{umkm}', [UmkmController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);

// Courier public location
Route::get('/courier/location/{courierId}', [CourierController::class, 'getLocation']);

// Protected routes dengan rate limiting (60 requests per minute)
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // UMKM Management
    Route::post('/umkms', [UmkmController::class, 'store']);
    Route::put('/umkms/{umkm}', [UmkmController::class, 'update']);
    Route::delete('/umkms/{umkm}', [UmkmController::class, 'destroy']);
    Route::get('/my-umkm', [UmkmController::class, 'myUmkm']);
    Route::post('/umkms/{umkm}/upload', [UmkmController::class, 'uploadImage']);
    
    // Product Management
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    Route::get('/my-products', [ProductController::class, 'myProducts']);
    Route::post('/products/{product}/upload', [ProductController::class, 'uploadImage']);

    // Cart Management
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store']);
    Route::put('/cart/{cart}', [CartController::class, 'update']);
    Route::delete('/cart/{cart}', [CartController::class, 'destroy']);
    Route::delete('/cart', [CartController::class, 'clear']);

    // Order Management
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::put('/orders/{order}/assign-courier', [OrderController::class, 'assignCourier']);
    Route::get('/orders/{orderId}/tracking', [CourierController::class, 'getTrackingInfo']);

    // Courier Routes
    Route::post('/courier/location', [CourierController::class, 'updateLocation']);
    Route::get('/couriers/active', [CourierController::class, 'getActiveCouriers']);
    Route::get('/courier/orders', [OrderController::class, 'courierOrders']);
    Route::put('/courier/orders/{order}/status', [OrderController::class, 'updateDeliveryStatus']);

    // UMKM Order Management
    Route::get('/umkm/orders', [OrderController::class, 'umkmOrders']);
    Route::put('/umkm/orders/{order}/status', [OrderController::class, 'updateOrderStatus']);

    // Category Management
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
});