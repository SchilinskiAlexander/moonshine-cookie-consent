<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineCookieConsent\Http\Controllers\ConsentLogController;

Route::middleware(['web', 'throttle:20,1'])
    ->post('cookie-einwilligung', ConsentLogController::class)
    ->name('cookie-consent.store');
