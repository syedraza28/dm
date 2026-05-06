<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Segment extends Model
{
    protected $fillable = [
        'download_id', 'segment_number', 'start_byte', 'end_byte',
        'downloaded_bytes', 'status', 'retry_count'
    ];
    
    public function download()
    {
        return $this->belongsTo(Download::class, 'download_id', 'download_id');
    }
}