<?php

use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\EquipmentController;
use App\Http\Controllers\API\ReservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — EquipRent
|--------------------------------------------------------------------------
*/

// ── Public ──────────────────────────────────────────────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::get('/categories',        [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);

Route::get('/equipment',         [EquipmentController::class, 'index']);
Route::get('/equipment/{equipment}', [EquipmentController::class, 'show']);

// ── Authenticated ────────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout',            [AuthController::class, 'logout']);
    Route::get('/me',                 [AuthController::class, 'me']);
    Route::put('/me',                 [AuthController::class, 'updateProfile']);
    Route::put('/me/password',        [AuthController::class, 'changePassword']);

    // Client reservations
    Route::get('/reservations',                      [ReservationController::class, 'index']);
    Route::post('/reservations',                     [ReservationController::class, 'store']);
    Route::get('/reservations/{reservation}',        [ReservationController::class, 'show']);
    Route::put('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);

    // ── Admin only ────────────────────────────────────────────────────────────
    Route::middleware('admin')->prefix('admin')->group(function () {

        // Users
        Route::get('/users',                [AdminController::class, 'listUsers']);
        Route::post('/users',               [AdminController::class, 'storeUser']);
        Route::get('/users/{user}',         [AdminController::class, 'showUser']);
        Route::put('/users/{user}',         [AdminController::class, 'updateUser']);
        Route::delete('/users/{user}',      [AdminController::class, 'destroyUser']);

        // Equipment
        Route::post('/equipment',           [EquipmentController::class, 'store']);
        Route::put('/equipment/{equipment}', [EquipmentController::class, 'update']);
        Route::delete('/equipment/{equipment}', [EquipmentController::class, 'destroy']);

        // Categories
        Route::post('/categories',          [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        // Reservations
        Route::get('/reservations',                          [ReservationController::class, 'adminIndex']);
        Route::put('/reservations/{reservation}/status',     [ReservationController::class, 'updateStatus']);

        // Stats
        Route::get('/stats', [AdminController::class, 'stats']);
    });
});
