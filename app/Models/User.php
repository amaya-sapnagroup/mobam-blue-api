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
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\AdminHelper;
use Illuminate\Support\Str;


class User extends Model implements AuthenticatableContract, AuthorizableContract
{
    use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
	
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
		'first_name','last_name', 'status','gender','week_days','user_type','password','address','postcode','town','tel_private','tel_office','mobile','fax','email','sallery','satz_team','case_accompany','created_by','updated_by','fester','user_role'
        
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        'password',
    ];
	public $timestamps = true;
	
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
	public static function delete_model($id){
        $data 					= 	self::find($id);
        if ($data){
            $data->status		=	2;
            $data->deleted_by	=	auth()->id();
            $data->save();
            $data->delete();
            return array('DELETED',$data->id);
        }else{
            return array('Could not find user.');
        }
    }

	public function created_by_user()
    {
        return $this->belongsTo(User::class, 'created_by');        
    }

	public function updated_by_user()
    {
        return $this->belongsTo(User::class, 'updated_by');        
    }

	public function getCreatedAtAttribute($value)
    {
        return AdminHelper::uk_date($value);
    }
	public function getUpdatedAtAttribute($value)
    {
        return AdminHelper::uk_date($value);
    }

	

	public static function usersForDropdown(){
		$Query				=	self::query();//->where('deleted_at', NULL);
		$Query->where('status',1);
		//$Query->where('fake_user','N');
		$Query->where('first_name', '!=', 'XXX');
		$user_id = auth()->id();
		if ($user_id > 0){
			$Query->where('id','<>',$user_id);
		}
		$Query->orderBy('first_name', 'asc');
		$data_array			=	$Query->get();
		$dropdown_data	=	array();

		/*foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$k1]	=	["value" => $data['id'], "label" => $data['first_name']." ".$data['last_name'].( (($data['other_name1'] != '') && ($data['other_name1'] != 'null')) ? ", ".$data['other_name1'] : '').((($data['other_name2'] != '') && ($data['other_name2'] != 'null')) ? ", ".$data['other_name2'] : '').(($data['email'] != '' && $data['fake_user'] != 'Y') ? " (".$data['email'].")" : '')];	
		}
		*/
		return $dropdown_data;
	}


}
