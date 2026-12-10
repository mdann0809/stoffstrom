<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ChargeEventController;
use App\Http\Controllers\ChargeLocationController;
use App\Http\Controllers\ClassificationController;
use App\Http\Controllers\CollectionHeapController;
use App\Http\Controllers\ConstructionSiteController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContainerController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DisposalSiteController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DriverContainerController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WasteCodeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- Anmeldung (nur für nicht angemeldete Besucher) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// --- Nächtliche Aufgaben (all-inkl-Cronjob ruft diese Adresse auf, geschützt durch geheimen Schlüssel) ---
Route::get('/cron/{token}', [CronController::class, 'nightly'])
    ->middleware('throttle:10,60')
    ->where('token', '[A-Za-z0-9]+')
    ->name('cron');

// --- Alles Weitere nur nach Anmeldung ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Startseite = Chargen-Liste; Fahrer werden in ihren Bereich weitergeleitet
    Route::get('/', function (Request $request) {
        if (auth()->user()->isDriver()) {
            return redirect()->route('fahrer');
        }

        return app(ChargeController::class)->index($request);
    })->name('start');

    // Fahrer-Bereich: Container (Stufe 3) – Fahrer und Vollzugriff
    Route::middleware('can:container')->prefix('fahrer')->group(function () {
        Route::get('/', [DriverContainerController::class, 'index'])->name('fahrer');
        Route::get('/container/{container}', [DriverContainerController::class, 'show'])->name('fahrer.container');
        Route::get('/container/{container}/belegen', [DriverContainerController::class, 'create'])->name('fahrer.belegen');
        Route::post('/container/{container}/belegen', [DriverContainerController::class, 'store'])->name('fahrer.belegen.store');
        Route::post('/container/{container}/freigeben', [DriverContainerController::class, 'release'])->name('fahrer.freigeben');
        Route::get('/container/{container}/beim-kunden', [DriverContainerController::class, 'atCustomerForm'])->name('fahrer.beimkunden.form');
        Route::post('/container/{container}/beim-kunden', [DriverContainerController::class, 'atCustomer'])->name('fahrer.beimkunden');
        Route::get('/container/{container}/zurueck', [DriverContainerController::class, 'returnForm'])->name('fahrer.zurueck.form');
        Route::post('/container/{container}/zurueck', [DriverContainerController::class, 'returnEmpty'])->name('fahrer.zurueck');
        Route::post('/container/{container}/daten', [DriverContainerController::class, 'updateData'])->name('fahrer.daten');
        Route::post('/container/{container}/fotos', [DriverContainerController::class, 'storePhotos'])->name('fahrer.fotos');
    });
    // Container-Fotos: Fahrer und Büro
    Route::get('/container-fotos/{photo}', [DriverContainerController::class, 'showPhoto'])->name('container.foto');

    // Stammdaten: Namen der Platzhalter in den Adressen
    $parameters = [
        'kunden' => 'customer',
        'baustellen' => 'site',
        'betreiber' => 'operator',
        'entsorgungsstellen' => 'disposalSite',
        'einstufungen' => 'classification',
        'chargen' => 'charge',
        'container' => 'container',
        'sammelhaufwerke' => 'heap',
    ];

    // Mein Zugang: jeder Benutzer verwaltet seinen eigenen Zugang (Mike, 25.11.2026)
    Route::get('/mein-zugang', [AccountController::class, 'edit'])->name('mein-zugang');
    Route::put('/mein-zugang', [AccountController::class, 'update'])->name('mein-zugang.update');

    // NUR VOLLZUGRIFF: fremde Benutzer, endgültig löschen, Datensicherung, Archiv-Export (Mike, 25.11.2026)
    Route::middleware('can:admin')->group(function () {
        Route::resource('benutzer', UserController::class)
            ->except(['show', 'destroy'])
            ->parameters(['benutzer' => 'user']);

        // Export & Backup (Kap. 8)
        Route::get('/export', [ExportController::class, 'index'])->name('export');
        Route::post('/export/archiv', [ExportController::class, 'archive'])->name('export.archiv');
        Route::post('/export/backup', [ExportController::class, 'backup'])->name('export.backup');
        Route::get('/export/backup/{name}', [ExportController::class, 'download'])->name('export.download');

        Route::delete('/papierkorb/{type}/{id}', [TrashController::class, 'forceDelete'])->whereNumber('id')->name('papierkorb.force');
    });

    // ÄNDERN: Vollzugriff und Mitarbeiter (muss vor den Ansicht-Routen stehen, wegen ".../create")
    Route::middleware('can:verwalten')->group(function () use ($parameters) {
        Route::resource('kunden', CustomerController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('baustellen', ConstructionSiteController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('betreiber', OperatorController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('entsorgungsstellen', DisposalSiteController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::resource('einstufungen', ClassificationController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);

        Route::resource('container', ContainerController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::post('/container/{container}/zuordnen', [ContainerController::class, 'assign'])->name('container.zuordnen');

        // Benachrichtigungen (Glocke)
        Route::get('/benachrichtigungen', [NotificationController::class, 'index'])->name('benachrichtigungen');
        Route::get('/benachrichtigungen/{id}', [NotificationController::class, 'open'])->name('benachrichtigungen.open');
        Route::post('/benachrichtigungen/gelesen', [NotificationController::class, 'readAll'])->name('benachrichtigungen.gelesen');

        // Chargen: anlegen, bearbeiten, Status, Lagerorte
        Route::resource('chargen', ChargeController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::post('/chargen/{charge}/status', [ChargeController::class, 'updateStatus'])->name('chargen.status');
        Route::post('/chargen/{charge}/reaktivieren', [ChargeController::class, 'reactivate'])->name('chargen.reaktivieren');
        Route::get('/chargen/{charge}/abschlussbericht/grundlage', [ChargeController::class, 'finalReportBase'])->name('chargen.abschlussbericht.grundlage');
        Route::post('/chargen/{charge}/abschlussbericht', [ChargeController::class, 'storeFinalReport'])->name('chargen.abschlussbericht.store');
        Route::post('/chargen/{charge}/lagerorte', [ChargeLocationController::class, 'store'])->name('chargen.lagerorte.store');
        Route::put('/chargen/{charge}/lagerorte/{location}', [ChargeLocationController::class, 'update'])->name('chargen.lagerorte.update');
        Route::delete('/chargen/{charge}/lagerorte/{location}', [ChargeLocationController::class, 'destroy'])->name('chargen.lagerorte.destroy');

        // Papierkorb: löschen, wiederherstellen, endgültig löschen
        Route::delete('/chargen/{charge}', [TrashController::class, 'deleteCharge'])->name('chargen.destroy');
        Route::delete('/baustellen/{site}', [TrashController::class, 'deleteSite'])->name('baustellen.destroy');
        Route::delete('/kunden/{customer}', [TrashController::class, 'deleteCustomer'])->name('kunden.destroy');
        Route::delete('/betreiber/{operator}', [TrashController::class, 'deleteOperator'])->name('betreiber.destroy');
        Route::get('/papierkorb', [TrashController::class, 'index'])->name('papierkorb');
        Route::post('/papierkorb/{type}/{id}/wiederherstellen', [TrashController::class, 'restore'])->whereNumber('id')->name('papierkorb.restore');

        // Dokumente und Verlauf
        Route::post('/chargen/{charge}/dokumente', [DocumentController::class, 'store'])->name('dokumente.store');
        Route::delete('/dokumente/{document}', [DocumentController::class, 'destroy'])->name('dokumente.destroy');
        Route::post('/chargen/{charge}/verlauf', [ChargeEventController::class, 'store'])->name('verlauf.store');
        Route::delete('/chargen/{charge}/verlauf/{event}', [ChargeEventController::class, 'destroy'])->name('verlauf.destroy');

        // Sammelhaufwerke Grube Linden (Stufe 2)
        Route::resource('sammelhaufwerke', CollectionHeapController::class)->only(['create', 'store', 'edit', 'update'])->parameters($parameters);
        Route::post('/sammelhaufwerke/{heap}/status', [CollectionHeapController::class, 'updateStatus'])->name('sammelhaufwerke.status');
        Route::post('/sammelhaufwerke/{heap}/freigeben', [CollectionHeapController::class, 'release'])->name('sammelhaufwerke.freigeben');
        Route::post('/sammelhaufwerke/{heap}/ablehnen', [CollectionHeapController::class, 'reject'])->name('sammelhaufwerke.ablehnen');
        Route::post('/sammelhaufwerke/{heap}/folge-charge', [CollectionHeapController::class, 'followUpCharge'])->name('sammelhaufwerke.folgecharge');
        Route::post('/sammelhaufwerke/{heap}/dokumente', [CollectionHeapController::class, 'storeDocument'])->name('sammelhaufwerke.dokumente.store');
        Route::delete('/haufwerk-dokumente/{document}', [CollectionHeapController::class, 'destroyDocument'])->name('sammelhaufwerke.dokumente.destroy');
        Route::delete('/sammelhaufwerke/{heap}', [CollectionHeapController::class, 'destroy'])->name('sammelhaufwerke.destroy');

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
        Route::resource('chargen', ChargeController::class)->only(['show'])->parameters($parameters);
        Route::get('/dokumente/{document}', [DocumentController::class, 'show'])->name('dokumente.show');
        Route::get('/chargen/{charge}/steckbrief', [ChargeController::class, 'factSheet'])->name('chargen.steckbrief');
        Route::get('/protokoll/{type}/{id}', [AuditLogController::class, 'show'])->whereNumber('id')->name('protokoll');
        Route::resource('container', ContainerController::class)->only(['index'])->parameters($parameters);
        Route::resource('sammelhaufwerke', CollectionHeapController::class)->only(['index', 'show'])->parameters($parameters);
        Route::get('/haufwerk-dokumente/{document}', [CollectionHeapController::class, 'showDocument'])->name('sammelhaufwerke.dokumente.show');
        Route::get('/avv', [WasteCodeController::class, 'index'])->name('avv.index');
        Route::view('/verwaltung', 'verwaltung.index')->name('verwaltung');
        // Stammdaten bündeln Kunden, Baustellen, Entsorgungsstellen, Sammelhaufwerke (Mike, 10.12.2026)
        Route::view('/stammdaten', 'stammdaten.index')->name('stammdaten');
    });
});
