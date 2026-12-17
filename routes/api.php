<?php declare(strict_types=1);

use App\Http\Controllers\Url\UrlController;
use App\Http\Middleware\RestrictShortlinkTargets;
use App\Http\Middleware\VerifyShortlinksSecret;
use Illuminate\Support\Facades\Route;

Route::get('/{key_url}', [UrlController::class, 'index'])->name('url.index');
Route::post('/url', [UrlController::class, 'create'])
    // The secret is checked before the rate limit is counted (see the priority list in bootstrap/app.php).
    ->middleware([VerifyShortlinksSecret::class, 'throttle:shortlinks-create', RestrictShortlinkTargets::class])
    ->name('url.create');
