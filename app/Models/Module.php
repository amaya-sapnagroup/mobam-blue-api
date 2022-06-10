<?php

 

namespace App\Models;

 

use Illuminate\Database\Eloquent\Model;

 

class Module extends Model

{

    /**

     * The users that belong to the module.

     */

    /*public function users()

    {

        return $this->belongsToMany(User::class, 'users_modules')->withTimestamps()->withPivot('view_perm', 'save_perm', 'delete_perm');

    }*/

}