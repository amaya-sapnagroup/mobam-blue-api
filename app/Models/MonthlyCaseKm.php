<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthlyCaseKm extends Model
{
    
    protected $table = 'monthly_case_km';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'case_id', 'month', 'month_id', 'km_entry', 'show_in_km_entry', 'km_charge'
    ];

    
}
