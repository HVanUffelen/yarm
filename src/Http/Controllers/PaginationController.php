<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaginationController extends Controller
{
    /**
     * Sets the pagination value
     * @return int|mixed
     */
    public static function getPaginationItemCount()
    {
        if (isset(Auth::user()->options)) {
            $paginationValue = max(5, Auth::user()->options->records_per_page);
        } else {
            $paginationValue = 5;
        }

        return $paginationValue;
    }

}
