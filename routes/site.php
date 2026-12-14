<?php

use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\NewsController;
use Illuminate\Support\Facades\Route;

// Registered twice by routes/web.php: once at / (ar) and once under /en (en.*).
Route::get('/', HomeController::class)->name('home');
Route::get('news', [NewsController::class, 'index'])->name('news.index');
Route::get('news/{slug}', [NewsController::class, 'show'])->name('news.show');
