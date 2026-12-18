<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\ContactPoint\Http\Controllers\ContactPointController;

Route::get('contacts/{contact}/contact-points', [ContactPointController::class, 'index'])->name('contacts.points.index')->whereUlid('contact');
Route::post('contacts/{contact}/contact-points', [ContactPointController::class, 'store'])->name('contacts.points.store')->whereUlid('contact');
Route::patch('contact-points/{point}', [ContactPointController::class, 'update'])->name('points.update')->whereUlid('point');
Route::delete('contact-points/{point}', [ContactPointController::class, 'destroy'])->name('points.destroy')->whereUlid('point');
