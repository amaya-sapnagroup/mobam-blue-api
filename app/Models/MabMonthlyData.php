<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MabMonthlyData extends Model
{
    use HasFactory;

    protected $table = 'mab_monthly_deta';

    protected $fillable = [
        'user_id', 'date_from', 'date_till', 'mab', 'admin_id',
    ];
}
