<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Stammdaten;
use App\Models\Entrie;
use App\Models\Settings;
use App\Helpers\AdminHelper;
use Validator;
use Carbon\Carbon;
use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;
use App\Models\InvoiceNumber;
use App\Exports\MonthlyDriveExport;
use App\Exports\MonthlyAllowanceExport;
use App\Exports\MonthlyCheckInvExport;
use App\Exports\InvoiceUnpaidExport;
use Maatwebsite\Excel\Facades\Excel;


class ReportsController extends Controller
{
	private $GridField_array	=	array('GID'=>'id', 'cName'=>'case_name', 'cStartDate'=>'approval_until_date');
	private $GridTitle_array	=	array('GID'=>'id','cName'=>'Case name', 'cStartDate'=>'approval_until_date');

	private $MonthHoursGridField_array	=	array('GID'=>'id', 'jud_name'=>'jud_name', 'case_name'=>'case_name','studen'=>'studen','case_studen'=>'case_studen','case_hours'=>'case_hours','case_hours_m'=>'case_hours_m','user_name1'=>'user_name1','user_name2'=>'user_name2','user_name3'=>'user_name3','more_hrs'=>'more_hrs');
	private $MonthHoursGridTitle_array	=	array('GID'=>'id','jud_name'=>'Jugendamt','case_name'=>'Fall','studen'=>'Bewilligte Stunden','case_studen'=>'Fall Studen','case_hours'=>'Abgerechnete Stunden','case_hours_m'=>'Abgerechnete Stunden Gesamt','user_name1'=>'Betreuer 1','user_name2'=>'Betreuer 2','user_name3'=>'Betreuer 3','more_hrs'=>'Mehrstunden');

	private $MonthDriveGridField_array	=	array('GID'=>'id','entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');
	private $MonthDriveGridTitle_array	=	array('GID'=>'id','entry_date'=>'Datum','case_name'=>'Fall','postcode'=>'Ort','km_entry'=>'Km','km'=>'Km Abrechnenbar','km_non'=>'Km Nicht Abrechenbar','hrs_from'=>'Anfangszeit','hrs_to'=>'Endzeit','month_hours'=>'Abrechenbare Stunden','hours_non'=>'Nicht abrechenbare Stunden','drive'=>'Fahrzeit');

	private $MonthAllowanceGridField_array	=	array('GID'=>'id','entry_date'=>'entry_date','start_time'=>'start_time','end_time'=>'end_time','diff_start_end_time'=>'diff_start_end_time','tot_hours_plus_drive'=>'tot_hours_plus_drive');
	private $MonthAllowanceGridTitle_array	=	array('GID'=>'id','entry_date'=>'Datum','start_time'=>'Start','end_time'=>'Ende','diff_start_end_time'=>'Zeitspanne','tot_hours_plus_drive'=>'Stunden gesamt');

	private $InvoiceUnpaidGridField_array	=	array('GID'=>'id','case_name'=>'case_name','jud_name'=>'jud_name','invoice'=>'invoice','month_val'=>'month_val','grandMonthHours'=>'grandMonthHours','grandTotal'=>'grandTotal','paid_amount'=>'paid_amount','inv_id'=>'inv_id','amount_cell_color'=>'amount_cell_color');
	private $InvoiceUnpaidGridTitle_array	=	array('GID'=>'id','case_name'=>'Fall','jud_name'=>'Jugendamt','invoice'=>'Rechnungsnr','month_val'=>'Abrechnungsmonat','grandMonthHours'=>'Abrechenbare Stunden','grandTotal'=>'Rechnung Amt','paid_amount'=>'Bezahlt','inv_id'=>'Invoice Id','amount_cell_color'=>'amount_cell_color');

	private $MonthlyInvoiceGridField_array	=	array('GID'=>'id','case_name'=>'case_name','jud_name'=>'jud_name','grandMonthHours'=>'grandMonthHours','grandMonthHoursNon'=>'grandMonthHoursNon','grandMonthKm'=>'grandMonthKm','grandMonthKmNon'=>'grandMonthKmNon','grandTotalDrive'=>'grandTotalDrive','grandTotal'=>'grandTotal');
	private $MonthlyInvoiceGridTitle_array	=	array('GID'=>'id','case_name'=>'Fall','jud_name'=>'Jugendamt','grandMonthHours'=>'Abrechenbare Stunden','grandMonthHoursNon'=>'Nicht abrechenbare Stunden','grandMonthKm'=>'Abgerechnete km','grandMonthKmNon'=>'Nicht abrechenbare km','grandTotalDrive'=>'Fahrzeit','grandTotal'=>'Rechnung Amt');

	private $MonthCheckInvGridField_array	=	array('GID'=>'id','entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');
	private $MonthCheckInvGridTitle_array	=	array('GID'=>'id','entry_date'=>'Datum','case_name'=>'Fall','postcode'=>'Ort','km_entry'=>'Km','km'=>'Km Abrechnenbar','km_non'=>'Km Nicht Abrechenbar','hrs_from'=>'Anfangszeit','hrs_to'=>'Endzeit','month_hours'=>'Abrechenbare Stunden','hours_non'=>'Nicht abrechenbare Stunden','drive'=>'Fahrzeit');

	private $MonthlyContractGridField_array	=	array('GID'=>'id','case_name'=>'case_name','user_name'=>'user_name','approvedHrsShow'=>'approvedHrsShow','form'=>'form','case_hoursShow'=>'case_hoursShow','quote'=>'quote');
	private $MonthlyContractGridTitle_array	=	array('GID'=>'id','case_name'=>'Fall','user_name'=>'Betreuer','approvedHrsShow'=>'Bewilligte Stunden','form'=>'Form','case_hoursShow'=>'Abgerechnete Stunden','quote'=>'Quote');

