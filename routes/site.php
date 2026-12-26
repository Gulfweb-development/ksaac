<?php

use App\Http\Controllers\Site\AboutController;
use App\Http\Controllers\Site\ConferenceController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\KidsStoryController;
use App\Http\Controllers\Site\LibraryController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\ProjectController;
use App\Http\Controllers\Site\PublicationController;
use Illuminate\Support\Facades\Route;

// Registered twice by routes/web.php: once at / (ar) and once under /en (en.*).
Route::get('/', HomeController::class)->name('home');
Route::get('news', [NewsController::class, 'index'])->name('news.index');
Route::get('news/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('publications', [PublicationController::class, 'index'])->name('publications.index');
Route::get('publications/{slug}', [PublicationController::class, 'show'])->name('publications.show');
Route::view('purchase', 'pages.purchase')->name('purchase');
Route::get('events', [ConferenceController::class, 'index'])->name('events.index');
Route::get('events/{slug}', [ConferenceController::class, 'show'])->name('events.show');
Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('kids', [KidsStoryController::class, 'index'])->name('kids.index');
Route::get('kids/{slug}', [KidsStoryController::class, 'show'])->name('kids.show');
Route::get('about', [AboutController::class, 'about'])->name('about');
Route::get('board', [AboutController::class, 'board'])->name('board');
Route::get('assembly', [AboutController::class, 'assembly'])->name('assembly');
Route::get('library', [LibraryController::class, 'index'])->name('library');
Route::view('contact', 'pages.contact')->name('contact');
