<?php

namespace App\Console\Commands;

use App\Models\Download;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class ProcessDownload extends Command
{
    protected $signature = 'download:process {downloadId} {url} {formatId} {savePath} {filename}';
    protected $description = 'Process YouTube download in background';
    
    public function handle()
    {
        $downloadId = $this->argument('downloadId');
        $url = $this->argument('url');
        $formatId = $this->argument('formatId');
        $savePath = rtrim($this->argument('savePath'), '/') . '/';
        $filename = $this->argument('filename');
        
        $download = Download::where('download_id', $downloadId)->first();
        
        if (!$download) {
            $this->error('Download not found');
            return 1;
        }
        
        // Set status to downloading
        $download->status = 'downloading';
        $download->save();
        
        // Create flag file
        $processFile = $savePath . '.downloading';
        file_put_contents($processFile, 'running');
        
        try {
            $ytPath = $this->findYtDlpPath();
            
            if (!$ytPath) {
                throw new \Exception('yt-dlp not found');
            }
            
            // Check if resume is possible
            $outputFile = $savePath . $filename;
            
            // Build yt-dlp command
            $command = [
                $ytPath,
                '-f', $formatId,
                '-o', $outputFile,
                '--no-warnings',
                '--newline',
                '--progress'
            ];
            
            // Add resume flag if partial file exists
            $partialFile = $savePath . '*.part';
            if (glob($partialFile) || file_exists($outputFile)) {
                $command[] = '--continue';
            }
            
            $command[] = $url;
            
            $this->info('Starting download with command: ' . implode(' ', $command));
            
            // Run process and track progress
            $process = new Process($command);
            $process->setTimeout(null);
            $process->start();
            
            $lastUpdate = time();
            $totalSize = 0;
            $lastDownloaded = 0;
            
            foreach ($process as $type => $data) {
                // Check for pause
                if (file_exists($savePath . '.pause')) {
                    $process->stop();
                    break;
                }
                
                // Parse yt-dlp output for progress
                if (preg_match('/\[download\]\s+(\d+(?:\.\d+)?)%\s+of\s+~?\s*([\d\.]+\s*[KMGT]?B)/i', $data, $matches)) {
                    $progress = floatval($matches[1]);
                    $sizeStr = $matches[2];
                    
                    // Parse total size
                    if ($totalSize == 0) {
                        $totalSize = $this->parseSize($sizeStr);
                        $download->total_size = $totalSize;
                    }
                    
                    $download->progress = min(100, (int)$progress);
                    
                    // Calculate speed and ETA
                    $currentTime = time();
                    if ($currentTime - $lastUpdate >= 1) {
                        $downloadedSize = ($totalSize * $progress) / 100;
                        $bytesPerSecond = $downloadedSize - $lastDownloaded;
                        $download->speed = max(0, $bytesPerSecond);
                        $lastDownloaded = $downloadedSize;
                        
                        if ($download->speed > 0 && $totalSize > 0) {
                            $remainingBytes = $totalSize - $downloadedSize;
                            $download->eta = (int)($remainingBytes / $download->speed);
                        }
                        
                        $lastUpdate = $currentTime;
                    }
                    
                    $download->downloaded_size = (int)($totalSize * $progress / 100);
                    $download->save();
                    
                    $this->info("Progress: {$progress}%");
                }
                
                // Check for completion
                if (preg_match('/\[download\]\s+100%/', $data)) {
                    $download->status = 'completed';
                    $download->progress = 100;
                    
                    // Find the actual downloaded file
                    $files = glob($savePath . '*.*');
                    foreach ($files as $file) {
                        if (!str_ends_with($file, '.part') && !str_ends_with($file, '.ytdl')) {
                            $download->file_path = $file;
                            break;
                        }
                    }
                    
                    $download->save();
                    break;
                }
            }
            
            // Clean up
            if (file_exists($processFile)) {
                unlink($processFile);
            }
            
            $this->info('Download process completed');
            
        } catch (\Exception $e) {
            Log::error('Download process error: ' . $e->getMessage());
            $download->status = 'failed';
            $download->save();
            
            if (file_exists($processFile)) {
                unlink($processFile);
            }
            
            return 1;
        }
        
        return 0;
    }
    
    private function findYtDlpPath()
    {
        // Try common paths
        $paths = [
            'C:\\xampp\\php\\yt-dlp.exe',
            'C:\\xampp\\htdocs\\download-manager\\yt-dlp.exe',
            'C:\\Windows\\System32\\yt-dlp.exe',
            'C:\\ProgramData\\yt-dlp\\yt-dlp.exe',
            'C:\\Python311\\Scripts\\yt-dlp.exe',
            'C:\\Python312\\Scripts\\yt-dlp.exe',
        ];
        
        foreach ($paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // Check PATH
        $output = shell_exec('where yt-dlp 2>nul');
        if ($output && trim($output)) {
            return trim($output);
        }
        
        return null;
    }
    
    private function parseSize($sizeStr)
    {
        $sizeStr = strtoupper(trim($sizeStr));
        $units = ['B' => 1, 'KB' => 1024, 'MB' => 1048576, 'GB' => 1073741824];
        
        foreach ($units as $unit => $multiplier) {
            if (strpos($sizeStr, $unit) !== false) {
                $number = floatval(str_replace($unit, '', $sizeStr));
                return (int)($number * $multiplier);
            }
        }
        
        return (int)floatval($sizeStr);
    }
}