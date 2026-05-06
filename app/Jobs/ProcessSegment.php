<?php

namespace App\Jobs;

use App\Models\Segment;
use App\Models\Download;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ProcessSegment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;
    
    public $timeout = 3600;
    public $tries = 3;
    
    protected $segment;
    
    public function __construct(Segment $segment)
    {
        $this->segment = $segment;
    }
    
    public function handle()
    {
        $this->segment->update(['status' => 'downloading']);
        
        $download = Download::where('download_id', $this->segment->download_id)->first();
        
        $start = $this->segment->start_byte + $this->segment->downloaded_bytes;
        $end = $this->segment->end_byte;
        
        if ($start > $end) {
            $this->segment->update(['status' => 'completed']);
            $download->updateProgress();
            return;
        }
        
        // Build command for this segment
        $url = escapeshellarg($download->url);
        $formatId = escapeshellarg($download->format_id);
        $segmentFile = storage_path("app/temp/segment_{$this->segment->id}.part");
        
        $command = "yt-dlp -f {$formatId} --download-sections \"*{$start}-{$end}\" -o \"{$segmentFile}\" {$url} 2>&1";
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($segmentFile)) {
            $size = filesize($segmentFile);
            $this->segment->increment('downloaded_bytes', $size);
            $download->updateProgress();
            $this->segment->update(['status' => 'completed']);
        } else {
            $this->segment->increment('retry_count');
            if ($this->segment->retry_count < 3) {
                $this->release(5);
            } else {
                $this->segment->update(['status' => 'failed']);
                $download->update(['status' => 'failed']);
            }
        }
    }
}