	private $CaseDetailsGridField_array	=	array('GID'=>'id','case_name'=>'case_name','fallbegleitung'=>'fallbegleitung','betreuer'=>'betreuer');
	private $CaseDetailsGridTitle_array	=	array('GID'=>'id','case_name'=>'Fallname','fallbegleitung'=>'fallbegleitung','betreuer'=>'Betreuer');

	private $CaseAgentDetailsGridField_array	=	array('GID'=>'id','case_name'=>'case_name','date_from'=>'date_from','asd_name'=>'asd_name','show_invoice'=>'show_invoice');
	private $CaseAgentDetailsGridTitle_array	=	array('GID'=>'id','case_name'=>'Fallname','date_from'=>'Gültig von','asd_name'=>'Wirtschaftlicher Bearbeiter','show_invoice'=>'Auf Rechnung zeigen');

	public function approvalPeriodlist(Request $request)
	{
		$Query				=	Stammdaten::query()->where('stammdaten.status',1)->where('stammdaten.old_status',1);
		$request['mod_check']	=	trim($request['mod_check']);
	
		$Query->where('stammdaten.mod_check', '=', "{$request['mod_check']}");

		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
		$Query->groupBy('stammdaten.id');
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		$request['OrderBy']		=	'stammdaten.case_name';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
		    $Query->orderBy('stammdaten.case_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw('stammdaten.*,IFNULL(DATE_FORMAT(stammdaten.approval_until_date,"%d.%m.%Y"),\'00.00.0000\') AS approval_until_date');
		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		foreach($data_array as $k1=>$data)
		{
			foreach($this->GridField_array as $grd_field=>$db_field)
			{
				
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}		
			$row_count++;
		}
		
		$grid['title']			=	$this->GridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		
		return $grid;
		
	}

	public function viewEmail($GID)
	{
		$validfields_array		=	[
										'GID' => 'required|numeric',
									];
		
		$input['GID']			=	$GID;
	
		$validator 				= 	Validator::make($input, $validfields_array);
        if($validator->fails())
		{
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }


		$data 					= 	Settings::find($input['GID']);
		$view_data				=	NULL;
		if($data){
			$view_data['email']	=	$data['value'];
			$view_data['GID']	=	$data['id'];
			$view_data['createdBy'] = AdminHelper::owner_info($data->created_by_user);
			$view_data['updatedBy'] = AdminHelper::owner_info($data->updated_by_user);
			return $view_data;
		}
		else{
			return response()->json(['message' => 'Invalid request'], 404);
		}
	}

	public function saveEmail(Request $request){
		$input 					= 	$request->all();
		$validfields_array		=	[
			'email' => 'required|string|max:255'
		];

		$validator 				= 	Validator::make($input, $validfields_array);
		if($validator->fails())
		{
			return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
		}else{
			$settings 				= 	Settings::find($input['GID']);
			$settings->value 	=	$input['email'];
			$settings->save();
			return response()->json(['GID' => $settings->id, 'message' => 'updated', 'smessage' => __('general_messages.SuccesMessage')], 201);
		}
	}

	public function monthlyHourslist(Request $request)
	{
		if (isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;


		$edDateStart = date("Y-m-d", mktime(0, 0, 0, $month, 1, $year));

		$edDate = date("Y-m-d", mktime(0, 0, 0, $month, date("t", mktime(0, 0, 0, $month, 1, $year)), $year));
		$Query = Stammdaten::query();
		//$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->leftJoin('entries as e', function($join) use ($month_year)
        {
            $join->on('stammdaten.id', '=', 'e.case_id')->where('e.month_year',$month_year);
        });
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('users as a','stammdaten.social_worker_id','=','a.id');
		$Query->leftJoin('users as b','stammdaten.co_worker_id','=','a.id');
		$Query->leftJoin('users as c','stammdaten.co_worker_id2','=','a.id');
		$request['mod_check']	=	trim($request['mod_check']);
		//if($request['mod_check'])
		//{
			$Query->where('stammdaten.mod_check', '=', $request['mod_check']);
		//}
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
		$Query->where('stammdaten.status',1);
		$Query->where('stammdaten.old_status',1);
		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
		
		
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		$request['OrderBy']		=	'stammdaten.case_name';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
		    $Query->orderBy('stammdaten.case_name', 'asc');
		}
		
		$Query->groupBy('stammdaten.id');     

		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw('stammdaten.id, stammdaten.case_name,concat(a.first_name,\' \', a.last_name)  as user_name1,concat(b.first_name,\' \', b.last_name)  as user_name2, concat(c.first_name,\' \', c.last_name)  as user_name3,j.name as jud_name,stammdaten.jugendamt_id');

		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		foreach($data_array as $k1=>$data)
		{
			$case_id = $data['id'];
			$data['jud_name'] = "";
			$Query = DB::table('jugendamt as j');
			$Query->join('judge_monthly_deta as m','m.judge','=','j.id');
			$Query->select('j.id as judgeId', 'j.name as jud_name');
			$Query->where("m.user_id",$case_id);
			$Query->where("m.date_from","<=",$edDate);
			$Query->orderBy("m.date_from","DESC");
			$judge_data =  $Query->first();
			if((is_object($judge_data)) && $judge_data->jud_name != ''){	
                $data['jud_name'] = $judge_data->jud_name;
			}else if($data['jud_name'] != ''){
				$data['jud_name'] = $data['jud_name'];
			}else{
				$data['jud_name'] = $data['jugendamt_id'];
			}

			$data['case_hours_m'] = "";
			$Query = DB::table('entries as e');
			$Query->where("e.case_id",$case_id);
			$Query->selectRaw('REPLACE(e.hours, \',\',\'.\') as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total');
			$entries_data =  $Query->get();
			$month_hours = 0;
			if ($entries_data && (count($entries_data) > 0) ){
				foreach ($entries_data as $k=>$val){
					if($val->case_hours){
						$case_hours = (float) $val->case_hours;
						$month_hours += $case_hours;
					}else{
						$case_hours_total = $val->case_hours_total;
						$case_hours_total = (float) str_replace(".15", ".25", $val->case_hours_total);
						$case_hours_total = (float) str_replace(".30", ".50", $val->case_hours_total);
						$case_hours_total = (float) str_replace(".45", ".75", $val->case_hours_total);
						$month_hours += $case_hours_total;
					}
				}
				$data['case_hours_m'] = number_format((float) $month_hours, 2, ',', '.');
			}

			$data['case_hours'] = "";
			$Query = DB::table('entries as e');
			$Query->where("e.case_id",$case_id);
			$Query->where("e.month_year",$month_year);
			$Query->selectRaw('REPLACE (e.hours, \',\',\'.\') as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total');
			$entries_data =  $Query->get();
			$month_hours = 0;
			if ($entries_data && (count($entries_data) > 0) ){
				foreach ($entries_data as $k=>$val){
					if($val->case_hours){
						$month_hours += (float) $val->case_hours;
					}else{
						$case_hours_total = $val->case_hours_total;
						$case_hours_total = (float) str_replace(".15", ".25", $val->case_hours_total);
						$case_hours_total = (float) str_replace(".30", ".50", $val->case_hours_total);
						$case_hours_total = (float) str_replace(".45", ".75", $val->case_hours_total);
						$month_hours += $case_hours_total;
					}
				}
				//$data['case_hours'] = number_format((float) $month_hours, 2, ',', '.');
				$data['case_hours'] = $month_hours;
			}

			$data['studen'] = "";
			$data['case_studen'] = "";
			$data['more_hrs'] = "";
			$Query = DB::table('case_monthly_deta as cm');
			$Query->where("cm.user_id",$case_id);
			$Query->selectRaw('REPLACE(cm.month_hours_user, \',\',\'.\') as month_hours_user,cm.case_studen,cm.date_from,cm.date_till');
			$Query->where(function ($query) use($edDateStart, $edDate){
				$query->whereRaw("'".$edDateStart."' between cm.date_from and cm.date_till");
				$query->orWhere('cm.date_from', '<=', $edDate)->whereNull('cm.date_till');
			});
			$Query->orderBy("cm.date_from","DESC");
			$case_data =  $Query->first();
			if((is_object($case_data))){	
                $data['studen'] = $case_data->month_hours_user;
                $data['case_studen'] = $case_data->case_studen;
				//return $data;
				$date_from = (isset($case_data->date_from) && $case_data->date_from != '') ? $case_data->date_from : $edDateStart;

				if(isset($case_data->date_till) && $case_data->date_till != ''){
					$date_till_arr = explode("-",$case_data->date_till);
					$date_till = $date_till_arr[0]."-".$date_till_arr[1]."-31";

				}else{
					$date_till = Carbon::now()->format('Y-m')."-31";
				}
				if($data['case_studen'] == "Gesamtstunden"){
					$Query = DB::table('entries as e');
					$Query->where("e.case_id",$case_id);
					$Query->where("e.date",'>=',$date_from);
					$Query->where("e.date",'<=',$date_till);
					$Query->selectRaw('REPLACE (e.hours, \',\',\'.\') as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total');
					$entries_data =  $Query->get();
					$month_hours = 0;
					if ($entries_data && (count($entries_data) > 0) ){
						foreach ($entries_data as $k=>$val){
							if($val->case_hours){
								$month_hours += $val->case_hours;
							}else{
								$case_hours_total = $val->case_hours_total;
								$case_hours_total = (float) str_replace(".15", ".25", $case_hours_total);
								$case_hours_total = (float) str_replace(".30", ".50", $case_hours_total);
								$case_hours_total = (float) str_replace(".45", ".75", $case_hours_total);
								$month_hours += $case_hours_total;
							}
						}
						$data['hours'] = $month_hours;
						/*if($case_id == '2812'){
							var_dump($date_from."****".$date_till."-----".$data['hours']);
						}*/
					}
				}
				$total_hrs  =  $data['studen'];
				$inv_hrs = $data['case_hours'];
                $more_hrs 	= 0;
				
				switch($data['case_studen'])
				{
					case 'Monatsstunden':
						$more_hrs = (float) $total_hrs - (float) $inv_hrs;
					break;
					case 'Wochenstunden':
						$more_hrs = (((float) $total_hrs*(4.3)) - (float) $inv_hrs);
					break;
					case 'Gesamtstunden':
						
						$more_hrs = (float) $total_hrs - (float) $data['hours'];
					break;				
				}
				$data['more_hrs'] = number_format($more_hrs, 2, ',', '.');
				
			}
			
			$data['case_studen'] = $data['case_studen'];
			$data['case_hours'] = number_format((float) $data['case_hours'], 2, ',', '.');
			foreach($this->MonthHoursGridField_array as $grd_field=>$db_field)
			{
				
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}		
			$row_count++;
		}
		
		$grid['title']			=	$this->MonthHoursGridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		
		return $grid;
		
	}

