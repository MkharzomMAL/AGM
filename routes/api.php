<?php

use App\Http\Controllers\Api\Admin\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\RegistrationController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\ForgotPasswordController;


// --- EMAIL VERIFICATION ROUTES ---
// 1. The route the email link points to
Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed'])
    ->name('verification.verify');

// 2. The route for your app to request a new link
Route::post('/resend-verification-email', [EmailVerificationController::class, 'resend'])
    ->middleware(['auth:sanctum', 'throttle:6,1'])
    ->name('verification.send');

// --- Application Auth Routes ---
Route::post('/register/client', [RegistrationController::class, 'registerClient']);
Route::post('/register/driver', [RegistrationController::class, 'registerDriver']);

// --- LOGIN / LOGOUT ROUTES ---
Route::post('/login', [LoginController::class, 'login']);

// --- PASSWORD RESET ROUTES ---
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink']);
Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword']);

// This route requires the user to be authenticated
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth:sanctum');

// --- ADMIN-ONLY ROUTES ---
// All routes in this group are protected by 'auth:sanctum'
// and will have the '/api/admin/...' prefix
Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        
    // POST /api/admin/users
    Route::post('/users', [UserController::class, 'store'])->name('users.store');

    // You can add more admin routes here later...
    // GET /api/admin/users
    // GET /api/admin/users/{id}
    // PUT /api/admin/users/{id}
    // DELETE /api/admin/users/{id}
});
