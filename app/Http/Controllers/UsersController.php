<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\PasswordReset;
use App\Models\SalleryData;
use App\Models\Rate;
use App\Models\UnbkmData;
use App\Models\UserMonthlyData;
use App\Models\Module;
use Validator;
use Illuminate\Support\Str;
use App\Notifications\PasswordSetRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Helpers\AdminHelper;
use Carbon\Carbon;
use App\Notifications\PasswordResetRequest;

class UsersController extends Controller
{
	
	private $User_DbField_array		=	array('first_name'=>'first_name', 'last_name'=>'last_name', 'address'=>'address','postcode'=>'postcode','password'=>'password','tel_private'=>'tel_private','town'=>'town','tel_office'=>'tel_office','mobile'=>'mobile','fax'=>'fax','email'=>'email','sallery'=>'sallery','satz'=>'satz','satz_team'=>'satz_team','status'=>'status','gender'=>'gender','vendor_account'=>'vendor_account','week_days'=>'week_days','user_type'=>'user_type','case_accompany'=>'case_accompany','fester'=>'fester','user_role'=>'user_role','mod_check'=>'mod_check','bic'=>'bic','iban'=>'iban','orange_login_type'=>'orange_login_type');
	
	private $User_GridField_array	=	array('GID'=>'id', 'FName'=>'uname','last_name'=>'last_name','UName'=>'email','RoleName'=>'role_name','Status'=>'status','fester'=>'fester','mod_check'=>'mod_check');
	private $User_GridTitle_array	=	array('FName'=>'First name','last_name'=>'last_name','UName'=>'Email','RoleName'=>'Role Name','Status'=>'Status','fester'=>'fester','mod_check'=>'mod_check');
	private $User_Edit_array		=	array('GID'=>'id','first_name'=>'first_name', 'last_name'=>'last_name', 'address'=>'address','postcode'=>'postcode','password'=>'password','tel_private'=>'tel_private','town'=>'town','tel_office'=>'tel_office','mobile'=>'mobile','fax'=>'fax','email'=>'email','sallery'=>'sallery','satz'=>'satz','satz_team'=>'satz_team','status'=>'status','gender'=>'gender','vendor_account'=>'vendor_account','week_days'=>'week_days','user_type'=>'user_type','case_accompany'=>'case_accompany','createdAt' => 'created_at', 'updatedAt' => 'updated_at','fester'=>'fester','user_role'=>'user_role','bic'=>'bic','iban'=>'iban','orange_login_type'=>'orange_login_type','mod_check'=>'mod_check');

	public function getDBFields($input)
	{
		foreach($input as $key=>$value)
		{
			$key1				=	(array_key_exists($key, $this->User_DbField_array)  && $this->User_DbField_array[$key])?$this->User_DbField_array[$key]:$key;
			$field_array[$key1]	=	$value;
		}
		
		return $field_array;
	}
	
