<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\PasswordReset;
use App\Models\SalleryData;
use App\Models\Module;
use Validator;
use Illuminate\Support\Str;
use App\Notifications\PasswordSetRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Helpers\AdminHelper;
use App\Notifications\PasswordResetRequest;

class UsersController extends Controller
{
	
	private $User_DbField_array		=	array('first_name'=>'first_name', 'last_name'=>'last_name', 'address'=>'address','postcode'=>'postcode','password'=>'password','tel_private'=>'tel_private','town'=>'town','tel_office'=>'tel_office','mobile'=>'mobile','fax'=>'fax','email'=>'email','sallery'=>'sallery','satz_team'=>'satz_team','status'=>'status','gender'=>'gender','week_days'=>'week_days','user_type'=>'user_type','case_accompany'=>'case_accompany','fester'=>'fester','user_role'=>'user_role');
	
	private $User_GridField_array	=	array('GID'=>'id', 'FName'=>'uname','last_name'=>'last_name','UName'=>'email','Status'=>'status');
	private $User_GridTitle_array	=	array('FName'=>'First name','last_name'=>'last_name','UName'=>'Email','Status'=>'Status');
	private $User_Edit_array		=	array('GID'=>'id','first_name'=>'first_name', 'last_name'=>'last_name', 'address'=>'address','postcode'=>'postcode','password'=>'password','tel_private'=>'tel_private','town'=>'town','tel_office'=>'tel_office','mobile'=>'mobile','fax'=>'fax','email'=>'email','sallery'=>'sallery','satz_team'=>'satz_team','status'=>'status','gender'=>'gender','week_days'=>'week_days','user_type'=>'user_type','case_accompany'=>'case_accompany','createdAt' => 'created_at', 'updatedAt' => 'updated_at','fester'=>'fester','user_role'=>'user_role');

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
		
		$Query				=	User::query();//->whereIn('status',(0,1));
		
		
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
		
		
		$total_data				=	$Query->get(DB::raw('count(id) as count_records'));
		
