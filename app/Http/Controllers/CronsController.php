<?php

namespace App\Http\Controllers;

//use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\MonthlyJudgement;
use App\Models\MonthClosed;
use App\Models\MonthlySallery;
use App\Models\User;
use App\Models\Entrie;
use App\Models\CaseMonthJudge;
use App\Models\MonthlyKmJudge;
use App\Models\MonthyJudgeKmselect;
use App\Models\MonthsAltrates;
use App\Models\CronMonthyear;
use App\Models\MonthlyCaseIgnorekunde;
use App\Models\MonthlyCaseKm;
use App\Models\UserBackUpHolidays;
use App\Notifications\CronMonthlyMissingHoursMail;
use App\Notifications\CronHoursNotSetMail;
use App\Notifications\CronReminderProfAssesMail;
use App\CustomClass\MISFunctions;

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

	/**
	 * If any fields are missing in cases table an email is sent to the social worker asigned or to Lars
	 */
	public function week_missing_cron()
	{
		set_time_limit(0);

		$Query = DB::table('stammdaten as s');
		$data = $Query->whereRaw("case_name !=''  and status!='Eingestellt'")->select('id','case_name','address','social_worker_id','plz','postcode','km_entry','variable_id','jugendamt_id','asd','co_worker_id','co_worker_hide','co_worker_id2','co_worker2_hide','status','sachkosten','sachkosten_hide','advice1','advice1_hide','advice3','advice3_hide','admin_id','advice2','advice2_hide')->get();
		if (is_object($data)){

			
			foreach($data as $item){
				
				$message = "";

				$mab_data = DB::table('mab_monthly_deta as m')->where("m.user_id",$item->id)->select('id')->orderBy('m.date_from','desc')->first();
				 
				$judge_data = DB::table('mab_monthly_deta as m')->where("m.user_id",$item->id)->select('id')->orderBy('m.date_from','desc')->first();
				 

				// check if the address is blank
				if ($item->address == ''){
					$message .= "Adresse\r\n";	
				}

				if ($item->plz == ''){
					$message .= "PLZ\r\n";	
				}

				if ($item->postcode == ''){
					$message .= "Ort\r\n";	
				}

				if (($item->km_entry == '') && (!$item->km_entry) ) {
					$message .= "KM\r\n";	
				}
				
				if ((($item->variable_id == '') || ($item->variable_id == 0)) && (!is_object($mab_data))) {
					$message .= "Maßnahme\r\n";	
				}
				
				if ((($item->jugendamt_id == '') || ($item->jugendamt_id == 0)) && (!is_object($judge_data))) {
					$message .= "Jugendamt\r\n";	
				}

				if ((($item->asd == '') || ($item->asd == 0)) && (!is_object($judge_data))) {
					$message .= "ASD\r\n";	
				}

				if (($item->social_worker_id == '') || ($item->social_worker_id == 0)) {
					$message .= "Betreuer\r\n";	
				}
				if ((($item->co_worker_id == '') || ($item->co_worker_id == 0)) && (!$item->co_worker_hide)) {
					$message .= "Co-Betreuer\r\n";	
				}
				if ((($item->co_worker_id2 == '') || ($item->co_worker_id2 == 0)) && (!$item->co_worker2_hide)) {
					$message .= "Co-Betreuer\r\n";	
				}
				if ((($item->admin_id == '') || ($item->admin_id == 0)) ) {
					$message .= "Fallbegleitung\r\n";	
				}
				if ((($item->status == '') || ($item->status == 0)) ) {
					$message .= "Status\r\n";	
				}
				if ((($item->sachkosten == '') || ($item->sachkosten == 0))  && (!$item->sachkosten_hide) ) {
					$message .= "Sachkosten\r\n";	
				}
				if ((($item->advice1 == '0000-00-00') || ($item->advice1 == 0))  && (!$item->advice1_hide) ) {
					$message .= "Fall eingebracht am\r\n";	
				}
				if ((($item->advice2 == '0000-00-00') || ($item->advice2 == 0))  && (!$item->advice2_hide) ) {
					$message .= "Fallbegleitungsgespräch geführt am\r\n";	
				}
				if ((($item->advice3 == '0000-00-00') || ($item->advice3 == 0))  && (!$item->advice3_hide) ) {
					$message .= "Supervision: Fall eingebracht am\r\n";	
				}
				if ($message != ""){
					// greeting line
					if ($item->social_worker_id > 0){
						$user = User::where('id', $item->social_worker_id)->select("first_name", "last_name", "email")->first();
						if ((is_object($user)) && ($user->first_name != '')){
							$greeting_line = "Hello ".$user->first_name.",";
						}else{
							$user = User::where('id', 63)->first();	
							$greeting_line = "Hello Lars,";
						}
					}else{	
						$user = User::where('id', 63)->first();						
						$greeting_line = "Hallo Lars,";
					}


					if ($user){
						
						$ccUser = User::where('id', 56)->select("email")->first();
						$cc_user = (is_object($ccUser)) ? $ccUser->email : "";

						// lets send email.					
						$user->notify(
							new CronWeekMissingDataMail($item->case_name,$greeting_line,$message, $cc_user)					
						);
						
					} 

					

				}

			}
		}

	}


	public function monthly_missing_hours()
	{
		set_time_limit(0);

		$Query = DB::table('stammdaten as s');
		$data = $Query->whereRaw("case_name !=''  and old_status='1' ")->select('id','case_name','social_worker_id','co_worker_id','co_worker_id2')->get();

		$month_year = date("m-Y",mktime (0,0,0,date("n")-1  ,1,date("Y")));
		$month = date("n",mktime (0,0,0,date("n")-1  ,1,date("Y")));
		$year = date("Y",mktime (0,0,0,date("n")-1 ,1,date("Y")));

		if (is_object($data)){
			foreach($data as $item){
				
				// send email to Betreuer
				if ($item->social_worker_id){
					
					$entry_hours = Entrie::where("month_year",$month_year)->where('case_id',$item->id)->where('user_id',$item->social_worker_id)->select('id')->first();
					if (!is_object($entry_hours)){
						$message = "Für den Fall \"".$item->case_name."\" wurden für ".$month_year." keine Stunden eingetragen. Bitte Überprüfen und gegebenenfalls Stunden noch eintragen.";
						
						// lets send the email
						$user = User::where('id', $item->social_worker_id)->select("first_name", "last_name", "email")->first();
						if ((is_object($user)) && ($user->first_name != '')){
							$greeting_line = "Hello ".$user->first_name.",";
							$ccUser1 = User::where('id', 63)->select("email")->first();
							$ccUser2 = User::where('id', 56)->select("email")->first();
							if (is_object($ccUser1)) $cc_user[] =  $ccUser1->email;
							if (is_object($ccUser2)) $cc_user[] =  $ccUser2->email;
							
							// lets send email.					
							$user->notify(
								new CronMonthlyMissingHoursMail($item->case_name,$greeting_line,$message, $cc_user,$month_year)
							);
						}
					}
					 
				}

				
				// send email to Co-Betreuer
				if ($item->co_worker_id){
					$entry_hours = Entrie::where("month_year",$month_year)->where('case_id',$item->id)->where('user_id',$item->co_worker_id)->select('id')->first();
					if (!is_object($entry_hours)){
						$message = "Für den Fall \"".$item->case_name."\" wurden für ".$month_year." keine Stunden eingetragen. Bitte Überprüfen und gegebenenfalls Stunden noch eintragen.";
						
						// lets send the email
						$user = User::where('id', $item->co_worker_id)->select("first_name", "last_name", "email")->first();
						if ((is_object($user)) && ($user->first_name != '')){
							$greeting_line = "Hello ".$user->first_name.",";
							$ccUser1 = User::where('id', 63)->select("email")->first();
							$ccUser2 = User::where('id', 56)->select("email")->first();
							if (is_object($ccUser1)) $cc_user[] =  $ccUser1->email;
							if (is_object($ccUser2)) $cc_user[] =  $ccUser2->email;
							
							// lets send email.					
							$user->notify(
								new CronMonthlyMissingHoursMail($item->case_name,$greeting_line,$message, $cc_user,$month_year)
							);
						}
						 
					}
				}

				if ($item->co_worker_id2){
					$entry_hours = Entrie::where("month_year",$month_year)->where('case_id',$item->id)->where('user_id',$item->co_worker_id2)->select('id')->first();
					if (!is_object($entry_hours)){
						
						$message = "Für den Fall \"".$item->case_name."\" wurden für ".$month_year." keine Stunden eingetragen. Bitte Überprüfen und gegebenenfalls Stunden noch eintragen.";
						
						// lets send the email
						$user = User::where('id', $item->co_worker_id2)->select("first_name", "last_name", "email")->first();
						if ((is_object($user)) && ($user->first_name != '')){
							$greeting_line = "Hello ".$user->first_name.",";
							$ccUser1 = User::where('id', 63)->select("email")->first();
							$ccUser2 = User::where('id', 56)->select("email")->first();
							if (is_object($ccUser1)) $cc_user[] =  $ccUser1->email;
							if (is_object($ccUser2)) $cc_user[] =  $ccUser2->email;
							
							// lets send email.					
							$user->notify(
								new CronMonthlyMissingHoursMail($item->case_name,$greeting_line,$message, $cc_user,$month_year)
							);
						}
						 
					}

				}

				
			}
		}
		echo "Cron ran successfully.";
	}

	/**
	 * Stores the latest jug assigned to a case in previous month.
	 * Earlier the cron used to run for several months. But dont think that's needed.
	 * Also earlier cron had a bug where the judgment name was matched and hence a case could get linked to two offices with same name (integration+normal). This was 
	 * fixed in new cron
	 */
	public function case_month_judge(){
		set_time_limit(0);

		$month = date("n",mktime (0,0,0,date("n")-1  ,1,date("Y")));
		$year = date("Y",mktime (0,0,0,date("n")-1 ,1,date("Y")));
		$edDate = date("Y-m-d", mktime(0, 0, 0,$month, date("t", mktime(0, 0, 0, $month, 1, $year)), $year));

		$rec_inserted = 0;

		// for each case we need to fins the youth office latest assigned in that month
		$data = DB::table('stammdaten as s')->select('id')->get();
		if (is_object($data)){
			
			foreach($data as $item){
				$QueryJudMonth = DB::table('judge_monthly_deta as m');	
				$QueryJudMonth->leftJoin('jugendamt as j','m.judge','=','j.id');		
				$QueryJudMonth->where('m.user_id',$item->id);
				$QueryJudMonth->where('m.date_from','<=',$edDate);
				$QueryJudMonth->orderBy('m.date_from','DESC');
				$QueryJudMonth->select('user_id as case_id',"j.name as jugendamt_name","m.judge");
				$judge_monthly_data = $QueryJudMonth->first();

				if ((isset($judge_monthly_data)) && (is_object($judge_monthly_data)) ){
					 
					$field_array['case_id'] = $judge_monthly_data->case_id;
					$field_array['month'] = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;
					$field_array['judgement'] = $judge_monthly_data->jugendamt_name;
					$field_array['judgement_id'] = $judge_monthly_data->judge;
					$field_array['month_id'] = Str::padLeft( (int) $month , 2,"0")."-".$year;
					CaseMonthJudge::create($field_array);
					$rec_inserted++;
				}

				
			}
		}

		echo "<br/>Total recs inserted: ".$rec_inserted;
		

	}

	/**
	 * Store the km values for previous month for all youth offices
	 */
	public function monthly_km_judge()
	{
		set_time_limit(0);

		$Query = DB::table('jugendamt as j');
		$data = $Query->select('id', 'km_judge')->get();

		$previous_month_val = date("Y-m", mktime(0, 0, 0, date('m')-1 , 1, date("Y")));
		$date_parts = explode("-",$previous_month_val);
		$month = $date_parts[1];
		$year = $date_parts[0];
		$month_label = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;

		$rec_inserted = 0;

		if (is_object($data)){
			foreach($data as $item){			
				$field_array['month'] = $month_label;
				$field_array['judg_id'] = $item->id;
				$field_array['month_id'] = $month."-".$year;	
				$field_array['km'] = (float)   str_replace(",",".",$item->km_judge);
				MonthlyKmJudge::create($field_array);
				$rec_inserted++;
			}
		}
		echo "<br/>Recs inserted: ".$rec_inserted;

	}


	/**
	 * stored cache values from judgment table 
	 */
	public function monthly_judege_kmselect()
	{
		$previous_month_val = date("Y-m", mktime(0, 0, 0, date('m')-1 , 1, date("Y")));
		$date_parts = explode("-",$previous_month_val);
		$month = $date_parts[1];
		$year = $date_parts[0];
		$month_label = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;

		$rec_inserted = 0;

		$Query = DB::table('jugendamt as j');
		$data = $Query->where('mod_check',0)->select('id', 'km_selecttick')->get();
		if (is_object($data)){
			foreach($data as $item){	
				$field_array['judgeId'] =  $item->id;
				$field_array['month'] =  $month_label;
				$field_array['month_id'] =  $month."-".$year;	
				$field_array['kmselect'] = $item->km_selecttick;
				MonthyJudgeKmselect::create($field_array);
				$rec_inserted++;				
			}
		}
		echo "<br/>Recs inserted: ".$rec_inserted;
	}


	/**
	 * Stores the value for alt_rate. This determines whether for a case we need to store alt rates
	 * Runs for current month
	 */
	public function store_alt_rates()
	{
		$currentMonth = date('m');
		$currentYear = date('Y'); 
		$monthYear = $currentMonth.'-'.$currentYear;
		
		// check if the cron status for given month is what
		$cron_status_check = CronMonthyear::where('month_year',$monthYear)->select('status')->first();
		if ( (!(is_object($cron_status_check))) || ((is_object($cron_status_check)) && ($cron_status_check->status == 0)) )  {
			
			$Query = DB::table('stammdaten as s');
			$data = $Query->where('apply_alternate_rates',1)->select('id')->get();
			if (is_object($data)){
				foreach($data as $item){
					// check if there is any entry for this case
					$Query = DB::table('months_altrates as mr');
					$data_check_altrate = $Query->where('case_id',$item->id)->where('month_year',$monthYear)->select('id')->first();
					if (!is_object($data_check_altrate)) {
						$field_array['case_id'] = $item->id;
						$field_array['month_year'] = $monthYear;
						MonthsAltrates::create($field_array);
					}
				}
			}

			// lets update the cron status
			CronMonthyear::create(array('month_year' => $monthYear , 'status' => 1));
			echo "Done!";
		}else{
			echo "Cron did not run!";
		}
			

	}

	/**
	 *  There is a field "Kunde nicht auf Rechnung anzeigen" in case module. A cron then runs to store the value in this table
	 */
	public function monthly_case_ignorekunde()
	{
		$previous_month_val = date("Y-m", mktime(0, 0, 0, date('m')-1 , 1, date("Y")));
		$date_parts = explode("-",$previous_month_val);
		$month = $date_parts[1];
		$year = $date_parts[0];
		$month_label = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;

		
		$Query = DB::table('stammdaten as s');
		$data = $Query->where('mod_check',1)->select('id', 'ignore_kunde')->get();
		$rec_inserted = 0;
		if (is_object($data)){
			foreach($data as $item){
				$field_array['case_id'] =  $item->id;
				$field_array['month'] =  $month_label;
				$field_array['month_id'] =  $month."-".$year;	
				$field_array['ignore_kunde'] = $item->ignore_kunde;
				MonthlyCaseIgnorekunde::create($field_array);				
				$rec_inserted++;	
			}
		}
		echo "<br/>Recs inserted: ".$rec_inserted;
	}

	/**
	 * Cached table: charge per km
	 * Also whether to show km a flag is stored
	 */
	public function monthly_case_km()
	{
		$previous_month_val = date("Y-m", mktime(0, 0, 0, date('m')-1 , 1, date("Y")));
		$date_parts = explode("-",$previous_month_val);
		$month = $date_parts[1];
		$year = $date_parts[0];
		$month_label = __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;

		$km[0]= 0.35;
		$km[1]= 0.25;
		$km[2]= 0.30;


		$Query = DB::table('stammdaten as s');
		$data = $Query->where('mod_check',1)->select('id','km_entry','show_in_km_entry','km_charge')->get();
		$rec_inserted = 0;

		if (is_object($data)){
			foreach($data as $item){
				$field_array['case_id'] =  $item->id;
				$field_array['month'] =  $month_label;
				$field_array['month_id'] =  $month."-".$year;	
				$field_array['km_entry'] = $item->km_entry;
				$field_array['show_in_km_entry'] = $item->show_in_km_entry;
				$field_array['km_charge'] = $km[$item->km_charge];
				MonthlyCaseKm::create($field_array);				
				$rec_inserted++;					
			}
		}
		echo "<br/>Recs inserted: ".$rec_inserted;
	}

	/**
	 * If the lock is applied on a user, and 24 hrs are passed we remove the lock
	 */
	public function unlock_user()
	{
		// get all users whose account is locked
		$Query = DB::table('users as u');
		$data = $Query->where('locked','Y')->select('id','locked_datetime')->get();
		if (is_object($data)){
			foreach($data as $item){
				$hour = abs(strtotime($item->locked_datetime) - strtotime(date("Y-m-d h:i:s")))/(60*60);
				if ($hour > 24)
				{
					// update the users table
					DB::table('users as u')->where('id',$item->id)->update(array('locked'=>'N', 'login_attempts' => 0, 'locked_datetime' => NULL));
					
				}
				
			}
		}
	}

	/**
	 * This cron will store the previous holiday_left in table user_back_up_holidays
	 * For refugees its not done yet.
	 */
	public function user_old_holidays()
	{
		$year = date("Y")-1;
		$mntTime = mktime(0,0,0,12,1, $year);
		$last_month = date("m-Y", $mntTime);
		$last_month_date = date("Y-m-t", $mntTime);
		list($lastMnt, $lastYre) = explode("-", $last_month);

		$Query = DB::table('users as a');
		$data = $Query->where('fester',2)->select('id')->get();

		 
		if (is_object($data)){
			foreach($data as $item){
				// we will need to update the holiday_left in user_back_up_holidays
				
				// we delete old entries
				$userHolidayEntry = UserBackUpHolidays::where('user_id', $item->id)->where('date',$last_month_date);	
				$userHolidayEntry->delete();
				// exit;

				// this is for previous year for this user
				$total_leaves = 0;
				for($im=1; $im<=12; $im++){
					$month_data = [];
					list($month_data['working_days'],$month_data['holidays']) = MISFunctions::working_days_of_month( array('month' => $im, 'year' => $year));
					list($leaves_requested,$o) = MISFunctions::total_leaves_of_user(array('month' => $im, 'year' => $year, 'user_id' => $item->id ,'monthly_holidays' => $month_data['holidays'] ));					
					$total_leaves += (float) $leaves_requested;
				}
				
				// yearly holidays
				$yearly_holidays = MISFunctions::user_yearly_holidays_available(array('user_id' => $item->id , 'month' => date('m'), 'year' => date('Y') ,'cron' => 1 ));

				// holidays left
				$holidays_left = 0;
				if ((isset($yearly_holidays)) && (isset($total_leaves))){
					$holidays_left = $yearly_holidays - $total_leaves;
				}
				
				// now lets add the overtime if any for entire previous year
				$overtime_for_entire_year = DB::table('holiday_req as h')->where('user_id',$item->id)->whereRaw(" DATE_FORMAT( from_date, '%Y' ) = ? ",[$year])->selectRaw("SUM(over_days) as over_days")->first();
				if ((is_object($overtime_for_entire_year)) && ($overtime_for_entire_year->over_days)) {
					$holidays_left += $overtime_for_entire_year->over_days;					 
				}
				
				 

				// lets insert new entry
				$field_array['user_id'] = $item->id;
				$field_array['holiday_left'] = $holidays_left;
				$field_array['date'] = $last_month_date;
				UserBackUpHolidays::create($field_array);
				echo "<Br/>User: ".$item->id." == ".$holidays_left;
				

				
			}
		}
		echo "Cron ran for all fester=2 users";
	}

	public function hours_not_set()
	{
		$data = Entrie::where('hours','')->where('total_hours_1','')->where('total_hours','!=','')->where('id','>',209815)->select('id','case_id')->get();
		$mail_body = '';
		if (is_object($data)){
			foreach($data as $item){
				echo "caseid : ".$item->case_id;
				$mail_body .= "\r\nCase-id: ".$item->case_id."  Entry-id: ".$item->id;
			}
		}

		if($mail_body != '')
		{
			// lets send the email
			$user = User::where('id', DEVELOPER_ID)->select("first_name", "last_name", "email")->first();
			if ((is_object($user)) && ($user->first_name != '')){
				$greeting_line = "Hello ".$user->first_name.",";				
				
				// lets send email.					
				$user->notify(
					new CronHoursNotSetMail($greeting_line,$mail_body)
				);
			}
		}

		echo "<br/>Cron ran and mail is sent.";
	}
	

	public function entries_more_hrs()
	{
		$prev_month = date('Y-m', strtotime('-1 month'));
		$data = DB::table('entries as e')->join('stammdaten as s','e.case_id','=','s.id')->leftJoin('users as u','s.social_worker_id','=','u.id')->leftJoin('tatig as t','e.entry_type','=','t.id')->whereRaw("e.stunden_option!='2' AND date_format( e.date, '%Y-%m' ) LIKE ? AND ((replace( e.hours, ',', '.' ) > 4) OR (replace( e.total_hours, ',', '.' ) > 4))  ",[$prev_month])->select('e.id','e.hours','e.total_hours','e.entry_judge',DB::raw("date_format(e.date, '%d.%m.%Y') AS entry_date"),"s.case_name",DB::raw("CONCAT(u.first_name, ' ', u.last_name) as username"),"e.entry_type","t.name as tatig_name","e.stunden_option","e.sonstiges")->get();
		
		$mail_body = "";
		if (is_object($data)){
			foreach($data as $item){
				echo "<br/>*** Id:  ".$item->id."==".$item->entry_judge;
				$temp_hours 	= '';
				if ($item->entry_judge == 1){
					if ($item->total_hours == ""){
						$temp_hours 	= str_replace(",", ".", $item->hours);
					}else{
						$temp_hours 	= str_replace(",", ".", $item->total_hours);
					}
				}else{
					$temp_hours 	= str_replace(",", ".", $item->total_hours);
				}

				$temp_hours = str_replace(".15", ".25", $temp_hours);
				$temp_hours = str_replace(".3", ".50", $temp_hours);
				$temp_hours = str_replace(".30", ".50", $temp_hours);
				$temp_hours = str_replace(".45", ".75", $temp_hours);

				$tatig = "";
				if ($item->entry_type > 0)
				{
					$tatig = $item->tatig_name;
				}else{
					if ($item->entry_type == 0){
						$tatig = ($item->stunden_option != 2)? "Nicht abrechenbar" : "Fachliche Einschätzung";
					}else if ($item->entry_type == -1){
						$tatig = ($item->sonstiges)? $item->sonstiges : "Sonstiges";
					}
				}

				if ( (float) $temp_hours > 4){
					// we need to 
					$mail_body .= $item->case_name.", ".$item->username.", ".$item->entry_date.", ".$tatig.", ".$temp_hours."\r\n";
				}
			}

			if ($mail_body != ''){			
				// lets send the email to lars
				$user = User::where('id', LARS_USER_ID)->select("first_name", "last_name", "email")->first();
				if ((is_object($user)) && ($user->first_name != '')){
					$greeting_line = "Hello ".$user->first_name.",";				
					$user->notify(
						new CronHoursNotSetMail($greeting_line,$mail_body)
					);
				}
			}
		}else{
			echo "No records found";
		}

		
		echo "<br/>Cron ran";
	}


	public function monthly_hrs_exceeds_max()
	{
		$prev_month = date('Y-m', strtotime('-1 month'));
		$data = DB::table('entries as e')->where('month_year',$prev_month)->select('e.case_id')->get();
		if (is_object($data)){
			foreach($data as $item){
				
			}
		}
	}

	public function reminder_prof_asses()
	{
		$prev_month = date('Y-m', strtotime('-1 month'));
		$data = DB::table('entries as e')->join('stammdaten as s','e.case_id','=','s.id')->leftJoin('users as u','s.social_worker_id','=','u.id')->whereRaw("e.stunden_option ='2' AND date_format( e.date, '%Y-%m' ) LIKE ?  AND ( (motivation = '' OR motivation IS NULL ) OR (prognose = '' OR prognose IS NULL ) )  ",[$prev_month])->groupBy('e.case_id')->select('e.case_id',DB::raw("'1' as existing"),"s.case_name",DB::raw("CONCAT(u.first_name, ' ', u.last_name) as username"))->get();

		$mail_body = "";

		if (is_object($data)){
			
			foreach($data as $item){
				if ($item->existing == 1){
					$mail_body .= $item->case_name.", ".$item->username."\r\n";
				}				
			}

			if ($mail_body != ''){
				// lets send the email to lars
				$user = User::where('id', LARS_USER_ID)->select("first_name", "last_name", "email")->first();
				if ((is_object($user)) && ($user->first_name != '')){
					$greeting_line = "Hello ".$user->first_name.",";				
					$user->notify(
						new CronReminderProfAssesMail($greeting_line,$mail_body)
					);
				}
			}
		}else{
			echo "no entries found";
		}
	}
	
   
}