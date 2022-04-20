<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Log;

// pending:
// check normal and not normal case

class MISFunctions
{
 
	/**
	 * The data is for permanent employess (fester=2) of Mobam (mod_check=0).
	 */
	static function user_data($params)
	{

		// if no month/year is selected then we need to check which month to consider
		$month = $params['month'];
		$year = $params['year'];
		
		// only month is selected and cached values
		//SELECT distinct(a.id) as user_id, concat(a.first_name, ' ', a.last_name) as user_name, a.address, a.postcode, a.town, a.no_mis, a.week_hours, a.week_days, a.sallery, s.id as caseId, 1 as sum_hours, 1 as sum_hours_none FROM entries e, admin a, stammdaten s where a.id=e.user_id and s.id=e.case_id and s.mod_check = 0 and a.fester='2' GROUP BY a.id HAVING (sum_hours_none>0 or sum_hours>0) order by a.first_name

		// If user is selected
		// SELECT distinct(a.id) as user_id, concat(a.first_name, ' ', a.last_name) as user_name, a.address, a.postcode, a.town, a.no_mis, a.week_hours, a.week_days, a.sallery, s.id as caseId, 1 as sum_hours, 1 as sum_hours_none FROM entries e, admin a, stammdaten s where a.id=e.user_id and s.id=e.case_id and s.mod_check = 0 and a.fester='2' and a.id='197' GROUP BY a.id HAVING (sum_hours_none>0 or sum_hours>0) order by a.first_name

		// if jug selected
		// and e.entry_judge='42'
		DB::enableQueryLog();
		// get all the users
		$Query = DB::table('users as a');
		$Query->select('a.id',DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"));
		$Query->where('a.fester',2);
		$Query->orderBy('a.first_name');
		$users = $Query->get();
		$total_users = count($users);

	

		//echo "<pre>";
		//print_r($users);
		
		if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
			for ($i=0; $i  < $total_users; $i++){

				// only those which have entries logged will be exported
				$Query = DB::table('entries as e');
				$Query->where('e.user_id',$users[$i]->id);
				$user_entries = $Query->get(); // check if we need all records or only few records

				if ((isset($user_entries)) && (is_object($user_entries)) && (count($user_entries) > 0) ){

					// check if the case exists
					//$Query = DB::table('stammdaten as s');
					//$Query->where('e.user_id',$users[$i]->id);

					// Pending: check get_statistics_hours_no_mis

					$user_data[$i+1]['user_name'] = (isset($users[$i]->user_name)) ? $users[$i]->user_name : '';
					$user_data[$i+1]['arbeitstage'] =  "20";
					$user_data[$i+1]['wochenstd'] = '0,00';
					$user_data[$i+1]['monatsstd'] = '0,00';
					$user_data[$i+1]['laufender_monat'] = '8,50';
					$user_data[$i+1]['gesamt'] = '8,50';
					$user_data[$i+1]['summe_total'] = '8,50';
					for ($j=1; $j<=10; $j++){
						$user_data[$i+1]['case_details'][$j]['name'] = 'Case 1 '.$j;
						$user_data[$i+1]['case_details'][$j]['other_details']['beratung'] = '8,50';
						$user_data[$i+1]['case_details'][$j]['other_details']['klient'] = '8,50';
					}
				}
				
			}
		}
		//$Query = DB::table('entries as e');
		//$Query->join('entries as e','a.id','=','e.user_id');
		//$Query->join('stammdaten as s','e.case_id','=','s.id');
		//$Query->where('s.mod_check',0);
		//$Query->where('e.user_id',197);
		//$users = $Query->get();


		Log::info((DB::getQueryLog()));

		
		

		/*$user_data[2]['user_name'] = 'Alana Steinbach 11';
		$user_data[2]['arbeitstage'] = '19';
		$user_data[2]['summe_total'] = '8,50';
		$user_data[2]['case_details'][0]['name'] = '';
		$user_data[2]['case_details'][0]['other_details'] = null;
		for ($j=1; $j<=4; $j++){
			$user_data[2]['case_details'][$j]['name'] = 'Case 2 '.$j;
			$user_data[2]['case_details'][$j]['beratung'] = '8,50';
			$user_data[2]['case_details'][$j]['klient'] = '8,50';
		}*/
		return $user_data;
	}

	/**
	 * Function to get the number of working days for a given month
	 */
	static function working_days_of_month($params)
	{
		$params['month'] = (!$params['month']) ? 1 : $params['month'];
		$params['year'] = (!$params['year']) ? date('Y') : $params['year'];
		$total_days = date("t", mktime(0,0,0,$params['month'],1, $params['year']));

		// lets remove the weekends
		$count_sat_sun = 0;
		for($i=1; $i<=$total_days; $i++){		
			if(date("w", mktime(0,0,0, $params['month'] ,$i, $params['year']))==0 || date("w", mktime(0,0,0, $params['month'] ,$i, $params['year']))==6){
				$count_sat_sun++;	
			}
		}
		$total_days = $total_days - $count_sat_sun;

		// lets remove the holidays
		$holidays = 0;
		$Query = DB::table('bank_holiday as h');
		$Query->select('id','half_day','holiday');
		$Query->whereRaw(" (((DATE_FORMAT(holiday, '%m')=?) and yearly='1') or (DATE_FORMAT(holiday, '%m-%Y')=?)) and DATE_FORMAT(DATE_FORMAT(holiday, '".$params['year']."-".$params['month']."-%d'), '%w') not in(0,6)   ",[1,$params['year']."-".$params['month']]);
		$holiday_data = $Query->get();
		if ((isset($holiday_data)) && (is_object($holiday_data)) && (count($holiday_data) > 0) ){
			for ($i=0; $i  < count($holiday_data); $i++){
				if  ($holiday_data[$i]->half_day != 1){
					$holidays += 1;	
				}else{
					$holidays += 0.5;
				}
			}
		}
		$total_days = $total_days - $holidays;

		// return back total number of working days
		return $total_days;
		
	}	

}

?>