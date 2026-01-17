<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HourRateMonthlyData extends Model
{
    use HasFactory;

    protected $table = 'hour_rate_monthly_deta';

    protected $fillable = [
        'user_id', 'date_from', 'user_name', 'hourly_rate', 'admin_id',
    ];
}
