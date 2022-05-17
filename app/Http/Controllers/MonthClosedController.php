<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\MonthClosed;
use Validator;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Helpers\AdminHelper;

class MonthClosedController extends Controller
{
	
	private $dbField_array		=	array('month'=>'month', 'open_closed'=>'open_closed','judgement_id_val'=>'judgement_id_val', 'month_locked'=>'month_locked', 'pdf_generated'=>'pdf_generated', 'archiveId'=>'archiveId', 'archive_name'=>'archive_name', 'dateTime'=>'dateTime', 'pdf_generated_freelencer'=>'pdf_generated_freelencer', 'archiveId_freelencer'=>'archiveId_freelencer', 'archive_name_freelencer'=>'archive_name_freelencer', 'dateTime_freelencer'=>'dateTime_freelencer', 'team_meeting_closed'=>'team_meeting_closed');
	private $GridField_array	=	array('GID'=>'id', 'month'=>'month', 'open_closed'=>'open_closed','judgement_id_val'=>'judgement_id_val', 'month_locked'=>'month_locked', 'pdf_generated'=>'pdf_generated', 'archiveId'=>'archiveId', 'archive_name'=>'archive_name', 'dateTime'=>'dateTime', 'pdf_generated_freelencer'=>'pdf_generated_freelencer', 'archiveId_freelencer'=>'archiveId_freelencer', 'archive_name_freelencer'=>'archive_name_freelencer', 'dateTime_freelencer'=>'dateTime_freelencer', 'team_meeting_closed'=>'team_meeting_closed');
	private $GridTitle_array	=	array('month'=>'month', 'open_closed'=>'open_closed','judgement_id_val'=>'judgement_id_val', 'month_locked'=>'month_locked', 'pdf_generated'=>'pdf_generated', 'archiveId'=>'archiveId', 'archive_name'=>'archive_name', 'dateTime'=>'dateTime', 'pdf_generated_freelencer'=>'pdf_generated_freelencer', 'archiveId_freelencer'=>'archiveId_freelencer', 'archive_name_freelencer'=>'archive_name_freelencer', 'dateTime_freelencer'=>'dateTime_freelencer', 'team_meeting_closed'=>'team_meeting_closed');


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
		
		$Query				=	MonthClosed::query();
        // ->where('month_locked',1);//->where('deleted_at', NULL);
		
		$request['month']	=	trim($request['month']);
		if($request['month'])
		{
			$Query->where('month', 'LIKE', "%{$request['month']}%");
		}
		
		$request['open_closed']	=	trim($request['open_closed']);
		if($request['open_closed'])
		{
			$Query->where('open_closed', 'LIKE', "%{$request['open_closed']}%");
		}
		
		$request['judgement_id_val']	=	trim($request['judgement_id_val']);
		if($request['judgement_id_val'])
		{
			$Query->where('judgement_id_val', 'LIKE', "%{$request['judgement_id_val']}%");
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
			$Query->orderBy('name', 'asc');
			//$Query->orderBy('first_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
		$Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
		// Get the results and return them.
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

	public function yearDropDownList(Request $request)
	{
		$Query				=	MonthClosed::where('status', 1);
		// $Query->split(" ");
		// $Query->slice(1);
		$Query->orderBy('month', 'asc');

		$Query->selectRaw('month,substr(month,-4) as year');
		$Query->orderBy('month', 'desc');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['year']]	=	$data['year'];	
		}
		$collection = collect($dropdown_data);
		$sorted = $collection->sortDesc();
		return $sorted->values()->all();
		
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


		$data 					= 	Variable::find($input['GID']);
		$view_data				=	NULL;
		if($data)
		{
			foreach($this->Variable_Edit_array as $grd_field=>$db_field)
			{
				$view_data[$grd_field]	=	$data[$db_field];
			}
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
				list($msg,$id) = Variable::delete_model($input['GID']);
			}
			return response()->json(['GID' => $id, 'message' => $msg], 201);
		}
		catch (\Exception $e) 
		{			
			return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
	}

	
	
    public function save(Request $request)
    {
		// echo $user = $request->user()->modules;  exit;
		
		$input 					= 	$request->all();
		$validfields_array		=	[
										'name' => 'required|string|max:255'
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
				$variable 				= 	Variable::find($input['GID']);

				foreach($input as $key=>$val)
				{
					if(array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key]))
					{
						$variable->{$this->dbField_array[$key]} 	=	$val;
					}
				}
				$variable->save();
				
				// return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);
				
				$msg	=	'UPDATED';
			}
			else
			{
				$variable 						= 	Variable::create($field_array);
				$msg	=	'CREATED';
			}
			return response()->json(['GID' => $variable->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);
			
        } 
		catch (\Exception $e) 
		{			
			return response()->json(['message' => __('general_messages.ErrMessage'),'emessage' => 'Error:'.print_r($e,1),'errors' => 'Something went wrong! Please try again later.'], 409);
		}
    }
}
