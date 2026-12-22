<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ShortLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShortLinkController::class, 'index'])->name('short-links.index');
Route::get('/health', [HealthController::class, 'check'])->name('health');
Route::post('/short-links', [ShortLinkController::class, 'store'])->name('short-links.store');
Route::patch('/short-links/{shortLink}/deactivate', [ShortLinkController::class, 'deactivate'])->name('short-links.deactivate');
Route::delete('/short-links/{shortLink}', [ShortLinkController::class, 'destroy'])->name('short-links.destroy');

Route::get('/{code}', [ShortLinkController::class, 'redirect'])
    ->where('code', '[A-Za-z0-9-]+')
    ->name('short-links.redirect');