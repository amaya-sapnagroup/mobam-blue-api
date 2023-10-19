<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Notifications\PasswordResetRequest;
use App\Notifications\PasswordResetSuccess;
use App\Models\User;
use App\Models\PasswordReset;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class PasswordResetController extends Controller
{
    /**
     * Create token password reset
     *
     * @param  [string] email
     * @return [string] message
     */
    public function create(Request $request)
    {
		 $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
        ]);

        if($validator->fails()){
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user)			
		{
            return response()->json([
                'message' => 'We have e-mailed your password reset link!'
            ]);
		}
		
        $passwordReset = PasswordReset::updateOrCreate(
            ['email' => $user->email],
            [
                'email' => $user->email,
                'token' => Str::random(60)
             ]
        );
        if ($user && $passwordReset)
		{
            $user->notify(
                new PasswordResetRequest($passwordReset->token)
                // new PasswordResetRequest($passwordReset->token, $user->first_name.' '.$user->last_name)
            );
		}
        return response()->json([
            'message' => 'We have e-mailed your password reset link!'
        ]);
    }
    /**
     * Find token password reset
     *
     * @param  [string] $token
     * @return [string] message
     * @return [json] passwordReset object
     */
    public function find($token)
    {
        $passwordReset = PasswordReset::where('token', $token)
            ->first();
        if (!$passwordReset)
		{
            return response()->json([
                'message' => 'This password reset token is invalid.'
            ], 200);
		}
        if (Carbon::parse($passwordReset->updated_at)->addMinutes(10080)->isPast()) 
		{
            $passwordReset->delete();
            return response()->json([
                'message' => 'This password reset token is invalid.'
            ], 200);
        }
		return response()->json([
                'message' => 'success'
            ], 200);
    }
     /**
     * Reset password
     *
     * @param  [string] email
     * @param  [string] password
     * @param  [string] password_confirmation
     * @param  [string] token
     * @return [string] message
     * @return [json] user object
     */
    public function reset(Request $request)
    {
		 $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
			'password' => 'required|string|confirmed',
			'token' => 'required|string'
        ]);

        if($validator->fails()){
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }
		
        $passwordReset = PasswordReset::where([
            ['token', $request->token],
            ['email', $request->email]
        ])->first();
        if (!$passwordReset)
            return response()->json([
                'message' => 'Incorrect details!'
            ], 200);
        $user = User::where([
            ['status','1'],
            ['email', $passwordReset->email]
        ])->first();
        if (!$user)
            return response()->json([
                'message' => 'Incorrect details!'
            ], 200);
        $user->password 	= 	Hash::make($request->password);
		$today = Carbon::now()->toDateTimeString();
        $user->passwordSetDate 	= $today;
		if($user->locked=='Y')
		{
			$user->locked	=	'N';
            $user->login_attempts	= 0;
		}

		if($user->pwd_set=='N')
		{
			$user->pwd_set	=	'Y';
		}
		
        $user->save();
        $passwordReset->delete();
        // $user->notify(new PasswordResetSuccess($passwordReset));
        return response()->json($user);
    }
    public function resetLoggedInUserPassword(Request $request)
    {
        $input 					= 	$request->all();

        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
			'new_password' => 'required|string'
			
        ]);

        if($validator->fails()){
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

		$today = Carbon::now()->toDateTimeString();
		$newpass 	= Hash::make($input['new_password']);
        // mail("s","s",print_r($newpass,1));

        $user = User::where('email', $request->email)->first();
        $dbpass = $user->password;
        if (!$user)
            return response()->json([
                'message' => 'Incorrect details!'
            ], 200);
        // $user->password 	= 	Hash::make($request->password);
        // $user->save();
        
        // return response()->json($user);

        if (Hash::check($input['old_password'], $dbpass)){
            DB::table('users')->where('id', $user->id)->update(['password' => $newpass,'passwordSetDate' =>$today]);
            $msg	=	'CREATED';
        
        return response()->json(['GID' => $user->id,'message' => $msg,'smessage' => __('general_messages.SuccesMessage')], 201);
            }else{
                $msg	=	'';
                return response()->json(['GID' => "",'message' => $msg,'vmessage' => __('general_messages.oldPassNotMatchDbPass')], 422);

            }
        
    }


}