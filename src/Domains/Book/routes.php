<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\Book\Http\Controllers\DefaultController;
use RefactorCircus\Callsheet\Domains\Book\Http\Controllers\DuplicateController;
use RefactorCircus\Callsheet\Domains\Book\Http\Controllers\LookupController;
use RefactorCircus\Callsheet\Domains\Book\Http\Controllers\StatsController;

Route::post('contacts/lookup', [LookupController::class, 'contacts'])->name('contacts.lookup');
Route::post('addresses/lookup', [LookupController::class, 'addresses'])->name('addresses.lookup');
Route::get('contacts/duplicates', [DuplicateController::class, 'index'])->name('contacts.duplicates');
Route::post('contacts/merge', [DuplicateController::class, 'merge'])->name('contacts.merge');
Route::get('defaults', [DefaultController::class, 'index'])->name('defaults.index');
Route::put('defaults/{purpose}', [DefaultController::class, 'update'])->name('defaults.update')->where('purpose', '[a-z0-9_]+');
Route::delete('defaults/{purpose}', [DefaultController::class, 'destroy'])->name('defaults.destroy')->where('purpose', '[a-z0-9_]+');
Route::get('resolve/{purpose}', [DefaultController::class, 'resolve'])->name('resolve.show')->where('purpose', '[a-z0-9_]+');
Route::get('stats', [StatsController::class, 'show'])->name('stats.show');
