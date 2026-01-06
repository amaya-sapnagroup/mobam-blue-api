<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tatig extends Model
{
    use HasFactory;

    protected $table = 'tatig';

    protected $fillable = [
        'name', 'judgement_id', 'judgement_name_save',
    ];
}
