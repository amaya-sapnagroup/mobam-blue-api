<?php

namespace App\Http\Controllers;

use Log;
use Illuminate\Http\Request;
use App\Exports\MISExport;
use App\Exports\MISFreelancerExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\CustomClass\InvoiceFunctions;
use App\CustomClass\MISFunctions;
use App\Models\CachedBaseHoursV2;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\CustomClass\GenerateMISPdfFreelancer;

/*use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\CustomClass\GeneratePdfFreelancer;
use App\CustomClass\GenerateInvoicePdf;


use App\Models\InvoiceNumber;
use App\Models\MonthClosed;
use Illuminate\Http\File;
use ZipArchive;*/


class MisReportController extends Controller
{
	

	private $fpdf;	
	private $log_sqls = true;
	

	function __construct(){
		// if you wish to use a mix of translations and want to overide the setting in route.php
		//app('translator')->setLocale('de');
		// After you set  app('translator')->getLocale() should give you de;		
		if ($this->log_sqls) DB::enableQueryLog();
	}

	public function year_drop_list($params)
	{

		$year = ((isset($params['year'])) && ($params['year'] > 0)) ? $params['year'] : 0;
		$fester = ((isset($params['fester'])) && ($params['fester'] > 0)) ? $params['fester'] : 2; 
		$integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0; 

		// get all the years for which there are entries
		$Query = DB::table('entries as e');
		$Query->join('users as a','e.user_id',"=","a.id");
		$Query->join('stammdaten as s','e.case_id',"=","s.id");
		$Query->where('a.fester',$fester);
		$Query->where('e.date','!=','0000-00-00');
		$Query->where('e.month_year','!=','');
		$Query->where('e.entry_judge','!=','');
		$Query->where('s.mod_check',$integration);
		$Query->where('a.mod_check',$integration);
		if ($year > 0){
			$Query->whereRaw("DATE_FORMAT(date,'%Y') = ?",[$year]);
		}
		$Query->orderBy('e.date','DESC');
		//$Query->select(DB::raw("DISTINCT (DATE_FORMAT(date,'%m-%Y')) as month_year"));
		$Query->select(DB::raw("DISTINCT month_year as month_year"));
		$years = $Query->get();

		$tmp_data_year = null;
		$return_data_year = null;
		$tmp_data_month = null;
		$return_data_month = null;
		if ($years && (count($years) >0) ){
			foreach ($years as $k=>$year_data){
				if (strstr($year_data->month_year,"-")){
					$year_data_split = explode("-",$year_data->month_year);

					$tmp_data_year[$year_data_split[1]] = ['label' => $year_data_split[1], 'value' => $year_data_split[1] ];
					$tmp_data_month[$year_data->month_year] = ['label' => $year_data->month_year, 'value' => $year_data->month_year ];
				}
			}
		}else{
			$tmp_data_year[] = ['label' => "", 'value' => ""];			
			$tmp_data_month[] = ['label' => "", 'value' => ""];			
		}

		if (is_array($tmp_data_year)){
			foreach ($tmp_data_year as $year_data){
				$return_data_year[] = $year_data;
			}
		}
		if (is_array($tmp_data_month)){
			foreach ($tmp_data_month as $month_data){
				$return_data_month[] = $month_data;
			}
		}


		if  ((isset($params['dropdown_updates'])) && (in_array($params['dropdown_updates'],[1,4]))) 
			return $return_data_month;
		else
			return array($return_data_year,$return_data_month);
	}

	/**
	 * fester : 2=> permanent employees, 1= freelancer
	 */

