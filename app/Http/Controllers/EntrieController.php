<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Entrie;
use App\Models\Tatig;
use App\Models\JudgeMonthlyData;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Helpers\AdminHelper;
use Carbon\Carbon;

class EntrieController extends Controller
{
	
	private $dbField_array		=	array('total_hours'=>'total_hours', 'name'=>'name', 'drive'=>'drive', 'km'=>'km','km_non'=>'km_non', 'hours_non'=>'hours_non', 'description'=>'description', 'date'=>'date', 'entry_type'=>'entry_type', 'hrs_from'=>'hrs_from', 'mins_from'=>'mins_from', 'hrs_to'=>'hrs_to', 'mins_to'=>'mins_to','case_id'=>'case_id','month_year'=>'month_year','user_id'=>'user_id','hours'=>'hours','total_hours_1'=>'total_hours_1','bamberg_date'=>'bamberg_date','entry_judge'=>'entry_judge','motivation'=>'motivation','prognose'=>'prognose','particular'=>'particular','stunden_option' => 'stunden_option','sonstiges' => 'sonstiges');

	
	private $GridField_array	=	array('GID'=>'id', 'cTotalhours'=>'total_hours','cDate'=>'date','cDrive'=>'drive','cHoursNon'=>'hours_non','cKm'=>'km','ckmNon'=>'km_non','cEntryType'=>'entry_type','cInitial'=>'initial');
	
	private $GridTitle_array	=	array('cTotalhours'=>'Hrs','cDate'=>'Datum','cDrive'=>'Fahrtzeit','cHoursNon'=>'Nicht abrechb. Hrs','cKm'=>'KM','ckmNon'=>'Nicht abrechb.','cEntryType'=>'Tätigkeit','cInitial'=>'MA');
	private $Entrie_Edit_array		=	array('GID'=>'id','total_hours'=>'total_hours', 'name'=>'name', 'drive'=>'drive', 'km'=>'km','km_non'=>'km_non', 'hours_non'=>'hours_non', 'description'=>'description', 'date'=>'date', 'entry_type'=>'entry_type', 'hrs_from'=>'hrs_from', 'mins_from'=>'mins_from', 'hrs_to'=>'hrs_to', 'mins_to'=>'mins_to','case_id'=>'case_id','month_year'=>'month_year','user_id'=>'user_id','hours'=>'hours','total_hours_1'=>'total_hours_1','bamberg_date'=>'bamberg_date','entry_judge'=>'entry_judge','createdAt' => 'created_at', 'updatedAt' => 'updated_at','sonstiges' => 'sonstiges');

