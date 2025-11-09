<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\RenewalsController;

Route::prefix('v1')->middleware(['auth'])->group(function () {
    Route::post('/renewals', [RenewalsController::class, 'store'])
        ->name('renewals.store');
});
