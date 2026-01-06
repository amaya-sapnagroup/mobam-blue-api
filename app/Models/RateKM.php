<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RateKM extends Model
{
    use HasFactory;

    protected $table = 'rates_km';

    protected $fillable = [
        'valid_from', 'main_id', 'rate_val', 'rate_for', 'modified_by', 'created_by',
    ];
}
