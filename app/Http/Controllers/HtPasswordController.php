<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Notifications\PasswordResetRequest;
use App\Notifications\PasswordResetSuccess;
use App\Models\User;
use App\Models\HtPassword;
use Illuminate\Support\Facades\DB;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class HtPasswordController extends Controller
{
    private $dbField_array		=	array('password'=>'password', 'send_reminder'=>'send_reminder');

	public function getDBFields($input)
	{
		foreach($input as $key=>$value)
		{
			$key1				=	(array_key_exists($key, $this->dbField_array)  && $this->dbField_array[$key])?$this->dbField_array[$key]:$key;
			$field_array[$key1]	=	$value;
		}
		
		return $field_array;
	}

public function htpass(Request $request)
    {
      

        $input 					= 	$request->all();
		$validfields_array		=	[
									    'new_password' => 'required|string|max:255'
									];
		
		$validator 				= 	Validator::make($input, $validfields_array);

        if($validator->fails()){
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

        $field_array			=	$this->getDBFields($input);
		$oldpass 	= 	Hash::make($input['old_password']);
        $qry = DB::table('htpass')->selectRaw('htpass.password')->first();
		$dboldpass = $qry->password;
		$email	= 	Hash::make($input['Email']);
		$newpass 	= 	Hash::make($input['new_password']);
		$config_main_htpasswd_username = "mobam";
		exec("htpasswd -nmb ".$config_main_htpasswd_username." ".$newpass, $htpasswdDetArr);
	// mail("s","s",print_r($htpasswdDetArr[0],1));
		try 
		{
			if($oldpass == $dboldpass){
					// if($newpass != $email){
								$field_array['password'] 	= 	$newpass;
								$field_array['send_reminder'] 	= 0;
								$htPass = 	HtPassword::create($field_array);	
								$msg	=	'CREATED';
							
							return response()->json(['GID' => $htPass->id,'message' => $msg,'smessage' => __('general_messages.SuccesMessage')], 201);
					// }else{
					// 	$msg	=	'';
					// 	return response()->json(['GID' => $htPass->id,'message' => $msg,'smessage' => 'new password cannot be your email'], 201);

					// }
			
				}else{
				$msg	=	'';
				return response()->json(['GID' => "",'message' => $msg,'smessage' => 'old password do not match'], 201);

			}

        } 
    
		catch (\Exception $e) 
		{			
			return response()->json(['message' => __('general_messages.ErrMessage'),'emessage' => 'Error:'.print_r($e,1),'errors' => 'Something went wrong! Please try again later.'], 409);

		}
    }

	// public function changepass(Request $request)
    // {
      

    //     $input 					= 	$request->all();
	// 	$validfields_array		=	[
	// 								    'new_password' => 'required|string|max:255'
	// 								];
		
	// 	$validator 				= 	Validator::make($input, $validfields_array);

    //     if($validator->fails()){
    //         return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
    //     }

    //     $field_array			=	$this->getDBFields($input);
	// 	$oldpass 	= 	Hash::make($input['old_password']);
    //     $qry = DB::table('htpass')->selectRaw('htpass.password')->first();
	// 	$dboldpass = $qry->password;
	// 	$email	= 	Hash::make($input['Email']);
	// 	$newpass 	= 	Hash::make($input['new_password']);
	// 	$config_main_htpasswd_username = "mobam";
	// 	exec("htpasswd -nmb ".$config_main_htpasswd_username." ".$newpass, $htpasswdDetArr);
	// // mail("s","s",print_r($htpasswdDetArr[0],1));
	// 	try 
	// 	{
	// 		if($oldpass == $dboldpass){
	// 				// if($newpass != $email){
	// 							$field_array['password'] 	= 	$newpass;
	// 							$field_array['send_reminder'] 	= 0;
	// 							// $htPass = 	HtPassword::create($field_array);	
	// 							$msg	=	'CREATED';
							
	// 						return response()->json(['GID' => $htPass->id,'message' => $msg,'smessage' => __('general_messages.SuccesMessage')], 201);
	// 				// }else{
	// 				// 	$msg	=	'';
	// 				// 	return response()->json(['GID' => $htPass->id,'message' => $msg,'smessage' => 'new password cannot be your email'], 201);

	// 				// }
			
	// 			}else{
	// 			$msg	=	'';
	// 			return response()->json(['GID' => "",'message' => $msg,'smessage' => 'old password do not match'], 201);

	// 		}

    //     } 
    
	// 	catch (\Exception $e) 
	// 	{			
	// 		return response()->json(['message' => __('general_messages.ErrMessage'),'emessage' => 'Error:'.print_r($e,1),'errors' => 'Something went wrong! Please try again later.'], 409);

	// 	}
    // }
}
