<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JudgeMonthlyData extends Model
{
    use HasFactory;

    protected $table = 'judge_monthly_deta';

    protected $fillable = [
        'user_id', 'date_from', 'judge', 'judgeAsd', 'admin_id',
    ];
}
