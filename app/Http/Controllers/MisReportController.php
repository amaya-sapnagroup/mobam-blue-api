<?php

namespace App\Http\Controllers;

use Log;
use Illuminate\Http\Request;
use App\Exports\MISExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

/*use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\CustomClass\GeneratePdfFreelancer;
use App\CustomClass\GenerateInvoicePdf;

use App\CustomClass\InvoiceFreelancerFunctions;
use App\Models\InvoiceNumber;
use App\Models\MonthClosed;
use Illuminate\Http\File;
use ZipArchive;*/


class MisReportController extends Controller
{
	

	
	private $log_sqls = false;
	

	function __construct(){
		// if you wish to use a mix of translations and want to overide the setting in route.php
		//app('translator')->setLocale('de');
		// After you set  app('translator')->getLocale() should give you de;		
		if ($this->log_sqls) DB::enableQueryLog();
	}

	public function year_drop_list($params)
	{

		$year = ((isset($params['year'])) && ($params['year'] > 0)) ? $params['year'] : 0;


		// get all the years for which there are entries
		$Query = DB::table('entries as e');
		$Query->join('users as a','e.user_id',"=","a.id");
		$Query->where('a.fester',2);
		$Query->where('e.date','!=','0000-00-00');
		if ($year > 0){
			$Query->whereRaw("DATE_FORMAT(date,'%Y') = ?",[$year]);
		}
		$Query->orderBy('e.date','DESC');
		$Query->select(DB::raw("DISTINCT (DATE_FORMAT(date,'%m-%Y')) as month_year"));
		$years = $Query->get();

		$tmp_data_year = null;
		$return_data_year = null;
		$tmp_data_month = null;
		$return_data_month = null;
		if ($years && (count($years) >0) ){
			foreach ($years as $k=>$year_data){

				$year_data_split = explode("-",$year_data->month_year);

				$tmp_data_year[$year_data_split[1]] = ['label' => $year_data_split[1], 'value' => $year_data_split[1] ];
				$tmp_data_month[$year_data->month_year] = ['label' => $year_data->month_year, 'value' => $year_data->month_year ];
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


		if  ((isset($params['dropdown_updates'])) && ($params['dropdown_updates'] == 1)) 
			return $return_data_month;
		else
			return array($return_data_year,$return_data_month);
	}


	public function users(Request $request)
	{
		$Query = DB::table('entries as e');
		$Query->join('users as a','e.user_id',"=","a.id");
		$Query->where('a.fester',2);
		$Query->where('e.date','!=','0000-00-00');
		if ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')){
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
	
	public function youth_office(Request $request)
	{
		$Query = DB::table('entries as e');
		$Query->join('users as a','e.user_id',"=","a.id");
		$Query->join('jugendamt as j','e.entry_judge',"=","j.id");
		$Query->where('a.fester',2);
		$Query->where('e.date','!=','0000-00-00');
		if ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')){
			$Query->where('e.month_year',$request->month_id);
		}
		if ((isset($request->user_id)) && ($request->user_id != '') && ($request->user_id != 'Alle')){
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
	
	public function mis_init(Request $request)
	{
		$return_data = null;
		$initial_load = ((isset($request['dropdown_updates'])) && ($request['dropdown_updates'] >= 1))? false : true;
		$year = ((isset($request->year)) && ($request->year > 0) && ($request->year != 'Alle')) ? $request->year : 0;
		if ($initial_load){
			// this is default
			list($return_data['yearDrpOptions'],$return_data['monthDrpOptions']) = $this->year_drop_list(array('integration' =>$request->integration , 'year' => $year ));
			$return_data['userDrpOptions'] = self::users($request);
			$return_data['officeDrpOptions'] = self::youth_office($request);
		}else if ($request->dropdown_updates == 1){
			$return_data['monthDrpOptions'] = $this->year_drop_list(array('integration' => $request->integration , 'year' => $year, 'dropdown_updates' => $request->dropdown_updates  ));			
		}else if ($request->dropdown_updates == 2){
			$return_data['userDrpOptions'] =  self::users($request);
		}else if ($request->dropdown_updates == 3){			
			$return_data['officeDrpOptions'] = self::youth_office($request);
		}
		$return_data['authId'] = Auth::id();
		if ($this->log_sqls) Log::info((DB::getQueryLog()));

		return $return_data;
	}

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
		if ($this->log_sqls) Log::info("START OF EXPORT");
        $excel =  Excel::store(new MISExport( array(
				'month' => (int) $month, 
				'year' => (int) $year,
				'user_id' => (int) $user_id,
				'jud_id' => (int) $jud_id,
			)), $filename);

			if ($this->log_sqls) Log::info((DB::getQueryLog()));
			if ($this->log_sqls) Log::info("END OF EXPORT");
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);

		
	}

	public function download_statistics_report_normal(Request $request){
		if (!$request->file) return null;
		return Storage::download($request->file, 'MIS_Feste_Mitarbeiter.xls');
	}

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
		

		
		if ($this->log_sqls) Log::info("START OF EXPORT");
        $excel =  Excel::store(new MISExport( array(
				'month' => 0, 
				'year' => $request->year,
				'user_id' => 0,
				'jud_id' => 0,
			)), $filename);

			if ($this->log_sqls) Log::info((DB::getQueryLog()));
			if ($this->log_sqls) Log::info("END OF EXPORT");


			return Storage::download($filename, 'MIS_Feste_Mitarbeiter-2022.xls');

		
	}

	
}