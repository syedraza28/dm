<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// routes/web.php

Route::get('/test-download-cmd', function () {
    $results = [];
    
    // Find yt-dlp
    $ytPath = null;
    $paths = [
        'C:\\xampp\\php\\yt-dlp.exe',
        'C:\\Windows\\System32\\yt-dlp.exe',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            $ytPath = $path;
            break;
        }
    }
    
    $results['yt_path'] = $ytPath;
    $results['file_exists'] = $ytPath ? file_exists($ytPath) : false;
    
    if (!$ytPath) {
        return ['error' => 'yt-dlp not found'];
    }
    
    // Test simple download with format 18 (360p - smallest)
    $videoId = 'KUpwupYj_tY';
    $fullUrl = "https://www.youtube.com/watch?v={$videoId}";
    $outputPath = storage_path('app/test_download_' . time());
    
    $command = "\"{$ytPath}\" -f 18 -o \"{$outputPath}.mp4\" " . escapeshellarg($fullUrl) . " 2>&1";
    $results['command'] = $command;
    
    // Execute command
    exec($command, $output, $returnCode);
    $results['return_code'] = $returnCode;
    $results['output'] = $output;
    
    // Check if file was created
    $possibleFiles = glob($outputPath . '*');
    $results['files_created'] = $possibleFiles;
    
    return $results;
});


Route::get('/{any}', function () {
    return view('welcome'); // Your main Vue layout
})->where('any', '.*');