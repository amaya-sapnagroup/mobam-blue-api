<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Stammdaten;
use App\Models\Settings;
use App\Helpers\AdminHelper;
use Validator;


class ReportsController extends Controller
{
	private $GridField_array	=	array('GID'=>'id', 'cName'=>'case_name', 'cStartDate'=>'approval_until_date');
	private $GridTitle_array	=	array('GID'=>'id','cName'=>'Case name', 'cStartDate'=>'approval_until_date');


	public function approvalPeriodlist(Request $request)
	{
		$Query				=	Stammdaten::query()->where('stammdaten.status',1);
		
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
		$Query->selectRaw('stammdaten.*,CASE WHEN approval_until_date IS NULL THEN \'00.00.0000\' ELSE approval_until_date END AS approval_until_date');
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

}   