<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class Option extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'user_id', 'records_per_page', 'show_auto_completion', 'show_modal_names','show_dups', 'language', 'language_target',
        'show_bookshelf', 'export_style', 'view_style', 'sortorder', 'max_elastic','check_files'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'records_per_page' => 'integer',
        'max_elastic' => 'integer',
        'show_dups' => 'integer',
        'export_style' => 'integer',
        'view_style' => 'integer',
    ];

}
