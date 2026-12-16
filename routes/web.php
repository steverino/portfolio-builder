<?php

use App\Http\Controllers\Admin\{LoginController, ResourceController, SettingsController};
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/resume', [SiteController::class, 'resume'])->name('resume');
Route::get('/blog', [SiteController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [SiteController::class, 'post'])->name('blog.show');

Route::get('/admin/login', [LoginController::class, 'show'])->name('login');
Route::post('/admin/login', [LoginController::class, 'login'])->middleware('throttle:6,1');

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('admin.logout');
    Route::get('/', [ResourceController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('settings', [SettingsController::class, 'edit'])->name('admin.settings');
    Route::post('settings', [SettingsController::class, 'update'])->name('admin.settings.update');

    $res = 'experiences|projects|skills|credentials|posts';
    Route::get('{res}', [ResourceController::class, 'index'])->where('res', $res)->name('admin.index');
    Route::get('{res}/create', [ResourceController::class, 'create'])->where('res', $res)->name('admin.create');
    Route::post('{res}', [ResourceController::class, 'store'])->where('res', $res)->name('admin.store');
    Route::get('{res}/{id}/edit', [ResourceController::class, 'edit'])->where('res', $res)->name('admin.edit');
    Route::put('{res}/{id}', [ResourceController::class, 'update'])->where('res', $res)->name('admin.update');
    Route::delete('{res}/{id}', [ResourceController::class, 'destroy'])->where('res', $res)->name('admin.destroy');
});
