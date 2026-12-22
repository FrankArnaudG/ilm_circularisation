<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    /** @use HasFactory<\Database\Factories\FileFactory> */
    use HasFactory;

    protected $fillable = [
        'storage_key',
        'original_name',
        'normalized_name',
        'mime',
        'size',
        'checksum',
        'scan_status',
    ];
}
