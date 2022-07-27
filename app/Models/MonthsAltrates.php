<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthsAltrates extends Model
{
    
    protected $table = 'months_altrates';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'case_id', 'month_year'
    ];



   
    
}
