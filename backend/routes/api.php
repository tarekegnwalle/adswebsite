<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AdController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==================== PUBLIC ROUTES ====================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/ads', [AdController::class, 'index']);
Route::get('/ads/featured', [AdController::class, 'getFeatured']);
Route::get('/ads/latest', [AdController::class, 'getLatest']);
Route::get('/ads/{id}', [AdController::class, 'show']);


// ==================== AUTHENTICATED ROUTES ====================
Route::middleware('auth:sanctum')->group(function () {
    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile', [AuthController::class, 'updateProfile']); // POST is required for multipart file uploads

    // Ads CRUD
    Route::post('/ads', [AdController::class, 'store']);
    Route::post('/ads/{ad}', [AdController::class, 'update']); // Using POST + multipart for files
    Route::delete('/ads/{ad}', [AdController::class, 'destroy']);
    Route::get('/my-ads', [AdController::class, 'myAds']);
    Route::post('/ads/{ad}/favorite', [AdController::class, 'toggleFavorite']);
    Route::get('/my-favorites', [AdController::class, 'myFavorites']);
    Route::post('/ads/{ad}/sold', [AdController::class, 'markAsSold']);

    // Inbox Chat System
    Route::get('/messages', [MessageController::class, 'index']);
    Route::get('/messages/{adId}/{partnerId}', [MessageController::class, 'showConversation']);
    Route::post('/messages', [MessageController::class, 'store']);

    // Payments (Simulated Telebirr & CBE Birr claims)
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/my-payments', [PaymentController::class, 'myPayments']);

    // ==================== ADMIN ROUTES ====================
    Route::prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/ads', [AdminController::class, 'ads']);
        Route::post('/ads/{ad}/approve', [AdminController::class, 'approveAd']);
        Route::post('/ads/{ad}/reject', [AdminController::class, 'rejectAd']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{user}/ban', [AdminController::class, 'banUser']);
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser']);
        Route::delete('/ads/{ad}', [AdminController::class, 'deleteAd']);
        Route::get('/payments', [AdminController::class, 'payments']);
        Route::post('/payments/{payment}/verify', [AdminController::class, 'verifyPayment']);
        
        // Admin CRUD on Categories
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::post('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    });
});