	public function monthlyDrivelist(Request $request)
	{
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		if($user_id > 0){
			$Query = Stammdaten::query()->where('stammdaten.status',1);
			
			$Query->join('entries as e','stammdaten.id','=','e.case_id');
			$Query->where('stammdaten.mod_check', '=', 0);
			if(isset($request['month_year']) && $month > 0 && $year > 0){			
				$Query->where('e.month_year','=',$request['month_year']);
			}
			$Query->whereRaw('((REPLACE (e.hours, \',\',\'.\') > 0) or (REPLACE(e.total_hours_1, \',\',\'.\') > 0) or (REPLACE (e.drive, \',\',\'.\') > 0) or (REPLACE(e.hours_non, \',\',\'.\') > 0))');
			if($user_id > 0){
				$Query->where('e.user_id', '=', $user_id);
			}	
			
			$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

			$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
			if(isset($request['OrderBy']))
			{
				$Query->orderBy($request['OrderBy'], $request['Order']);
			}
			else
			{
				$Query->orderBy('stammdaten.case_name', 'asc');
			}
			$Query->orderBy('e.hrs_from', 'desc');
			$Query->orderBy('e.hrs_to', 'desc');
			$Query->orderBy('e.mins_from', 'desc');
			$Query->orderBy('e.mins_to', 'desc');
			$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
			$Query->selectRaw('stammdaten.id,e.id as entry_id, stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(e.date, "%d.%m.%Y") as entry_date,e.hours, e.total_hours_1, e.hours_non, e.drive, e.drive, e.hrs_from, e.hrs_to, e.mins_from, e.mins_to, e.km, e.km_non, stammdaten.km_entry');

			

			$data_array									=	$Query->get();

			foreach($data_array as $k1=>$data)
			{
				$month_hours = "";
				if($data['hours']){
					$month_hours = (float) $data['hours'];
				}else{
					$total_hours_1 = $data['total_hours_1'];
					$total_hours_1 = (float) str_replace(".15", ".25", $data['total_hours_1']);
					$total_hours_1 = (float) str_replace(".30", ".50", $data['total_hours_1']);
					$total_hours_1 = (float) str_replace(".45", ".75", $data['total_hours_1']);
					$month_hours  = $total_hours_1;
				}
				$data["month_hours"] = $month_hours;
				$hrs_from = "";
				$hrs_to = "";
				$hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].":".$data['mins_from'] : "";
				$hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].":".$data['mins_to'] : "";
				$data["hrs_from"] = $hrs_from;
				$data["hrs_to"] = $hrs_to;

				foreach($this->MonthDriveGridField_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}	
				
				$row_count++;
			}
			
