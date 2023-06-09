<?php

namespace App\Helpers;
use Carbon\Carbon;
use Log;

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

    static function format_number_only_replace($number)
	{
		return str_replace(".",",",$number);
	}

    /**
     * $entry_dt = YYYY-MM-DD format
     */
    static function replace_hours($hours='',$seperator="",$entry_dt="")
    {
        
        if ($hours != ''){
            // we already format two places and send
            $live_dt =  env("APP_HOURS_REPLACE_DISABLED");
            if ( ($live_dt != '') && ($entry_dt != '') && (  strtotime($entry_dt) >= strtotime($live_dt) ) ) {
                return $hours;
            }

            if ($seperator == ','){
                $hours = str_replace(",15", ",25", $hours);
                $hours = str_replace(",30", ",50", $hours);
                $hours = str_replace(",45", ",75", $hours);
            }else{
                $hours = str_replace(".15", ".25", $hours);
                //$hours = str_replace(".3", ".50", $hours);
                $hours = str_replace(".30", ".50", $hours);
                $hours = str_replace(".45", ".75", $hours);
            }
           
        }
        return $hours;
    }
    
}

?>