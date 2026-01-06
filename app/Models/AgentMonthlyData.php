<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgentMonthlyData extends Model
{
    use HasFactory;

    protected $table = 'agent_monthly_deta';

    protected $fillable = [
        'user_id', 'date_from', 'agentAsd', 'show_invoice', 'admin_id',
    ];
}
