<?php

namespace App\Helpers;
use Carbon\Carbon;

class AdminHelper{
   
    public static function owner_info($obj)
    {
        if ($obj)
            return $obj->first_name." ".$obj->last_name." (".$obj->email.")";
    }

    public static function uk_date($dt_str)
    {
        return "on ".Carbon::parse($dt_str)->format('d.m.Y')." at ".Carbon::parse($dt_str)->format('H:i:s');
}


    }

?>