	public function list(Request $request)
	{
		
		$Query				=	User::query()->leftJoin('user_roles','users.user_role', '=', 'user_roles.id');//->whereIn('status',(0,1));
		
		$Query->whereIn('users.status', array('0','1'));

		$request['UName']	=	trim($request['UName']);
		if($request['UName'])
		{
			$Query->where('email', 'LIKE', "%{$request['UName']}%");
		}
		$request['FName']	=	trim($request['FName']);
		if($request['FName'])
		{
			$Query->where('first_name', 'LIKE', "%{$request['FName']}%");
		}
		
		$request['SName']	=	trim($request['SName']);
		if($request['SName'])
		{
			$Query->where('last_name', 'LIKE', "%{$request['SName']}%");
		}
		$request['fester']	=	trim($request['fester']);
		if($request['fester'])
		{
			$Query->where('fester', 'LIKE', "%{$request['fester']}%");
		}
		$request['mod_check']	=	trim($request['mod_check']);
		if($request['mod_check'] == "all")
		{
			$Query->whereIn('mod_check',array('0','1'));
		}else {
			$Query->where('mod_check', "{$request['mod_check']}");

		}
		
		
		$total_data				=	$Query->get(DB::raw('count(users.id) as count_records'));
		
		// $reorder_by			=	$request['OrderBy'];
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		
		
		$request['OrderBy']		=	array_key_exists($request['OrderBy'], $this->User_DbField_array) ? $this->User_DbField_array[$request['OrderBy']] : 'users.id';
		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('last_name', 'asc');
			$Query->orderBy('first_name', 'asc');
			$Query->orderBy('email', 'asc');
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		// $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
		// $Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
		$Query->selectRaw('users.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname,
		if(users.user_type=1,\'Admin\',IFNULL(user_roles.role_name,\'Benutzer\')) as role_name,if(users.fester=2,\'Fester Mitarbeiter\',\'Freier Mitarbeiter\') as fester,if(users.mod_check=0,\'Pflege\',\'Integration\') as mod_check');
		// Get the results and return them.
		$data_array									=	$Query->get();
		
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		
		foreach($data_array as $k1=>$data)
		{
			foreach($this->User_GridField_array as $grd_field=>$db_field)
			{
				if($db_field=='user_type')
				{
					switch($data[$db_field])
					{
						case 1: $data[$db_field]='Admin'; break;
						case 2: $data[$db_field]='Superadmin'; break;
						default: $data[$db_field]='User'; break;
					}
				}
				else
				{
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}
			}		
			$row_count++;
		}
		
		$grid['title']			=	$this->User_GridTitle_array;
		$grid['data']			=	$grid_data;
		$grid['total_records']	=	$total_data[0]['count_records'];
		
		return $grid;
		
	}

	public function checkEmail(Request $request){
		
		$request['user_status']	=	trim($request['user_status']);
		$userEml = 	User::where('email', $request['email'])->whereIn('status',array('0','1'));
		if(isset($request['user_id']) && $request['user_id'] > 0)
		{
			$userEml->where('id','<>',$request['user_id']);
		}
		$userEml->selectRaw('users.*');
        $users_data = $userEml->distinct()->get();
		$activeCount = 0;
		$inactiveCount = 0;
		if ($users_data && (count($users_data) >0) ){
			foreach ($users_data as $u=>$user_val){
				$u_status = $user_val->status;
				if($u_status == '1'){
                  	$activeCount++;
				}else if($u_status == '0'){
					$inactiveCount++;
				}
			}
			if((count($users_data) == 1) && ($u_status != $request['user_status'])){
				return response()->json([
					'message' => 'success','email_present'=> 0
				], 200);
			}else if($activeCount >= 1 && $inactiveCount == 0 && $request['user_status'] == 1){
				return response()->json([
					'message' => 'success','email_present'=> 1
				], 200);
			}else if($activeCount >= 1 && $inactiveCount >= 1){
				return response()->json([
					'message' => 'success','email_present'=> 2
				], 200);
			}else if($activeCount == 0 && $inactiveCount >= 1){
				return response()->json([
					'message' => 'success','email_present'=> 2
				], 200);
			}else{
				return response()->json([
					'message' => 'success','email_present'=> 0
				], 200);
			}
		}else{
			return response()->json([
				'message' => 'success','email_present'=> 0
			], 200);
		}
	}

    public function save(Request $request){
		$input 					= 	$request->all();
		$validfields_array		=	[
										'first_name' => 'required|string|max:255',
										//'email' => 'required|string|email|max:255',										
									];
		
		$validator 				= 	Validator::make($input, $validfields_array);
		if($validator->fails())
		{
			return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
		}
		$field_array			=	$this->getDBFields($input);
		try 
		{
			//deactivate the existing user 
			if(isset($input['del_existing_email']) && $input['del_existing_email'] == 1){
				$Query = DB::table('users');
				$Query->where('email', $input['email']);  // find your user by their email
				if(array_key_exists('GID', $input) && $input['GID'])
				{
					$Query->where('id','<>' ,$input['GID']);
				}
				//$Query->limit(1);  // optional - to ensure only one record is updated.
				$Query->update(array('status' => '0')); 
		    }

			if(array_key_exists('GID', $input) && $input['GID'])
			{
				$user 				= 	User::find($input['GID']);

				foreach($input as $key=>$val)
				{
					if(array_key_exists($key, $this->User_DbField_array) && isset($this->User_DbField_array[$key]))
					{
						$user->{$this->User_DbField_array[$key]} 	=	$val;
					}
				}
				if($input['user_type'] == 1){
					$user->user_role = 0;
				}
				$user->updated_by = Auth::id();
				$user->save();
				$msg	=	'UPDATED';
				$sal_details = $input['sal_details'];
				$sal_details = json_decode($sal_details, true);
				if (is_array($sal_details) || is_object($sal_details))
				{
					$userDel = Rate::where('main_id', $user->id);
                    $userDel->delete();
					foreach($sal_details as $mKey=>$mVal){
						if(!empty($mVal['date_from_p'])){
							if(empty($mVal['date_till_p'])){
								$mVal['date_till_p'] = null;
							}
							if($mVal['date_till_p'] == 'Invalid date' || $mVal['date_till_p'] == 'null'){
								$mVal['date_till_p'] = null;
							}
							$SalData_array = array();
							$SalData_array['main_id']=$user->id;
							$SalData_array['valid_from']=$mVal['date_from_p'];
							$SalData_array['valid_till']=$mVal['date_till_p'];
							$SalData_array['rate_val']=$mVal['sallery'];
							$SalData_array['km_judge']= 0;
							$SalData_array['rate_for']=1;
							$SalData_array['modified_by']=1;
							$SalData_array['created_by']=1;
							$mab = Rate::create($SalData_array);
						}
					}
			    }
				$unb_km_details = $input['unb_km_details'];
				$unb_km_details = json_decode($unb_km_details, true);
				if (is_array($unb_km_details) || is_object($unb_km_details))
				{
					$userDel = UnbkmData::where('user_id', $user->id);
                    $userDel->delete();
					foreach($unb_km_details as $mKey=>$mVal){
						if(!empty($mVal['unb_date_from_p'])){
							if(empty($mVal['unb_date_till_p'])){
								$mVal['unb_date_till_p'] = null;
							}
							if($mVal['unb_date_till_p'] == 'Invalid date' || $mVal['unb_date_till_p'] == 'null'){
								$mVal['unb_date_till_p'] = null;
							}
							$UnbData_array = array();
							$UnbData_array['user_id']=$user->id;
							$UnbData_array['unb_date_from']=$mVal['unb_date_from_p'];
							$UnbData_array['unb_date_till']=$mVal['unb_date_till_p'];
							$UnbData_array['unb_km']=$mVal['unb_km'];
							$UnbData_array['admin_id']=Auth::id();
							$mab = UnbkmData::create($UnbData_array);
						}
					}
			    }
				$Wochenstd_details = $input['Wochenstd_details'];
				$Wochenstd_details = json_decode($Wochenstd_details, true);
				if (is_array($Wochenstd_details) || is_object($Wochenstd_details))
				{

                    $userDel = UserMonthlyData::where('user_id', $user->id);
                    $userDel->where('for_task' , '1');
                    $userDel->delete();
					foreach($Wochenstd_details as $mKey=>$mVal){
						if(!empty($mVal['date_till_hours_p'])){
							$Wochenstd_array = array();
							$Wochenstd_array['user_id']=$user->id;
							$Wochenstd_array['week_hours_user']=$mVal['week_hours_user'];
							$Wochenstd_array['year_holiday_user']= 0;
							$Wochenstd_array['date_till']=$mVal['date_till_hours_p'];
							$Wochenstd_array['for_task']=1;
							$mab = UserMonthlyData::create($Wochenstd_array);
						}
					}
			    }
				$Urlaubstage_details = $input['Urlaubstage_details'];
				$Urlaubstage_details = json_decode($Urlaubstage_details, true);
				if (is_array($Urlaubstage_details) || is_object($Urlaubstage_details))
				{
                    $userDel = UserMonthlyData::where('user_id', $user->id);
                    $userDel->where('for_task' , '2');
                    $userDel->delete();
					foreach($Urlaubstage_details as $mKey=>$mVal){
						if(!empty($mVal['date_till_year_p'])){
							$Urlaubstage_array = array();
							$Urlaubstage_array['user_id']=$user->id;
							$Urlaubstage_array['week_hours_user']= 0;
							$Urlaubstage_array['year_holiday_user']=$mVal['year_holiday_user'];
							$Urlaubstage_array['date_till']=$mVal['date_till_year_p'];
							$Urlaubstage_array['for_task']=2;
							$mab = UserMonthlyData::create($Urlaubstage_array);
						}
					}
			    }
			}
			else
			{
				$field_array['password'] 	= 	Hash::make($input['password']);
				$field_array['created_by'] 	= 	Auth::id();
				$field_array['updated_by'] 	= 	Auth::id();
				$user 					= 	User::create($field_array);	
				$this->set_pwd_request($user->email);			
				$msg	=	'CREATED';
				$sal_details = $input['sal_details'];
				$sal_details = json_decode($sal_details, true);
				if (is_array($sal_details) || is_object($sal_details))
				{
					foreach($sal_details as $mKey=>$mVal){
						if(!empty($mVal['date_from_p'])){
							if(empty($mVal['date_till_p'])){
								$mVal['date_till_p'] = null;
							}
							if($mVal['date_till_p'] == 'Invalid date' || $mVal['date_till_p'] == 'null'){
								$mVal['date_till_p'] = null;
							}
							$SalData_array = array();
							$SalData_array['main_id']=$user->id;
							$SalData_array['valid_from']=$mVal['date_from_p'];
							$SalData_array['valid_till']=$mVal['date_till_p'];
							$SalData_array['rate_val']=$mVal['sallery'];
							$SalData_array['km_judge']= 0;
							$SalData_array['rate_for']=1;
							$SalData_array['modified_by']=1;
							$SalData_array['created_by']=1;
							$mab = Rate::create($SalData_array);
						}
					}
			    }
				$unb_km_details = $input['unb_km_details'];
				$unb_km_details = json_decode($unb_km_details, true);
				if (is_array($unb_km_details) || is_object($unb_km_details))
				{
					foreach($unb_km_details as $mKey=>$mVal){
						if(!empty($mVal['unb_date_from_p'])){
							if(empty($mVal['unb_date_till_p'])){
								$mVal['unb_date_till_p'] = null;
							}
							if($mVal['unb_date_till_p'] == 'Invalid date' || $mVal['unb_date_till_p'] == 'null'){
								$mVal['unb_date_till_p'] = null;
							}
							$UnbData_array = array();
							$UnbData_array['user_id']=$user->id;
							$UnbData_array['unb_date_from']=$mVal['unb_date_from_p'];
							$UnbData_array['unb_date_till']=$mVal['unb_date_till_p'];
							$UnbData_array['unb_km']=$mVal['unb_km'];
							$UnbData_array['admin_id']=Auth::id();
							$mab = UnbkmData::create($UnbData_array);
						}
					}
			    }
				$Wochenstd_details = $input['Wochenstd_details'];
				$Wochenstd_details = json_decode($Wochenstd_details, true);
				if (is_array($Wochenstd_details) || is_object($Wochenstd_details))
				{
					foreach($Wochenstd_details as $mKey=>$mVal){
						if(!empty($mVal['date_till_hours_p'])){
							$Wochenstd_array = array();
							$Wochenstd_array['user_id']=$user->id;
							$Wochenstd_array['week_hours_user']=$mVal['week_hours_user'];
							$Wochenstd_array['year_holiday_user']= 0;
							$Wochenstd_array['date_till']=$mVal['date_till_hours_p'];
							$Wochenstd_array['for_task']= 1;
							$mab = UserMonthlyData::create($Wochenstd_array);
						}
					}
			    }
				$Urlaubstage_details = $input['Urlaubstage_details'];
				$Urlaubstage_details = json_decode($Urlaubstage_details, true);
				if (is_array($Urlaubstage_details) || is_object($Urlaubstage_details))
				{
					foreach($Urlaubstage_details as $mKey=>$mVal){
						if(!empty($mVal['date_till_year_p'])){
							$Urlaubstage_array = array();
							$Urlaubstage_array['user_id']=$user->id;
							$Urlaubstage_array['week_hours_user']= 0;
							$Urlaubstage_array['year_holiday_user']=$mVal['year_holiday_user'];
							$Urlaubstage_array['date_till']=$mVal['date_till_year_p'];
							$Urlaubstage_array['for_task']= 2;
							$mab = UserMonthlyData::create($Urlaubstage_array);
						}
					}
			    }
			}
			return response()->json(['GID' => $user->id, 'message' => $msg], 201);
			
        } 
		// catch (\Exception $e) 
		// {
			
		// 	if(strpos($e->errorInfo[2], 'Duplicate entry') !== false)
		// 	{
		// 		return response()->json(['message' => 'Error:','errors' => 'Something went wrong! E-mail already exists!!'], 409);
		// 	}
		// 	else
		// 	{
		// 		return response()->json(['message' => 'Error:','errors' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		// 	}
        // }
		catch (\Exception $e) 
		{
			
			
				return response()->json(['message' => 'Error:','errors' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
        }
	}
	public function addnew()
    {
		$view_data = NULL;
		$c=0;
		foreach ($this->userTypeOptionsArray as $key=>$value){
			$view_data['allTypes'][$c] = ['value' => $key, 'label' => $value];
			$c++;
		}
		return $view_data;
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
				list($msg,$id) = User::delete_model($input['GID']);
			}
			return response()->json(['GID' => $id, 'message' => $msg], 201);
		}
		catch (\Exception $e) 
		{			
			return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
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


		//$data 					= 	User::find($input['GID']);
		$data 	= User::query()->leftJoin('sallery_data', 
		'users.id', '=', 'sallery_data.user_id')->leftJoin('user_non_billable_km', 
		'users.id', '=', 'user_non_billable_km.user_id')->leftJoin('user_monthly_deta', 
		'users.id', '=', 'user_monthly_deta.user_id')->leftJoin('user_roles', 
		'users.user_role', '=', 'user_roles.id')
		->where("users.id",$input['GID'])->orderBy('sallery_data.date_from', 'asc')->selectRaw('users.*,sallery_data.id as sal_data_id,sallery_data.sallery as sal_data,sallery_data.date_from as sal_date_from,sallery_data.date_till as sal_date_till,user_roles.role_name,user_non_billable_km.id as bill_data_id,user_non_billable_km.unb_km as bill_data,user_non_billable_km.unb_date_from as bill_date_from,user_non_billable_km.unb_date_till as bill_date_till,user_monthly_deta.id as umd_id,user_monthly_deta.week_hours_user as week_hours_user,user_monthly_deta.year_holiday_user as year_holiday_user,user_monthly_deta.date_till as umd_date_till')->get();
		$view_data				=	NULL;
		if($data)
		{	foreach($data as $k1=>$data1)
			{
				foreach($this->User_Edit_array as $grd_field=>$db_field)
				{
					$view_data[$grd_field]	=	$data1[$db_field];
				}
				if(!empty($data1['sal_data'])){
					$view_data['sal_details'][$data1['sal_date_from']]	=	array('sallery'=>$data1['sal_data'],'date_from'=>$data1['sal_date_from'],'date_till'=>$data1['sal_date_till']);
				}
				if(!empty($data1['bill_data'])){
					$view_data['unb_km_details'][$data1['bill_date_from']]	=	array('unb_km'=>$data1['bill_data'],'unb_date_from'=>$data1['bill_date_from'],'unb_date_till'=>$data1['bill_date_till']);
				}
				if(!empty($data1['week_hours_user'])){
					$view_data['Wochenstd_details'][$data1['umd_date_till']]	=	array('week_hours_user'=>$data1['week_hours_user'],'umd_date_till'=>$data1['umd_date_till']);
				}
				if(!empty($data1['year_holiday_user'])){
					$view_data['Urlaubstage_details'][$data1['umd_date_till']]	=	array('year_holiday_user'=>$data1['year_holiday_user'],'umd_date_till'=>$data1['umd_date_till']);
				}
				$view_data['user_role_label']	=	$data1['role_name'];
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
	
	public function logout(Request $request)
	{
		$request->user()->token()->revoke();
		return response()->json([
			'message' => 'Successfully logged out'
		]);
	}
	
	
	public function profile(Request $request)
	{
		
		$path_version		=	(env("REACT_ADMIN_APP_VERSION"))?env("REACT_ADMIN_APP_VERSION")."/":"";
	
		$user					=	$request->user();
		$profile_data['GID']	=	$user->id;
		$profile_data['MCheck']	=	$user->mod_check;
		$profile_data['FName']	=	$user->first_name;
		$profile_data['SName']	=	$user->last_name;
		$profile_data['Email']	=	$user->email;
		$profile_data['PwdSet']	=	$user->pwd_set;
		$profile_data['Utype']	=	$user->user_type;
		
		
		$module_links			=	array();
		
		if($user->user_type > 0)
		{
			//$usermodules_arr			=	($user->user_type==1)?Module::all():$user->modules;
			$profile_data['AccessType']	=	($user->user_type == 1)?'SuperAdmin':'User';
			$user_type = $user->user_type;
			$role_id = $user->user_role;
            $module_links = $this->get_module_list($request, $role_id, $user_type);
		//    mail('module_links', 'module_links', print_r($module_links, 1));
			$profile_data['Modules']		=	$module_links;
		}
		else	#front end user
		{
			$profile_data['AccessType']	=	'FrontEnd';
		}
		
		return $profile_data;
	}
	
	
	public function set_pwd_request($email)
	{
		$user 			= 	User::where('email', $email)->first();
        if (!$user)			
		{
            return response()->json([
                'message' => 'We have e-mailed your password reset link!'
            ]);
		}
		
		$passwordReset 	= 	PasswordReset::updateOrCreate(
															['email' => $user->email],
															[
																'email' => $user->email,
																'token' => Str::random(60)
															 ]
														);
        if ($user && $passwordReset)
		{
            $user->notify(
                new PasswordSetRequest($passwordReset->token, $user->email, $user->first_name.' '.$user->last_name)
            );
		}
	}

	
	public function usersDrp(Request $request)
	{
		return User::usersForDropdown();
	}
    
	public function userDropDownList(Request $request)
	{
		$Query = User::where('users.status', 1);

		if($request['case_accompany'])
		{
			$Query->where('case_accompany', '=', $request['case_accompany']);
		}
		if($request['fester'])
		{
			$Query->where('fester', '=', $request['fester']);
		}
		if($request['show_user_drop'])
		{
			//$Query->where('user_roles.show_user_drop', '=', $request['show_user_drop']);
		}
		$request['mod_check']	=	trim($request['mod_check']);
		$Query->where('mod_check', '=', $request['mod_check']);
		$Query->orderBy('first_name', 'asc');
		$Query->selectRaw('users.*');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['id']]	=	$data['first_name']." ".$data['last_name'];	
		}
		
		return $dropdown_data;
		
	}

	public function userRoleDropDownList(Request $request)
	{
		$Query = User::join('user_roles','users.user_type', '=', 'user_roles.id')->where('users.status', 1);

		if($request['case_accompany'])
		{
			$Query->where('case_accompany', '=', $request['case_accompany']);
		}
		if($request['fester'])
		{
			$Query->where('fester', '=', $request['fester']);
		}
		if($request['show_user_drop'])
		{
			$Query->where('user_roles.show_user_drop', '=', $request['show_user_drop']);
		}
		$Query->orderBy('first_name', 'asc');
		$Query->selectRaw('users.*');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['id']]	=	$data['first_name']." ".$data['last_name'];	
		}
		
		return $dropdown_data;
		
	}

	public function get_module_list(Request $request,$role_id = 0,$user_type = 0){
		$dropdown_data = $request->user()->get_module_list($request,$role_id,$user_type);
		return $dropdown_data;
	}
}