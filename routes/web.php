<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Media\GalleryController;
use App\Http\Controllers\Media\MediaFileController;
use App\Http\Controllers\Media\MediaUploadController;
use App\Http\Controllers\Media\ModerationController;
use App\Http\Controllers\Media\MyMediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('gallery/photos', [GalleryController::class, 'photos'])->name('gallery.photos');
Route::get('gallery/videos', [GalleryController::class, 'videos'])->name('gallery.videos');
Route::get('gallery/photos/{media}', [GalleryController::class, 'showPhoto'])->name('gallery.photos.show');
Route::get('gallery/videos/{media}', [GalleryController::class, 'showVideo'])->name('gallery.videos.show');

Route::get('media/{media}/file', [MediaFileController::class, 'show'])->name('media.file');
Route::get('media/{media}/thumbnail', [MediaFileController::class, 'thumbnail'])->name('media.thumbnail');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:20,1,login-ip')
        ->name('login.store');

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1,register')
        ->name('register.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1,password-email')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1,password-store')
        ->name('password.store');
});

Route::middleware(['auth', 'auth.session', 'cache.headers:no_store;private'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1,password-update')
        ->name('password.update');

    Route::get('media/upload', [MediaUploadController::class, 'create'])->name('media.create');
    Route::post('media/photos', [MediaUploadController::class, 'storePhotos'])
        ->middleware('throttle:media-uploads')
        ->name('media.photos.store');
    Route::post('media/videos', [MediaUploadController::class, 'storeVideo'])
        ->middleware('throttle:media-uploads')
        ->name('media.videos.store');

    Route::get('my-media', [MyMediaController::class, 'index'])->name('media.index');
    Route::get('my-media/{media}/edit', [MyMediaController::class, 'edit'])->name('media.edit');
    Route::put('my-media/{media}', [MyMediaController::class, 'update'])->name('media.update');
    Route::delete('my-media/{media}', [MyMediaController::class, 'destroy'])->name('media.destroy');

    Route::middleware('can:moderate-media')->group(function () {
        Route::get('moderation', [ModerationController::class, 'index'])->name('moderation.index');
        Route::patch('moderation/{media}', [ModerationController::class, 'update'])->name('moderation.update');
    });

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
