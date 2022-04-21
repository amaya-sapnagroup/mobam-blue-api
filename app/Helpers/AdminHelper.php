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

    /**
    * Get the path to the public folder.
    *
    * @param  string $path
    * @return string
    */
    public static function public_path($path = '')
    {
        return env('PUBLIC_PATH', base_path('public')) . ($path ? '/' . $path : $path);
    }
    
    static function format_number($number)
	{
		return number_format((float) $number, 2, ',', '.');
	}
    
}

?>