<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClassificationController;
use App\Http\Controllers\ConstructionSiteController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DisposalSiteController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WasteCodeController;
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

    // Stammdaten: Namen der Platzhalter in den Adressen
    $parameters = [
        'kunden' => 'customer',
        'baustellen' => 'site',
        'betreiber' => 'operator',
        'entsorgungsstellen' => 'disposalSite',
        'einstufungen' => 'classification',
    ];

    // ÄNDERN: nur Vollzugriff (muss vor den Ansicht-Routen stehen, wegen ".../create")
    Route::middleware('can:verwalten')->group(function () use ($parameters) {
        Route::resource('benutzer', UserController::class)
            ->except(['show', 'destroy'])
            ->parameters(['benutzer' => 'user']);

        Route::resource('kunden', CustomerController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('baustellen', ConstructionSiteController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('betreiber', OperatorController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('entsorgungsstellen', DisposalSiteController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('einstufungen', ClassificationController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);

        // Ansprechpartner eines Kunden
        Route::post('/kunden/{customer}/ansprechpartner', [ContactController::class, 'store'])->name('ansprechpartner.store');
        Route::get('/ansprechpartner/{contact}/edit', [ContactController::class, 'edit'])->name('ansprechpartner.edit');
        Route::put('/ansprechpartner/{contact}', [ContactController::class, 'update'])->name('ansprechpartner.update');
        Route::delete('/ansprechpartner/{contact}', [ContactController::class, 'destroy'])->name('ansprechpartner.destroy');
    });

    // ANSEHEN: Büro (Vollzugriff und Nur lesen), keine Fahrer
    Route::middleware('can:buero')->group(function () use ($parameters) {
        Route::resource('kunden', CustomerController::class)->only(['index', 'show'])->parameters($parameters);
        Route::resource('baustellen', ConstructionSiteController::class)->only(['index', 'show'])->parameters($parameters);
        Route::resource('betreiber', OperatorController::class)->only(['index'])->parameters($parameters);
        Route::resource('entsorgungsstellen', DisposalSiteController::class)->only(['index'])->parameters($parameters);
        Route::resource('einstufungen', ClassificationController::class)->only(['index'])->parameters($parameters);
        Route::get('/avv', [WasteCodeController::class, 'index'])->name('avv.index');
        Route::view('/verwaltung', 'verwaltung.index')->name('verwaltung');
    });
});
