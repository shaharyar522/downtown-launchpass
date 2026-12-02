<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QrRedirectController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website (no login)
|--------------------------------------------------------------------------
*/
Route::redirect('/', '/register');

Route::get('/register', [RegistrationController::class, 'create'])->name('register');
Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:registrations')->name('register.store');
Route::get('/register/success', [RegistrationController::class, 'success'])->name('register.success');

Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');

// Signed links e-mailed to the customer – cannot be guessed or enumerated.
Route::middleware('signed')->group(function () {
    Route::get('/voucher/{code}', [VoucherController::class, 'show'])->name('voucher.show');
    Route::get('/voucher/{code}/pdf', [VoucherController::class, 'pdf'])->name('voucher.pdf');
});

// Permanent QR code redirect – the printed QR always points here.
Route::get('/go/{slug}', QrRedirectController::class)->name('qr.redirect');

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->name('login.attempt');
        Route::get('forgot-password', [Admin\PasswordResetController::class, 'request'])->name('password.request');
        Route::post('forgot-password', [Admin\PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
        Route::get('reset-password/{token}', [Admin\PasswordResetController::class, 'reset'])->name('password.reset');
        Route::post('reset-password', [Admin\PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
    });

    Route::middleware('auth')->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');

        // Registrations
        Route::get('registrations', [Admin\RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('registrations/export', [Admin\RegistrationController::class, 'export'])->name('registrations.export');
        Route::get('registrations/{registration}', [Admin\RegistrationController::class, 'show'])->name('registrations.show');
        Route::patch('registrations/{registration}/status', [Admin\RegistrationController::class, 'updateStatus'])->name('registrations.status');
        Route::post('registrations/{registration}/resend', [Admin\RegistrationController::class, 'resend'])->name('registrations.resend');
        Route::post('registrations/{registration}/notify-admin', [Admin\RegistrationController::class, 'notifyAdmin'])->name('registrations.notify-admin');
        Route::post('registrations/{registration}/voucher', [Admin\RegistrationController::class, 'issueOrReplaceVoucher'])->name('registrations.voucher');
        Route::delete('registrations/{registration}', [Admin\RegistrationController::class, 'destroy'])->name('registrations.destroy');

        // Vouchers
        Route::get('vouchers', [Admin\VoucherController::class, 'index'])->name('vouchers.index');
        Route::patch('vouchers/{voucher}/status', [Admin\VoucherController::class, 'updateStatus'])->name('vouchers.status');

        // Time slots
        Route::get('time-slots', [Admin\TimeSlotController::class, 'index'])->name('time-slots.index');
        Route::post('time-slots', [Admin\TimeSlotController::class, 'store'])->name('time-slots.store');
        Route::put('time-slots/{timeSlot}', [Admin\TimeSlotController::class, 'update'])->name('time-slots.update');
        Route::patch('time-slots/{timeSlot}/toggle', [Admin\TimeSlotController::class, 'toggle'])->name('time-slots.toggle');
        Route::patch('time-slots/{timeSlot}/move/{direction}', [Admin\TimeSlotController::class, 'move'])->whereIn('direction', ['up', 'down'])->name('time-slots.move');
        Route::delete('time-slots/{timeSlot}', [Admin\TimeSlotController::class, 'destroy'])->name('time-slots.destroy');
        Route::put('time-slots-options', [Admin\TimeSlotController::class, 'updateNotVisiting'])->name('time-slots.not-visiting');

        // Settings
        Route::get('settings/general', [Admin\SettingsController::class, 'general'])->name('settings.general');
        Route::put('settings/general', [Admin\SettingsController::class, 'updateGeneral'])->name('settings.general.update');
        Route::get('settings/launch', [Admin\SettingsController::class, 'launch'])->name('settings.launch');
        Route::put('settings/launch', [Admin\SettingsController::class, 'updateLaunch'])->name('settings.launch.update');
        Route::get('settings/voucher', [Admin\SettingsController::class, 'voucher'])->name('settings.voucher');
        Route::put('settings/voucher', [Admin\SettingsController::class, 'updateVoucher'])->name('settings.voucher.update');
        Route::get('settings/voucher/preview/{format}', [Admin\SettingsController::class, 'voucherPreview'])->whereIn('format', ['card', 'simple', 'both'])->name('settings.voucher.preview');
        Route::get('settings/voucher/preview-pdf', [Admin\SettingsController::class, 'voucherPreviewPdf'])->name('settings.voucher.preview-pdf');
        Route::get('settings/email', [Admin\EmailSettingsController::class, 'edit'])->name('settings.email');
        Route::put('settings/email', [Admin\EmailSettingsController::class, 'update'])->name('settings.email.update');
        Route::post('settings/email/test', [Admin\EmailSettingsController::class, 'test'])->name('settings.email.test');
        Route::post('settings/email/retry-failed', [Admin\EmailSettingsController::class, 'retryFailed'])->name('settings.email.retry');

        // QR code
        Route::get('qr-code', [Admin\QrCodeController::class, 'index'])->name('qr.index');
        Route::put('qr-code', [Admin\QrCodeController::class, 'update'])->name('qr.update');
        Route::get('qr-code/png', [Admin\QrCodeController::class, 'png'])->name('qr.png');
        Route::get('qr-code/pdf', [Admin\QrCodeController::class, 'pdf'])->name('qr.pdf');

        // Profile
        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');
    });
});
