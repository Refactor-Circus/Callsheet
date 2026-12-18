<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\Contact\Http\Controllers\ContactController;
use RefactorCircus\Callsheet\Domains\Contact\Http\Controllers\SelfController;

Route::get('contacts', [ContactController::class, 'index'])->name('contacts.index');
Route::post('contacts', [ContactController::class, 'store'])->name('contacts.store');
Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show')->whereUlid('contact');
Route::patch('contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update')->whereUlid('contact');
Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy')->whereUlid('contact');
Route::post('contacts/{contact}/copy', [ContactController::class, 'copy'])->name('contacts.copy')->whereUlid('contact');
Route::get('self', [SelfController::class, 'show'])->name('self.show');
