<?php

namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use App\Helpers\AdminHelper;

class MonthlySallery extends Model
{
    
    protected $table = 'monthly_sallery';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id','month','sallery','satz','month_id'
    ];

   
    
}
