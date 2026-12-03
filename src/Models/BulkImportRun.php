<?php
namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class BulkImportRun extends Model
{
    protected $table = 'yarm_bulk_import_runs';
    protected $guarded = [];
    protected $casts = ['staged_at'=>'datetime','lease_until'=>'datetime','actions'=>'array'];
}