		// $reorder_by			=	$request['OrderBy'];
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
		
		
		$request['OrderBy']		=	array_key_exists($request['OrderBy'], $this->User_DbField_array) ? $this->User_DbField_array[$request['OrderBy']] : 'id';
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
		$page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
		$Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
		$Query->selectRaw('users.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname');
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
				$user->updated_by = Auth::id();
				$user->save();
				$msg	=	'UPDATED';
				$sal_details = $input['sal_details'];
				$sal_details = json_decode($sal_details, true);
				if (is_array($sal_details) || is_object($sal_details))
				{
					$userDel = SalleryData::where('user_id', $user->id);
                    $userDel->delete();
					foreach($sal_details as $mKey=>$mVal){
						if(!empty($mVal['date_from_p'])){
							$SalData_array = array();
							$SalData_array['user_id']=$user->id;
							$SalData_array['date_from']=$mVal['date_from_p'];
							$SalData_array['date_till']=$mVal['date_till_p'];
							$SalData_array['sallery']=$mVal['sallery'];
							$SalData_array['admin_id']=Auth::id();
							$mab = SalleryData::create($SalData_array);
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
							$SalData_array = array();
							$SalData_array['user_id']=$user->id;
							$SalData_array['date_from']=$mVal['date_from_p'];
							$SalData_array['date_till']=$mVal['date_till_p'];
							$SalData_array['sallery']=$mVal['sallery'];
							$SalData_array['admin_id']=Auth::id();
							$mab = SalleryData::create($SalData_array);
						}
					}
			    }
			}
			return response()->json(['GID' => $user->id, 'message' => $msg], 201);
			
        } 
		catch (\Exception $e) 
		{
			
			if(strpos($e->errorInfo[2], 'Duplicate entry') !== false)
			{
				return response()->json(['message' => 'Error:','errors' => 'Something went wrong! E-mail already exists!!'], 409);
			}
			else
			{
				return response()->json(['message' => 'Error:','errors' => 'Something went wrong! Please try again later.'], 409);
			}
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
		'users.id', '=', 'sallery_data.user_id')->leftJoin('user_roles', 
		'users.user_role', '=', 'user_roles.id')
		->where("users.id",$input['GID'])->orderBy('sallery_data.date_from', 'asc')->selectRaw('users.*,sallery_data.id as sal_data_id,sallery_data.sallery as sal_data,sallery_data.date_from as sal_date_from,sallery_data.date_till as sal_date_till,user_roles.role_name')->get();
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
		$profile_data['FName']	=	$user->first_name;
		$profile_data['SName']	=	$user->last_name;
		$profile_data['Email']	=	$user->email;
		$profile_data['PwdSet']	=	$user->pwd_set;
		// $profile_data['Utype']	=	$user->user_type;
		
		
		$module_links			=	array();
		
		/*if($user->user_type>0)
		{
			$usermodules_arr			=	($user->user_type==1)?Module::all():$user->modules;
			$profile_data['AccessType']	=	($user->user_type==1)?'SuperAdmin':'Admin';
			
			foreach($usermodules_arr as $k=>$mod_obj)
			{
				$view_url			=	$path_version.$mod_obj->webpath.'/data/view/*';
				$list_url			=	$path_version.$mod_obj->webpath.'/data/list';
				
				
				
				if ( ($user->user_type==2) || ($mod_obj->pivot->view_perm=='Y' ))
				{			
					$module_links[$mod_obj->webpath]['name']	=	$mod_obj->name;
					$module_links[$mod_obj->webpath]['list']	=	$list_url;
					$module_links[$mod_obj->webpath]['view']	=	str_replace("*", "{GID}", $view_url);
					
					
					
					$save_url			=	$path_version.$mod_obj->webpath.'/data/save';
				
					if ( ($user->user_type==2) || ($mod_obj->pivot->save_perm=='Y') )
					{				
						$module_links[$mod_obj->webpath]['save']	=	$save_url;
					}
					
					$delete_url			=	$path_version.$mod_obj->webpath.'/data/delete/*';
					
					if ( ($user->user_type==2) || ($mod_obj->pivot->delete_perm=='Y') ) 
					{				
						$module_links[$mod_obj->webpath]['delete']	=	str_replace("*", "{GID}", $delete_url);
					}
				}
			}
			
			$profile_data['Modules']		=	$module_links;
		}
		else	#front end user
		{
			$profile_data['AccessType']	=	'FrontEnd';
		}*/
		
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

	public function get_module_list(Request $request){
		if(!empty($request['role_id']) && $request['role_id'] != 'undefined')
		{
			$Query = Module::leftJoin('role_module','modules.id', '=', 'role_module.module_id')->where('status', 1);
			$Query->where('role_module.user_role_id', '=', $request['role_id']);
			$Query->orderBy('order_no', 'asc');
			$Query->selectRaw('modules.*,role_module.read_perm,role_module.create_perm,role_module.delete_perm');
			$data_array		=	$Query->get();
			$dropdown_data	=	array();
			foreach($data_array as $k1=>$data)
			{
				$dropdown_data[$data['id']]	=	array('name'=>$data['name'],'parent_module_id'=>$data['parent_module_id'],'read_perm'=>$data['read_perm'],'create_perm'=>$data['create_perm'],'delete_perm'=>$data['delete_perm']);
			}
		}else{
			$Query = Module::query()->where('status', 1);
			$Query->orderBy('order_no', 'asc');
			$data_array		=	$Query->get();
			$dropdown_data	=	array();
			foreach($data_array as $k1=>$data)
			{
				$dropdown_data[$data['id']]	=	array('name'=>$data['name'],'parent_module_id'=>$data['parent_module_id'],'read_perm'=>0,'create_perm'=>0,'delete_perm'=>0);
			}
		}
		return $dropdown_data;
	}
}
