<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class UserBackUpHolidays extends Model
{
    
    protected $table = 'user_back_up_holidays';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'holiday_left', 'date'
    ];

    
}
