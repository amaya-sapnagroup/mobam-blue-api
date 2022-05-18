<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Log;
use App\CustomClass\InvoiceFunctions;
use App\CustomClass\InvoiceFreelancerFunctions;
use App\Models\CachedBaseHoursV2;

// pending:
// check normal and not normal case

// Question:
// Week hours of users doesn't seem to have changed. We dont need the cron.blaueshaus/index/admin_months_cron.php
// In users module (outside Integration), "Nicht in MIS zeigen" (no_mis) this checkbox is missing
// In get_statistics_hours - why is hr replace done again?
// Jan 2022, Andreas Goeke (user: 113) Arbeitstage: 14 (new) and 15 in (old). because 6th Jan which is public holiday is not considered.
// shouldn't berstunden gesamt base hrs when no judgment is selected be for all judgents and not just jud=0

//------
// Not matching working_days_of_user 07-2020, July, for user id=184
// because working days on month also does not match, old 23n new =21


class MISFunctions
{
/*
	static function base_hours_of_a_month($params)
	{
		
		$month = $params['month'];
		$year =  $params['year'];
		$user_id =  $params['user_id'];
		$week_hours = $params['week_hours'];
		$week_days =  $params['week_days'];
		$curMY = date("Y-m-d", mktime(0, 0, 0, $month , 1, $year));
		$users_youth_offices = $params['users_youth_offices'];
		$month_number = $params['month_number'];

		// lets find the total working  days of each month in the given year
		$monthly_days = [];
		for ($i=1; $i <= 12; $i++){			
			list($monthly_days[$i]['working_days'],$monthly_days[$i]['holidays']) = MISFunctions::working_days_of_month( array('month' => $i, 'year' => $year));
		}	

		$grand_total = 0;
		$difference = 0;
		$base_hours_final = 0;

		// User - Working days
		$working_days_of_user = (float)  MISFunctions::working_days_of_user(array('month' => $month, 'year' => $year, 'user_id' => $user_id, 'month_working_days' => $monthly_days[$month_number]['working_days'] , 'monthly_holidays' => $monthly_days[$month_number]['holidays'] ));

		// User - Week hours
		$week_hours = MISFunctions::user_week_hours(array('month' => $month, 'year' => $year, 'user_id' => $user_id , 'week_hours' => $week_hours));
	
		// User - week days
		$weekdays = ($week_days) ? 5 : 6;

		// user - monatsstd
		$monatsstd =  ((float) $week_hours / $weekdays) * $working_days_of_user;

		$user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers( array('user_id' => $user_id, 'month_id' => $month."-".$year, 'month' => $month, 'year' => $year));
		$grand_total += ((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);

		// find the KUG hours				
		$grand_total += MISFunctions::freelancers_kug_hours(array('month_id' => $month."-".$year, 'user_id' => $user_id));

		

		// for each youth office of the user for all the years. These are offices from the begining of time.
		foreach ($users_youth_offices[$user_id] as $k=>$youth_office){
			if ($youth_office['value'] != ''){
				$Query = DB::table('entries as e');
				$Query->where('e.user_id','=',$user_id);
				if ($youth_office['value'] > 0) $Query->where('e.entry_judge','=',$youth_office['value']);
				$Query->whereRaw("(REPLACE (hours, ',','.')>0 or (e.total_hours_1 !='' and e.total_hours_1!='00.0') )");
				$Query->where('e.date','!=','0000-00-00');
				$Query->whereRaw("e.date < ?",[$curMY]);	
				$Query->select('e.id', 'e.hours','e.hours_non','e.total_hours_1','e.km','e.km_non','e.sonstiges','e.entry_type','e.hrs_from','e.mins_from','e.hrs_to','e.mins_to','e.ort_option','e.sonstiges_val','e.method_val','e.method','e.ziel','e.erreicht','e.user_id',"e.case_id","e.drive","e.entry_judge");
				$entries = $Query->get();

				$month_hours_total = 0;
				if ((isset($entries)) && is_object($entries) && (count($entries))){
					foreach ($entries as $key=>$entry_values){
						$drive = $hours_non = $hours = 0;
						
						$hours = (float) str_replace(",",".", ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : ( ($entry_values->total_hours_1 != '') ? $entry_values->total_hours_1 : 0)); 
						$hours = number_format((float) $hours, 2,'.','');
						$hours = str_replace(".15", ".25", $hours);
						$hours = str_replace(".30", ".50", $hours);
						$hours = str_replace(".45", ".75", $hours);
						
						$hours_non =  (float) str_replace(",",".", (($entry_values->hours_non != '') ? $entry_values->hours_non : 0) );
						$hours_non = number_format((float) $hours_non, 2,'.','');
						$hours_non = str_replace(".15", ".25", $hours_non);
						$hours_non = str_replace(".30", ".50", $hours_non);					
						$hours_non = str_replace(".45", ".75", $hours_non);

						$drive = (float) str_replace(",",".",	((isset($entry_values->drive)) && ($entry_values->drive != ''))	? $entry_values->drive : 0 );
						$month_hours_total += (float)  $hours + $hours_non + $drive;
					}
				}

				$grand_total += $month_hours_total;

				echo "<br/>".$grand_total ;

				$difference = $monatsstd - $grand_total;
				if ($difference > 0){
					$base_hours_final = (0 - $difference);
				}else{
					$base_hours_final = abs($difference);
				}


			}
		}
		return $base_hours_final;


	}
	*/

/* 	*
	 * base hours
	 * month
	 * year
	 * judge_id
	 * user_id
	 * week_days
	 * week_hours
	 */
	static function base_hours1($params)
	{
		
		$curMY = date("Y-m-d", mktime(0, 0, 0, $params['month'] , 1, $params['year']));

		$Query = DB::table('entries as e');
		$Query->where('e.user_id',$params['user_id']);
		$Query->where('e.date','!=','0000-00-00');
		$Query->where('e.date','!=','');
		$Query->whereRaw("e.date < ?",[$curMY]);		
		if ($params['judge_id'] > 0){
			$Query->where('e.entry_judge','=',$params['judge_id']);
		}
		$Query->select(Db::raw('DISTINCT month_year'));
		$user_months = $Query->get();
		
		$unter = 0;
		if (is_object($user_months)){
			foreach ($user_months as $month_data){
				
				$difference = 0;
				$grand_total = 0;

				$month_id = $month_data->month_year;
				$month_year_split = explode("-",$month_id);
				$month = $month_year_split[0];
				$year = $month_year_split[1];

				$case_entries = InvoiceFunctions::get_invoice_entries(array('integration' => 0, 'month_id' => $month_id , 'permanent_employee_entries' => 1, 'employee_user_id' => $params['user_id'], 'join_with_tatig' => 0 ,'replace_hours' => 1, 'judge_id' => $params['judge_id']));
				


				/*echo "<pre>";
				print_r($case_entries['entry_case_array']);
				echo "</pre>";*/
/*
				echo "<hr/>";
				$Query = DB::table('entries as e');
				if ((isset($month_id)) && ($month_id != '')){
					$Query->where('e.month_year','=',$month_id);
				}
				if ((isset($params['judge_id'])) && ($params['judge_id'] > 0)){
					$Query->where('e.entry_judge','=',$params['judge_id']);
				}
				$Query->where('e.user_id','=',$params['user_id']);
				
				$Query->orderBy('e.case_id');
				$Query->select('e.id', 'e.hours','e.hours_non','e.total_hours_1' ,"e.case_id","e.drive","e.entry_judge");
				$entries = $Query->get();
				$entry_array = [];
				$entry_case_array = [];
				
				if ((isset($entries)) && is_object($entries) && (count($entries))){
					foreach ($entries as $key=>$entry_values){
						$entry_array[$entry_values->id]['hours'] = (float) str_replace(",",".", ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : ( ($entry_values->total_hours_1 != '') ? $entry_values->total_hours_1 : 0)); 
						$entry_array[$entry_values->id]['hours'] = number_format((float) $entry_array[$entry_values->id]['hours'], 2,'.','');
						
						// special case foe jug=1 where some hours are replaced
						// this code can be improved if we have a new field in tagig table with a flag
						//if ( ((isset($params['judge_id'])) && ($params['judge_id'] == 1) && (isset($entry_values->tatig_id)) && (in_array($entry_values->tatig_id, $special_tatig_array))) || ($params['replace_hours'] == 1) ) {
							$entry_array[$entry_values->id]['hours'] = str_replace(".15", ".25", $entry_array[$entry_values->id]['hours']);
							$entry_array[$entry_values->id]['hours'] = str_replace(".3", ".50", $entry_array[$entry_values->id]['hours']);					
							$entry_array[$entry_values->id]['hours'] = str_replace(".30", ".50", $entry_array[$entry_values->id]['hours']);					
							$entry_array[$entry_values->id]['hours'] = str_replace(".45", ".75", $entry_array[$entry_values->id]['hours']);
						//}

						
						$entry_array[$entry_values->id]['hours_non'] =  (float) str_replace(",",".", (($entry_values->hours_non != '') ? $entry_values->hours_non : 0) );
						$entry_array[$entry_values->id]['hours_non'] = number_format((float) $entry_array[$entry_values->id]['hours_non'], 2,'.','');
						$entry_array[$entry_values->id]['hours_non'] = str_replace(".15", ".25", $entry_array[$entry_values->id]['hours_non']);
						$entry_array[$entry_values->id]['hours_non'] = str_replace(".3", ".50", $entry_array[$entry_values->id]['hours_non']);					
						$entry_array[$entry_values->id]['hours_non'] = str_replace(".30", ".50", $entry_array[$entry_values->id]['hours_non']);					
						$entry_array[$entry_values->id]['hours_non'] = str_replace(".45", ".75", $entry_array[$entry_values->id]['hours_non']);
				
						$entry_values->drive = (float) str_replace(",",".",	((isset($entry_values->drive)) && ($entry_values->drive != ''))	? $entry_values->drive : 0 );

						if (!isset($entry_case_array['total_hrs'][$entry_values->case_id])){
							$entry_case_array['total_hrs'][$entry_values->case_id] = $entry_array[$entry_values->id]['hours'] + $entry_array[$entry_values->id]['hours_non'];
							$entry_case_array['drive'][$entry_values->case_id] = $entry_values->drive;
						}else{
							$entry_case_array['total_hrs'][$entry_values->case_id] +=  $entry_array[$entry_values->id]['hours'] + $entry_array[$entry_values->id]['hours_non'];
							$entry_case_array['drive'][$entry_values->case_id] += $entry_values->drive;
						}
					}
				}
*/
				/*echo "<pre>";
				print_r($entries);
				print_r($entry_case_array);
				exit;*/


				$month_data = [];				
				list($month_data['working_days'],$month_data['holidays']) = self::working_days_of_month( array('month' => $month, 'year' => $year));

				$working_days_of_user = (float)  self::working_days_of_user(array('month' => $month, 'year' => $year, 'user_id' => $params['user_id'], 'month_working_days' => $month_data['working_days'] , 'monthly_holidays' => $month_data['holidays'], 'include_sick_leaves' => 1 ));

				$week_hours = self::user_week_hours(array('month' => $month, 'year' => $year, 'user_id' => $params['user_id'] , 'week_hours' => $params['week_hours']));
				
				$weekdays = ($params['week_days'] == 0) ? 5 : 6;
				$monatsstd =  ((float) $week_hours / $weekdays) * $working_days_of_user;

				//echo "<br/><br/>Month: ".$month_id;
				//echo "<br/>".$week_hours."==".$weekdays."==".$working_days_of_user."==".$month_data['working_days'];

				// also find the freelancer hours
				$user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers( array('user_id' => $params['user_id'], 'month_id' => $month_id, 'month' => $month, 'year' => $year));
				$grand_total += ((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);

				// find the KUG hours				
				$grand_total += self::freelancers_kug_hours(array('month_id' => $month_id, 'user_id' => $params['user_id']));

				/*if ($month_id == '02-2021'){
					echo "<pre>";
					print_r($case_entries['entry_case_array']);
					echo "</pre>";
				}*/

				$entry_case_array = $case_entries['entry_case_array'];
				// sum up all the billable hrs (hours or total_hours_1) + drive for each entry 
				if (is_array($entry_case_array)){
					foreach ($entry_case_array['total_hrs'] as $case_id=>$total_hrs){
						//echo "<br/>grand total: ".$total_hrs."==".$case_entries['entry_case_array']['drive'][$case_id];
						$grand_total += $total_hrs + $entry_case_array['drive'][$case_id];						
					}
				} 

				$difference = $monatsstd - $grand_total;
				if ($difference > 0){
					$unter += (0 - $difference);
				}else{
					$unter += abs($difference);
				}
				//echo "<br/>diff: ".$monatsstd."-".$grand_total."=".$difference ;
				//echo " | unter: ".$unter;
				//Log::info((DB::getQueryLog()));
				//echo "<hr/>";
			}
			
		}
		//echo "<br/>".$unter;
		return $unter;
	}
	

	
	/**
	 * base hours
	 * month
	 * year
	 * judge_id
	 * user_id
	 * week_days
	 * week_hours
	 */
	static function base_hours($params)
	{
		
		$curMY = date("Y-m-d", mktime(0, 0, 0, $params['month'] , 1, $params['year']));

		$Query = DB::table('entries as e');
		$Query->where('e.user_id',$params['user_id']);
		$Query->where('e.date','!=','0000-00-00');
		$Query->where('e.date','!=','');
		$Query->whereRaw("e.date < ?",[$curMY]);		
		if ($params['judge_id'] > 0){
			$Query->where('e.entry_judge','=',$params['judge_id']);
		}
		$Query->select(Db::raw('DISTINCT month_year'));
		$user_months = $Query->get();
		
		$unter = 0;
		
		if (is_object($user_months)){
			foreach ($user_months as $month_data){
				
				$difference = 0;
				$grand_total = 0;

				$month_id = $month_data->month_year;
				$month_year_split = explode("-",$month_id);
				$month = $month_year_split[0];
				$year = $month_year_split[1];

				$entry_case_array = [];
				$case_entries = InvoiceFunctions::get_invoice_entries(array('integration' => 0, 'month_id' => $month_id , 'permanent_employee_entries' => 1, 'employee_user_id' => $params['user_id'], 'join_with_tatig' => 0 ,'replace_hours' => 1, 'judge_id' => $params['judge_id']));
		
					

				$month_data = [];				
				list($month_data['working_days'],$month_data['holidays']) = self::working_days_of_month( array('month' => $month, 'year' => $year));

				$week_hours = self::user_week_hours(array('month' => $month, 'year' => $year, 'user_id' => $params['user_id'] , 'week_hours' => $params['week_hours']));
				$weekdays = ($params['week_days'] == 0) ? 5 : 6;

	
				$working_days_of_user = (float)  self::working_days_of_user(array('month' => $month, 'year' => $year, 'user_id' => $params['user_id'], 'month_working_days' => $month_data['working_days'] , 'monthly_holidays' => $month_data['holidays'], 'include_sick_leaves' => 1 ));

				$monatsstd =  ((float) $week_hours / $weekdays) * $working_days_of_user;

				//echo "<br/><br/>Month: ".$month_id;
				//echo "<br/>".$week_hours."==".$weekdays."==".$working_days_of_user."==".$month_data['working_days'];

				// also find the freelancer hours
				$user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers( array('user_id' => $params['user_id'], 'month_id' => $month_id, 'month' => $month, 'year' => $year));
				$grand_total += ((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);

				// find the KUG hours				
				$grand_total += self::freelancers_kug_hours(array('month_id' => $month_id, 'user_id' => $params['user_id']));

			
				// sum up all the billable hrs (hours or total_hours_1) + drive for each entry 
				$entry_case_array = $case_entries['entry_case_array'];
				if ((is_array($entry_case_array)) && (isset($entry_case_array['total_hrs']))){
					foreach ($entry_case_array['total_hrs'] as $case_id=>$total_hrs){
						//echo "<br/>grand total: ".$total_hrs."==".$case_entries['entry_case_array']['drive'][$case_id];
						$grand_total += $total_hrs + $entry_case_array['drive'][$case_id];						
					}
				} 

				$difference = $monatsstd - $grand_total;
				if ($difference > 0){
					$unter += (0 - $difference);
				}else{
					$unter += abs($difference);
				}
				
			}
			
		}
		
		return $unter;
	}
 
	/**
	 * The data is for freelancer (fester = 1) of Mobam and (mod_check=0)
	 */
	/*static function user_data_freelancer($params)
	{
		$month = $params['month'];
		$year = $params['year'];
		$month_id = ($month > 0) ? $month."-".$year : '';
		$user_id = (int) ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0 ;
		$jud_id = (int) ((isset($params['jud_id'])) && ($params['jud_id'] > 0)) ? $params['jud_id'] : 0 ;

		$Query = DB::table('users as a');
		$Query->select('a.id',DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"),"a.week_hours","a.week_days","a.sallery");
		$Query->where('a.fester',1);	
		if ($user_id > 0){
			$Query->where('a.id',$user_id);
		}
		//$Query->whereIn('a.id',[194]);
		$Query->orderBy('a.first_name');		
		$users = $Query->get();
		$total_users = count($users);


		$user_data = [];
		$user_count = 0;
		if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
			for ($i=0; $i  < $total_users; $i++){

				$case_entries = InvoiceFunctions::get_invoice_entries(array('integration' => 0, 'month_id' => $month_id , 'freelancer_entries' => 1, 'freelancer_user_id' => $users[$i]->id, 'join_with_tatig' => 1 ,'replace_hours' => 1 , 'judge_id' => $jud_id));
				
				$user_entries = $case_entries['entry_case_array'];

				echo "user : ".$users[$i]->id."<pre>";
				print_r($case_entries);
				echo "</pre>";

				if ((isset($user_entries['billable_hrs'])) && (is_array($user_entries['billable_hrs'])) && (count($user_entries['billable_hrs']) > 0) ){
				}
				
			}
		}

	}*/


	/**
	 * The data is for permanent employess (fester=2) of Mobam (mod_check=0).
	 */
	static function user_data($params)
	{

		// if no month/year is selected then we need to check which month to consider
		$month = $params['month'];
		$year = $params['year'];
		$month_id = ($month > 0) ? $month."-".$year : '';
		$user_id = (int) ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0 ;
		$jud_id = (int) ((isset($params['jud_id'])) && ($params['jud_id'] > 0)) ? $params['jud_id'] : 0 ;
		$fester = (int) ((isset($params['fester'])) && ($params['fester'] > 0)) ? $params['fester'] : 2 ;
		$cached = (int) ((isset($params['cached'])) && ($params['cached'] > 0)) ? $params['cached'] : 0 ;

		// only month is selected and cached values
		//SELECT distinct(a.id) as user_id, concat(a.first_name, ' ', a.last_name) as user_name, a.address, a.postcode, a.town, a.no_mis, a.week_hours, a.week_days, a.sallery, s.id as caseId, 1 as sum_hours, 1 as sum_hours_none FROM entries e, admin a, stammdaten s where a.id=e.user_id and s.id=e.case_id and s.mod_check = 0 and a.fester='2' GROUP BY a.id HAVING (sum_hours_none>0 or sum_hours>0) order by a.first_name

		// If user is selected
		// SELECT distinct(a.id) as user_id, concat(a.first_name, ' ', a.last_name) as user_name, a.address, a.postcode, a.town, a.no_mis, a.week_hours, a.week_days, a.sallery, s.id as caseId, 1 as sum_hours, 1 as sum_hours_none FROM entries e, admin a, stammdaten s where a.id=e.user_id and s.id=e.case_id and s.mod_check = 0 and a.fester='2' and a.id='197' GROUP BY a.id HAVING (sum_hours_none>0 or sum_hours>0) order by a.first_name

		
		// if jug selected
		// and e.entry_judge='42'
		//DB::enableQueryLog();
		// get all the users
		$Query = DB::table('users as a');
		$Query->select('a.id',DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"),"a.week_hours","a.week_days","a.sallery");
		$Query->where('a.fester',$fester);	
		if ($user_id > 0){
			$Query->where('a.id',$user_id);
		}
		//$Query->whereIn('a.id',[194]);
		$Query->orderBy('a.first_name');		
		$users = $Query->get();
		$total_users = count($users);

	
		$month_data = [];
		list($month_data['working_days'],$month_data['holidays']) = self::working_days_of_month( array('month' => $month, 'year' => $year));
		
		//echo "<pre>";
		//print_r($users);
		$user_data = [];
		$user_count = 0;
		//DB::enableQueryLog();
		if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
			for ($i=0; $i  < $total_users; $i++){
				
				// only those which have entries logged will be exported
				/*$Query = DB::table('entries as e');
				$Query->where('e.user_id',$users[$i]->id);
				$user_entries = $Query->get(); // check if we need all records or only few records*/

				//$month_id
				$case_entries = InvoiceFunctions::get_invoice_entries(array('integration' => 0, 'month_id' => $month_id , 'permanent_employee_entries' => 1, 'employee_user_id' => $users[$i]->id, 'join_with_tatig' => 0 ,'replace_hours' => 1 , 'judge_id' => $jud_id, 'fetch_year' => $year));
				
				$user_entries = $case_entries['entry_case_array'];

				if ((isset($user_entries['billable_hrs'])) && (is_array($user_entries['billable_hrs'])) && (count($user_entries['billable_hrs']) > 0) ){

					$user_count++;

					$week_hours = self::user_week_hours(array('month' => $month, 'year' => $year, 'user_id' => $users[$i]->id , 'week_hours' => $users[$i]->week_hours));
				
					$base_hours = 0;
					if ($fester == 2) {
						if ($cached == 1){
							// fetching of cached value
							$valPresent = CachedBaseHoursV2::where('user_id',$users[$i]->id)->where('month_year',$month."-".$year)->where('judge_id',$jud_id)->select('id','base_hours')->first();
							if ((is_object($valPresent)) && ($valPresent->id > 0)){
								$base_hours = $valPresent->base_hours;
							}
						}else{
							// fetching active live values
							$base_hours =  self::base_hours(array('user_id' => $users[$i]->id,'month' => $month, 'year' => $year, 'week_days' => $users[$i]->week_days, 'week_hours' => $week_hours , 'judge_id' => $jud_id));
						}
						
					}

					// fetching active values
					//$base_hours = self::base_hours(array('user_id' => $users[$i]->id,'month' => $month, 'year' => $year, 'week_days' => $users[$i]->week_days, 'week_hours' => $week_hours , 'judge_id' => $jud_id));
					

					$user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers( array('user_id' => $users[$i]->id, 'month_id' => $month_id, 'month' => $month, 'year' => $year));
					$user_freelancer_entriehrs = ((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);

					

					// check if the case exists
					$Query = DB::table('stammdaten as s');
					$Query->whereIn('s.id',array_keys($user_entries['billable_hrs']));
					$Query->where('s.mod_check',0);
					$Query->orderBy('s.case_name');
					$Query->select('s.id','s.case_name','s.stundensatz','s.km_charge');
					$case_details = $Query->get();
					
					// Pending: check get_statistics_hours_no_mis

					$working_days_of_user = (float)  self::working_days_of_user(array('month' => $month, 'year' => $year, 'user_id' => $users[$i]->id, 'month_working_days' => $month_data['working_days'] , 'monthly_holidays' => $month_data['holidays'] , 'include_sick_leaves' => 1 ));

					//Log::info("working_days_of_user for month ".$month.": ".$working_days_of_user);

					
					$weekdays = ($users[$i]->week_days == 0) ? 5 : 6;
					$monatsstd =  ((float) $week_hours / $weekdays) * $working_days_of_user;

					$user_data[$i+1]['user_id'] = $users[$i]->id;
					$user_data[$i+1]['user_name'] = ((isset($users[$i]->user_name)) ? $users[$i]->user_name : '');
					$user_data[$i+1]['working_days_of_user'] =  $working_days_of_user;
					$user_data[$i+1]['week_hours_of_user'] = $week_hours;
					$user_data[$i+1]['monatsstd'] = $monatsstd;					
					$user_data[$i+1]['kug_hrs'] = self::freelancers_kug_hours(array('month_id' => $month_id, 'user_id' => $users[$i]->id));
					$user_data[$i+1]['user_freelancer_entries'] = $user_freelancer_entries;
					
					$laufender_monat = 0;
					
					// add the team hours
					if ($user_freelancer_entriehrs > 0) $laufender_monat += $user_freelancer_entriehrs;

					if ((isset($case_details)) && (is_object($case_details)) && (count($case_details) > 0) ){
						for ($j=0; $j< count($case_details); $j++){
							
							$user_data[$i+1]['case_details'][$j+1]['id'] = $case_details[$j]->id;
							$user_data[$i+1]['case_details'][$j+1]['name'] = $case_details[$j]->case_name;							
							$user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_total_hrs'] = (isset($user_entries['total_hrs'][$case_details[$j]->id])) ? $user_entries['total_hrs'][$case_details[$j]->id] : 0;
							$user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_billable_hrs'] = ((isset($user_entries['billable_hrs'][$case_details[$j]->id])) ? $user_entries['billable_hrs'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_non_billable_hrs'] = ((isset($user_entries['nonbillable_hrs'][$case_details[$j]->id])) ? $user_entries['nonbillable_hrs'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_drive'] = (isset($user_entries['drive'][$case_details[$j]->id])) ? $user_entries['drive'][$case_details[$j]->id] : 0;
							$user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_billable_kms'] = ((isset($user_entries['billable_kms'][$case_details[$j]->id])) ? $user_entries['billable_kms'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_nonbillable_kms'] =((isset($user_entries['nonbillable_kms'][$case_details[$j]->id])) ? $user_entries['nonbillable_kms'][$case_details[$j]->id] : 0);
							$user_data[$i+1]['case_details'][$j+1]['other_details']['grand_monthly_total_hrs'] =( $user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_total_hrs'] + $user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_drive'] );
							$user_data[$i+1]['case_details'][$j+1]['other_details']['freelancer_team_hrs'] = $user_freelancer_entriehrs;

							
							// get the youth office details
							$Query = DB::table('jugendamt as j');
							$Query->where('j.id',$user_entries['case_details'][$case_details[$j]->id]['judge_id']);
							$Query->select('j.satz as jugendamt_satz','j.km_judge as jugendamt_km_judge');
							$office_details = $Query->first();
							
							// get hourly rate for cases. Cached tables are also checked here
							if ($fester == 1){
								// for freelancer
								$hourly_rate = InvoiceFreelancerFunctions::get_hourly_rate(["month" => $month, "year" => $year , "user_id" => $users[$i]->id]);

								//this rate is used for Col F in report for freelancers.
								$hourly_rate_for_case = InvoiceFunctions::get_hourly_rate(["case_id" => $case_details[$j]->id,"judge_id" => $user_entries['case_details'][$case_details[$j]->id]['judge_id'], "month" => $month, "year" => $year , "integration" => 0, "case_satz" =>  $case_details[$j]->stundensatz ,"jugendamt_satz" => (isset($office_details->jugendamt_satz) ? $office_details->jugendamt_satz : 0) ] );

							}else{
								$hourly_rate = InvoiceFunctions::get_hourly_rate(["case_id" => $case_details[$j]->id,"judge_id" => $user_entries['case_details'][$case_details[$j]->id]['judge_id'], "month" => $month, "year" => $year , "integration" => 0, "case_satz" =>  $case_details[$j]->stundensatz ,"jugendamt_satz" => (isset($office_details->jugendamt_satz) ? $office_details->jugendamt_satz : 0) ] );
								
								$hourly_rate_for_case = $hourly_rate;
							}
							
							$user_data[$i+1]['case_details'][$j+1]['other_details']['hourly_rate'] = $hourly_rate['rate'];
							$user_data[$i+1]['case_details'][$j+1]['other_details']['hourly_rate_for_case'] = $hourly_rate_for_case['rate'];

							/*if (($users[$i]->id== 194) && ($case_details[$j]->id == 2060) ){
								echo $user_entries['case_details'][$case_details[$j]->id]['judge_id']."==". $case_details[$j]->stundensatz."<pre>";
								print_r($hourly_rate);
								exit;
							}*/

							// if its for freelancers we call freelancer function
							if ($fester == 1){
								$km_charge = InvoiceFreelancerFunctions::get_case_km_charge(array('case_km_charge' => $case_details[$j]->km_charge)); 

								


								// youth office normal


								$km_charge_for_office = $km_charge;
								
								// youth office freelancer
								$km_charge_for_office_freelancer = InvoiceFreelancerFunctions::get_youthoffice_km_charge(array('case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge , 'integration' => 0 , 'jugendamt_id' => $user_entries['case_details'][$case_details[$j]->id]['judge_id'] , 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0) , "month" => $month, "year" => $year , "freelancer" => 1 ));

								$km_charge_for_office_normal = InvoiceFreelancerFunctions::get_youthoffice_km_charge(array('case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge , 'integration' => 0 , 'jugendamt_id' => $user_entries['case_details'][$case_details[$j]->id]['judge_id'] , 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0) , "month" => $month, "year" => $year ));

							}else{
								// Find out the charge per km
								$km_charge = InvoiceFunctions::get_case_km_charge(array('case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge , 'integration' => 0 , 'jugendamt_id' => $user_entries['case_details'][$case_details[$j]->id]['judge_id'] , 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0) , "month" => $month, "year" => $year ));
								
								$km_charge_for_office_freelancer = $km_charge_for_office_normal = $km_charge_for_office = $km_charge;
							}
							
							
							// total monthly hrs
							
							$user_data[$i+1]['case_details'][$j+1]['other_details']['judge_id'] = $user_entries['case_details'][$case_details[$j]->id]['judge_id'];

							$user_data[$i+1]['case_details'][$j+1]['other_details']['case_total_kms'] = ($user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_billable_kms'] * $km_charge);

							$user_data[$i+1]['case_details'][$j+1]['other_details']['case_total'] = ($user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_billable_hrs'] * $hourly_rate['rate']) + ($user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_billable_kms'] * $km_charge);
							
							$user_data[$i+1]['case_details'][$j+1]['other_details']['user_sallery'] = self::user_sallery(array('user_id' => $users[$i]->id,'month_id' => $month_id, 'user_sallery' =>  $users[$i]->sallery));
							
							$user_data[$i+1]['case_details'][$j+1]['other_details']['km_charge'] = $km_charge;
							$user_data[$i+1]['case_details'][$j+1]['other_details']['km_charge_for_office'] = $km_charge_for_office;
							$user_data[$i+1]['case_details'][$j+1]['other_details']['km_charge_for_office_freelancer'] = $km_charge_for_office_freelancer;
							$user_data[$i+1]['case_details'][$j+1]['other_details']['km_charge_for_office_normal'] = $km_charge_for_office_normal;
							
							$laufender_monat +=  $user_data[$i+1]['case_details'][$j+1]['other_details']['monthly_total_hrs'] + $user_data[$i+1]['case_details'][$j+1]['other_details']['entry_case_array_drive'];
						}
					}else{
						$user_data[$i+1]['case_details'][1]['name'] = '';
						$user_data[$i+1]['case_details'][1]['other_details'] = null;
					}

					//echo "<br/>monatsstd: ".$monatsstd."-".$laufender_monat."=".($monatsstd - $laufender_monat);
					

					$difference = $monatsstd - $laufender_monat;
					$month_unter_val_user = 0;
					if ($difference > 0){
						$month_unter_val_user = 0 - $difference;
					}else{
						$month_unter_val_user = abs($difference);
					}
					
					$user_data[$i+1]['laufender_monat'] = abs($difference);
					$user_data[$i+1]['laufender_monat_label'] = (($user_data[$i+1]['laufender_monat'] > 0) ? "Unterstunden laufender Monat" : "Überstunden laufender Monat");
					$user_data[$i+1]['base_hours'] = $base_hours; // base hours					
					$user_data[$i+1]['base_hours_minus_diff'] = ($base_hours + $month_unter_val_user);
					$user_data[$i+1]['base_hours_minus_diff_label'] = ($user_data[$i+1]['base_hours_minus_diff']  > 0) ? "Überstunden gesamt" : "Unterstunden gesamt";

					// Alana user: year holidays 37.5 (28 (current) + 7 (prev) + 2.50 (prev)) - used leaves of this year 11
					list($leaves_requested,$o) =  self::total_leaves_of_user(array('month' => $month, 'year' => $year, 'user_id' => $users[$i]->id ,'monthly_holidays' => $month_data['holidays'] ));
					$user_data[$i+1]['holidays_left'] = self::user_yearly_holidays_available(array('user_id' => $users[$i]->id , 'month' => $month, 'year' => $year)) - $leaves_requested;					
					
				
					/*if ($user_count == 2){
						return array($user_data,$month_data);
					}*/
				}
				
			}
		}
		

		
		
		return array($user_data,$month_data);
	}

	/**
	 * Function to calulate the working days of month
	 */
	static function calc_working_days_of_month($params)
	{
		$total_days = date("t", mktime(0,0,0,$params['month'],1, $params['year']));
		$curMY = date("Y-m", mktime(0, 0, 0, $params['month'] , 1, $params['year']));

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
		$Query->select('id','half_day','holiday',DB::raw("DATE_FORMAT(holiday, '".$curMY."-%d') as hday"));		
		$Query->whereRaw(" (((DATE_FORMAT(holiday, '%m')=?) and yearly='1') or (DATE_FORMAT(holiday, '%m-%Y')=?)) and DATE_FORMAT(DATE_FORMAT(holiday, '".$params['year']."-".$params['month']."-%d'), '%w') not in(0,6)   ",[$params['month'],$params['month']."-".$params['year']]);
		$holiday_data = $Query->get();
		$monthly_holidays = [];
		
		if ((isset($holiday_data)) && (is_object($holiday_data)) && (count($holiday_data) > 0) ){
			for ($i=0; $i  < count($holiday_data); $i++){

				$half_day_calc = 0;
				if  ($holiday_data[$i]->half_day != 1){
					$half_day_calc = 1;	
				}else{
					$half_day_calc = 0.5;
				}
				$monthly_holidays[$holiday_data[$i]->hday] = $half_day_calc;
				$holidays += $half_day_calc;
			}
		}
		 
		$total_days = $total_days - $holidays;

		// return back total number of working days
		return array($total_days,$monthly_holidays);
	}

	/**
	 * Function to get the number of working days for a given month
	 */
	static function working_days_of_month($params)
	{
		
		$params['year'] = (!$params['year']) ? date('Y') : $params['year'];
		$total_days = 0;
		$monthly_holidays = [];

		// if the month is not selected and only year is passed we need to fetch for entire year
		if ($params['month'] == 0){
			// lets get total for all months in the year
			for ($i=1; $i<=12; $i++){
				$params['month'] = Str::padLeft( (int) $i , 2,"0");
				list($tmp_total_days,$tmp_monthly_holidays) = self::calc_working_days_of_month($params);
				$total_days += $tmp_total_days;
				$monthly_holidays = array_merge($monthly_holidays,$tmp_monthly_holidays);

				//Log::info("total days: ".$params['month']." | ".(string) $total_days);
				//Log::info("holidays for ".$params['month'].print_r($monthly_holidays,1));

			}
		}else{
			$params['month'] = (!$params['month']) ? 1 : $params['month'];
			list($total_days,$monthly_holidays) = self::calc_working_days_of_month($params);
		}

		return array($total_days,$monthly_holidays);
		
		
	}

	/**
	 * Function to calculate the working days of user for specific month
	 * There is also an option here to ignore sickleaves. This is used in MIS when calculating holidays left of the user
	 */
	static function calc_leaves_of_user($params)
	{
		$curMnt = $params['month'];
		$curYre = $params['year'];
		$curMY = date("Y-m", mktime(0, 0, 0, $params['month'], 1, $params['year']));
		$stDate = date("Y-m-d", mktime(0, 0, 0, $params['month'], 1, $params['year']));
		$edDate = date("Y-m-t", mktime(0, 0, 0, $params['month'], 1, $params['year']));
		$include_sick_leaves = ((isset($params['include_sick_leaves'])) && ($params['include_sick_leaves'] == 1))? 1 : 0;

		//Log::info("curMnt: ".$params['month']);
		//Log::info("curYre: ".$params['year']);
		//Log::info("curMY: ".$curMY);
		//Log::info("stDate: ".$stDate);
		//Log::info("edDate: ".$edDate);
		

		$holiday_request = DB::table('holiday_req as h')->where('user_id',$params['user_id'])->whereRaw(" ( (DATE_FORMAT( from_date, '%Y-%m' ) = ?) OR (DATE_FORMAT( to_date, '%Y-%m' ) = ?) OR (cast(? as DATE) between from_date and to_date) OR (cast(? as DATE) between from_date and to_date) )  ",[$curMY , $curMY, $stDate, $edDate])->where('approved',1)->selectRaw("if (date_format(from_date,'%c')=?, from_date, ?) as frmDate, if(date_format(from_date,'%c')=?, first_half, 0) as fHalf, if(date_format(to_date,'%c')=?, last_half, 0) as lHalf, if (date_format(to_date,'%c')=?, to_date, ?) as toDate, over_days",[$curMnt , $stDate, $curMnt, $curMnt, $curMnt, $edDate]);
		
		
		if ($include_sick_leaves == 1){
			$sickday_req = DB::table('sickday_req as h')->where('user_id',$params['user_id'])->whereRaw(" ( (DATE_FORMAT( from_date, '%Y-%m' ) = ?) OR (DATE_FORMAT( to_date, '%Y-%m' ) = ?) OR (cast(? as DATE) between from_date and to_date) OR (cast(? as DATE) between from_date and to_date) ) ",[$curMY, $curMY, $stDate, $edDate])->where('approved',1)->selectRaw(" if (date_format(from_date,'%c')=?, from_date, ?) as frmDate, if(date_format(from_date,'%c')= ?, first_half, 0) as fHalf, if(date_format(to_date,'%c')=? , last_half, 0) as lHalf, if (date_format(to_date,'%c')=?, to_date, ?) as toDate, '0' as over_days",[ $curMnt, $stDate ,$curMnt, $curMnt, $curMnt,$edDate]);

			$leaves_requested = $holiday_request->union($sickday_req)->get();
		}else{
			$leaves_requested = $holiday_request->get();
		}
		

		$days_count = $total_overdays = $total_leaves = 0;
		$leaveDays = null; $overDays = null;
		
		if ( (is_object($leaves_requested)) && (count($leaves_requested)) ){
			foreach ($leaves_requested as $leave){
				$xy = strtotime($leave->toDate);
				$xi = strtotime($leave->frmDate);
				while($xi <= $xy){
					$leaveDate = date("Y-m-d", $xi);
					$xi = strtotime('+1 day', $xi);

					if ((is_array($params['monthly_holidays'])) && (isset($params['monthly_holidays'][$leaveDate])) ) {
						if ($params['monthly_holidays'][$leaveDate] == 1){
							// we leave out the public holidays
						}else if ($params['monthly_holidays'][$leaveDate] == 0.5){
							$leaveDays[$leaveDate] = 0.5;
						}
						
					}else if(in_array(date("w", strtotime($leaveDate)), array(0,6))){
						// we leave out sat and sun
					}else{
						$leaveDays[$leaveDate] = 1;
					}
					// If there is any over time added those days also add up for extra leaves.
					if  (($leave->over_days > 0) && (!in_array(date("w", strtotime($leaveDate)), array(0,6)))) {
						// we remove sat suns as well
						$overDays[$leaveDate] = 1;
					}
					
				}
			}
		}

		/*if ($params['user_id'] == 194){
			echo "<pre>";
			print_r($leaveDays);
		}*/
		
		// we remove the overdays (overtime)
		if (is_array($overDays)){
			foreach ($overDays as $dt=>$v){
				if (isset($params['monthly_holidays'][$dt]))
					$overDays[$dt] -= $params['monthly_holidays'][$dt];
			}			 
		}

		if (is_array($leaveDays)) {
			foreach ($leaveDays as $leave_cnt){
				$total_leaves += $leave_cnt;
			}
		}
		
		if (is_array($overDays)) $total_overdays = count($overDays);
		//Log::info("total_leaves: ".$total_leaves);
		//Log::info("total_overdays: ".$total_overdays);
		return array($total_leaves, $total_overdays);
		
		 
		
	}


	/**
	 * Function to get the number of working days for a user in a given month / year
	 */
	static function working_days_of_user($params)
	{
		$params['month'] = (int) $params['month'];
		$params['year'] = (int) $params['year'];
		$days_count = 0;
		list($total_leaves, $total_overdays) = self::total_leaves_of_user($params);
		$days_count = $params['month_working_days'] - $total_leaves + $total_overdays;	 
		return $days_count;
	}

	/**
	 * Function to get the number of working days for a user in a given month / year
	 * user_id
	 * month
	 * year
	 * monthly_holidays
	 */
	static function total_leaves_of_user($params)
	{
		$params['month'] = (int) $params['month'];
		$params['year'] = (int) $params['year'];

		// if the month is passed as 0
		
		$total_leaves = 0; 
		$total_overdays = 0;

		if ($params['month'] == 0){
			for ($i=1; $i<=12; $i++){
				$params['month'] =   $i ;
				list($tmp_total_leaves, $tmp_total_overdays) = self::calc_leaves_of_user($params);
				$total_leaves += $tmp_total_leaves;
				$total_overdays += $tmp_total_overdays;
			}
			
		}else{
			 
			list($total_leaves, $total_overdays) = self::calc_leaves_of_user($params);
			
		}

		return array($total_leaves, $total_overdays);
	}

	/**
	 * Function to return the yearly available holidays. Including the previous years unused holidays
	 * user_id
	 * year
	 * month for which report is generated
	 */
	static function user_yearly_holidays_available($params){

		$curMY = date("Y-m-t", mktime(0, 0, 0, $params['month'], 1, $params['year']));

		$yearly_holidays_1 = DB::table('user_monthly_deta')->where('user_id',$params['user_id'])->where('for_task',2)->whereRaw("DATE_FORMAT(date_till,'%Y') <= ? and date_till <= ?",[$params['year'] , $curMY])->select('year_holiday_user AS tothol','date_till AS dt');

		$yearly_holidays_2 = DB::table('users')->where('id',$params['user_id'])->whereRaw("DATE_FORMAT(user_start_date_show,'%Y') <= ? and user_start_date_show <= ?",[$params['year'] , $curMY])->select('user_start_holiday AS tothol', 'user_start_date_show AS dt');

		$yearly_holidays = $yearly_holidays_1->union($yearly_holidays_2)->orderBy('dt','DESC')->first();

		$tot_yearly_holidays = 0;
		// these are assigned holidays in admin module
		if ( (is_object($yearly_holidays)) && (isset($yearly_holidays->tothol)) ){
			$tot_yearly_holidays += (float) $yearly_holidays->tothol;
		}

		// Now lets find out any unused holidays from previous year
		$prev_year_holidays = DB::table('user_back_up_holidays')->where('user_id',$params['user_id'])->whereRaw("DATE_FORMAT(date,'%Y') < ? and date <= ?",[$params['year'] , $curMY])->selectRaw("SUM(holiday_left) as holiday_left")->orderBy('date','DESC')->first();
		if ( (is_object($prev_year_holidays)) && (isset($prev_year_holidays->holiday_left)) ){
			$tot_yearly_holidays += (float)  $prev_year_holidays->holiday_left;
		}

		return $tot_yearly_holidays;
	}

	/**
	 * Function to get the sallery of the user
	 * user id
	 * month
	 */
	static function user_sallery($params)
	{
		// get historic data
		$Query = DB::table('monthly_sallery as m');
		$Query->where('user_id',$params['user_id']);
		$Query->where('month_id',$params['month_id']);
		$Query->select('sallery');
		$user_sallery = $Query->first();
		if ((is_object($user_sallery)) && ($user_sallery->sallery) && ($user_sallery->sallery != '')){
			return str_replace(",",".",$user_sallery->sallery);
		}else if ($params['user_sallery'] != ''){
			return str_replace(",",".",$params['user_sallery']);
		}
		return 0;
	}

	/**
	 * User weke hours
	 */
	static function user_week_hours($params)
	{
		$params['month'] = (int) $params['month'];
		$params['year'] = (int) $params['year'];
		$edDate = date("Y-m-d", mktime(0, 0, 0,$params['month'], date("t", mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
		$Query = DB::table('user_monthly_deta as u');
		$Query->where('user_id',$params['user_id']);
		$Query->where('for_task',1);
		$Query->where('u.date_till','<=',$edDate);
		$Query->select('week_hours_user');
		$Query->orderBy('date_till', 'DESC');
		$user = $Query->first();
		if ((is_object($user)) && ($user->week_hours_user) && ($user->week_hours_user > 0)){
			return str_replace(",",".",$user->week_hours_user);
		}
		return 0;
	}


	/***
	 * Freelancer KUG hours
	 */

	static function freelancers_kug_hours($params)
	{
		if (($params['user_id'] > 0) && ($params['month_id'] !='')){
			$Query = DB::table('kug as k');
			$Query->where('k.user_id',$params['user_id']);
			$Query->where('k.month_year',$params['month_id']);
			$Query->select('k.hours');
			$user_hours = $Query->first();
			if ((is_object($user_hours)) && ($user_hours->hours) && ($user_hours->hours != '')){
				return str_replace(",",".",$user_hours->hours);
			}
		}		
		return 0;
	}

	

}

?>