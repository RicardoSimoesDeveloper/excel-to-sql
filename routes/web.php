<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ExcelSqlController;

Route::get('/', function () {
    return Inertia::render('Home');
});

Route::post('/import-excel', [ExcelSqlController::class, 'import']);