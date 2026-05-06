<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Download extends Model
{
    use HasFactory;
    
    protected $table = 'downloads';
    
    protected $fillable = [
        'download_id',
        'url',
        'title',
        'format_id',
        'status',
        'progress',
        'save_path',
        'output_template',
        'total_size',
        'downloaded_size',
        'speed',
        'eta',
        'file_path'
    ];
    
    protected $casts = [
        'progress' => 'integer',
        'total_size' => 'integer',
        'downloaded_size' => 'integer',
        'speed' => 'float',
        'eta' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}