	public function getDBFields($input)
	{
		foreach($input as $key=>$value)
		{
			$key1				=	(array_key_exists($key, $this->dbField_array)  && $this->dbField_array[$key])?$this->dbField_array[$key]:$key;
			$field_array[$key1]	=	$value;
		}
		
		return $field_array;
	}
	public function list(Request $request)
	{
		$case_id				=	(is_numeric($request['case_id']))? $request['case_id'] : 0;
		$Query				=	Entrie::query()->where('case_id',$case_id);//->where('deleted_at', NULL);
		$Query->leftJoin('stammdaten as s','s.id', '=', 'entries.case_id');
		$Query->leftJoin('users as a','a.id', '=', 's.social_worker_id');
		$Query->leftJoin('users as a1','a1.id', '=', 'entries.user_id');
		$Query->whereNotNull('entries.date');
		$mod_check	=	trim($request['mod_check']);
		if($mod_check == '0'){
			$Query->where('entries.stunden_option','!=',2);
		}
		$request['cTotalhours']	=	trim($request['cTotalhours']);
		if($request['cTotalhours'])
		{
			$Query->where('total_hours', 'LIKE', "{$request['cTotalhours']}%");
		}
		
		$request['cDate']	=	trim($request['cDate']);
		if($request['cDate'])
		{
			$Query->where('date', 'LIKE', "%{$request['cDate']}%");
		}
		
		$request['cDrive']	=	trim($request['cDrive']);
		if($request['cDrive'])
		{
			$Query->where('drive', 'LIKE', "%{$request['cDrive']}%");
		}
		
		
		
		$total_data				=	$Query->get(DB::raw('count(entries.id) as count_records'));
		
		// $reorder_by			=	$request['OrderBy'];
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		
		
		$request['OrderBy']		=	array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'entries.date';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
			//$Query->orderBy('entries.date', 'desc');
		}
		else
		{
			$Query->orderBy('entries.date', 'desc');
			//$Query->orderBy('first_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		//$page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
		//$Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
		// Get the results and return them.
		$Query->selectRaw('entries.*,TRIM(DATE_FORMAT(entries.date, "%d.%m.%Y")) as date, IF(entries.entry_type="-1","Sonstiges","Nicht abrechenbar") as entry_type, REPLACE(entries.hours, ",",".") as chours, REPLACE(entries.hours_non, ",",".") as chours_non,REPLACE(entries.total_hours, ",",".") as ctotal_hours,REPLACE(entries.km, ",",".") as ckm,REPLACE(entries.km_non, ",",".") as ckm_non,REPLACE(entries.drive, ",",".") as cdrive,SUBSTRING(a.first_name,1, 1) as stam_fname, SUBSTRING(a.last_name,1, 1) as stam_lname,    
		SUBSTRING(a1.first_name,1, 1) as entry_fname, SUBSTRING(a1.last_name,1, 1) as entry_lname');
		
		$data_array									=	$Query->get();
		
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		
		$entries = array();
		foreach($data_array as $k1=>$data)
		{
			$entries[$data['month_year']][$data['id']]['id'] = $data['id'];
			$entries[$data['month_year']][$data['id']]['date'] = $data['date'];
			$entries[$data['month_year']][$data['id']]['total_hours'] = $data['total_hours'];
			$entries[$data['month_year']][$data['id']]['drive'] = $data['drive'];
			$entries[$data['month_year']][$data['id']]['hours_non'] = $data['hours_non'];
			$entries[$data['month_year']][$data['id']]['km'] = $data['km'];
			$entries[$data['month_year']][$data['id']]['km_non'] = $data['km_non'];
			$entries[$data['month_year']][$data['id']]['entry_type'] = $data['entry_type'];
			$entries[$data['month_year']][$data['id']]['month_year'] = $data['month_year'];
			$entries[$data['month_year']][$data['id']]['chours'] = $data['chours'];
			$entries[$data['month_year']][$data['id']]['chours_non'] = $data['chours_non'];
			$entries[$data['month_year']][$data['id']]['ctotal_hours'] = $data['ctotal_hours'];
			$entries[$data['month_year']][$data['id']]['ckm'] = $data['ckm'];
			$entries[$data['month_year']][$data['id']]['ckm_non'] = $data['ckm_non'];
			$entries[$data['month_year']][$data['id']]['cdrive'] = $data['cdrive'];
			if($data['user_id'] != 38){
				if($data['user_id']){
					$entries[$data['month_year']][$data['id']]['initial'] = $data['entry_fname'].$data['entry_lname'];	
				}else{
					$entries[$data['month_year']][$data['id']]['initial'] = $data['stam_fname'].$data['stam_lname'];
				}
			}else{
				$entries[$data['month_year']][$data['id']]['initial'] = "SW";		
			}
			
		}

		foreach($entries as $key1=>$value1)
		{
			$chours = 0;
			$chours_non = 0;
			$ctotal_hours = 0;
			$ckm = 0;
			$ckm_non = 0;
			$cdrive = 0;
			foreach($value1 as $key => $value){
				//$month_field = $data['month'];
				//$year_field = $data['year'];
				foreach($this->GridField_array as $grd_field=>$db_field)
				{
					$grid_data[$row_count][$grd_field]	=	$value[$db_field];
				}

				$value['ctotal_hours'] = str_replace(".15", ".25", $value['ctotal_hours']);
				$value['ctotal_hours'] = str_replace(".30", ".50", $value['ctotal_hours']);
				$value['ctotal_hours'] = str_replace(".45", ".75", $value['ctotal_hours']);

				$chours += (isset($value['chours']) && $value['chours'] != '') ? (float)$value['chours'] : 0 ;
				$chours_non += (isset($value['chours_non']) && $value['chours_non'] != '') ? (float)$value['chours_non'] : 0 ;
				$ctotal_hours += (isset($value['ctotal_hours']) && $value['ctotal_hours'] != '') ? (float)$value['ctotal_hours'] : 0 ;
				$ckm += (isset($value['ckm']) && $value['ckm'] != '') ? (float)$value['ckm'] : 0;
				$ckm_non += (isset($value['ckm_non']) && $value['ckm_non'] != '') ? (float)$value['ckm_non'] : 0;
				$cdrive += (isset($value['cdrive']) && $value['cdrive'] != '') ? (float)$value['cdrive'] : 0;
				$row_count++;
			}
			$month_split = explode("-",$key1);
			$month_field = $month_split[0];
			$year_field = isset($month_split[1]) ? $month_split[1] : " " ;
			foreach($this->GridField_array as $grd_field1=>$db_field1)
			{
				if($grd_field1 == 'cDate'){
					$label = __('months.format_1.'.Str::padLeft($month_field, 2,"0"))." ".$year_field;
					$grid_data[$row_count][$grd_field1]	=	"Gesamt ".$label;
				}else if($grd_field1 == 'cTotalhours'){
					$grid_data[$row_count][$grd_field1]	=	number_format((float) $ctotal_hours, 2, ',', '.');
				}else if($grd_field1 == 'cDrive'){
					$grid_data[$row_count][$grd_field1]	=	number_format((float) $cdrive, 2, ',', '.');
				}else if($grd_field1 == 'cHoursNon'){
					$grid_data[$row_count][$grd_field1]	=	number_format((float) $chours_non, 2, ',', '.');
				}else if($grd_field1 == 'cKm'){
					$grid_data[$row_count][$grd_field1]	=	number_format((float) $ckm, 2, ',', '.');
				}else if($grd_field1 == 'ckmNon'){
					$grid_data[$row_count][$grd_field1]	=	number_format((float) $ckm_non, 2, ',', '.');
				}else if($grd_field1 == 'GID'){
					$grid_data[$row_count][$grd_field1]	=	0;
				}else{
					$grid_data[$row_count][$grd_field1]	=	"";
				}
			}
			$row_count++;
		}
		
		$grid['title']			=	$this->GridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		
		return $grid;
		
	}
	public function monthYearDropDown(Request $request)
	{
		$case_id				=	(is_numeric($request['case_id']))? $request['case_id'] : 0;
		$Query = Entrie::query()->where('case_id',$case_id)->where('entries.stunden_option', 2)->orderBy('entries.month_year', 'DESC');
		$Query->selectRaw('entries.*');
		// Get the results and return them.
		$data_array1		=	$Query->get();
		
		$dropdown_data1	=	array();
		foreach($data_array1 as $k1=>$data)
		{
			$dropdown_data1[$data['id']]	=	$data['month_year'];	
		}
		
		return $dropdown_data1;
		
	}

	public function view(Request $request)
    {

		$validfields_array		=	[
										'GID' => 'required|numeric',
									];
		
		$input['GID']			=	$request['GID'];
	
		$validator 				= 	Validator::make($input, $validfields_array);
        if($validator->fails())
		{
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

		$data 					= 	Entrie::query()->join('users','entries.user_id', '=', 'users.id')->where('entries.id', $input['GID'])->selectRaw('entries.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as super_user_label')->get();

		
		$view_data				=	NULL;
		if($data)
		{
			foreach($data as $k1=>$data1)
  			{
			foreach($this->Entrie_Edit_array as $grd_field=>$db_field)
			{
				$view_data[$grd_field]	=	$data1[$db_field];
				$view_data['entry_type_label'] = '';
				if($data1['entry_type'] == -1){
					$view_data['entry_type_label'] = 'Sonstiges';
				}
				$view_data['super_user_name'] = $data1['super_user_label'];
			}
		}
			$view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
			$view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);
			
			return $view_data;
		}
		else
		{
			  return response()->json(['message' => 'Invalid request'], 404);
		}
	}

	public function delete($GID)
    {
		$input['GID'] 					= 	$GID;		
		try
		{
			$msg	=	"";
			$id  	=	0; 
			if($input['GID'])
			{
				list($msg,$id) = Entrie::delete_model($input['GID']);
			}
			return response()->json(['GID' => $id, 'message' => $msg], 201);
		}
		catch (\Exception $e) 
		{			
			return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
	}

	public function tatigDropDownList(Request $request)
	{
		$Query				=	Tatig::where('active', 1);
		$Query->orderBy('name', 'asc');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['id']]	=	$data['name'];	
		}
		
		return $dropdown_data;
		
	}

