<?php

namespace App\Jobs;

use App\Models\Download;
use App\Models\Segment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProcessDownload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;
    
    public $timeout = 3600;
    public $tries = 1;
    
    protected $download;
    
    public function __construct(Download $download)
    {
        $this->download = $download;
    }
    
    public function handle()
    {
        // Update status to downloading
        $this->download->update(['status' => 'downloading']);
        
        // Get file size
        $fileSize = $this->getFileSize($this->download->url);
        $this->download->update(['total_size' => $fileSize]);
        
        // Calculate segments
        $segmentSize = ceil($fileSize / $this->download->segments);
        
        // Create segments
        for ($i = 0; $i < $this->download->segments; $i++) {
            $start = $i * $segmentSize;
            $end = ($i == $this->download->segments - 1) ? $fileSize - 1 : ($start + $segmentSize - 1);
            
            Segment::create([
                'download_id' => $this->download->download_id,
                'segment_number' => $i,
                'start_byte' => $start,
                'end_byte' => $end,
                'status' => 'pending'
            ]);
        }
        
        // Dispatch all segments
        $segments = Segment::where('download_id', $this->download->download_id)->get();
        
        foreach ($segments as $segment) {
            dispatch(new ProcessSegment($segment));
        }
    }
    
    private function getFileSize($url)
    {
        try {
            $response = Http::withOptions([
                'stream' => true,
                'headers' => ['User-Agent' => 'DownloadManager/1.0']
            ])->head($url);
            
            return (int) $response->header('Content-Length');
        } catch (\Exception $e) {
            return 0;
        }
    }
}