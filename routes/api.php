<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

Route::get('/ping', fn() => response()->json(['pong' => true]));

Route::prefix('auth')->group(function () {
    Route::post('/request-otp', [AuthController::class, 'requestOtp']);
    Route::post('/resend-otp',  [AuthController::class, 'resendOtp']);
    Route::post('/verify-otp',  [AuthController::class, 'verifyOtp']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me',     [AuthController::class, 'me']);
    Route::post('/logout',[AuthController::class, 'logout']);

    // Profil
    Route::get('/profile',  [ProfileController::class, 'show']);   // opsional
    Route::put('/profile',  [ProfileController::class, 'update']); // update profil
    // jika ingin PATCH juga:
    // Route::patch('/profile', [ProfileController::class, 'update']);
});
