<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    protected $table = 'yarm_import_runs';

    protected $guarded = [];

    public function resultAlert(): string
    {
        if ($this->status === 'failed' || (int) $this->failed > 0 || $this->error) {
            return 'danger';
        }
        if ($this->status !== 'completed') {
            return 'info';
        }
        if ((int) $this->imported === 0 && (int) $this->updated === 0 && (int) $this->skipped > 0) {
            return 'warning';
        }
        return 'success';
    }

    protected $casts = [
        'payload' => 'array',
        'failed_records' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];
}
