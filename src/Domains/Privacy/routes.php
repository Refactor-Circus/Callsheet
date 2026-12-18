<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\Privacy\Http\Controllers\PrivacyController;

Route::get('self/export', [PrivacyController::class, 'export'])->name('self.export');
Route::post('privacy/erase-matching', [PrivacyController::class, 'eraseMatching'])->name('privacy.erase-matching');
