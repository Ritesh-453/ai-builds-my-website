<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessResearchController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/businesses');
Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
Route::get('/businesses/{business}', [BusinessController::class, 'show'])->whereNumber('business')->name('businesses.show');
Route::post('/businesses/{business}/research', [BusinessResearchController::class, 'run'])->whereNumber('business')->name('businesses.research');

Route::post('/businesses/{business}/facts/extract', [\App\Http\Controllers\BusinessFactController::class, 'extract'])
    ->whereNumber('business')->name('businesses.facts.extract');
Route::post('/businesses/{business}/facts/{fact}/review', [\App\Http\Controllers\BusinessFactController::class, 'review'])
    ->whereNumber('business')->whereNumber('fact')->name('businesses.facts.review');

// Step 5: multi-page website generation and private draft preview.
\Illuminate\Support\Facades\Route::get('/businesses/{business}/website', [\App\Http\Controllers\BusinessWebsiteController::class, 'show'])
    ->name('businesses.website.show');
\Illuminate\Support\Facades\Route::post('/businesses/{business}/website/generate', [\App\Http\Controllers\BusinessWebsiteController::class, 'generate'])
    ->name('businesses.website.generate');

// Step 6: website editor.
\Illuminate\Support\Facades\Route::get('/businesses/{business}/website/edit', [\App\Http\Controllers\BusinessWebsiteController::class, 'edit'])
    ->name('businesses.website.edit');
\Illuminate\Support\Facades\Route::put('/businesses/{business}/website', [\App\Http\Controllers\BusinessWebsiteController::class, 'update'])
    ->name('businesses.website.update');

// Step 7: public websites and publishing controls.
\Illuminate\Support\Facades\Route::get('/sites/{slug}', [\App\Http\Controllers\PublicWebsiteController::class, 'show'])
    ->where('slug', '[A-Za-z0-9-]+')->name('public.websites.show');
\Illuminate\Support\Facades\Route::post('/businesses/{business}/website/publish', [\App\Http\Controllers\BusinessWebsiteController::class, 'publish'])
    ->whereNumber('business')->name('businesses.website.publish');
\Illuminate\Support\Facades\Route::post('/businesses/{business}/website/unpublish', [\App\Http\Controllers\BusinessWebsiteController::class, 'unpublish'])
    ->whereNumber('business')->name('businesses.website.unpublish');
