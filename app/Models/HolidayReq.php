<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\AdminHelper;

// class SickDay extends Model implements AuthenticatableContract, AuthorizableContract
class HolidayReq extends Model
{
    
    use SoftDeletes;
	protected $table = 'holiday_reqs';
	protected $fillable = [
        'user_id', 'approved','from_date','to_date','first_half','last_half','total_days','type','created_by','updated_by'
        // 'user_id','from_date','to_date','first_half','last_half'

    ];
    public $timestamps = true;

    public static function boot()
    {
        parent::boot();
        
        static::creating(function($model){
            $model->created_by = auth()->id();
        });

        static::saving(function ($model){
            $model->updated_by = auth()->id();
        });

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

    public static function delete_model($id){
        $data 					= 	self::find($id);
        if ($data){
            $data->status		=	2;
            $data->deleted_by	=	auth()->id();
            $data->save();
            $data->delete();
            return array('DELETED',$data->id);
        }else{
            return array('Could not find user role.');
        }
    }
}