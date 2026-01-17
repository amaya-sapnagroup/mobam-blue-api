<?php

namespace App\Http\Controllers;

class OrangeLoginController extends Controller
{
    public function orangeLogin()
    {
        $Url = env('ORANGE_URL').'/autologin/bluesLogin.php?userID='.$_GET['id'];
        $header[] = 'Accept: application/json';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $Url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $output = curl_exec($ch);
        curl_close($ch);

        return $arrData = json_decode($output, true);
    }
}