	public function users(Request $request,$fester=2)
	{
		
		$integration = ((isset($request->integration)) && ($request->integration == 1)) ? $request->integration : 0; 

		$Query = DB::table('entries as e');
		$Query->join('users as a','e.user_id',"=","a.id");
		$Query->join('stammdaten as s','e.case_id',"=","s.id");
		$Query->where('a.fester', $fester);
		$Query->where('s.mod_check', $integration);
		$Query->where('a.mod_check', $integration);
		$Query->where('e.date','!=','0000-00-00');
		$Query->where('e.entry_judge','!=','');
		if ((isset($request->freelancer_month_ids)) && ($request->freelancer_month_ids != '') && ($request->freelancer_month_ids != 'Alle')){
			$months = explode(",",$request->freelancer_month_ids);
			if ((is_array($months)) && (count($months))){
				$Query->whereIn('e.month_year',$months);
			}
		}elseif ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')){
			$Query->where('e.month_year',$request->month_id);
		}		
		$Query->select(DB::raw("DISTINCT user_id as user_id"),DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"));
		$Query->orderBy('user_name');
		$users = $Query->get();
		if ($users && (count($users) >0) ){
			foreach ($users as $k=>$user_data){
				$return_data[] = ['label' => $user_data->user_name , 'value' => $user_data->user_id ];
			}
		}else{
			$return_data[] = ['label' => "", 'value' => ""];		
		}
		return $return_data;
	}
	
	public function youth_office(Request $request,$fester=2)
	{
		$integration = ((isset($request->integration)) && ($request->integration == 1)) ? $request->integration : 0; 

		$Query = DB::table('entries as e');
		$Query->join('users as a','e.user_id',"=","a.id");
		$Query->join('jugendamt as j','e.entry_judge',"=","j.id");
		$Query->join('stammdaten as s','e.case_id',"=","s.id");
		$Query->where('a.fester',$fester);
		$Query->where('s.mod_check', $integration);
		$Query->where('a.mod_check', $integration);
		$Query->where('e.date','!=','0000-00-00');
		if ((isset($request->freelancer_month_ids)) && ($request->freelancer_month_ids != '') && ($request->freelancer_month_ids != 'Alle')){
			$months = explode(",",$request->freelancer_month_ids);
			if ((is_array($months)) && (count($months))){
				$Query->whereIn('e.month_year',$months);
			}
		}elseif ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')){
			$Query->where('e.month_year',$request->month_id);
		}	

		if ((isset($request->freelancer_year)) && ($request->freelancer_year != '') && ($request->freelancer_year != 'Alle')){
			$Query->whereRaw("DATE_FORMAT(e.date,'%Y') = ?",[$request->freelancer_year]);
		}
		
