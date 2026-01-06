<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoleModule extends Model
{
    use HasFactory;

    protected $table = 'role_module';

    protected $fillable = [
        'user_role_id', 'module_id', 'read_perm', 'create_perm', 'delete_perm',
    ];
}
