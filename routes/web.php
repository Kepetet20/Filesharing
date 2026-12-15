<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\SharedFileController;
use App\Http\Controllers\SharedFolderController;
use App\Http\Controllers\SharedLinkController;
use App\Http\Controllers\StorageManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/files');
Route::get('/share/{token}', [SharedLinkController::class, 'show'])->name('shares.show');
Route::get('/share/{token}/download', [SharedLinkController::class, 'download'])->name('shares.download');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/files', [SharedFileController::class, 'index'])->name('files.index');
    Route::post('/files', [SharedFileController::class, 'store'])->name('files.store');
    Route::get('/files/{sharedFile}/share', [SharedLinkController::class, 'manage'])
        ->whereNumber('sharedFile')
        ->name('files.share');
    Route::post('/files/{sharedFile}/share', [SharedLinkController::class, 'store'])
        ->whereNumber('sharedFile')
        ->name('files.share.store');
    Route::delete('/files/{sharedFile}/share-links/{sharedLink}', [SharedLinkController::class, 'destroy'])
        ->whereNumber(['sharedFile', 'sharedLink'])
        ->name('files.share-links.destroy');
    Route::post('/folders', [SharedFolderController::class, 'store'])->name('folders.store');
    Route::put('/folders/{sharedFolder}', [SharedFolderController::class, 'update'])
        ->whereNumber('sharedFolder')
        ->name('folders.update');
    Route::delete('/folders/{sharedFolder}', [SharedFolderController::class, 'destroy'])
        ->whereNumber('sharedFolder')
        ->name('folders.destroy');
    Route::get('/files/{sharedFile}/download', [SharedFileController::class, 'download'])
        ->whereNumber('sharedFile')
        ->name('files.download');
    Route::get('/files/{sharedFile}/preview', [SharedFileController::class, 'preview'])
        ->whereNumber('sharedFile')
        ->name('files.preview');
    Route::get('/files/{sharedFile}/preview/content', [SharedFileController::class, 'previewContent'])
        ->whereNumber('sharedFile')
        ->name('files.preview-content');
    Route::delete('/files/{sharedFile}', [SharedFileController::class, 'destroy'])
        ->whereNumber('sharedFile')
        ->name('files.destroy');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/storage', [StorageManagementController::class, 'index'])->name('storage.index');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])
            ->whereNumber('user')
            ->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])
            ->whereNumber('user')
            ->name('users.update');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
            ->whereNumber('user')
            ->name('users.destroy');
    });
});