		if ((isset($request->freelancer_user_id)) && ($request->freelancer_user_id != '') && ($request->freelancer_user_id != 'Alle')){
			$Query->where('e.user_id',$request->freelancer_user_id);
		}elseif ((isset($request->user_id)) && ($request->user_id != '') && ($request->user_id != 'Alle')){
			$Query->where('e.user_id',$request->user_id);
		}
		$Query->select(DB::raw("DISTINCT entry_judge as entry_judge"),"j.name");
		$Query->orderBy('name');
		$offices = $Query->get();
		if ($offices && (count($offices) >0) ){
			foreach ($offices as $k=>$office_data){
				$return_data[] = ['label' => $office_data->name , 'value' => $office_data->entry_judge ];
			}
		}else{
			$return_data[] = ['label' => "", 'value' => ""];		
		}
		return $return_data;
	}
	
	/**
	 * Gives the range of dates (starting of the month) between two dates.
	 */
	static public function date_range($first, $last, $step = '+1 month', $output_format = 'd/m/Y' ) {

		$dates = array();
		$current = strtotime($first);
		$last = strtotime($last);
	
		while( $current <= $last ) {
	
			$dates[] = date($output_format, $current);
			$current = strtotime($step, $current);
		}
	
		return $dates;
	}

	public function mis_init(Request $request)
	{
		$return_data = null;
		$initial_load = ((isset($request['dropdown_updates'])) && ($request['dropdown_updates'] >= 1))? false : true;
		$year = ((isset($request->year)) && ($request->year > 0) && ($request->year != 'Alle')) ? $request->year : 0;
		$freelancer_year = ((isset($request->freelancer_year)) && ($request->freelancer_year > 0) && ($request->freelancer_year != 'Alle')) ? $request->freelancer_year : 0;

		if ($initial_load){
			// this is default
			list($return_data['yearDrpOptions'],$return_data['monthDrpOptions']) = $this->year_drop_list(array('integration' =>$request->integration , 'year' => $year, 'fester' => 2 ));
			list($return_data['freelancerYearDrpOptions'],$return_data['freelancerMonthDrpOptions']) = $this->year_drop_list(array('integration' =>$request->integration , 'year' => $year, 'fester' => 1 ));
			$return_data['userDrpOptions'] = self::users($request,2);
			$return_data['freelancerUserDrpOptions'] = self::users($request,1);
			$return_data['officeDrpOptions'] = self::youth_office($request,2);
			$return_data['freelancerOfficeDrpOptions'] = self::youth_office($request,1);

		}else if ($request->dropdown_updates == 1){
			$return_data['monthDrpOptions'] = $this->year_drop_list(array('integration' => $request->integration , 'year' => $year, 'dropdown_updates' => $request->dropdown_updates, 'fester' => 2  ));			
		}else if ($request->dropdown_updates == 2){
			$return_data['userDrpOptions'] =  self::users($request,2);
		}else if ($request->dropdown_updates == 3){			
			$return_data['officeDrpOptions'] = self::youth_office($request,2);
		}else if ($request->dropdown_updates == 4){			
			$return_data['freelancerMonthDrpOptions'] = $this->year_drop_list(array('integration' => $request->integration , 'year' => $freelancer_year, 'dropdown_updates' => $request->dropdown_updates, 'fester' => 1  ));	
			$months = [];
			if (is_array($return_data['freelancerMonthDrpOptions'])){
				foreach ($return_data['freelancerMonthDrpOptions'] as $freelancerMonthDrpOption){
					$months[] = $freelancerMonthDrpOption['value'];
				}
				$request->freelancer_month_ids = implode(",",$months);
			}
			$return_data['freelancerUserDrpOptions'] = self::users($request,1);
			$return_data['freelancerOfficeDrpOptions'] = self::youth_office($request,1);
		}else if ($request->dropdown_updates == 5){		
			$return_data['freelancerUserDrpOptions'] = self::users($request,1);
			$return_data['freelancerOfficeDrpOptions'] = self::youth_office($request,1);
		}else if ($request->dropdown_updates == 6){		
			$return_data['freelancerOfficeDrpOptions'] = self::youth_office($request,1);
		}
		
		if ($this->log_sqls) Log::info((DB::getQueryLog()));

		return $return_data;
	}

	
	/**
	 * Function to generate the report.
	 */
	public function store_report_normal(Request $request)
	{
		
		/*if (Storage::disk('local')->has('mis-exports')){
			Storage::deleteDirectory('mis-exports');			
		}*/

		$filename = 'mis-exports/misexport-'.Auth::id().'.xls';

		if ((isset($request->month_id)) && ($request->month_id != 'Alle')){
			$month_id = $request->month_id;
		}else{
			$month_id = '';			
		}

		if ($month_id != ''){
			$month_split = explode("-",$month_id);			
			$month = $month_split[0];
			$year = $month_split[1];
		}else{
			$month = 0;
			$year = 0;
		}

		// If the year is passed then we take that year. Report will be generated for the entire year.
		if ( ($year == 0) && (isset($request->year)) && ($request->year != 'Alle') ){
			$year = $request->year;
		}
		

		if ((isset($request->user_id)) && ($request->user_id != 'Alle')){
			$user_id = $request->user_id;
		}else{
			$user_id = 0;
		}

		if ((isset($request->jud_id)) && ($request->jud_id != 'Alle')){
			$jud_id = $request->jud_id;
		}else{
			$jud_id = 0;
		}

		$cached = ((isset($request->cached)) && ($request->cached == 1))? 1: 0;
		$integration = ((isset($request->integration)) && ($request->integration == 1))? 1: 0;

		if ($this->log_sqls) Log::info("START OF EXPORT");
 

        $excel =  Excel::store(new MISExport( array(
				'month' => (int) $month, 
				'year' => (int) $year,
				'user_id' => (int) $user_id,
				'jud_id' => (int) $jud_id,
				'cached' => (int) $cached,
				'integration' => (int) $integration
			)), $filename);

			if ($this->log_sqls) Log::info((DB::getQueryLog()));
			if ($this->log_sqls) Log::info("END OF EXPORT");
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);

		
	}

	/**
	 * Function to download an already created report. Filepath is needed.
	 */
	public function download_statistics_report_normal(Request $request){
		if (!$request->file) return null;
		return Storage::download($request->file, 'MIS_Feste_Mitarbeiter.xls');
	}

	/**
	 * Function to download an already created report. Filepath is needed.
	 */
	public function download_statistics_report_freelancer(Request $request){
		if (!$request->file) return null;
		if ((isset($request->pdf_generate)) && ($request->pdf_generate == 1)){
			return Storage::download($request->file, 'MIS_Freie_Mitarbeiter.pdf');
		}else{
			return Storage::download($request->file, 'MIS_Freie_Mitarbeiter.xls');
		}
		
	}

	/**
	 * This is executed when the report is generated for entire year from the UI
	 */
	public function store_report_normal_download(Request $request)
	{
				
		$filename = 'mis-exports/misexport-'.$request->year.'.xls';

		if (Storage::disk('local')->has($filename)){
			unlink(Storage::disk('local')->path("").$filename);
		}

		
		if (!isset($request->year)) {
			echo "No year selected";
			exit;
		}
		
		$cached = ((isset($request->cached)) && ($request->cached == 1))? 1: 0;
		$integration = ((isset($request->integration)) && ($request->integration == 1))? 1: 0;

		
		if ($this->log_sqls) Log::info("START OF EXPORT");
		
		$excel =  Excel::store(new MISExport( array(
				'month' => 0, 
				'year' => $request->year,
				'user_id' => 0,
				'jud_id' => 0,
				'cached' => (int) $cached,
				'integration' => (int) $integration
		)), $filename);

		if ($this->log_sqls) Log::info((DB::getQueryLog()));
		if ($this->log_sqls) Log::info("END OF EXPORT");

		if (Storage::disk('local')->has($filename)){
			return Storage::download($filename, 'MIS_Feste_Mitarbeiter-'.$request->year.'.xls');
		}
			
	}


	public function cron_base_hours(){
		set_time_limit(0);
		if ($this->log_sqls) Log::info("CRON started");

		$Query = DB::table('users as a');
		$Query->select('a.id',DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"),"a.week_hours","a.week_days","a.sallery");
		$Query->where('a.fester',2);
		//$Query->whereIn('a.id',[194]);
		$Query->orderBy('a.first_name');		
		$users = $Query->get();
		$total_users = count($users);
		

		//$from_year = date("Y",strtotime("-2 months"));
		//$from_month =  date("m",strtotime("-2 months"));
		$from_year = 2021;
		$from_month =  11;
		$from_dt = date("Y-m-d", mktime(0, 0, 0, $from_month , 1, $from_year));
		//$to_month = date("m");
		//$to_year= date("Y");
		$to_month = 01;
		$to_year= 2022;
		$to_dt = date("Y-m-d", mktime(0, 0, 0, $to_month , 1, $to_year));
		$dts = self::date_range($from_dt, $to_dt, "+1 month", "m/d/Y");
		
		/*
		if (is_array($dts)){
			foreach ($dts as $dt){

				$month = substr($dt, 0, 2);
				$year = substr($dt, 6, 4);

				echo "<br/>** ".$month. " = ".$year;
			}
		}

		exit;*/
		

		// find out for each user what are the judgments linked from the time they started adding entries
		$users_youth_offices = [];
		//$users_youth_offices[194][] = ['label' => '','value' => 4];
		if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
			for ($i=0; $i  < $total_users; $i++){
				// lets get the judg for this user for which the entries exist
				$request = new Request([ 					
					'user_id' => $users[$i]->id					
				]);

				// we will be inserting values for last 3 months so we find out the offices of last 3 months in entries table.
				$users_youth_offices[$users[$i]->id] = $this->youth_office($request);

				// we also add one option for entry_judge=0
				// so that it calculates base hours for all youth offices for that user
				$users_youth_offices[$users[$i]->id][] = ['label' => '','value' => 0];
			}
		}

		/*// lets find the total working  days of each month in the given year
		$monthly_days_of_year = [];
		if (is_array($dts)){
			foreach ($dts as $dt){
				$year = substr($dt, 6, 4);

				for ($i=1; $i <= 12; $i++){
					if (!isset($monthly_days_of_year[$year][$i]['working_days'])){
						list($monthly_days_of_year[$year][$i]['working_days'],$monthly_days_of_year[$year][$i]['holidays']) = MISFunctions::working_days_of_month( array('month' => $i, 'year' => $year));
					}			
				}	
			}
		}*/
		
		/*echo "<pre>";
		print_r($monthly_days_of_year);
		

		exit;*/
		if (is_array($dts)){
			foreach ($dts as $dt){

				$month = substr($dt, 0, 2);
				$year = substr($dt, 6, 4);

				echo "<br/>** ".$month. " = ".$year;

				//$month = date("m", mktime(0, 0, 0, $m , 1, $y));
				//$year = date("Y", mktime(0, 0, 0, $m , 1, $y));

				if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
					for ($i=0; $i  < $total_users; $i++){
						if (is_array($users_youth_offices[$users[$i]->id])){
							
							$week_hours = MISFunctions::user_week_hours(array('month' => $month, 'year' => $year, 'user_id' => $users[$i]->id , 'week_hours' => $users[$i]->week_hours));

							foreach ($users_youth_offices[$users[$i]->id] as $k=>$youth_office){

								
								if ($youth_office['value'] != ''){

									echo "<br/>IMPORTING DATA FOR USER ".$users[$i]->id." | ".$month."-".$year . " | ".$youth_office['value'];
									if ($this->log_sqls) Log::info("IMPORTING DATA FOR USER ".$users[$i]->id." | ".$month."-".$year. " | ".$youth_office['value']);


									$base_hours = 0 ;
									$base_hours = MISFunctions::base_hours(array('user_id' => $users[$i]->id,'month' => $month, 'year' => $year, 'week_days' => $users[$i]->week_days, 'week_hours' => $week_hours , 'judge_id' => $youth_office['value'] ));

									
									if ($this->log_sqls) Log::info("BASE HOURS ".$base_hours);

									echo "<br/>base for office: ".$youth_office['value']."==".$base_hours;

									// lets insert these hours into cached table

									// if the entry exists we update the base hrs if different
									$valPresent = CachedBaseHoursV2::where('user_id',$users[$i]->id)->where('month_year',$month."-".$year)->where('judge_id',$youth_office['value'])->select('id','base_hours')->first();

									if ((is_object($valPresent)) && ($valPresent->id > 0)){
										// if entry is presentwe will update only if the base hrs dont match
										if  ((int) $base_hours != (int) $valPresent->base_hours){
											echo "<br/>update entry ".$valPresent->id."==".$base_hours."==".$valPresent->base_hours;
											$valPresent->base_hours = $base_hours;
											$valPresent->save();										
										}else{
											echo "<br/>entry exists  ".$valPresent->id."==".$base_hours."==".$valPresent->base_hours;
										}
									}else{
										// we create new record
										$field_array['user_id'] = $users[$i]->id;
										$field_array['month_year'] = $month."-".$year;
										$field_array['judge_id'] = $youth_office['value'];
										$field_array['base_hours'] = $base_hours;
										$field_array['base_hours_type'] = "OLD";
										//DB::table('cached_base_hours_v2')->insert($field_array);
										CachedBaseHoursV2::create($field_array);
										echo "<pre>";
										print_r($field_array);
									}
									

								}
							}
							
							
							//Log::info((DB::getQueryLog()));
							

						}
					}
				}

			}
		}

		if ($this->log_sqls) Log::info("CRON COMPLETED");
		


	}

	/**
	 * This is cron is for current month when it runs
	 *//*
	public function cron_base_hours_old(){

		if ($this->log_sqls) Log::info("CRON started");

		$Query = DB::table('users as a');
		$Query->select('a.id',DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"),"a.week_hours","a.week_days","a.sallery");
		$Query->where('a.fester',2);
		//$Query->whereIn('a.id',[194]);
		$Query->orderBy('a.first_name');		
		$users = $Query->get();
		$total_users = count($users);

		$from_year = date("Y",strtotime("-2 months"));
		$from_month =  date("m",strtotime("-2 months"));
		//$from_dt = date("Y-m-d", mktime(0, 0, 0, $from_month , 1, $from_year));
		$to_month = date("m");
		$to_year= date("Y");
		//$to_dt = date("Y-m-d", mktime(0, 0, 0, $to_month , 1, $to_year));



		
		// find out for each user what are the judgments linked from the time they started adding entries
		$users_youth_offices = [];
		if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
			for ($i=0; $i  < $total_users; $i++){
				// lets get the judg for this user for which the entries exist
				$request = new Request([ 					
					'user_id' => $users[$i]->id					
				]);

				// we will be inserting values for last 3 months so we find out the offices of last 3 months in entries table.
				$users_youth_offices[$users[$i]->id] = $this->youth_office($request);

				// we also add one option for entry_judge=0
				// so that it calculates base hours for all youth offices for that user
				$users_youth_offices[$users[$i]->id][] = ['label' => '','value' => 0];
			}
		}
		
		for ($m=$from_month, $y = $from_year ; $m <=  $to_month; $m++){
			echo "<br/>** ".$m. " = ".$y;
			$month = date("m", mktime(0, 0, 0, $m , 1, $y));
			$year = date("Y", mktime(0, 0, 0, $m , 1, $y));

			if ((isset($users)) && (is_object($users)) && ($total_users > 0) ){
				for ($i=0; $i  < $total_users; $i++){
					if (is_array($users_youth_offices[$users[$i]->id])){
						echo "<br/>IMPORTING DATA FOR USER ".$users[$i]->id." | ".$month."-".$year;
						if ($this->log_sqls) Log::info("IMPORTING DATA FOR USER ".$users[$i]->id." | ".$month."-".$year);
	
						$week_hours = MISFunctions::user_week_hours(array('month' => $month, 'year' => $year, 'user_id' => $users[$i]->id , 'week_hours' => $users[$i]->week_hours));
	
						// for each youth office of the user for all the years. These are offices from the begining of time.
						foreach ($users_youth_offices[$users[$i]->id] as $k=>$youth_office){
							if ($youth_office['value'] != ''){
								// get the base hours for the current month (calculations are done till last month)
								$base_hours = MISFunctions::base_hours(array('user_id' => $users[$i]->id,'month' => $month, 'year' => $year, 'week_days' => $users[$i]->week_days, 'week_hours' => $week_hours , 'judge_id' => $youth_office['value']));
	
								// if the entry exists we update the base hrs if different
								$valPresent = CachedBaseHoursV2::where('user_id',$users[$i]->id)->where('month_year',$month."-".$year)->where('judge_id',$youth_office['value'])->select('id','base_hours')->first();

								if ((is_object($valPresent)) && ($valPresent->id > 0)){
									// if entry is presentwe will update only if the base hrs dont match
									if  ((int) $base_hours != (int) $valPresent->base_hours){
										echo "<br/>update entry ".$valPresent->id."==".$base_hours."==".$valPresent->base_hours;
										$valPresent->base_hours = $base_hours;
										$valPresent->save();										
									}else{
										echo "<br/>entry exists  ".$valPresent->id."==".$base_hours."==".$valPresent->base_hours;
									}
								}else{
									// we create new record
									$field_array['user_id'] = $users[$i]->id;
									$field_array['month_year'] = $month."-".$year;
									$field_array['judge_id'] = $youth_office['value'];
									$field_array['base_hours'] = $base_hours;
									$field_array['base_hours_type'] = "OLD";
									CachedBaseHoursV2::create($field_array);
									echo "<pre>";
									print_r($field_array);
								}
	
							}
							
						}

						
					}
					
				}
			}
		}

		if ($this->log_sqls) Log::info("CRON COMPLETED");

	}
*/

	/**
	 * This is executed when the report is generated for entire year from the UI
	 */
	public function report_freelancer(Request $request)
	{
				
		$filename = 'mis-exports/freelancer-misexport-new.xls';

		if (Storage::disk('local')->has($filename)){
			unlink(Storage::disk('local')->path("").$filename);
		}

		$month_years = "";
		if ((isset($request->freelancer_months)) && ($request->freelancer_months != '')){
			$request->freelancer_months = str_replace('Alle,','',$request->freelancer_months);
			$request->freelancer_months = str_replace('Alle','',$request->freelancer_months);
			$month_years =  explode(",",$request->freelancer_months); 
		}		
		
		$correction_number = (isset($request->correction_number)) ? $request->correction_number : ''; 
		$freelancer_jug_id = ((isset($request->freelancer_jug_id)) && ($request->freelancer_jug_id != "Alle")) ? $request->freelancer_jug_id : 0; 
		$freelancer_user_id = ((isset($request->freelancer_user_id)) && ($request->freelancer_user_id != "Alle")) ? $request->freelancer_user_id : 0; 
		$integration = ((isset($request->integration)) && ($request->integration == 1))? 1: 0;

		if ($this->log_sqls) Log::channel('cron_mis_freelancer')->info("START OF EXPORT new");
       	$excel =  Excel::store(new MISFreelancerExport( array(
				'user_id' => $freelancer_user_id,
				'jud_id' => $freelancer_jug_id,
				'month_years' => $month_years,
				'correction_number' => $correction_number,
				'integration' => $integration
			)), $filename);

			if ($this->log_sqls) Log::info((DB::getQueryLog()));
			if ($this->log_sqls) Log::channel('cron_mis_freelancer')->info("END OF EXPORT new");

			return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
 
		
	}

	public function report_freelancer_pdf(Request $request)
	{

		
		$filename = 'mis-exports/freelancer-misexport-'.Auth::id().'.pdf';
		if (Storage::disk('local')->has($filename)){
			unlink(Storage::disk('local')->path("").$filename);
		}

		/*$request->freelancer_months = "07-2021,06-2021";
		$request->correction_number = "0";
		$request->freelancer_jug_id = "0";
		$request->freelancer_user_id = "0";
		$request->pdf_generate = 1;*/

		$month_years = "";
		if ((isset($request->freelancer_months)) && ($request->freelancer_months != '')){
			$request->freelancer_months = str_replace('Alle,','',$request->freelancer_months);
			$request->freelancer_months = str_replace('Alle','',$request->freelancer_months);
			$month_years =  explode(",",$request->freelancer_months); 
		}		
		
		$correction_number = (isset($request->correction_number)) ? $request->correction_number : ''; 
		$freelancer_jug_id = ((isset($request->freelancer_jug_id)) && ($request->freelancer_jug_id != "Alle")) ? $request->freelancer_jug_id : 0; 
		$freelancer_user_id = ((isset($request->freelancer_user_id)) && ($request->freelancer_user_id != "Alle")) ? $request->freelancer_user_id : 0; 
		$pdf_generate = (isset($request->pdf_generate)) ? $request->pdf_generate : 0; 
		$integration = ((isset($request->integration)) && ($request->integration == 1))? 1: 0;

		$excelObj = new MISFreelancerExport( array(
			'user_id' => $freelancer_user_id,
			'jud_id' => $freelancer_jug_id,
			'month_years' => $month_years,
			'correction_number' => $correction_number,
			'pdf_generate' => $pdf_generate,
			'integration' => $integration
		));
		list($excel_data,$final_totals) = $excelObj->array();

		// generate the report
		$this->fpdf = new GenerateMISPdfFreelancer("P","mm","A4");
		$this->fpdf->setShowHeaderRow(true);
		$this->fpdf->setShowLogo(true);
		$this->fpdf->SetLeftMargin(15);
		$this->fpdf->SetTopMargin(5);		
		// we create a single pdf with all cases when we are generating on the fly.
		$this->fpdf->AddPage("P", 'A4');
		$params['grand_total_mobam_to_invoice'] = $final_totals['G'];
		$params['taxable_taxable_travel_expenses_reimbursed_red'] = ($final_totals['D'] + $final_totals['E']) * 0.05;
		$params['taxable_taxable_travel_expenses_reimbursed_pink'] = ($final_totals['D'] + $final_totals['E']) * 0.3;
		
		$params['taxable_taxable_travel_expenses_reimbursed_blue'] = ($params['grand_total_mobam_to_invoice'] - $params['taxable_taxable_travel_expenses_reimbursed_red'] - $params['taxable_taxable_travel_expenses_reimbursed_pink']) + (float) (str_replace(',', '.', str_replace('.', '', $correction_number)));
		//$params['taxable_taxable_travel_expenses_reimbursed_blue'] = $params['grand_total_mobam_to_invoice'];

		$this->fpdf->printData($params);

		$generated_file = $this->fpdf->Output('S');		 
		Storage::disk('local')->put($filename, $generated_file);

		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
	}
	
}