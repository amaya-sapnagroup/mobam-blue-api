<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
// use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\AdminHelper;


class HtPassword extends Model 
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $table = 'htpass_new';
   protected $fillable = [
        'password','send_reminder'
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

    
}
