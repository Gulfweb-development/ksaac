<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\SetSiteLocale;
use Illuminate\Support\Facades\Route;

// Public site: Arabic at /, English under /en. Page routes live in routes/site.php.
foreach (['ar' => '', 'en' => 'en'] as $locale => $prefix) {
    Route::prefix($prefix)
        ->middleware(SetSiteLocale::class.':'.$locale)
        ->name($locale === 'en' ? 'en.' : '')
        ->group(base_path('routes/site.php'));
}

Route::get('storage/.cache/{imgPath}', [ImageController::class, 'manipulation'])
    ->where('imgPath', '.*')
    ->name('image.manipulation');

Route::get('download/{media:uuid}', DownloadController::class)->name('download');

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');

// Unknown addresses still pass through the web group, so ApplyRedirects can redirect them before the 404.
Route::fallback(fn () => abort(404));
