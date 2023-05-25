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

    static function format_number_only_replace($number)
	{
		return str_replace(".",",",$number);
	}

    static function replace_hours($hours='',$seperator="")
    {
        if ($hours != ''){
            // make sure there are two places 
            //$hour = number_format((float) $hours, 2,'.','');
            $live_dt =  env("APP_HOURS_REPLACE_DISABLED");
            if ( ($live_dt != '') && (  strtotime(date("Y-m-d")) >= strtotime($live_dt) ) ) {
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