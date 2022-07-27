<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthlyCaseIgnorekunde extends Model
{
    
    protected $table = 'monthly_case_ignorekunde';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'case_id', 'month', 'month_id', 'ignore_kunde'
    ];



   
    
}
