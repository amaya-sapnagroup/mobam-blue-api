<?php

namespace App\Models;

// use Illuminate\Auth\Authenticatable;
// use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
// use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
// use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Helpers\AdminHelper;
use Illuminate\Database\Eloquent\Model;
// use Laravel\Lumen\Auth\Authorizable;
// use Laravel\Passport\HasApiTokens;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Notifications\Notifiable;
// use Carbon\Carbon;
// use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// class Entrie extends Model implements AuthenticatableContract, AuthorizableContract
class Entrie extends Model
{
    // use SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */

    // use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
    // protected $table = 'variables';
    protected $fillable = [
        'name', 'total_hours', 'drive', 'km', 'km_non', 'hours_non', 'description', 'date', 'entry_type', 'hrs_from', 'mins_from', 'hrs_to', 'mins_to', 'case_id', 'month_year', 'user_id', 'hours', 'total_hours_1', 'bamberg_date', 'entry_judge', 'motivation', 'prognose', 'particular', 'created_by', 'updated_by', 'stunden_option', 'sonstiges', 'mod_check', 'ort_uncheck', 'ort_option', 'method', 'ziel', 'ziel_kein', 'ziel_urla', 'erreicht', 'code_val', 'sonstiges_val', 'method_val',
    ];

    public $timestamps = true;

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->id();
        });

        static::saving(function ($model) {
            $model->updated_by = auth()->id();
        });

    }

    public function created_by_user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by_user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getCreatedAtAttribute($value)
    {
        return AdminHelper::uk_date($value);
    }

    public function getUpdatedAtAttribute($value)
    {
        return AdminHelper::uk_date($value);
    }

    public static function delete_model($id)
    {
        $data = self::find($id);
        if ($data) {
            // $data->status		=	2;
            // $data->deleted_by	=	auth()->id();
            // $data->save();
            $data->delete();

            return ['DELETED', $data->id];
        } else {
            return ['Could not find.'];
        }
    }
}
