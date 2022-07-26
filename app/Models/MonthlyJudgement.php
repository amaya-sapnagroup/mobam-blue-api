<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthlyJudgement extends Model
{
    
    protected $table = 'monthly_judgement';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'judg_id','month','satz','month_id'
    ];

   
    
}
