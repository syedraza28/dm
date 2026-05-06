<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\YouTubeDownloadController;
use Illuminate\Support\Facades\Route;

// YouTube info - POST method (NO /api prefix here)
Route::post('/youtube/info', [YouTubeDownloadController::class, 'getVideoInfo']);

// Download routes (NO /api prefix here)
Route::prefix('/downloads')->group(function () {
    Route::get('/', [DownloadController::class, 'getAll']);
    Route::post('/start', [DownloadController::class, 'start']);
    Route::get('/progress/{downloadId}', [DownloadController::class, 'getProgress']);
    Route::get('/{downloadId}/file', [DownloadController::class, 'downloadFile']);
    Route::post('/pause/{downloadId}', [DownloadController::class, 'pause']);
    Route::post('/resume/{downloadId}', [DownloadController::class, 'resume']);
    Route::delete('/cancel/{downloadId}', [DownloadController::class, 'cancel']);
    Route::delete('/delete/{downloadId}', [DownloadController::class, 'delete']);
    Route::get('/open-folder/{downloadId}', [DownloadController::class, 'openFolder']);
});

// Health check
Route::get('/health', function() {
    return response()->json(['status' => 'OK', 'message' => 'API is working']);
});