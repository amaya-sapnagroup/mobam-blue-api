<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Lumen\Auth\Authorizable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Notifications\Notifiable;


class Admin extends Model implements AuthenticatableContract, AuthorizableContract
{
    use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
	
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
	protected $table = 'admin';
    protected $fillable = [
		'first_name','last_name', 'email','active','mod_check','gender','user_work', 'address', 'postcode', 'town', 'tel_private', 'tel_office', 'mobile', 'fax', 'week_hours', 'year_holiday', 'admin_type', 'fester', 'week_days', 'satz', 'sallery', 'satz_team', 'unterstunden', 'unterstunden_check', 'user_start_holiday', 'user_start_date_show', 'user_start_unter', 'user_unter_date_show','team_leader','message','no_mis','send_email','date_time','salt_id','old_password','expired_password_reset','password_expired','login_attempts','locked_datetime','locked','pass_change','bic','iban','vendor_account','htpasswd_det','last_login','passwordSetDate'
    ];
	public $timestamps = false;

}