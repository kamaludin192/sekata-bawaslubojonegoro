<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('SystemReady', [
        'appName' => config('app.name', 'SEKATA'),
    ]);
});
