<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class StringHelper{
   
    /**
     * Function to clean a string make it URL safe
     * @params $str - string accepted as input
     * @params $space - what the spaces shuld be replaced with
     */
    public static function str_sanitize($str, $space = '-')
    {
        $str = preg_replace('/&.+?;/', '', $str); // kill entities
        $str = preg_replace('/[^a-zA-Z0-9 _-]/', '', $str); // remove non alpha-numerics
        $str = preg_replace('/\s+/', ' ', $str); // condense white space
        $str = str_replace(' ', $space, $str); // replace spaces with $space
        $str = preg_replace('|-+|', $space, $str); //remove excessive $space characters
        $str = trim(strtolower($str), $space); // Lowercase and trim spaces
        return $str;
    }

    /**
     * Function to convert the string to lowercase
     */
    public static function str_lower($str)
    {
        return Str::lower($str);
    }

}


?>