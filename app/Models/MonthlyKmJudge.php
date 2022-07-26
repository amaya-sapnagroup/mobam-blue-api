<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthlyKmJudge extends Model
{
    
    protected $table = 'monthly_km_judge';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'judg_id','month','km','month_id'
    ];

   
    
}
