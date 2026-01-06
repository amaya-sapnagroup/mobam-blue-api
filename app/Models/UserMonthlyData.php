<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserMonthlyData extends Model
{
    use HasFactory;

    protected $table = 'user_monthly_deta';

    protected $fillable = [
        'user_id', 'week_hours_user', 'year_holiday_user', 'date_till', 'for_task',
    ];
}