			$grid['title']			=	$this->GridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	$total_data[0]['count_records'];
		}else{
			$grid['title']			=	$this->GridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	0;
		}
		return $grid;
	}

	public function monthlyAllowancelist(Request $request)
	{
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		if($user_id > 0){
			$Query = Entrie::query();
			$Query->join('stammdaten as s','s.id','=','entries.case_id');
			$Query->where('s.mod_check', '=', 0);
			if(isset($request['month_year']) && $month > 0 && $year > 0){			
				$Query->where('entries.month_year','=',$request['month_year']);
			}
			$Query->whereRaw('(REPLACE (entries.hours, \',\',\'.\') > 0 or REPLACE (entries.total_hours_1, \',\',\'.\') > 0 or REPLACE (entries.drive, \',\',\'.\') > 0 or REPLACE (entries.hours_non, \',\',\'.\') > 0)');
			if($user_id > 0){
				$Query->where('entries.user_id', '=', $user_id);
			}	
			$total_data				=	$Query->get(DB::raw('count(entries.id) as count_records'));
			
			$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';

			if(isset($request['OrderBy']))
			{
				$Query->orderBy($request['OrderBy'], $request['Order']);
			}
			else
			{
				$Query->orderBy('entries.date', 'asc');
			}
			
			$Query->groupBy('entries.date');
			$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
			$Query->selectRaw('s.id,entries.id as entry_id, s.case_name, s.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.drive,min(concat(entries.hrs_from,":",entries.mins_from)) as start_time, max(concat(entries.hrs_to,":",entries.mins_to)) as end_time,
			TIME_FORMAT(TIMEDIFF(max(concat(entries.hrs_to,":",entries.mins_to)),min(concat(entries.hrs_from,":",entries.mins_from))),"%H:%i") as diff_start_end_time,
			SUM(REPLACE(entries.hours,",",".")) as tot_hours,SUM(REPLACE(entries.total_hours_1,",",".")) as sum_total_hours,SUM(REPLACE(entries.drive,",",".")) as total_drive');
	
			$data_array									=	$Query->get();
			$grid_data									=	array();
			$grid										=	array();
			$row_count									=	0;

			foreach($data_array as $k1=>$data)
			{
				$tot_hours_plus_drive = '';
				if($data['tot_hours'] > 0){
					$tot_hours_plus_drive = (float) $data['tot_hours'] + (float) $data['total_drive'];
				}else{
					$tot_hours_plus_drive = (float) $data['sum_total_hours'] + (float) $data['total_drive'];
				}
				$data['tot_hours_plus_drive'] = number_format((float) $tot_hours_plus_drive, 2, ',', '.');

				foreach($this->MonthAllowanceGridField_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}	
				
				$row_count++;
			}
			
			$grid['title']			=	$this->GridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	$total_data[0]['count_records'];
		}else{
			$grid['title']			=	$this->GridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	0;
		}
		return $grid;
	}
	public function invoiceUnpaidlist(Request $request)
	{
		$month_arr = [];
        if($request['month'] != ''){
			$month_arr[] = $request['month_year'];
		}else{
			for ($m=1; $m<=12; $m++) {
				$month_arr[] = date('m', mktime(0,0,0,$m, 1, $request['year'])).'-'.$request['year'];
			}
		}
		$integration = $request['mod_check'];
        $month_year = $request['month_year'];
		$jugId = $request['jugId'];
		$jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;
		
		$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('invoice_number as inv',function($join){
			$join->on('inv.case_id', '=', 'e.case_id');
			$join->on('inv.month_year_num','=','e.month_year');
		});
		$Query->where('stammdaten.mod_check','=',$integration);				
		if($request['month'] != ''){			
			$Query->where('e.month_year','=',$request['month_year']);
		}else{
			$Query->whereRaw('DATE_FORMAT(e.date, "%Y") = '.$request['year'].'');
		}
		
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
		
		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
			
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';

		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('month', 'asc');
			$Query->orderBy('stammdaten.case_name', 'asc');
		}

		$Query->groupBy('stammdaten.id');
		$Query->groupBy('e.month_year');
		$page	= (is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw("stammdaten.id, stammdaten.case_name,
		sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
		stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge,  
		j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,inv.id as inv_id,inv.invoice, inv.paid_amount,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name,e.month_year");

		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		//return $data_array;
		foreach($data_array as $k1=>$data){
			$monthVal1 = explode("-",$data['month']);
			$data['month_val'] =  __('months.format_1.'.Str::padLeft($monthVal1[1], 2,"0"))." ".$monthVal1[0];
			$data['invoice'] = (isset($data['invoice']) && $data['invoice'] != '') ? $data['invoice'] : 'Invoice';
			$month_value = $data['month_year'];
			//foreach($month_arr as $month_value){
				
				if(isset($month_value)){
					$month_split = explode("-",$month_value);
					$month_year =  $month_value;
					$month = $month_split[0];
					$year = $month_split[1];
				}
				$case_id = $data['id'];
				$stundensatz = $data['stundensatz'];
				$km_charge = $data['km_charge'];
				$judgeDetails = ExportFunctions::caseJudgement(["month_id" => $month_year, 'integration' => $integration, 'case_id' => $case_id,"month" => $month,"year" => $year]);
				if((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)){
					$actual_judge = $judgeDetails['judgeId'];	
					$j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
					$j_satz = str_replace(",", ".", $j_satz);
					$j_name = $judgeDetails['name'];
					$j_km_judge = $judgeDetails['km_judge'];
				}else{
					$actual_judge = $data['actual_judge'];	
					$j_satz = ((isset($data['satz']) && $data['satz'] > 0)? $data['satz'] : 0);
					$j_satz = str_replace(",", ".", $j_satz);
					$j_name = $data['name'];
					$j_km_judge =  $data['km_judge'];
				}
				$hourly_rate = InvoiceFunctions::get_hourly_rate(['judge_id'=>$actual_judge,'month'=>$month,'year'=>$year,'case_id'=>$case_id,'integration'=>$integration,'case_satz' => $stundensatz ,'jugendamt_satz' => $j_satz]);
				if(isset($hourly_rate['rate'])){
					$j_satz = str_replace(",", ".", $hourly_rate['rate']);
				}

				$km_charge = InvoiceFunctions::get_case_km_charge(['jugendamt_id'=>$actual_judge,'month_id'=>$month_year,'month'=>$month,'year'=>$year,'case_id'=>$case_id,'integration'=>$integration,'jugendamt_km_judge'=>$j_km_judge,'km_charge' => $km_charge]);

				if($actual_judge == '1'){
					$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 1,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
					$handgeld =  0;
				}else{
					$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_year));
					$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 0,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
				}
			
				if(isset($retArr['month_hours_total'])){
					$betrag = $retArr['month_hours_total'];
				}
				$data['grandMonthHours'] += (float) $betrag;
				if($j_satz > 0){
					$betrag = (($betrag)*($j_satz));
				}

				if(isset($retArr['month_km_total'])){
					$total_km = $retArr['month_km_total'];
				}
				if($km_charge > 0){
					$total_km = (($total_km)*($km_charge));
				}	
				$total = (($betrag)+($total_km)+($handgeld));

				$cell_color ='green';
				if($total > $data['paid_amount']){
					$cell_color = 'red';
				}
				$data['grandTotal'] += (float) $total;
				$data['paid_amount'] += (float) $data['paid_amount'];
				$data['amount_cell_color'] = $cell_color;
			//}

			$cell_color ='green';
			if($data['grandTotal'] > $data['paid_amount']){
				$cell_color = 'red';
			}
			$data['amount_cell_color'] = $cell_color;
			$data['grandTotal'] = number_format((float) $data['grandTotal'], 2, ',', '.');
			$data['paid_amount'] = number_format((float) $data['paid_amount'], 2, ',', '.');
			$data['grandMonthHours'] = number_format((float) $data['grandMonthHours'], 2, ',', '.');

			foreach($this->InvoiceUnpaidGridField_array as $grd_field=>$db_field)
			{		
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}	
			$row_count++;
		}
		$grid['title']			=	$this->InvoiceUnpaidGridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		return $grid;
	}

	public function invoice_update_paidamt(Request $request)
	{
		if($request['id'] > 0){
			$invoice_update = InvoiceNumber::update_paid_amount($request['id'],$request['paid_amount']);
		}
		return 1;
	}
	
	public function generate_monthly_drive_export() 
    {
		$request = request()->all();
		$filename = 'exports/Stunden_per_Mitarbeiter.xls';
        $excel =  Excel::store(new MonthlyDriveExport, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
    }

	public function generate_monthly_allowance_export() 
    {
		$request = request()->all();
		$filename = 'exports/Verpflegungsmehraufwand.xls';
        $excel =  Excel::store(new MonthlyAllowanceExport, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
    }

	public function monthlyInvoicelist(Request $request)
	{
		$month_arr = [];
        if($request['month'] != ''){
			$month_arr[] = $request['month_year'];
		}else{
			for ($m=1; $m<=12; $m++) {
				$month_arr[] = date('m', mktime(0,0,0,$m, 1, $request['year'])).'-'.$request['year'];
			}
		}
		//return $month;
		$integration = $request['mod_check'];
		$jugId = $request['jugId'];
	    $jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;
		$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->where('stammdaten.mod_check','=',$integration);	
		if($request['month'] != ''){			
			$Query->where('e.month_year','=',$request['month_year']);
		}else{
			$Query->whereRaw('DATE_FORMAT(e.date, "%Y") = '.$request['year'].'');
		}
		//$Query->where('stammdaten.id','=','2541');	
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
		
		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
			
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';

		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('stammdaten.case_name', 'asc');
		}

		$Query->groupBy('stammdaten.id');
		$page	= (is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw("stammdaten.id, stammdaten.case_name,
		sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
		stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge,  
		j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name");

		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		
		foreach($data_array as $k1=>$data){
			foreach($month_arr as $month_value){
					if(isset($month_value)){
						$month_split = explode("-",$month_value);
						$month_year =  $month_value;
						$month = $month_split[0];
						$year = $month_split[1];
					}
					$case_id = $data['id'];
					$stundensatz = $data['stundensatz'];
					$km_charge = $data['km_charge'];
					$judgeDetails = ExportFunctions::caseJudgement(["month_id" => $month_year, 'integration' => $integration, 'case_id' => $case_id,"month" => $month,"year" => $year]);
					if((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)){
						$actual_judge = $judgeDetails['judgeId'];	
						$j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
						$j_satz = str_replace(",", ".", $j_satz);
						$j_name = $judgeDetails['name'];
						$j_km_judge = $judgeDetails['km_judge'];
					}else{
						$actual_judge = $data['actual_judge'];	
						$j_satz = ((isset($data['satz']) && $data['satz'] > 0)? $data['satz'] : 0);
						$j_satz = str_replace(",", ".", $j_satz);
						$j_name = $data['name'];
						$j_km_judge =  $data['km_judge'];
					}
					
					$hourly_rate = InvoiceFunctions::get_hourly_rate(['judge_id'=>$actual_judge,'month'=>$month,'year'=>$year,'case_id'=>$case_id,'integration'=>$integration,'case_satz' => $stundensatz ,'jugendamt_satz' => $j_satz]);
					if(isset($hourly_rate['rate'])){
						$j_satz = str_replace(",", ".", $hourly_rate['rate']);
					}

					$km_charge = InvoiceFunctions::get_case_km_charge(['jugendamt_id'=>$actual_judge,'month_id'=>$month_year,'month'=>$month,'year'=>$year,'case_id'=>$case_id,'integration'=>$integration,'jugendamt_km_judge'=>$j_km_judge,'km_charge' => $km_charge]);

					if($actual_judge == '1'){
						$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 1,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
						$handgeld =  0;
					}else{
						$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_year));
						$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 0,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
					}
				
					if(isset($retArr['month_hours_total'])){
						$betrag = $retArr['month_hours_total'];
					}
					$data['grandMonthHours'] += (float) $betrag;
					$data['grandMonthHoursNon'] += (float) $retArr['month_hours_non_total'];
					if($j_satz > 0){
						$betrag = (($betrag)*($j_satz));
					}

					if(isset($retArr['month_km_total'])){
						$total_km = $retArr['month_km_total'];
					}
					$data['grandMonthKm'] += (float) $total_km;
					$data['grandMonthKmNon'] += (float) $retArr['month_km_non_total'];
					$data['grandTotalDrive'] += (float) $retArr['month_drive_total'];
					if($km_charge > 0){
						$total_km = (($total_km)*($km_charge));
					}	
					$total = (($betrag)+($total_km)+($handgeld));

					$data['grandTotal'] += (float) $total;
					
				}
				$data['grandMonthHours'] = number_format((float) $data['grandMonthHours'], 2, ',', '.');
				$data['grandMonthHoursNon'] = number_format((float) $data['grandMonthHoursNon'], 2, ',', '.');
				$data['grandMonthKm'] = number_format((float) $data['grandMonthKm'], 2, ',', '.');
				$data['grandMonthKmNon'] = number_format((float) $data['grandMonthKmNon'], 2, ',', '.');
				$data['grandTotalDrive'] = number_format((float) $data['grandTotalDrive'], 2, ',', '.');
				$data['grandTotal'] = number_format((float) $data['grandTotal'], 2, ',', '.');
				foreach($this->MonthlyInvoiceGridField_array as $grd_field=>$db_field){		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}	
				$row_count++;
		}
		$grid['title']			=	$this->MonthlyInvoiceGridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		return $grid;
	}

	public function monthlyCheckInvlist(Request $request)
	{
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
			$date = Carbon::create($year, $month)->startOfMonth();
			$lastMonthYear =  $date->copy()->subMonth()->format('m-Y');
			$lastMonthYear1 =  $date->copy()->subMonth(2)->format('m-Y');

		}
		$user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		$Query = Entrie::query();
		//$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('stammdaten','stammdaten.id','=','entries.case_id');
		$Query->leftJoin('invoice_number as inv',function($join) use($month_year){
			$join->on('inv.case_id', '=', 'entries.case_id');
			$join->on('inv.month_year_num', '=', 'entries.month_year');
			//->where('inv.month_year_num',$month_year);
		});
		$Query->where('stammdaten.mod_check', '=', 0);
		if(isset($request['month_year']) && $month > 0 && $year > 0){			
			$Query->whereRaw('entries.month_year in (\''.$request['month_year'].'\', \''.$lastMonthYear.'\', \''.$lastMonthYear1.'\')');
		}
		$Query->whereNull('inv.id');
		$Query->whereRaw('((REPLACE (entries.hours, \',\',\'.\') > 0) or (REPLACE(entries.total_hours_1, \',\',\'.\') > 0) or (REPLACE (entries.drive, \',\',\'.\') > 0) or (REPLACE(entries.hours_non, \',\',\'.\') > 0))');
		if($user_id > 0){
			$Query->where('entries.user_id', '=', $user_id);
		}	
		
		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('stammdaten.case_name', 'asc');
		}
		$Query->orderBy('entries.hrs_from', 'desc');
		$Query->orderBy('entries.hrs_to', 'desc');
		$Query->orderBy('entries.mins_from', 'desc');
		$Query->orderBy('entries.mins_to', 'desc');
		$page =	(is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw('entries.id,stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.hours, entries.total_hours_1, entries.hours_non, entries.drive, entries.drive, entries.hrs_from, entries.hrs_to, entries.mins_from, entries.mins_to, entries.km, entries.km_non, stammdaten.km_entry');

		

		$data_array									=	$Query->get();

		foreach($data_array as $k1=>$data)
		{
			$month_hours = "";
			if($data['hours']){
				$month_hours = (float) $data['hours'];
			}else{
				$total_hours_1 = $data['total_hours_1'];
				$total_hours_1 = (float) str_replace(".15", ".25", $data['total_hours_1']);
				$total_hours_1 = (float) str_replace(".30", ".50", $data['total_hours_1']);
				$total_hours_1 = (float) str_replace(".45", ".75", $data['total_hours_1']);
				$month_hours  = $total_hours_1;
			}
			$data["month_hours"] = $month_hours;
			$hrs_from = "";
			$hrs_to = "";
			$hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].":".$data['mins_from'] : "";
			$hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].":".$data['mins_to'] : "";
			$data["hrs_from"] = $hrs_from;
			$data["hrs_to"] = $hrs_to;

			foreach($this->MonthCheckInvGridField_array as $grd_field=>$db_field)
			{		
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}	
			
			$row_count++;
		}
			
		$grid['title']			=	$this->GridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		return $grid;
	}

	public function monthlyContractlist(Request $request)
	{
		if (isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		if($user_id > 0){
			$edDate = date("Y-m-d", mktime(0, 0, 0, $month, date("t", mktime(0, 0, 0, $month, 1, $year)), $year));
			$Query = Stammdaten::query();
			//$Query->join('entries as e','stammdaten.id','=','e.case_id');
			$Query->join('entries as e', function($join) use ($month_year)
			{
				$join->on('stammdaten.id', '=', 'e.case_id')->where('e.month_year',$month_year);
			});
			$Query->leftJoin('users as a','stammdaten.social_worker_id','=','a.id');
			$request['mod_check']	=	trim($request['mod_check']);
			if($request['mod_check'])
			{
				$Query->where('stammdaten.mod_check', '=', $request['mod_check']);
			}
			$Query->where('e.month_year','=',$month_year);
			if ($user_id > 0){
				$Query->where('e.user_id','=',$user_id);
			}
			$Query->where('stammdaten.status',1);
			//$Query->where('stammdaten.old_status',1);
			$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
			
			
			$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
			$request['OrderBy']		=	'stammdaten.case_name';
			if(isset($request['OrderBy']))
			{
				$Query->orderBy($request['OrderBy'], $request['Order']);
			}
			else
			{
				$Query->orderBy('stammdaten.case_name', 'asc');
			}
			
			$Query->groupBy('stammdaten.id');     

			$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
			$Query->selectRaw('stammdaten.id, stammdaten.case_name,concat(a.first_name,\' \', a.last_name)  as user_name');

			$data_array									=	$Query->get();
			$grid_data									=	array();
			$grid										=	array();
			$row_count									=	0;

			foreach($data_array as $k1=>$data)
			{
				$case_id = $data['id'];

				$data['approvedHrsShow'] = "";
				$Query = DB::table('case_monthly_deta as cm');
				$Query->where("cm.user_id",$case_id);
				$Query->where("cm.date_from",'<=',$edDate);
				$Query->selectRaw('REPLACE(cm.month_hours_user, \',\',\'.\') as month_hours_user,cm.case_studen,cm.date_from,cm.date_till');
				$Query->orderBy("cm.date_from","DESC");
				$case_data =  $Query->first();
				if((is_object($case_data))){	
					$month_hours_user = $case_data->month_hours_user;
					$case_studen = $case_data->case_studen;
					$data['form'] = $case_studen;
					if($case_studen == "Monatsstunden" || $case_studen == "Gesamtstunden"){
						$approvedHrs = (float) $month_hours_user;
					}else{
						$approvedHrs = ((float) $month_hours_user * (4.3));
					}
					$data['approvedHrsShow'] = str_replace(".", ",", $approvedHrs);
					$month_hours = 0;
					if($case_studen != "Gesamtstunden"){
						$Query = DB::table('entries as e');
						$Query->where("e.case_id",$case_id);
						$Query->where("e.month_year",$month_year);
						$Query->selectRaw('(REPLACE (e.hours, \',\',\'.\')) as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total');
						$entries_data =  $Query->get();
						if ($entries_data && (count($entries_data) > 0) ){
							foreach ($entries_data as $k=>$val){
								if($val->case_hours){
									$month_hours += (float) $val->case_hours;
								}else{
									$case_hours_total = $val->case_hours_total;
									$case_hours_total = (float) str_replace(".15", ".25", $case_hours_total);
									$case_hours_total = (float) str_replace(".30", ".50", $case_hours_total);
									$case_hours_total = (float) str_replace(".45", ".75", $case_hours_total);
									$month_hours += $case_hours_total;
								}
							}
						}
					}else{
						$Query = DB::table('entries as e');
						$Query->where("e.case_id",$case_id);
						//$Query->where("e.month_year",$month_year);
						$Query->selectRaw('(REPLACE (e.hours, \',\',\'.\')) as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total');
						$entries_data =  $Query->get();
						if ($entries_data && (count($entries_data) > 0) ){
							foreach ($entries_data as $k=>$val){
								if($val->case_hours){
									$month_hours += (float) $val->case_hours;
								}else{
									$case_hours_total = $val->case_hours_total;
									$case_hours_total = (float) str_replace(".15", ".25", $case_hours_total);
									$case_hours_total = (float) str_replace(".30", ".50", $case_hours_total);
									$case_hours_total = (float) str_replace(".45", ".75", $case_hours_total);
									$month_hours += $case_hours_total;
								}
							}
						}
					}
					
				}
				$data['case_hoursShow'] = number_format((float) $month_hours, 2, ',', '.');
				if($month_hours > 0 && $approvedHrs>0){
					$quote = ($month_hours/$approvedHrs)*100;
					$quote = round($quote);
				}else{
					$quote = 0;
				}
				$data['quote'] = $quote."%";
				foreach($this->MonthlyContractGridField_array as $grd_field=>$db_field)
				{
					
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}		
				$row_count++;
			}
			
			$grid['title']			=	$this->MonthlyContractGridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	$total_data[0]['count_records'];
		}else{
			$grid['title']			=	$this->MonthlyContractGridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	0;
		}
		return $grid;
		
	}
	public function caseDetailslist(Request $request)
	{
		$statusArr = isset($request['status_arr']) ? array_map('intval', explode(',', $request['status_arr'])) : [];
		$jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;
		$Query = Stammdaten::query();
		$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->leftJoin('users as ad',function($join){
			$join->on('stammdaten.admin_id', '=', 'ad.id')->where('ad.status',1)
			->where('ad.mod_check',0)->where('ad.case_accompany',1);
		});
		$Query->leftJoin('users as ad1',function($join){
			$join->on('stammdaten.social_worker_id', '=', 'ad1.id')->where('ad1.status',1)
			->where('ad1.mod_check',0)->whereRaw("(ad1.user_type ='1' or ad1.user_type ='3' or ad1.user_type ='2')");
		});
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
		$Query->where('stammdaten.status',1);
		if(count($statusArr) > 0)	{
			$Query->whereIn('stammdaten.old_status',$statusArr);
		}

		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
		$Query->groupBy('stammdaten.id');
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		$request['OrderBy']		=	'stammdaten.case_name';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
		    $Query->orderBy('stammdaten.case_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw('stammdaten.*,concat(ad.first_name, \' \',ad.last_name) as fallbegleitung,concat(ad1.first_name, \' \',ad1.last_name) as betreuer');
		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		foreach($data_array as $k1=>$data)
		{
			foreach($this->CaseDetailsGridField_array as $grd_field=>$db_field)
			{
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}		
			$row_count++;
		}
		
		$grid['title']			=	$this->CaseDetailsGridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		
		return $grid;
	}
	public function caseAgentDetailslist(Request $request)
	{
		$jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;
		$Query = Stammdaten::query();
		$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->join('agent_monthly_deta as amd','stammdaten.id','=','amd.user_id');
		$Query->leftJoin('ansprechpartner as a',function($join){
			$join->on('a.id', '=', 'amd.agentAsd')->where('a.category','WJH');
		});
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
		$Query->where('stammdaten.status',1)->where('stammdaten.old_status',1);
		
		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
		$Query->groupBy('stammdaten.id');
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		$request['OrderBy']		=	'stammdaten.case_name';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
		    $Query->orderBy('stammdaten.case_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw('stammdaten.id,stammdaten.case_name, SUBSTRING_INDEX(GROUP_CONCAT(CAST(CONCAT(a.first_name, " ", a.surname) AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ) as asd_name, DATE_FORMAT(SUBSTRING_INDEX(GROUP_CONCAT(CAST(amd.date_from AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ), "%d.%m.%Y") as date_from, SUBSTRING_INDEX(GROUP_CONCAT(CAST(amd.date_from AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ) AS order_from_date, IF(SUBSTRING_INDEX(GROUP_CONCAT(CAST(amd.show_invoice AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ) = "1", "Ja", "Nein") as show_invoice');
		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		foreach($data_array as $k1=>$data)
		{
			foreach($this->CaseAgentDetailsGridField_array as $grd_field=>$db_field)
			{
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}		
			$row_count++;
		}
		
		$grid['title']			=	$this->CaseAgentDetailsGridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		
		return $grid;
	}

	public function monthlyCheckHourslist(Request $request)
	{
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		$Query = Entrie::query();
		//$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('stammdaten','stammdaten.id','=','entries.case_id');
		$Query->where('stammdaten.mod_check', '=', 0);
		if(isset($request['month_year']) && $month > 0 && $year > 0){			
			$Query->where('entries.month_year','=',$request['month_year']);
		}

		$hours_search = trim($request['hours_search']);
		if(isset($hours_search) && $hours_search != ''){
			$Query->where('entries.total_hours_1', '>=', $hours_search);
		}

		$Query->whereRaw('((REPLACE (entries.hours, \',\',\'.\') > 0) or (REPLACE(entries.total_hours_1, \',\',\'.\') > 0) or (REPLACE (entries.drive, \',\',\'.\') > 0) or (REPLACE(entries.hours_non, \',\',\'.\') > 0))');	
		
		$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('stammdaten.case_name', 'asc');
		}
		$Query->orderBy('entries.hrs_from', 'desc');
		$Query->orderBy('entries.hrs_to', 'desc');
		$Query->orderBy('entries.mins_from', 'desc');
		$Query->orderBy('entries.mins_to', 'desc');
		$page =	(is_numeric($request['Page']))? $request['Page'] : 1;
		$Query->selectRaw('entries.id,stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.hours, entries.total_hours_1, entries.hours_non, entries.drive, entries.drive, entries.hrs_from, entries.hrs_to, entries.mins_from, entries.mins_to, entries.km, entries.km_non, stammdaten.km_entry');

		

		$data_array									=	$Query->get();

		foreach($data_array as $k1=>$data)
		{
			$month_hours = "";
			if($data['hours']){
				$month_hours = (float) $data['hours'];
			}else{
				$total_hours_1 = $data['total_hours_1'];
				$total_hours_1 = (float) str_replace(".15", ".25", $data['total_hours_1']);
				$total_hours_1 = (float) str_replace(".30", ".50", $data['total_hours_1']);
				$total_hours_1 = (float) str_replace(".45", ".75", $data['total_hours_1']);
				$month_hours  = $total_hours_1;
			}
			$data["month_hours"] = number_format((float) $month_hours, 2, ',', '.');
			$hrs_from = "";
			$hrs_to = "";
			$hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].":".$data['mins_from'] : "";
			$hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].":".$data['mins_to'] : "";
			$data["hrs_from"] = $hrs_from;
			$data["hrs_to"] = $hrs_to;

			foreach($this->MonthCheckInvGridField_array as $grd_field=>$db_field)
			{		
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}	
			
			$row_count++;
		}
			
		$grid['title']			=	$this->GridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		return $grid;
	}

	public function generate_monthly_check_inv_export() 
    {
		$request = request()->all();
		$filename = 'exports/Monatsprüfung_Rechnungen.xls';
        $excel =  Excel::store(new MonthlyCheckInvExport, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
    }

	public function generate_invoice_unpaid_export() 
    {
		$request = request()->all();
		$filename = 'exports/Offene_Posten.xls';
        $excel =  Excel::store(new InvoiceUnpaidExport, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
    }
}   