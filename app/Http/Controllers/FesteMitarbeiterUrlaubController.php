<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\FesteMitarbeiterUrlaub;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonPeriod;
use App\Models\SickDay;
use Carbon\Carbon;
use App\Helpers\AdminHelper;
use App\Traits\FileUploadTrait;
use App\Models\FileUpload;
use Illuminate\Support\Facades\Storage;



use App\Helpers\StringHelper;




class FesteMitarbeiterUrlaubController extends Controller
{
    
    // private $dbField_array      =   array('user_id'=>'user_id', 'active'=>'active','approved'=>'approved' ,'first_half'=>'first_half', 'from_date'=>'from_date','to_date'=>'to_date','last_half'=>'last_half','total_days'=>'total_days');
    // private $GridField_array    =   array('GID'=>'id', 'user_id'=>'user_id','first_half'=>'first_half','approved'=>'approved','last_half'=>'last_half','from_date'=>'from_date','to_date'=>'to_date','Active'=>'active','total_days'=>'total_days');
    // private $GridTitle_array    =   array('user_id'=>'Feste Mitarbeiter', 'approved'=>'approved','total_days'=>'total_days', 'Active'=>'Active', 'type'=>'type');
    // private $FesteMitarbeiterUrlaub_Edit_array      =   array('GID'=>'id','user_id'=>'user_id', 'active'=>'active', 'first_half'=>'first_half','approved'=>'approved', 'from_date'=>'from_date','total_days'=>'total_days', 'to_date'=>'to_date','last_half'=>'last_half','createdAt' => 'created_at','type'=>'type', 'updatedAt' => 'updated_at');
    private $dbField_array		=	array('user_id'=>'user_id', 'approved'=>'approved','from_date'=>'from_date', 'to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half','met_leave'=>'met_leave','total_days'=>'total_days', 'type'=>'type','met_leave_cal'=>'met_leave_cal','over_days'=>'over_days','type'=>'type');
	private $GridField_array	=	array('GID'=>'id', 'user_id'=>'uname', 'approved'=>'approved', 'from_date'=>'from_date','to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half','met_leave'=>'met_leave','total_days'=>'total_days', 'type'=>'type','met_leave_cal'=>'met_leave_cal','over_days'=>'over_days');
	private $GridTitle_array	=	array('user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date','to_date'=>'to_date','first_half'=>'first_half', 'last_half'=>'last_half', 'met_leave'=>'met_leave','total_days'=>'total_days', 'type'=>'type','met_leave_cal'=>'met_leave_cal','over_days'=>'over_days');
	private $FesteMitarbeiterUrlaub_Edit_array =	array('GID'=>'id', 'user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date','to_date'=>'to_date', 'first_half'=>'first_half','last_half'=>'last_half', 'total_days'=>'total_days', 'met_leave'=>'met_leave','type'=>'type','met_leave_cal'=>'met_leave_cal','over_days'=>'over_days','createdAt' => 'created_at', 'updatedAt' => 'updated_at');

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
		$Query				=	FesteMitarbeiterUrlaub::query()->join('users','users.id', '=', 'holiday_req.user_id')->where([['holiday_req.status','=',1],['holiday_req.type','=',0]]);//->where('deleted_at', NULL);
		
		$request['showLeaves']	=	trim($request['showLeaves']);
		if($request['showLeaves'])
		{
			$current_year = Carbon::now()->format('Y');
			$next_year = Carbon::now()->addYear()->format('Y');
			$Query->whereIn( DB::raw('YEAR(from_date)'),array($current_year,$next_year));
		}

		$request['year']	=	trim($request['year']);
		if($request['year'] > 0)
		{
			$Query->where( DB::raw('YEAR(from_date)'),'=',$request['year']);
		}

		$request['fester']	=	trim($request['fester']);
		if($request['fester'])
		{
			$Query->where('users.fester', '=', $request['fester']);
		}

