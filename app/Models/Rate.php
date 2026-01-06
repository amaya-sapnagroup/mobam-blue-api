<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rate extends Model
{
    use HasFactory;

    protected $table = 'rates';

    protected $fillable = [
        'valid_from', 'main_id', 'rate_val', 'rate_val_alt', 'rate_for', 'modified_by', 'created_by', 'valid_till', 'created_at',
    ];
}
