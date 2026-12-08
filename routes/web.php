<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessResearchController;
use App\Http\Middleware\AdminAccess;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', [AdminAuthController::class, 'show'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.submit');

// Published customer websites are intentionally accessible without admin login.
Route::get('/sites/{slug}', [\App\Http\Controllers\PublicWebsiteController::class, 'show'])
    ->where('slug', '[A-Za-z0-9-]+')->name('public.websites.show');

Route::middleware(AdminAccess::class)->group(function () {
    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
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

    Route::get('/businesses/{business}/website', [\App\Http\Controllers\BusinessWebsiteController::class, 'show'])
        ->name('businesses.website.show');
    Route::post('/businesses/{business}/website/generate', [\App\Http\Controllers\BusinessWebsiteController::class, 'generate'])
        ->name('businesses.website.generate');
    Route::get('/businesses/{business}/website/edit', [\App\Http\Controllers\BusinessWebsiteController::class, 'edit'])
        ->name('businesses.website.edit');
    Route::put('/businesses/{business}/website', [\App\Http\Controllers\BusinessWebsiteController::class, 'update'])
        ->name('businesses.website.update');
    Route::post('/businesses/{business}/website/publish', [\App\Http\Controllers\BusinessWebsiteController::class, 'publish'])
        ->name('businesses.website.publish');
    Route::post('/businesses/{business}/website/unpublish', [\App\Http\Controllers\BusinessWebsiteController::class, 'unpublish'])
        ->name('businesses.website.unpublish');
});
