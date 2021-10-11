<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\PasswordReset;
use App\Models\Module;
use Validator;
use Illuminate\Support\Str;
use App\Notifications\PasswordSetRequest;
use App\Notifications\PasswordResetRequest;
use Illuminate\Support\Facades\DB;
//
class UsersController extends Controller
{
	
	private $User_DbField_array		=	array('FName'=>'first_name', 'SName'=>'last_name', 'Email'=>'email', 'Password'=>'password', 'UType'=>'user_type', 'GID'=>'id');
	// private $User_GridField_array	=	array('GID'=>'id', 'FName'=>'first_name', 'SName'=>'last_name', 'Email'=>'email',  'UType'=>'user_type', 'CreatedDate'=>'created_at', 'UpdatedDate'=>'updated_at');
	private $User_GridField_array	=	array('GID'=>'id', 'FName'=>'first_name', 'SName'=>'last_name', 'Email'=>'email',  'UType'=>'user_type', 'Status'=>'status');
	private $User_GridTitle_array	=	array('FName'=>'First name', 'SName'=>'Last name', 'Email'=>'E-mail',  'UType'=>'User type', 'Status'=>'Status');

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
		
		$Query				=	User::query();//->where('deleted_at', NULL);
		
		$request['Email']	=	trim($request['Email']);
		if($request['Email'])
		{
			$Query->where('email', 'LIKE', "{$request['Email']}%");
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
		}
		
		$page					=	(is_numeric($request['Page']))? $request['Page'] : 1;
		$page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 10;
		$Query->offset(($page-1) * $page_limit)->limit($page_limit);
		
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

    public function save(Request $request)
    {
		// echo $user = $request->user()->modules;  exit;
		
		$input 					= 	$request->all();
		$validfields_array		=	[
										'FName' => 'required|string|max:255',
										'SName' => 'required|string|max:255',
										'Email' => 'required|string|email|max:255',
									];
		
			// echo "<pre>"; print_r($input);
		/*if(!isset($input['GID']) || !$input['GID'] || ($input['GID'] && isset($input['Password']) && $input['Password']!='') )
		{
			$validfields_array['Password'] = 'required|string|min:6|confirmed';
		}*/
		

		$validator 				= 	Validator::make($input, $validfields_array);
        if($validator->fails())
		{
            return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

        
		
		
		/*if((array_key_exists('Password', $validfields_array) && $validfields_array['Password']) || (!isset($input['GID']) && !$input['GID']))
		{
			$input['Password'] 	= 	Hash::make($input['Password']);
		}*/
		
		
		
		$field_array			=	$this->getDBFields($input);
		
		// echo "<pre>"; print_r($field_array);
		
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
				$user->save();
				
				// return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);
				
				$msg	=	'UPDATED';
			}
			else
			{
				$field_array['password'] 	= 	Hash::make(Str::random(10));
				$user 						= 	User::create($field_array);
				$this->set_pwd_request($user->email);
				$msg	=	'CREATED';
			}
			
			// Modules
			if($user->user_type==1)#only for admin user
			{
				$Modules_array								=	array();
				if(array_key_exists('Modules', $input) && array_key_exists('view', $input['Modules']))
				{
					foreach($input['Modules']['view'] as $module_id=>$view_perm)
					{
						$input['Modules']['edit'][$module_id]		=	($input['Modules']['edit'][$module_id] == 1)? 'Y' : 'N';
						$input['Modules']['delete'][$module_id]		=	($input['Modules']['delete'][$module_id] == 1)? 'Y' : 'N';
						
						$Modules_array[$module_id]					=	array('view_perm'=>'Y', 'save_perm'=>$input['Modules']['edit'][$module_id], 'delete_perm'=>$input['Modules']['delete'][$module_id]);
					}
				}	
				$user->modules()->sync($Modules_array);
			}
			return response()->json(['GID' => $user->id, 'message' => $msg], 201);
			
        } 
		catch (\Exception $e) 
		{
			if(strpos($e->errorInfo[2], 'Duplicate entry') !== false)
			{
				return response()->json(['message' => 'Something went wrong! E-mail already exists!!'], 409);
			}
			else
			{
				return response()->json(['message' => 'Something went wrong! Please try again later.'], 409);
			}
			// return response()->json(print_r($e, 1));
            // return response()->json(['message' => 'Something went wrong! Ensure this E-mail is unique'], 409);
        }
    }  
	
	public function delete(Request $request)
    {
		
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


		$user 					= 	User::find($input['GID']);
		$view_data				=	NULL;
		if($user)
		{
			foreach($this->User_GridField_array as $grd_field=>$db_field)
			{
				$view_data[$grd_field]	=	$user[$db_field];
			}
			
			
			
			if($user->user_type>0)
			{
				$usermodules_arr			=	($user->user_type==2)?Module::all():$user->modules;
				$profile_data['AccessType']	=	($user->user_type==2)?'SuperAdmin':'Admin';
			}
			else	#front end user
			{
				$profile_data['AccessType']	=	'FrontEnd';
			}
			if(is_array($usermodules_arr) && count($usermodules_arr)>0)
			{
				foreach($usermodules_arr as $k=>$mod_obj)
				{					
					if ( ($user->user_type==2) || ($mod_obj->pivot->view_perm=='Y' ))
					{			
						$module_links['view'][$mod_obj->name]		=	'Y';
						if ( ($user->user_type==2) || ($mod_obj->pivot->save_perm=='Y') )
						{
							$module_links['edit'][$mod_obj->name]	=	'Y';
						}
						if ( ($user->user_type==2) || ($mod_obj->pivot->delete_perm=='Y') )
						{
							$module_links['delete'][$mod_obj->name]	=	'Y';
						}
					}
					
				}
				
				$profile_data['Modules']		=	$module_links;
			}
			
			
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
		// $profile_data['Utype']	=	$user->user_type;
		
		
		$module_links			=	array();
		
		if($user->user_type>0)
		{
			$usermodules_arr			=	($user->user_type==2)?Module::all():$user->modules;
			$profile_data['AccessType']	=	($user->user_type==2)?'SuperAdmin':'Admin';
			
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

	public function userDropDownList(Request $request)
	{
		$Query				=	User::where('status', 1);
		$Query->orderBy('first_name', 'asc');
		// Get the results and return them.
		$data_array		=	$Query->get();
		
		$dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data['id']]	=	$data['first_name']." ".$data['last_name'];	
		}
		
		return $dropdown_data;
		
	}
}
