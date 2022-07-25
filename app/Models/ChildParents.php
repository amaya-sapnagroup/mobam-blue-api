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

class ChildParents extends Model implements AuthenticatableContract, AuthorizableContract
{
    use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
	protected $table = 'child_parents';
	protected $fillable = [
        'child_id','parent_id'
    ];
    
    public static function delete_model($id){
        $data 					= 	self::find($id);
        if ($data){
            //$data->status		=	2;
            //$data->deleted_by	=	auth()->id();
            //$data->save();
            $data->delete();
            return array('DELETED',$data->id);
        }else{
            return array('Could not find.');
        }
    }
}