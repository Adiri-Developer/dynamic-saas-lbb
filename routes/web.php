<?php

use App\Http\Controllers\InvoiceProofController;
use App\Http\Controllers\MockPaymentController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TenantPublicController;
use App\Http\Controllers\TenantSettingsController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [TenantPublicController::class, 'show'])->name('home');
Route::post('/daftar', [TenantPublicController::class, 'storeRegistration'])->name('registration.store');

// Payment gateway webhooks (CSRF excluded in bootstrap/app.php)
Route::post('/webhooks/midtrans', [PaymentWebhookController::class, 'midtrans'])->name('webhooks.midtrans');
Route::post('/webhooks/xendit', [PaymentWebhookController::class, 'xendit'])->name('webhooks.xendit');

Route::middleware('auth')->group(function () {
    Route::get('/payments/mock/{orderId}', [MockPaymentController::class, 'show'])->name('payments.mock.show');
    Route::post('/payments/mock/{orderId}', [MockPaymentController::class, 'complete'])->name('payments.mock.complete');

    Route::get('/onboarding', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('/onboarding/check-subdomain', [OnboardingController::class, 'checkSubdomain'])->name('onboarding.check-subdomain');

    Route::get('/tenant/settings', [TenantSettingsController::class, 'edit'])->name('tenant.settings.edit');
    Route::post('/tenant/settings', [TenantSettingsController::class, 'update'])->name('tenant.settings.update');

    Route::get('/app/invoices/{invoice}/proof', [InvoiceProofController::class, 'show'])->name('invoices.proof');
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
