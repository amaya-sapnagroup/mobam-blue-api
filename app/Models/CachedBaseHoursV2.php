<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CachedBaseHoursV2 extends Model
{
    
	protected $table = 'cached_base_hours_v2';
	protected $fillable = [
        'month_year','user_id','judge_id','base_hours','base_hours_type','mod_check'
    ];


}