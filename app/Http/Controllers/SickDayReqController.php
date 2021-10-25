<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\SickDay;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Helpers\AdminHelper;

class SickDayReqController extends Controller
{
	
	// private $dbField_array		=	array('user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date', 'to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half', 'total_days'=>'total_days', 'type'=>'type');
	// private $GridField_array	=	array('GID'=>'id', 'Userid'=>'user_id', 'Approved'=>'approved', 'Fromdate'=>'from_date','Todate'=>'to_date', 'Firsthalf'=>'first_half', 'Lasthalf'=>'last_half', 'Totaldays'=>'total_days','Type'=>'type');
	// private $GridTitle_array	=	array('Userid'=>'user_id', 'Approved'=>'approved', 'Fromdate'=>'from_date','Todate'=>'to_date','Firsthalf'=>'first_half', 'Lasthalf'=>'last_half', 'Totaldays'=>'total_days','Type'=>'type');

	private $dbField_array		=	array('user_id'=>'user_id', 'approved'=>'approved','from_date'=>'from_date', 'to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half', 'total_days'=>'total_days', 'type'=>'type');
	private $GridField_array	=	array('GID'=>'id', 'user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date','to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half', 'total_days'=>'total_days', 'type'=>'type');
	private $GridTitle_array	=	array('user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date','to_date'=>'to_date','first_half'=>'first_half', 'last_half'=>'last_half', 'total_days'=>'total_days', 'type'=>'type');
	private $SickDay_Edit_array =	array('GID'=>'id', 'user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date','to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half', 'total_days'=>'total_days', 'type'=>'type','createdAt' => 'created_at', 'updatedAt' => 'updated_at');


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
		
		$Query				=	SickDay::query()->whereIn('status',array(1,0));//->where('deleted_at', NULL);
		
		$request['user_id']	=	trim($request['user_id']);
		if($request['user_id'])
		{
			$Query->where('user_id', 'LIKE', "{$request['user_id']}%");
		}
		
		$request['from_date']	=	trim($request['from_date']);
		if($request['from_date'])
		{
			$Query->where('from_date', 'LIKE', "%{$request['from_date']}%");
		
		}
		$request['Todate']	=	trim($request['Todate']);
		if($request['Todate'])
		{
			$Query->where('to_date', 'LIKE', "%{$request['Todate']}%");
		
		}
		
		$request['Firsthalf']	=	trim($request['Firsthalf']);
		if($request['Firsthalf'])
		{
			$Query->where('first_half', 'LIKE', "%{$request['Firsthalf']}%");
		}

        $request['Lasthalf']	=	trim($request['Lasthalf']);
		if($request['Lasthalf'])
		{
			$Query->where('last_half', 'LIKE', "%{$request['Lasthalf']}%");
		}
		
		$total_data				=	$Query->get(DB::raw('count(id) as count_records'));
		
		// $reorder_by			=	$request['OrderBy'];
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		
		
		$request['OrderBy']		=	array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'id';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('user_id', 'asc');
			//$Query->orderBy('first_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 10;
		$Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
		// Get the results and return them.
		// $Query->selectRaw('SickDay.*,TRIM(CONCAT(DATE_FORMAT(SickDay.holiday, "%d.%m.%Y")');
		// $Query->whereRaw("Date(holiday) = '" . date(format:'dd-mm-yyyy') . "'")->get();
		
		$data_array									=	$Query->get();
		
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		
		foreach($data_array as $k1=>$data)
		{
			// if ($db_field == "holiday"){
			// 	$grid_data[$row_count][$grd_field]	=	str_replace("on","",$data[$db_field]);
			// }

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
	public function view($GID)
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


		$data 					= 	SickDay::find($input['GID']);
		// $data = SickDay::query()->leftjoin('users','users.id','=','sickreq_freies.user_id')->where("sickreq_freies.user_id",$input['GID']->orderBy('users.first_name', 'asc')->selectRaw('sickreq_freies.*,users.*,users.id as users_id,users.first_name as users_fname')
		// ->get();
		$view_data				=	NULL;
		if($data)
		{
			foreach($this->SickDay_Edit_array as $grd_field=>$db_field)
			{
				$view_data[$grd_field]	=	$data[$db_field];
			}
			// foreach($data as $k1=>$data1) 
			// {
			// foreach($this->SickDay_Edit_array as $grd_field=>$db_field)
			// {
			// 	$view_data[$grd_field]	=	$data[$db_field];
			// }
			// if(!empty($data1['id'])){
			// 	$view_data['users_details'][$data1['first_name']]	=	array('first_name'=>$data1['first_name'],
			// 	'id'=>$data1['id'],'last_name'=>$data1['last_name']);
			// }
			// if(!empty($data1['frst_name'])){
			// 	$view_data['users_details'][$data1['user_id']]	=	array('frst_name'=>$data1['frst_name']);
			// }
			$view_data['createdBy'] = AdminHelper::owner_info($data->created_by_user);
			$view_data['updatedBy'] = AdminHelper::owner_info($data->updated_by_user);
			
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
				list($msg,$id) = SickDay::delete_model($input['GID']);
			}
			return response()->json(['GID' => $id, 'message' => $msg], 201);
		}
		catch (\Exception $e) 
		{			
			return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
	}
	public function sickDropDownList(Request $request)
	{
		$Query				=	SickDay::where('status', 1);
		$Query->orderBy('user_id', 'asc');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['id']]	=	$data['user_id'];	
		}
		
		return $dropdown_data;
		
	}

    public function save(Request $request)
    {
		// echo $user = $request->user()->modules;  exit;
		
		$input 					= 	$request->all();
		$validfields_array		=	[
										'user_id' => 'required|numeric|max:11'
									];
		
		$validator 				= 	Validator::make($input, $validfields_array);
        if($validator->fails())
		{
            return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

		
		$field_array			=	$this->getDBFields($input);
		
		try 
		{
			
			if(array_key_exists('GID', $input) && $input['GID'])
			{
				$holiday 				= 	SickDay::find($input['GID']);

				foreach($input as $key=>$val)
				{
					if(array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key]))
					{
						$holiday->{$this->dbField_array[$key]} 	=	$val;
					}
				}
				$holiday->save();
				
				// return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);
				
				$msg	=	'UPDATED';
			}
			else
			{
				$holiday 						= 	SickDay::create($field_array);
				$msg	=	'CREATED';
			}
			return response()->json(['GID' => $holiday->id, 'message' => $msg], 201);
			
        } 
		catch (\Exception $e) 
		{
			/* if(strpos($e->errorInfo[2], 'Duplicate entry') !== false)
			{
				return response()->json(['message' => 'Something went wrong! E-mail already exists!!'], 409);
			}
			else
			{ */
				//return response()->json(['message' => 'Something went wrong! Please try again later.'], 409);
			//}
		 return response()->json(print_r($e, 1));
            // return response()->json(['message' => 'Something went wrong! Ensure this E-mail is unique'], 409);
        }
    }

   
}