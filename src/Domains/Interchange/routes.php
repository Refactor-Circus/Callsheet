<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\Interchange\Http\Controllers\InterchangeController;

Route::get('contacts/export', [InterchangeController::class, 'export'])->name('contacts.export');
Route::post('contacts/import', [InterchangeController::class, 'import'])->name('contacts.import');
