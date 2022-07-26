<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthyJudgeKmselect extends Model
{
    
    protected $table = 'monthy_judge_kmselect';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'judgeId', 'month', 'month_id', 'kmselect'
    ];



   
    
}
