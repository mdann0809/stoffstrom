<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// --- Anmeldung (nur für nicht angemeldete Besucher) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// --- Alles Weitere nur nach Anmeldung ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Startseite: Fahrer werden in ihren Bereich weitergeleitet
    Route::get('/', function () {
        if (auth()->user()->isDriver()) {
            return redirect()->route('fahrer');
        }

        return view('start');
    })->name('start');

    // Fahrer-Bereich (Container folgen in Stufe 3)
    Route::get('/fahrer', fn () => view('fahrer.index'))->name('fahrer');

    // Benutzerverwaltung: nur Vollzugriff
    Route::middleware('can:verwalten')->group(function () {
        Route::resource('benutzer', UserController::class)
            ->except(['show', 'destroy'])
            ->parameters(['benutzer' => 'user']);
    });
});
