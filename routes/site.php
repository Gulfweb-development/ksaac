<?php

use App\Http\Controllers\Site\HomeController;
use Illuminate\Support\Facades\Route;

// Registered twice by routes/web.php: once at / (ar) and once under /en (en.*).
Route::get('/', HomeController::class)->name('home');
