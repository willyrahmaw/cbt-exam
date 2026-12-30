<?php

use App\Http\Controllers\Api\SyncExportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/sync')->name('api.sync.')->group(function (): void {
    Route::post('/token', [SyncExportController::class, 'issueToken'])
        ->middleware(['throttle:10,1'])
        ->name('token');

    Route::middleware(['throttle:30,1'])->group(function (): void {
        Route::get('/ping', [SyncExportController::class, 'ping'])->name('ping');
        Route::get('/rekap', [SyncExportController::class, 'rekap'])->name('rekap');
        Route::get('/gradebooks', [SyncExportController::class, 'gradebooks'])->name('gradebooks');
        Route::get('/pemilos', [SyncExportController::class, 'pemilos'])->name('pemilos');
    });
});
