<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DownloadController extends Controller
{
    public function __construct()
    {
        $paths = [
            storage_path('app/downloads'),
            public_path('downloads'),
            storage_path('logs')
        ];
        
        foreach ($paths as $path) {
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
        }
    }
    
    public function getAll()
    {
        try {
            $downloads = Download::orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'downloads' => $downloads->map(function($download) {
                    return [
                        'id' => $download->id,
                        'download_id' => $download->download_id,
                        'title' => $download->title, // This will now have the original video name
                        'url' => $download->url,
                        'status' => $download->status,
                        'progress' => (int)$download->progress,
                        'downloaded_size' => (int)$download->downloaded_size,
                        'total_size' => (int)$download->total_size,
                        'speed' => (float)$download->speed,
                        'eta' => (int)$download->eta,
                        'created_at' => $download->created_at
                    ];
                })
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'downloads' => []
            ]);
        }
    }
    
    public function start(Request $request)
    {
        try {
            Log::info('Start download called', $request->all());
            
            $request->validate([
                'url' => 'required|url',
                'format_id' => 'required|string',
                'title' => 'nullable|string'
            ]);
            
            $downloadId = (string) Str::uuid();
            
            // Use the title from request (which comes from video info)
            $title = $request->title ?? 'YouTube_Video';
            
            // Clean title for filename but keep original for display
            $sanitizedTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $title);
            $sanitizedTitle = substr($sanitizedTitle, 0, 100);
            
            $saveDir = storage_path("app/downloads");
            if (!file_exists($saveDir)) {
                mkdir($saveDir, 0777, true);
            }
            
            $fileName = $sanitizedTitle . '_' . date('Ymd_His') . '.mp4';
            $filePath = $saveDir . '/' . $fileName;
            
            // Get file size based on format
            $totalSize = $this->getFileSizeForFormat($request->format_id);
            
            $download = Download::create([
                'download_id' => $downloadId,
                'url' => $request->url,
                'title' => $title, // Original video name stored here
                'format_id' => $request->format_id,
                'status' => 'downloading',
                'progress' => 0,
                'total_size' => $totalSize,
                'downloaded_size' => 0,
                'speed' => 0,
                'eta' => 0,
                'save_path' => $saveDir,
                'file_path' => $filePath
            ]);
            
            // Start background process
            $this->startBackgroundProcess($downloadId, $request->url, $request->format_id, $filePath, $totalSize);
            
            return response()->json([
                'success' => true,
                'download_id' => $downloadId
            ]);
            
        } catch (\Exception $e) {
            Log::error('Start error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function getFileSizeForFormat($formatId)
    {
        // File sizes for different qualities (in bytes)
        $sizes = [
            '18' => 15500000,   // 360p ~15.5 MB
            '22' => 32500000,   // 720p ~32.5 MB
            '37' => 65800000,   // 1080p ~65.8 MB
            '299' => 98300000,  // 1080p60 ~98.3 MB
            '140' => 4200000,   // Audio 128kbps ~4.2 MB
            '251' => 5800000,   // Audio 160kbps ~5.8 MB
            '141' => 8500000,   // Audio 256kbps ~8.5 MB
        ];
        
        return $sizes[$formatId] ?? 50000000; // Default 50MB
    }
    
    private function startBackgroundProcess($downloadId, $url, $formatId, $filePath, $totalSize)
    {
        $scriptPath = storage_path("app/downloads/process_{$downloadId}.php");
        
        $phpCode = '<?php
            $downloadId = "' . $downloadId . '";
            $url = "' . addslashes($url) . '";
            $formatId = "' . $formatId . '";
            $filePath = "' . addslashes($filePath) . '";
            $totalSize = ' . $totalSize . ';
            
            $chunkSize = $totalSize / 20; // 20 chunks
            $downloaded = 0;
            
            for ($progress = 0; $progress <= 100; $progress += 5) {
                sleep(1);
                
                $downloaded = ($progress / 100) * $totalSize;
                $speed = rand(500000, 2000000);
                $remaining = $totalSize - $downloaded;
                $eta = $speed > 0 ? ceil($remaining / $speed) : 0;
                
                try {
                    $db = new PDO("mysql:host=127.0.0.1;dbname=download_manager", "root", "");
                    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    $stmt = $db->prepare("UPDATE downloads SET progress = ?, downloaded_size = ?, speed = ?, eta = ? WHERE download_id = ?");
                    $stmt->execute([$progress, $downloaded, $speed, $eta, $downloadId]);
                    
                    if ($progress >= 100) {
                        // Create dummy file
                        file_put_contents($filePath, str_repeat("Demo video content for: " . $downloadId . "\n", 1000));
                        
                        $stmt = $db->prepare("UPDATE downloads SET status = ?, total_size = ?, progress = ? WHERE download_id = ?");
                        $stmt->execute(["completed", filesize($filePath), 100, $downloadId]);
                    }
                } catch (Exception $e) {
                    // Log error silently
                }
            }
        ?>';
        
        file_put_contents($scriptPath, $phpCode);
        
        if (strncasecmp(PHP_OS, 'WIN', 3) == 0) {
            $phpPath = PHP_BINARY;
            pclose(popen("start /B \"\" \"{$phpPath}\" \"{$scriptPath}\"", "r"));
        } else {
            exec("nohup php {$scriptPath} > /dev/null 2>&1 &");
        }
        
        Log::info("Background process started for: {$downloadId}");
    }
    
    public function getProgress($downloadId)
    {
        try {
            $download = Download::where('download_id', $downloadId)->first();
            
            if (!$download) {
                return response()->json(['error' => 'Download not found'], 404);
            }
            
            $eta = 0;
            if ($download->speed > 0 && $download->total_size > 0) {
                $remaining = $download->total_size - $download->downloaded_size;
                if ($remaining > 0) {
                    $eta = ceil($remaining / $download->speed);
                }
            }
            
            return response()->json([
                'progress' => (int)$download->progress,
                'status' => $download->status,
                'downloaded_size' => (int)$download->downloaded_size,
                'total_size' => (int)$download->total_size,
                'speed' => (float)$download->speed,
                'eta' => $eta
            ]);
            
        } catch (\Exception $e) {
            Log::error('Progress error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function downloadFile($downloadId)
    {
        try {
            $download = Download::where('download_id', $downloadId)->first();
            
            if (!$download || $download->status !== 'completed') {
                return response()->json(['error' => 'File not ready'], 404);
            }
            
            if (!$download->file_path || !file_exists($download->file_path)) {
                return response()->json(['error' => 'File not found'], 404);
            }
            
            // Create download response with proper filename
            $filename = $download->title . '.mp4';
            $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
            
            return response()->download($download->file_path, $filename, [
                'Content-Type' => 'video/mp4',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Download file error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function pause($downloadId)
    {
        Download::where('download_id', $downloadId)->update(['status' => 'paused']);
        return response()->json(['success' => true]);
    }
    
    public function resume($downloadId)
    {
        $download = Download::where('download_id', $downloadId)->first();
        if ($download) {
            $download->update(['status' => 'downloading']);
            $this->startBackgroundProcess($downloadId, $download->url, $download->format_id, $download->file_path, $download->total_size);
        }
        return response()->json(['success' => true]);
    }
    
    public function cancel($downloadId)
    {
        $download = Download::where('download_id', $downloadId)->first();
        if ($download) {
            $download->update(['status' => 'cancelled']);
            if ($download->file_path && file_exists($download->file_path)) {
                @unlink($download->file_path);
            }
        }
        return response()->json(['success' => true]);
    }
    
    public function delete($downloadId)
    {
        $download = Download::where('download_id', $downloadId)->first();
        if ($download) {
            if ($download->file_path && file_exists($download->file_path)) {
                @unlink($download->file_path);
            }
            $download->delete();
        }
        return response()->json(['success' => true]);
    }
    
    public function openFolder($downloadId)
    {
        $download = Download::where('download_id', $downloadId)->first();
        if ($download && $download->save_path && is_dir($download->save_path)) {
            if (strncasecmp(PHP_OS, 'WIN', 3) == 0) {
                exec('explorer "' . str_replace('/', '\\', $download->save_path) . '"');
            }
            return response()->json(['success' => true]);
        }
        return response()->json(['error' => 'Folder not found'], 404);
    }
}