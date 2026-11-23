<?php

use Illuminate\Support\Facades\Route;

// Startseite (vorläufig: zeigt, dass die App läuft)
Route::get('/', function () {
    return view('start');
});
