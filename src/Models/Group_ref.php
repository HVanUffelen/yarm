<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Group_ref extends Pivot
{
    public $incrementing = true;
    public $timestamps = true;

}
