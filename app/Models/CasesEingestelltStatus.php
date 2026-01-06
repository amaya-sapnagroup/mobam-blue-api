<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CasesEingestelltStatus extends Model
{
    use HasFactory;

    protected $table = 'cases_eingestellt_status';

    protected $fillable = [
        'eingestellt_status_title', 'status',
    ];
}
