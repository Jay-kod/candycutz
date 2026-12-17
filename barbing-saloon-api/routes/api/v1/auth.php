<?php

use App\Http\Controllers\Api\V1\AdminSecurityApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth-sensitive')->group(function () {
    Route::post('/auth/login', [AuthApiController::class, 'login']);
    Route::post('/auth/demo-login', [AuthApiController::class, 'demoLogin']);
    Route::post('/auth/verify-2fa', [AdminSecurityApiController::class, 'verifyLogin2fa']);
    Route::post('/auth/register', [AuthApiController::class, 'register']);
    Route::post('/auth/social-login', [AuthApiController::class, 'socialLogin']);
    Route::post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthApiController::class, 'resetPassword']);
});
Route::get('/auth/email/verify/{id}/{hash}', [AuthApiController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthApiController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthApiController::class, 'logoutAll']);
    Route::post('/auth/change-password', [AuthApiController::class, 'changePassword']);
    Route::get('/auth/email/status', [AuthApiController::class, 'emailStatus']);
    Route::post('/auth/email/verification-notification', [AuthApiController::class, 'sendVerificationNotification'])
        ->middleware('throttle:auth-sensitive');
    Route::post('/auth/email/verify-code', [AuthApiController::class, 'verifyOtp'])
        ->middleware('throttle:10,1');
    Route::get('/auth/sessions', [AuthApiController::class, 'sessions']);
    Route::post('/auth/sessions/revoke-others', [AuthApiController::class, 'revokeOtherSessions']);
    Route::delete('/auth/sessions/{id}', [AuthApiController::class, 'revokeSession']);
    Route::post('/auth/step-up/request-otp', [AdminSecurityApiController::class, 'requestStepUpOtp']);
    Route::post('/auth/step-up/verify', [AdminSecurityApiController::class, 'verifyStepUp']);
    Route::get('/auth/me', [AuthApiController::class, 'me']);
});
