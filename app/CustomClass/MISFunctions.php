<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Log;
use App\CustomClass\InvoiceFunctions;
use App\CustomClass\InvoiceFreelancerFunctions;

// pending:
// check normal and not normal case

// Question:
// Week hours of users doesn't seem to have changed. We dont need the cron.blaueshaus/index/admin_months_cron.php
// In users module (outside Integration), "Nicht in MIS zeigen" this checkbox is missing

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
		$month_id = $month."-".$year;
		
		// only month is selected and cached values
		//SELECT distinct(a.id) as user_id, concat(a.first_name, ' ', a.last_name) as user_name, a.address, a.postcode, a.town, a.no_mis, a.week_hours, a.week_days, a.sallery, s.id as caseId, 1 as sum_hours, 1 as sum_hours_none FROM entries e, admin a, stammdaten s where a.id=e.user_id and s.id=e.case_id and s.mod_check = 0 and a.fester='2' GROUP BY a.id HAVING (sum_hours_none>0 or sum_hours>0) order by a.first_name

		// If user is selected
		// SELECT distinct(a.id) as user_id, concat(a.first_name, ' ', a.last_name) as user_name, a.address, a.postcode, a.town, a.no_mis, a.week_hours, a.week_days, a.sallery, s.id as caseId, 1 as sum_hours, 1 as sum_hours_none FROM entries e, admin a, stammdaten s where a.id=e.user_id and s.id=e.case_id and s.mod_check = 0 and a.fester='2' and a.id='197' GROUP BY a.id HAVING (sum_hours_none>0 or sum_hours>0) order by a.first_name

		// if jug selected
		// and e.entry_judge='42'
		DB::enableQueryLog();
		// get all the users
		$Query = DB::table('users as a');
		$Query->select('a.id',DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"),"a.week_hours","a.week_days");
		$Query->where('a.fester',2);
		//$Query->where('a.id',202);
		$Query->orderBy('a.first_name');
		$users = $Query->get();
		$total_users = count($users);

	

		//echo "<pre>";
		//print_r($users);
		
		if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
			for ($i=0; $i  < $total_users; $i++){

				// only those which have entries logged will be exported
				/*$Query = DB::table('entries as e');
				$Query->where('e.user_id',$users[$i]->id);
				$user_entries = $Query->get(); // check if we need all records or only few records*/

				$user_entries = InvoiceFunctions::get_invoice_entries(array('integration' => 0, 'month_id' => $month_id , 'permanent_employee_entries' => 1, 'employee_user_id' => $users[$i]->id, 'join_with_tatig' => 0 ,'replace_hours' => 1));

				$user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers( array('user_id' => $users[$i]->id, 'month_id' => $month_id, 'month' => $month, 'year' => $month));
				
				if ((isset($user_entries)) && (is_array($user_entries['entry_case_array_billable'])) && (count($user_entries['entry_case_array_billable']) > 0) ){

					// check if the case exists
					$Query = DB::table('stammdaten as s');
					$Query->whereIn('s.id',array_keys($user_entries['entry_case_array_billable']));
					$Query->where('s.mod_check',0);
					$Query->orderBy('s.case_name');
					$Query->select('s.id','s.case_name');
					$case_details = $Query->get();
					
					// Pending: check get_statistics_hours_no_mis

					$working_days_of_user = (float) self::working_days_of_user(array('month' => $month, 'year' => $year, 'user_id' => $users[$i]->id));
					$weekdays = ($users[$i]->week_days == 0) ? 5 : 6;
					$monatsstd =  ((float) $users[$i]->week_hours / $weekdays) * $working_days_of_user;

					$user_data[$i+1]['user_name'] = (isset($users[$i]->user_name)) ? $users[$i]->user_name : '';
					$user_data[$i+1]['working_days_of_user'] =  $working_days_of_user;
					$user_data[$i+1]['week_hours_of_user'] = AdminHelper::format_number($users[$i]->week_hours);					
					$user_data[$i+1]['monatsstd'] = AdminHelper::format_number($monatsstd);
					$user_data[$i+1]['kug_hrs'] = "PENDING";
					$user_data[$i+1]['laufender_monat'] = '8,50';
					$user_data[$i+1]['gesamt'] = '8,50';
					$user_data[$i+1]['summe_total'] = '8,50';
					if ((isset($case_details)) && (is_object($case_details)) && (count($case_details) > 0) ){
						for ($j=0; $j< count($case_details); $j++){
							$user_data[$i+1]['case_details'][$j+1]['id'] = $case_details[$j]->id;
							$user_data[$i+1]['case_details'][$j+1]['name'] = $case_details[$j]->case_name;
							$user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_total'] = AdminHelper::format_number((isset($user_entries['entry_case_array_total_hrs'][$case_details[$j]->id])) ? $user_entries['entry_case_array_total_hrs'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_billable'] = AdminHelper::format_number((isset($user_entries['entry_case_array_billable'][$case_details[$j]->id])) ? $user_entries['entry_case_array_billable'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_non_billable'] = AdminHelper::format_number((isset($user_entries['entry_case_array_nonbillable'][$case_details[$j]->id])) ? $user_entries['entry_case_array_nonbillable'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_drive'] = AdminHelper::format_number((isset($user_entries['entry_case_array_drive'][$case_details[$j]->id])) ? $user_entries['entry_case_array_drive'][$case_details[$j]->id] : 0);

							$user_data[$i+1]['case_details'][$j+1]['other_details']['freelancer_team_hrs'] = AdminHelper::format_number((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);
						}
					}else{
						$user_data[$i+1]['case_details'][1]['name'] = '';
						$user_data[$i+1]['case_details'][1]['other_details'] = null;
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

	/**
	 * Function to get the number of working days for a user in a given month
	 */
	static function working_days_of_user($params)
	{
		// get the holidays requested
		// get sick leaves requested
		// remove public holidays from this range
		// remove sat/sun from this range
		return 0;
	}

	/**
	 * Function to get the week hours from a cached table 
	 * user id
	 * month
	 */
	static function week_hours_of_user($params)
	{
		// get historic data
		
	}
}

?>