		$request['user_id']	=	trim($request['user_id']);
		if($request['user_id'])
		{
			$Query->where('holiday_req.user_id', 'LIKE', "{$request['user_id']}%");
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
		
		$total_data				=	$Query->get(DB::raw('count(holiday_req.id) as count_records'));

		$sum_total_days			=	$Query->get(DB::raw('sum(holiday_req.total_days) as sum_total_days'));
		
		// $reorder_by			=	$request['OrderBy'];
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		
		
		$request['OrderBy']		=	array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'from_date';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('holiday_req.user_id', 'asc');
			//$Query->orderBy('first_name', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
		$Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
		$Query->selectRaw('holiday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname');
		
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
		$grid['sum_total_days']	=	$sum_total_days[0]['sum_total_days'];
		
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

		$data = FesteMitarbeiterUrlaub::query()->join('users','users.id','=','holiday_req.user_id')
		->where("holiday_req.id",$input['GID'])
		->orderBy('users.first_name', 'asc')
		->selectRaw('holiday_req.*,REPLACE(holiday_req.over_days, ".", ",") as over_days_label,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as users_name')
		->get();
		$view_data				=	NULL;
		if($data)
		{
			foreach($data as $k1=>$data1)
  			{
				foreach($this->FesteMitarbeiterUrlaub_Edit_array as $grd_field=>$db_field)
				{
					$view_data[$grd_field]	=	$data1[$db_field];
				}
				$view_data['users_name']	=	$data1['users_name'];
				$view_data['over_days_label']	=	$data1['over_days_label'];
            }
			$view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
			$view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);	
			return $view_data;
		}
		else
		{
			  return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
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
				list($msg,$id) = FesteMitarbeiterUrlaub::delete_model($input['GID']);
			}
			return response()->json(['GID' => $id, 'message' => $msg], 201);
		}
		catch (\Exception $e) 
		{			
			return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
	}
	public function festeDropDownList(Request $request)
	{
		//$Query				=	SickDay::where('status', 1);
		$Query				=	FesteMitarbeiterUrlaub::query()->join('users','users.id', '=', 'holiday_req.user_id')->where([['holiday_req.status','=',1],['holiday_req.type','=',0],['holiday_req.approved','=',1]
		]);//->where('deleted_at', NULL);

		$request['fester']	=	trim($request['fester']);
		if($request['fester'])
		{
			$Query->where('users.fester', '=', $request['fester']);
		}

		$Query->orderBy('user_id', 'asc');
		$Query->selectRaw('holiday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname,users.fester');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			if($data['fester'] == 2){
				$color = "#FF0000";
				if($data['last_half'] == 1){
					$color = "#FF4D4D";
				}
				
				if($data['first_half'] == 1){
					$color = "#FF4D4D";
				}
		    }else{
				$color = "#FF4162";
				if($data['last_half'] == 1){
					$color = "#FFA7B6";
				}
				
				if($data['first_half'] == 1){
					$color = "#FFA7B6";
				}
			}
			$dropdown_data[$data['id']]['title'] =	$data['uname'];	
			$dropdown_data[$data['id']]['from_date'] =	$data['from_date'];	
			$dropdown_data[$data['id']]['to_date'] =	$data['to_date'];	
			$dropdown_data[$data['id']]['color'] = $color;	
			$dropdown_data[$data['id']]['user_id'] = $data['user_id'];	
		}
		
		return $dropdown_data;
		
	}
	public function holidayreqDropDownList(Request $request)
	{
	 	$Query				=	FesteMitarbeiterUrlaub::whereIn('status', array(2,1));
		$Query->orderBy('user_id', 'asc');
		// Get the results and return them.
	 	$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
	 	foreach($data_array as $k1=>$data)
	 	{
			$dropdown_data[$data['user_id']]	=	$data['from_date'];	
		}
		
	 	return $dropdown_data;
		
	}

	public function hyDropDownList(Request $request)
	{
		$Query	=	FesteMitarbeiterUrlaub::query()->join('users','users.id', '=', 'holiday_req.user_id')->where([['holiday_req.status','=',1],['holiday_req.type','=',0],['holiday_req.approved','=',1]
		]);//->where('deleted_at', NULL);
		$Query->selectRaw('to_date,substr(to_date,1, 4) as year');
		$Query->orderBy('to_date', 'desc');

		$request['fester']	=	trim($request['fester']);
		if($request['fester'])
		{
			$Query->where('users.fester', '=', $request['fester']);
		}
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['year']]	=	$data['year'];	
		}
		
		return $dropdown_data;
		
	}

    public function save(Request $request)
    {
		// echo $user = $request->user()->modules;  exit;
		
		$input 					= 	$request->all();
		$validfields_array		=	[
										'user_id' => 'required|numeric'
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
				$holiday 				= 	FesteMitarbeiterUrlaub::find($input['GID']);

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
				$holiday 						= 	FesteMitarbeiterUrlaub::create($field_array);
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

	public function verifyAndStoreDocumentDynamics($fileData, $directory = '',$slot = 1, $module_name=''){
					mail('fileData', 'fileData', print_r($fileData, 1)); 
				// mail('in', 'in', print_r("in", 1)); 
			
		// return $fileData;


				
				if ($fileData && $fileData->isValid()){
					$file = $fileData;		


					$filename = StringHelper::str_sanitize(StringHelper::str_lower(pathinfo($fileData->getClientOriginalName(), PATHINFO_FILENAME)));
			
					
					$extension = StringHelper::str_lower(pathinfo($fileData->getClientOriginalName(), PATHINFO_EXTENSION));


					$full_file_name = $filename."_".time().'.'.$extension;
	

					$path = Storage::putFileAs($directory.'/uploads', $fileData,$full_file_name);
				
				
					// lets store in table
					try
					{
						$dbStore  = 	FileUpload::create([
							'src_id' => 1,
							'src_table' => 'stammdaten',
							'upload_type' => ($fileData->getType()) ? $fileData->getType() : 'file',
							'dir_path' => $path,
							'filename' => $full_file_name,
							'file_type' => mime_content_type($fileData->getRealPath()), // gets the file at tmp/ 
							'file_size' => $fileData->getSize(),
							'slot_no' => $slot,
							'module_name' => $module_name,                        
							'status' => 1                        
						]);
					}
					catch (\Exception $e) 
					{			
						return $e;
					}

					if (Storage::exists($path)) {
						$res = array(
							'message' => 'FILE_UPLOAD_SUCCESS',
							'filepath' => $path,
							'dbStore' => $dbStore
						);                    
					}else{
						$res = array(
							'message' => 'FILE_UPLOAD_FAILED'                
						);                   
					}
					return (object) $res;
					
				}else{
					$res = array(
						'message' => 'FILE_UPLOAD_FAILED'                
					);
					return (object) $res;
				
				}  
			
			

			return null;
	}
	
	

	public function upload_reviewer_csv(Request $request)
	{
		//$this->deleteDirectory('uploads');
		//$this->deleteDirectory('logs');
		mail('ba', 'ba', print_r($request, 1));
		$error_list = 'Reviewer';

		$counter = 1;
		$file_hash = array();
		foreach ($request->file() as $fileName)
		{
			mail('baa', 'baa', print_r($fileName, 1));
	

			
			$uploadStatus = $this->verifyAndStoreDocumentDynamics($fileName , '', $counter,'stammdaten');

			$counter++;
			$return_status;
			$response_array = array();

			if ($uploadStatus && $uploadStatus->message == "FILE_UPLOAD_SUCCESS"){
				// now lets try to read the csv uploaded.
				if (Storage::exists($uploadStatus->filepath)) {
					// $required_headers = ['case_ref_id'];
					
					
					$file_hash[] = $uploadStatus->dbStore->file_hash_id;
					mail('file_hash', 'file_hash', print_r($file_hash, 1));


					$response_array = array(
						'message' => 'file upload is successful',
						'file_path_token' => $file_hash,
						// 'imagepath' => "/v1/relation/data/importcsv_job?path=".$uploadStatus->filepath."&uploadedby=".Auth::id()."&token=".$uploadStatus->dbStore->file_hash_id	
					);


				}else{

					$response_array = array(
						'message' => 'file not found.',
						'imagepath' => $uploadStatus->filepath
					);

					
				}
			}else{

				$response_array = array(
					'message' => 'file upload has failed'  
				);

				// return response()->json([
				// 	'message' => 'file upload has failed'               
				// ]);
			}

			

		}

		// var_dump($response_array);
		return response()->json($response_array);
		

		//$uploadStatus = $this->verifyAndStoreDocument($request, '','1','csv_import_conflcit');


		

	}
	public function leaveUserList(Request $request)
	{
		//$Query				=	SickDay::where('status', 1);
		$Query				=	FesteMitarbeiterUrlaub::query()->join('users','users.id', '=', 'holiday_req.user_id')->where([['holiday_req.status','=',1],['holiday_req.type','=',0],['holiday_req.approved','=',1]
		]);//->where('deleted_at', NULL);

		$request['fester']	=	trim($request['fester']);
		if($request['fester'])
		{
			$Query->where('users.fester', '=', $request['fester']);
		}
		$request['user_id']	=	trim($request['user_id']);
		if($request['user_id'])
		{
			$Query->where('holiday_req.user_id', '=', $request['user_id']);
		}
		$request['startDate']	=	trim($request['startDate']);
		if($request['startDate'])
		{
			$Query->where('holiday_req.from_date', '>=', $request['startDate']);
		}

		$Query->orderBy('user_id', 'asc');
		$Query->selectRaw('holiday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname,users.fester');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$period = CarbonPeriod::create($data['from_date'], $data['to_date']);
            foreach ($period as $date) {
				$dateVal = $date->format('Y-m-d');
				$dropdown_data[$dateVal]['date'] = $dateVal;
				$dropdown_data[$dateVal]['fhalf_day'] = $data['first_half'];
				$dropdown_data[$dateVal]['lhalf_day'] = $data['last_half'];
			}
		}

		//

		$Query = SickDay::query()->join('users','users.id', '=', 'sickreq_freies.user_id')->where([['sickreq_freies.status','=',1],['sickreq_freies.type','=',0],['sickreq_freies.approved','=',1]
		]);//->where('deleted_at', NULL);

		$request['fester']	=	trim($request['fester']);
		if($request['fester'])
		{
			$Query->where('users.fester', '=', $request['fester']);
		}
		$request['user_id']	=	trim($request['user_id']);
		if($request['user_id'])
		{
			$Query->where('sickreq_freies.user_id', '=', $request['user_id']);
		}
		$request['startDate']	=	trim($request['startDate']);
		if($request['startDate'])
		{
			$Query->where('sickreq_freies.from_date', '>=', $request['startDate']);
		}

		$Query->orderBy('user_id', 'asc');
		$Query->selectRaw('sickreq_freies.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname,users.fester');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		//$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$period = CarbonPeriod::create($data['from_date'], $data['to_date']);
            foreach ($period as $date) {
				$dateVal = $date->format('Y-m-d');
				$dropdown_data[$dateVal]['date'] = $dateVal;
				$dropdown_data[$dateVal]['fhalf_day'] = $data['first_half'];
				$dropdown_data[$dateVal]['lhalf_day'] = $data['last_half'];
			}
		}
		return $dropdown_data;
		
	}

}
