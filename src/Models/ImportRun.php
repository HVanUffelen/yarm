<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    protected $table = 'yarm_import_runs';

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'failed_records' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];
}
