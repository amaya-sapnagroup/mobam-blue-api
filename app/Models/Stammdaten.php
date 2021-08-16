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

class Stammdaten extends Model implements AuthenticatableContract, AuthorizableContract
{
    use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
	 protected $table = 'stammdaten';
	 protected $fillable = [
        'case_ref_id', 'case_name','postcode','address','plz','km_entry','rech_status','variable_id','km','km_non','hours','hours_non','jugendamt_id','asd','social_worker_id','co_worker_id','co_worker_id2','admin_id','status','eingestellt_status','km_entry_non','km_entry','stand_der','apply_alternate_rates','sachkosten','stand_der','letzter','nachster','start_date','approval_until_date','invoice_show_start_date','stopped_date','status','km_charge','show_in_km_entry','km_hide','ignore_kunde'
    ];
}