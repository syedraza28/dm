<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DownloadController extends Controller
{
    public function __construct()
    {
        $paths = [
            storage_path('app/downloads'),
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
                    // Get actual file size if file exists
                    $actualSize = 0;
                    if ($download->file_path && file_exists($download->file_path)) {
                        $actualSize = filesize($download->file_path);
                        
                        // Auto-complete if file exists and not marked completed
                        if ($download->status === 'downloading' && $actualSize > 0) {
                            if ($download->total_size > 0 && $actualSize >= $download->total_size) {
                                $download->status = 'completed';
                                $download->progress = 100;
                                $download->save();
                            }
                        }
                    }
                    
                    return [
                        'id' => $download->id,
                        'download_id' => $download->download_id,
                        'title' => $download->title,
                        'url' => $download->url,
                        'status' => $download->status,
                        'progress' => (int)$download->progress,
                        'downloaded_size' => $actualSize > 0 ? $actualSize : (int)$download->downloaded_size,
                        'total_size' => (int)$download->total_size,
                        'speed' => (float)$download->speed,
                        'eta' => (int)$download->eta,
                        'save_path' => $download->save_path,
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
            $request->validate([
                'url' => 'required|url',
                'format_id' => 'required|string',
                'title' => 'nullable|string',
                'save_path' => 'nullable|string'
            ]);
            
            $downloadId = (string) Str::uuid();
            $title = $request->title ?? 'YouTube_Video';
            $sanitizedTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $title);
            $sanitizedTitle = substr($sanitizedTitle, 0, 100);
            
            $saveDir = storage_path("app/downloads");
            if (!file_exists($saveDir)) {
                mkdir($saveDir, 0777, true);
            }
            
            $fileName = $sanitizedTitle . '_' . date('Ymd_His') . '.mp4';
            $filePath = $saveDir . '/' . $fileName;
            
            // Get real file size for this format using yt-dlp
            $ytPath = 'C:\\xampp\\php\\yt-dlp.exe';
            $totalSize = 0;
            
            if (file_exists($ytPath)) {
                $command = "\"$ytPath\" -j --skip-download " . escapeshellarg($request->url) . " 2>&1";
                $output = shell_exec($command);
                if ($output) {
                    $info = json_decode($output, true);
                    if ($info && isset($info['formats'])) {
                        foreach ($info['formats'] as $format) {
                            if ((string)$format['format_id'] === $request->format_id) {
                                $totalSize = $format['filesize'] ?? $format['filesize_approx'] ?? 0;
                                break;
                            }
                        }
                    }
                }
            }
            
            // Fallback sizes
            if ($totalSize == 0) {
                $fallbackSizes = [
                    '18' => 15500000, '22' => 32500000, '37' => 65800000,
                    '299' => 98300000, '140' => 4200000, '251' => 5800000,
                ];
                $totalSize = $fallbackSizes[$request->format_id] ?? 50000000;
            }
            
            $download = Download::create([
                'download_id' => $downloadId,
                'url' => $request->url,
                'title' => $title,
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
            
            // Start download with progress template
            $this->startYtDlpWithProgress($downloadId, $request->url, $request->format_id, $filePath, $totalSize);
            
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
    
    private function startYtDlpWithProgress($downloadId, $url, $formatId, $filePath, $totalSize)
    {
        $ytPath = 'C:\\xampp\\php\\yt-dlp.exe';
        
        if (!file_exists($ytPath)) {
            Log::error('yt-dlp not found');
            Download::where('download_id', $downloadId)->update(['status' => 'failed']);
            return;
        }
        
        // Use progress template to get real-time data
        $progressTemplate = '%(progress.downloaded_bytes)s|%(progress.total_bytes)s|%(progress.speed)s|%(progress.eta)s';
        
        // Create PHP script to handle progress
        $scriptPath = storage_path("app/downloads/progress_{$downloadId}.php");
        
        $phpCode = '<?php
            $downloadId = "' . $downloadId . '";
            $ytPath = "' . addslashes($ytPath) . '";
            $url = "' . addslashes($url) . '";
            $formatId = "' . $formatId . '";
            $filePath = "' . addslashes($filePath) . '";
            $totalSize = ' . $totalSize . ';
            $progressTemplate = "' . $progressTemplate . '";
            
            // Command with progress template
            $command = "\"$ytPath\" -f $formatId -o \"$filePath\" --no-playlist --progress --progress-template \"$progressTemplate\" " . escapeshellarg($url) . " 2>&1";
            
            // Open process
            $descriptorspec = [
                0 => ["pipe", "r"],
                1 => ["pipe", "w"],
                2 => ["pipe", "w"]
            ];
            
            $process = proc_open($command, $descriptorspec, $pipes);
            
            if (is_resource($process)) {
                $db = null;
                try {
                    $db = new PDO("mysql:host=127.0.0.1;dbname=download_manager", "root", "");
                    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                } catch (Exception $e) {}
                
                while ($line = fgets($pipes[1])) {
                    // Parse progress template output
                    // Format: downloaded_bytes|total_bytes|speed|eta
                    $parts = explode("|", trim($line));
                    
                    if (count($parts) >= 2 && is_numeric($parts[0])) {
                        $downloaded = (int)$parts[0];
                        $total = (int)$parts[1];
                        $speed = isset($parts[2]) ? (float)$parts[2] : 0;
                        $eta = isset($parts[3]) ? (int)$parts[3] : 0;
                        
                        // Calculate progress percentage
                        $progress = 0;
                        if ($total > 0) {
                            $progress = ($downloaded / $total) * 100;
                        } elseif ($totalSize > 0) {
                            $progress = ($downloaded / $totalSize) * 100;
                        }
                        
                        $progress = min(99, $progress);
                        
                        // Update database
                        if ($db) {
                            try {
                                $stmt = $db->prepare("UPDATE downloads SET progress = ?, downloaded_size = ?, total_size = ?, speed = ?, eta = ? WHERE download_id = ?");
                                $stmt->execute([$progress, $downloaded, $total, $speed, $eta, $downloadId]);
                            } catch (Exception $e) {}
                        }
                        
                        // Check if download completed
                        if ($total > 0 && $downloaded >= $total) {
                            if ($db) {
                                try {
                                    $stmt = $db->prepare("UPDATE downloads SET status = ?, progress = ?, total_size = ?, downloaded_size = ? WHERE download_id = ?");
                                    $stmt->execute(["completed", 100, $downloaded, $downloaded, $downloadId]);
                                } catch (Exception $e) {}
                            }
                            break;
                        }
                    }
                    
                    // Also check for regular percentage output as fallback
                    if (preg_match(\'/(\\d+(?:\\.\\d+)?)%/\', $line, $matches)) {
                        $progress = floatval($matches[1]);
                        $currentSize = file_exists($filePath) ? filesize($filePath) : 0;
                        
                        if ($db && $progress > 0) {
                            $stmt = $db->prepare("UPDATE downloads SET progress = ?, downloaded_size = ? WHERE download_id = ?");
                            $stmt->execute([$progress, $currentSize, $downloadId]);
                        }
                        
                        if ($progress >= 99.9) {
                            $finalSize = file_exists($filePath) ? filesize($filePath) : 0;
                            if ($db) {
                                $stmt = $db->prepare("UPDATE downloads SET status = ?, progress = ?, total_size = ?, downloaded_size = ? WHERE download_id = ?");
                                $stmt->execute(["completed", 100, $finalSize, $finalSize, $downloadId]);
                            }
                            break;
                        }
                    }
                }
                
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
                
                // Final update
                if ($db && file_exists($filePath)) {
                    $finalSize = filesize($filePath);
                    $stmt = $db->prepare("UPDATE downloads SET status = ?, progress = ?, total_size = ?, downloaded_size = ? WHERE download_id = ?");
                    $stmt->execute(["completed", 100, $finalSize, $finalSize, $downloadId]);
                }
            }
        ?>';
        
        file_put_contents($scriptPath, $phpCode);
        
        // Run in background
        $phpPath = PHP_BINARY;
        pclose(popen("start /B \"\" \"{$phpPath}\" \"{$scriptPath}\"", "r"));
        
        Log::info("Started yt-dlp with progress template for: {$downloadId}");
    }
    
    public function getProgress($downloadId)
    {
        try {
            $download = Download::where('download_id', $downloadId)->first();
            
            if (!$download) {
                return response()->json(['error' => 'Download not found'], 404);
            }
            
            // Get actual file size
            $actualSize = 0;
            if ($download->file_path && file_exists($download->file_path)) {
                $actualSize = filesize($download->file_path);
            }
            
            // Auto-mark as completed if file exists and matches size
            if ($download->status === 'downloading' && $download->total_size > 0 && $actualSize >= $download->total_size) {
                $download->status = 'completed';
                $download->progress = 100;
                $download->downloaded_size = $actualSize;
                $download->save();
            }
            
            return response()->json([
                'progress' => (int)$download->progress,
                'status' => $download->status,
                'downloaded_size' => $actualSize > 0 ? $actualSize : (int)$download->downloaded_size,
                'total_size' => (int)$download->total_size,
                'speed' => (float)$download->speed,
                'eta' => (int)$download->eta
            ]);
            
        } catch (\Exception $e) {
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
            
            $filePath = $download->file_path;
            
            if (!$filePath || !file_exists($filePath)) {
                return response()->json(['error' => 'File not found'], 404);
            }
            
            $filename = $download->title . '.mp4';
            $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
            
            return response()->download($filePath, $filename, [
                'Content-Type' => 'video/mp4',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function pause($downloadId)
    {
        Download::where('download_id', $downloadId)->update(['status' => 'paused']);
        exec('taskkill /F /IM yt-dlp.exe 2>nul');
        return response()->json(['success' => true]);
    }
    
    public function resume($downloadId)
    {
        $download = Download::where('download_id', $downloadId)->first();
        if ($download && $download->status === 'paused') {
            $download->update(['status' => 'downloading']);
            $this->startYtDlpWithProgress($downloadId, $download->url, $download->format_id, $download->file_path, $download->total_size);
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
        exec('taskkill /F /IM yt-dlp.exe 2>nul');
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
            exec('explorer "' . str_replace('/', '\\', $download->save_path) . '"');
            return response()->json(['success' => true]);
        }
        return response()->json(['error' => 'Folder not found'], 404);
    }
}