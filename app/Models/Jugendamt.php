<?php

namespace App\Models;

// use Illuminate\Auth\Authenticatable;
// use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
// use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
// use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Helpers\AdminHelper;
// use Laravel\Lumen\Auth\Authorizable;
// use Laravel\Passport\HasApiTokens;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Notifications\Notifiable;
// use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// class Jugendamt extends Model implements AuthenticatableContract, AuthorizableContract
class Jugendamt extends Model
{
    // use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
    protected $table = 'jugendamt';

    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'address', 'postcode', 'town', 'tel_office', 'fax', 'comments', 'satz', 'km_judge', 'customer_account', 'name1', 'mod_check', 'created_by', 'updated_by', 'apply_setting', 'percent_judge', 'apply_from', 'apply_till', 'new_layout_from', 'inv_user_initial_from',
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
            $data->active = 2;
            $data->deleted_by = auth()->id();
            $data->save();
            $data->delete();

            return ['DELETED', $data->id];
        } else {
            return ['Could not find.'];

        }
    }
}
