<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsersOfficeData extends Model
{
    use HasFactory;

    protected $table = 'users_office_data';

    protected $fillable = [
        'user_id', 'valid_from', 'valid_till', 'office', 'office_label', 'modified_by', 'created_by',
    ];
}
