<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ExportsController extends Controller
{
    public function year_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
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

    public function jug_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(j.id) as id"),'j.name',DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"),DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->join('jugendamt as j','e.entry_judge','=','j.id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.month_year','=',$request['month_year']);	
		$Query->groupBy('j.id');
		$Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');		
		$Query->orderBy('j.name');
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->id]	=	$data->name;	
		}
		
		return $dropdown_data;
    }

	public function users_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(a.id) as id"),DB::raw("concat(a.first_name, ' ',a.last_name) as name"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->join('users as a', function($join)
        {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
			$join->orOn('a.id', '=', 'e.user_id');
        });
		$Query->where('a.fester','=',1);
		$Query->where('e.user_id','>',0);
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.month_year','=',$request['month_year']);
		$Query->groupBy('a.id');	
		$Query->orderBy(DB::raw("concat(a.first_name, ' ',a.last_name)"));
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->id]	=	$data->name;	
		}
		
		return $dropdown_data;
    }

}   