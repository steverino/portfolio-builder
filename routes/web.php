<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\PortfolioSiteController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsurePortfolioOwner;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/resume', [SiteController::class, 'resume'])->name('resume');
Route::get('/blog', [SiteController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [SiteController::class, 'post'])->name('blog.show');

Route::prefix('p/{portfolioSlug}')->group(function () {
    Route::get('/', [PortfolioSiteController::class, 'home'])
        ->name('portfolio.home');

    Route::get('/blog', [PortfolioSiteController::class, 'blog'])
        ->name('portfolio.blog');

    Route::get('/blog/{slug}', [PortfolioSiteController::class, 'post'])
        ->name('portfolio.blog.show');

    Route::get('/resume', [PortfolioSiteController::class, 'resume'])
        ->name('portfolio.resume');

});

Route::get('/admin/login', [LoginController::class, 'show'])->name('login');
Route::post('/admin/login', [LoginController::class, 'login'])->middleware('throttle:6,1');

Route::prefix('admin')
    ->middleware(['auth', EnsurePortfolioOwner::class])
    ->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])
            ->withoutMiddleware(EnsurePortfolioOwner::class)
            ->name('admin.logout');
        Route::get('/', [ResourceController::class, 'dashboard'])->name('admin.dashboard');
        Route::post('portfolio/publish', [PublicationController::class, 'publish'])
            ->name('admin.portfolio.publish');
        Route::post('portfolio/unpublish', [PublicationController::class, 'unpublish'])
            ->name('admin.portfolio.unpublish');
        Route::get('settings', [SettingsController::class, 'edit'])->name('admin.settings');
        Route::post('settings', [SettingsController::class, 'update'])->name('admin.settings.update');
        Route::get('settings/resume', [SettingsController::class, 'resume'])
            ->name('admin.settings.resume');
        $res = 'experiences|projects|skills|credentials|posts';
        Route::get('{res}', [ResourceController::class, 'index'])->where('res', $res)->name('admin.index');
        Route::get('{res}/create', [ResourceController::class, 'create'])->where('res', $res)->name('admin.create');
        Route::post('{res}', [ResourceController::class, 'store'])->where('res', $res)->name('admin.store');
        Route::get('{res}/{id}/edit', [ResourceController::class, 'edit'])->where('res', $res)->name('admin.edit');
        Route::put('{res}/{id}', [ResourceController::class, 'update'])->where('res', $res)->name('admin.update');
        Route::delete('{res}/{id}', [ResourceController::class, 'destroy'])->where('res', $res)->name('admin.destroy');
    });
