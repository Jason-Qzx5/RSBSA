<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    protected $fillable = [
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'description',
        'status',
        'imported_records',
        'upload_error',
    ];
}
