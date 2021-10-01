<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Lumen\Auth\Authorizable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Support\Facades\Hash;
use Illuminate\Notifications\Notifiable;
use Carbon\Carbon;

class User extends Model implements AuthenticatableContract, AuthorizableContract
{
    use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
		'first_name','last_name', 'status','gender','week_days','unterstunden_check','admin_type','username','password','repassword','address','postcode','town','tel_private','tel_office','mobile','fax','email','sallery','satz_team'
        
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        'password',
    ];
	
	
	
	
	public function findForPassport($username)
    {
        $user_obj		=	$this->where('email', $username)->first();
		// echo strtotime(Carbon::now());
		// echo "---".strtotime($user_obj->locked_datetime);
		$lock_time		=	env('REACT_ADMIN_APP_LOGIN_LOCKEDTIME') * 60;
		if(is_object($user_obj))
		{
			if($user_obj->locked=='Y' && ((strtotime(Carbon::now()) - strtotime($user_obj->locked_datetime)) > $lock_time))
			{
				$user_obj->update_login_attempt('SUCCESS');
				$user_obj->locked='N';
			}
			
			if($user_obj->locked!='Y')
			{
				return $user_obj;
			}
			else
			{
				$response_arr			=	array('ERROR'=>'ACCOUNT_IS_LOCKED', 'MSG'=>'Account is locked');
				echo json_encode($response_arr); 
				EXit;
			}
		}
		else
		{			
			$response_arr				=	array('ERROR'=>'LOGIN_FAILED', 'MSG'=>'User is not recognised');
			echo json_encode($response_arr); 
			EXit;
			
		}
		return $user_obj;
    }
	
	
    /**
     * Validate the password of the user for the Passport password grant.
     *
     * @param  string  $password
     * @return bool
     */
    public function validateForPassportPasswordGrant($password)
    {
        $return_val			=	Hash::check($password, $this->password);
		if(!$return_val)
		{
			$this->update_login_attempt();
			$response_arr	=	array('ERROR'=>'LOGIN_FAILED', 'MSG'=>'User is not recognised');
			echo json_encode($response_arr); 
			Exit;
		}
		else
		{
			$this->update_login_attempt('SUCCESS');
		}
		
		return $return_val;
    }
	
	

    /**

     * The modules that belong to the user.

     */

    public function modules()
    {

        return $this->belongsToMany(Module::class, 'users_modules')->withTimestamps()->withPivot('view_perm', 'save_perm', 'delete_perm');

    }
	
	
	public function update_login_attempt($attempt_status='')
	{
		switch($attempt_status)
		{
			
			case 'SUCCESS':
				$this->login_attempts=0;
				$this->locked='N';
			break;
		
			default:
				$this->login_attempts++;
				
				if($this->login_attempts>=env('REACT_ADMIN_APP_LOGIN_MAXATTEMPT'))
				{
					$this->locked='Y';
					$this->locked_datetime=Carbon::now();
				}			
			break;
		
		}
		
		
		$this->save();
	}
}
