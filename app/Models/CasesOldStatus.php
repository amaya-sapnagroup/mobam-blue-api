<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CasesOldStatus extends Model
{
    use HasFactory;

    protected $table = 'cases_old_status';

    protected $fillable = [
        'old_status_title', 'status',
    ];
}
