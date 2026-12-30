<?php

use App\Http\Controllers\Api\SyncExportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/sync')->name('api.sync.')->middleware(['throttle:30,1'])->group(function (): void {
    Route::get('/ping', [SyncExportController::class, 'ping'])->name('ping');
    Route::get('/rekap', [SyncExportController::class, 'rekap'])->name('rekap');
    Route::get('/gradebooks', [SyncExportController::class, 'gradebooks'])->name('gradebooks');
});
