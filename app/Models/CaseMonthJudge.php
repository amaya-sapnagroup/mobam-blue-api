<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class CaseMonthJudge extends Model
{
    
    protected $table = 'case_month_judge';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'case_id','month','judgement','judgement_id','month_id'
    ];

   
    
}
