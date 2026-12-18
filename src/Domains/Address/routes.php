<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\Address\Http\Controllers\AddressController;
use RefactorCircus\Callsheet\Domains\Address\Http\Controllers\CountryController;

Route::get('addresses', [AddressController::class, 'index'])->name('addresses.index');
Route::post('contacts/{contact}/addresses', [AddressController::class, 'store'])->name('contacts.addresses.store')->whereUlid('contact');
Route::get('addresses/{address}', [AddressController::class, 'show'])->name('addresses.show')->whereUlid('address');
Route::patch('addresses/{address}', [AddressController::class, 'update'])->name('addresses.update')->whereUlid('address');
Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy')->whereUlid('address');
Route::post('addresses/check', [AddressController::class, 'check'])->name('addresses.check');
Route::post('addresses/{address}/verify', [AddressController::class, 'verify'])->name('addresses.verify')->whereUlid('address');
Route::post('addresses/{address}/apply-suggestion', [AddressController::class, 'applySuggestion'])->name('addresses.apply-suggestion')->whereUlid('address');
Route::get('countries', [CountryController::class, 'index'])->name('countries.index');
Route::get('countries/{code}', [CountryController::class, 'show'])->name('countries.show');
