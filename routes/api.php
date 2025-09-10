<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::get('/ping', fn() => response()->json(['pong' => true]));

Route::prefix('auth')->group(function () {
    Route::post('/request-otp', [AuthController::class, 'requestOtp']);
    Route::post('/resend-otp',  [AuthController::class, 'resendOtp']);
    Route::post('/verify-otp',  [AuthController::class, 'verifyOtp']); // <- ini
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me',     [AuthController::class, 'me']);
    Route::post('/logout',[AuthController::class, 'logout']);
});
