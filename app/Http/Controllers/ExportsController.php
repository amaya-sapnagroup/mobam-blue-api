<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ExportsController extends Controller
{
    public function year_drop_list($integration=false)
	{
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(DATE_FORMAT(e.date, '%Y')) as year"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.user_id','>','0');				
		$Query->orderBy('e.date','desc');
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->year]	=	$data->year;	
		}
		
		return $dropdown_data;
    }

    public function jug_drop_list($integration=false)
	{
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(DATE_FORMAT(e.date, '%Y')) as year"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.user_id','>','0');				
		$Query->orderBy('e.date','desc');
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->year]	=	$data->year;	
		}
		
		return $dropdown_data;
    }

}   