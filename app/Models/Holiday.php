<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    protected $table = 'bank_holiday';

    protected $fillable = [
        'event', 'holiday', 'half_day', 'yearly',
    ];
}
