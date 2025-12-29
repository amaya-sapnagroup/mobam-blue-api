<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Laravel\Lumen\Auth\Authorizable;
use Laravel\Passport\HasApiTokens;

class Admin extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable, HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $table = 'admin';

    protected $fillable = [
        'first_name', 'last_name', 'username', 'password', 'gender', 'user_work', 'address', 'postcode', 'town',  'tel_private', 'tel_office', 'mobile', 'fax', 'email', 'week_hours', 'year_holiday', 'admin_type', 'active', 'fester', 'team_leader', 'week_days', 'satz', 'sallery', 'message', 'parents', 'post', 'satz_team', 'unterstunden', 'unterstunden_check', 'user_start_holiday', 'user_start_date_show', 'user_start_unter', 'user_unter_date_show', 'no_mis', 'send_email', 'last_login', 'mod_check', 'date_time', 'salt_id', 'old_password', 'expired_password_reset', 'password_expired', 'passwordSetDate', 'login_attempts', 'locked_datetime', 'locked', 'pass_change', 'reset_password', 'is_sha256', 'bic', 'iban', 'vendor_account', 'htpasswd_det', 'check_module_access', 'orange_login_type',
    ];

    public $timestamps = false;
}