	public function judgdate(Request $request)
	{
		$case_id				=	(is_numeric($request['case_id']))? $request['case_id'] : 0;
		$now = Carbon::now()->format('Y-m-d');
		$Query = JudgeMonthlyData::query()->where('user_id',$case_id)->orderBy('judge_monthly_deta.date_from', 'DESC');
		$total_data	= $Query->get(DB::raw('count(judge_monthly_deta.id) as count_records'));

		$Query->selectRaw('judge_monthly_deta.*');
		// Get the results and return them.
		$data_array1		=	$Query->get();
		
		$dropdown_data1	=	array();
		foreach($data_array1 as $k1=>$data)
		{
			if($data['date_from'] <= $now){
				$dropdown_data1[$data['id']] = $data['date_from'];	
			}
		}
		$dropdown_data1['total_records']	=	$total_data[0]['count_records'];
		return $dropdown_data1;
		
	}

    public function save(Request $request)
    {
		$input 					= 	$request->all();
		/*$validfields_array		=	[
										'date'=>'required|string|max:255',
									];
		
		$validator 				= 	Validator::make($input, $validfields_array);
        if($validator->fails())
		{
            return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }*/
		$now = Carbon::now();
		$startOfMonth = $now->startOfMonth('Y-m-d');
		$endOfMonth = $now->endOfMonth()->format('Y-m-d');

		$field_array			=	$this->getDBFields($input);
		
		try 
		{
			
			if(array_key_exists('GID', $input) && $input['GID'])
			{
				$variable 				= 	Entrie::find($input['GID']);

				foreach($input as $key=>$val)
				{
					if(array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key]))
					{
						$variable->{$this->dbField_array[$key]} 	=	$val;
					}
				}
				$variable->save();
				
				$data 	= JudgeMonthlyData::query()->leftJoin('jugendamt','jugendamt.id', '=', 'judge_monthly_deta.judge')->leftJoin('ansprechpartner','ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->where("judge_monthly_deta.user_id",$input['case_id'])->where('judge_monthly_deta.date_from', '<=', $endOfMonth)->selectRaw('jugendamt.id as entry_judge')->get();
				if($data){
					foreach($data as $k1=>$data1){
						$entry_judge = $data1['entry_judge'];
					}
				}
				
				$upd_entries = Entrie::find($variable->id);
				$upd_entries->entry_judge=$entry_judge;
				$upd_entries->save();
				
				// return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);
				
				$msg	=	'UPDATED';
			}
			else
			{
				$ent_details = $input['ent_details'];
				$ent_details = json_decode($ent_details, true);
				if (is_array($ent_details) || is_object($ent_details))
				{
					foreach($ent_details as $mKey=>$mVal){
						$entData = Entrie::where([['case_id','=',$input['case_id']],['date','=',$mVal['entry_date']]]);
						$entData->delete();
						//if(empty($entry_id)){
							if(!empty($mVal['entry_hours']) || !empty($mVal['entry_km'])){
								$MabData_array = array();
								$MabData_array['case_id']=$input['case_id'];
								$MabData_array['date']=$mVal['entry_date'];
								$MabData_array['hours']=$mVal['entry_hours'];
								$MabData_array['total_hours']=$mVal['entry_hours'];
								$MabData_array['km']=$mVal['entry_km'];
								$MabData_array['km_non']=0;
								$MabData_array['drive']=0;
								$MabData_array['hrs_from']=0;
								$MabData_array['mins_from']=0;
								$MabData_array['hrs_to']=0;
								$MabData_array['mins_to']=0;
								$MabData_array['month_year']=$input['month_year'];
								$MabData_array['entry_type']=$input['entry_type'] || 0;
								$MabData_array['user_id']=$input['user_id'];
								$MabData_array['bamberg_date']=$input['bamberg_date'];
								$variable = Entrie::create($MabData_array);
							}
					    //}
					}
					$msg	=	'CREATED';
					return response()->json(['GID' => 1,'CID' => $input['case_id'],'message' => $msg], 201);
			    }else{
				$d = explode('-',$input['month_year']);
					$variable = Entrie::create($field_array);
				
					$data 	= JudgeMonthlyData::query()->leftJoin('jugendamt','jugendamt.id', '=', 'judge_monthly_deta.judge')->leftJoin('ansprechpartner','ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->where("judge_monthly_deta.user_id",$input['case_id'])->where('judge_monthly_deta.date_from', '<=', $endOfMonth)->selectRaw('jugendamt.id as entry_judge')->get();
					if($data){
						foreach($data as $k1=>$data1){
							$entry_judge = $data1['entry_judge'];
						}
					}
					$upd_entries = Entrie::find($variable->id);
					$upd_entries->entry_judge=$entry_judge;
					if(empty($upd_entries['date'])){
						$upd_entries['date'] = date("Y-m-d", mktime(0, 0, 0, $d[0] , 1, $d[1]));
					}
					$upd_entries->save();
				}
				$msg	=	'CREATED';
			}
			return response()->json(['GID' => $variable->id,'CID' => $variable->case_id,'message' => $msg,'smessage' => __('general_messages.SuccesMessage')], 201);
			//return response()->json(['GID' => $variable->id, 'message' => $msg], 201);
        } 
		catch (\Exception $e) 
		{			
			//return response()->json(['message' => 'Error:','errors' => 'Something is wrong!'], 409);
			return response()->json(['message' => __('general_messages.ErrMessage'),'emessage' => 'Error:'.print_r($e,1),'errors' => 'Something went wrong! Please try again later.'], 409);

		}
    }
}