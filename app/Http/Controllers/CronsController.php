<?php

namespace App\Http\Controllers;

//use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\MonthlyJudgement;
use App\Models\MonthClosed;
use App\Models\MonthlySallery;

class CronsController extends Controller
{
	
	/** satz_cron
	 * monthly_judgement: inserts satz value from youth office
	 * Runs first day of every month.
	 * If you run in current month it will insert values for previous month.
	 */
	public function satz_cron()
	{
		set_time_limit(0);

		
		$previous_month_val = date("Y-m", mktime(0, 0, 0, date('m')-1 , 1, date("Y")));
		$date_parts = explode("-",$previous_month_val);
		$month = $date_parts[1];
		$year = $date_parts[0];
		$month_label = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;

		$Query = DB::table('jugendamt as j');
		$data = $Query->select('id', 'satz')->get();

		if (is_object($data)){
			foreach($data as $item){			
				$field_array['month'] = $month_label;
				$field_array['judg_id'] = $item->id;
				$field_array['month_id'] = $month."-".$year;
				$field_array['satz'] = $item->satz;
				MonthlyJudgement::create($field_array);
			}
		}


		echo "Cron ran sucecssfully";
		
		
		
	}

	/**
	 * month_closed: Inserts a record for current month.
	 * Runs first day of every month.
	 * This also inserts into another refugee month closed table in old system. But in new one we have not done it yet as the refugee modules are not added.
	 */
	public function set_months_cron(){
		set_time_limit(0);

		$current_month = __('months.format_1.'.Str::padLeft(date('m'), 2,"0"))." ".date("Y");

		$field_array['month'] = $current_month;
		MonthClosed::create($field_array);
		
		echo "Cron ran sucecssfully";

	}

	/**
	 * monthly_sallery: Inserts a record for previous month by picking values from users table.
	 * Runs first day of every month.
	 */
	public function sallery_cron(){
		set_time_limit(0);

		$previous_month_val = date("Y-m", mktime(0, 0, 0, date('m')-1 , 1, date("Y")));
		$date_parts = explode("-",$previous_month_val);
		$month = $date_parts[1];
		$year = $date_parts[0];
		$month_label = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;

		$Query = DB::table('users as u');
		$data = $Query->select('id','sallery', 'satz')->get();

		if (is_object($data)){
			foreach($data as $item){			
				$field_array['user_id'] = $item->id;
				$field_array['month'] = $month_label;
				$field_array['sallery'] = ($item->sallery > 0)? $item->sallery : 0;
				$field_array['satz'] = ($item->satz != '') ? $item->satz : '';
				$field_array['month_id'] = $month."-".$year;
				MonthlySallery::create($field_array);
			}
		}

	}


	
   
}