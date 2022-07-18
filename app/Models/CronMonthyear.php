<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class CronMonthyear extends Model
{
    
    protected $table = 'cron_monthyear';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
         'month_year', 'status'
    ];



   
    
}
