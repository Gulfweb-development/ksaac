<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/{locale}', function ($locale) {
    if (in_array($locale, config('app.supported_locales'))) {
        session(['locale' => $locale]);

        return redirect()->back();
    }
})->name('lang.switch')
    ->where('locale', implode('|', config('app.supported_locales')));

Route::get('storage/.cache/{imgPath}', [ImageController::class, 'manipulation'])
    ->where('imgPath', '.*')
    ->name('image.manipulation');

Route::get('download/{media:uuid}', DownloadController::class)->name('download');

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');

// Unknown addresses still pass through the web group, so ApplyRedirects can redirect them before the 404.
Route::fallback(fn () => abort(404));
