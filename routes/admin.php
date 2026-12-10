<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

// Sign-in (throttled). Default address /admin/login; Admin > Security can move it to a secret address (App\Support\AdminLogin), and its 2FA and
// passkey steps live under it. With a custom address /admin/login and every other /admin URL answer 404 to visitors who are not signed in.
$loginPath = \App\Support\AdminLogin::path();
Route::name('admin.')->middleware('guest:admin')->group(function () use ($loginPath) {
    Route::get($loginPath, [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post($loginPath, [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.submit');
    Route::get($loginPath.'/verify', [Admin\AuthController::class, 'showTwoFactor'])->name('two-factor');
    Route::post($loginPath.'/verify', [Admin\AuthController::class, 'verifyTwoFactor'])->middleware('throttle:admin-2fa')->name('two-factor.verify');
    Route::post($loginPath.'/passkey/options', [Admin\AuthController::class, 'passkeyOptions'])->middleware('throttle:admin-passkey')->name('passkey.options');
    Route::post($loginPath.'/passkey', [Admin\AuthController::class, 'passkeyLogin'])->middleware('throttle:admin-passkey')->name('passkey.login');
});

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware(['auth:admin', 'admin.role'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // My security: own password, 2FA, passkeys (every role)
        Route::get('account', [Admin\AccountController::class, 'edit'])->name('account.edit');
        Route::put('account/password', [Admin\AccountController::class, 'password'])->name('account.password');
        Route::post('account/two-factor', [Admin\AccountController::class, 'twoFactorStart'])->name('account.two-factor.start');
        Route::post('account/two-factor/confirm', [Admin\AccountController::class, 'twoFactorConfirm'])->name('account.two-factor.confirm');
        Route::delete('account/two-factor/setup', [Admin\AccountController::class, 'twoFactorCancel'])->name('account.two-factor.cancel');
        Route::post('account/two-factor/recovery-codes', [Admin\AccountController::class, 'recoveryCodes'])->name('account.two-factor.recovery');
        Route::delete('account/two-factor', [Admin\AccountController::class, 'twoFactorDisable'])->name('account.two-factor.disable');
        Route::post('account/passkeys/options', [Admin\AccountController::class, 'passkeyOptions'])->name('account.passkeys.options');
        Route::post('account/passkeys', [Admin\AccountController::class, 'passkeyStore'])->name('account.passkeys.store');
        Route::delete('account/passkeys/{id}', [Admin\AccountController::class, 'passkeyDestroy'])->name('account.passkeys.destroy');

        // Enquiries
        Route::get('enquiries/export', [Admin\EnquiryController::class, 'export'])->name('enquiries.export');
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::post('enquiries/{enquiry}/sheet-retry', [Admin\EnquiryController::class, 'retrySheet'])->name('enquiries.sheet-retry');
        Route::post('enquiries/{enquiry}/ghl-retry', [Admin\EnquiryController::class, 'retryGhl'])->name('enquiries.ghl-retry');

        // Packages
        Route::put('packages-order', [Admin\PackageController::class, 'reorder'])->name('packages.reorder');
        Route::post('packages/bulk/{action}', [Admin\PackageController::class, 'bulk'])->whereIn('action', ['trash', 'restore', 'publish', 'unpublish', 'sample', 'unsample', 'feature', 'unfeature'])->name('packages.bulk');
        Route::resource('packages', Admin\PackageController::class)->except('show');
        Route::post('packages/{package}/duplicate', [Admin\PackageController::class, 'duplicate'])->name('packages.duplicate');
        Route::post('packages/{package}/toggle/{field}', [Admin\PackageController::class, 'toggle'])->whereIn('field', ['is_published', 'is_featured'])->name('packages.toggle');

        Route::resource('tour-types', Admin\TourTypeController::class)->except('show')->parameters(['tour-types' => 'tour_type']);
        Route::resource('destinations', Admin\DestinationController::class)->except('show');
        Route::resource('golf-courses', Admin\GolfCourseController::class)->except('show')->parameters(['golf-courses' => 'golf_course']);
        Route::resource('travel-styles', Admin\TravelStyleController::class)->except('show')->parameters(['travel-styles' => 'travel_style']);

        // Quiz
        Route::get('quiz', [Admin\QuizController::class, 'index'])->name('quiz.index');
        Route::post('quiz', [Admin\QuizController::class, 'store'])->name('quiz.store');
        Route::put('quiz/{step}', [Admin\QuizController::class, 'update'])->name('quiz.update');
        Route::delete('quiz/{step}', [Admin\QuizController::class, 'destroy'])->name('quiz.destroy');

        // Pages, testimonials, FAQs, blog
        Route::get('pages', [Admin\PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
        Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
        Route::resource('faqs', Admin\FaqController::class)->except('show');
        Route::resource('team', Admin\TeamController::class)->except('show');
        Route::resource('posts', Admin\PostController::class)->except('show');

        // Settings, users, media
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::get('gohighlevel', [Admin\GhlController::class, 'edit'])->name('ghl.edit');
        Route::put('gohighlevel', [Admin\GhlController::class, 'update'])->name('ghl.update');
        Route::post('gohighlevel/test', [Admin\GhlController::class, 'test'])->name('ghl.test');
        Route::post('gohighlevel/setup', [Admin\GhlController::class, 'setup'])->name('ghl.setup');
        Route::get('google-sheets', [Admin\SheetsController::class, 'edit'])->name('sheets.edit');
        Route::put('google-sheets', [Admin\SheetsController::class, 'update'])->name('sheets.update');
        Route::post('google-sheets/test', [Admin\SheetsController::class, 'test'])->name('sheets.test');
        Route::get('recaptcha',[Admin\RecaptchaController::class, 'edit'])->name('recaptcha.edit');
        Route::put('recaptcha', [Admin\RecaptchaController::class, 'update'])->name('recaptcha.update');
        Route::post('recaptcha/test', [Admin\RecaptchaController::class, 'test'])->name('recaptcha.test');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::resource('snippets', Admin\SnippetController::class)->except('show'); // Header & Footer code (administrators only)
        Route::get('maintenance', [Admin\MaintenanceController::class, 'edit'])->name('maintenance.edit');   // maintenance mode on/off (administrators only)
        Route::put('maintenance', [Admin\MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::get('security', [Admin\SecurityController::class, 'edit'])->name('security.edit');   // lockout, login address, 2FA policy, threat network (administrators only)
        Route::put('security', [Admin\SecurityController::class, 'update'])->name('security.update');
        Route::put('security/threat-test', [Admin\SecurityController::class, 'threatTest'])->name('security.threat-test');
        Route::post('security/blocks', [Admin\SecurityController::class, 'block'])->name('security.block');
        Route::delete('security/blocks/{ip}', [Admin\SecurityController::class, 'unblock'])->where('ip', '[0-9a-fA-F:.]+')->name('security.unblock');
        // History: who changed what (Editors may read); restoring and the Trash are for administrators only
        Route::get('history', [Admin\HistoryController::class, 'index'])->name('history.index');
        Route::get('history/{log}', [Admin\HistoryController::class, 'show'])->name('history.show');
        Route::post('history/{log}/preview', [Admin\HistoryController::class, 'preview'])->name('history.preview');
        Route::post('history/{log}/restore', [Admin\HistoryController::class, 'restore'])->name('history.restore');
        Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash.index');
        Route::post('trash/passkey/options', [Admin\TrashController::class, 'passkeyOptions'])->middleware('throttle:admin-passkey')->name('trash.passkey.options');
        Route::post('trash/passkey', [Admin\TrashController::class, 'passkeyConfirm'])->middleware('throttle:admin-passkey')->name('trash.passkey.confirm');
        Route::post('trash/{type}/{id}/restore', [Admin\TrashController::class, 'restore'])->whereNumber('id')->name('trash.restore');
        Route::delete('trash/{type}/{id}', [Admin\TrashController::class, 'destroy'])->whereNumber('id')->middleware('throttle:10,1')->name('trash.destroy');
        Route::post('users/{user}/reset-two-factor', [Admin\AdminUserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');   // for someone who lost their phone and recovery codes
        Route::resource('users', Admin\AdminUserController::class)->except('show');
        Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');
    });
});
