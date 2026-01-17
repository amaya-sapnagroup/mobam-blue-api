<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CaseMonthlyData extends Model
{
    use HasFactory;

    protected $table = 'case_monthly_deta';

    protected $fillable = [
        'user_id', 'month_hours_user', 'date_from', 'date_till', 'case_studen', 'for_task', 'admin_id',
    ];
}
