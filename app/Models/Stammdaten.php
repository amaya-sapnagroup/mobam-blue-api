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

// class Stammdaten extends Model implements AuthenticatableContract, AuthorizableContract
class Stammdaten extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    // use HasApiTokens, Authenticatable, Authorizable, HasFactory, Notifiable;
    protected $table = 'stammdaten';

    protected $fillable = [
        'case_ref_id', 'case_name', 'postcode', 'address', 'plz', 'km_entry', 'rech_status', 'variable_id', 'km', 'km_non', 'hours', 'hours_non', 'jugendamt_id', 'asd', 'old_status', 'social_worker_id', 'co_worker_id', 'co_worker_id2', 'admin_id', 'status', 'eingestellt_status', 'km_entry_non', 'km_entry', 'stand_der', 'apply_alternate_rates', 'sachkosten', 'stand_der', 'letzter', 'nachster', 'start_date', 'approval_until_date', 'invoice_show_start_date', 'stopped_date', 'status', 'km_charge', 'show_in_km_entry', 'km_hide', 'ignore_kunde', 'created_by', 'updated_by', 'co_worker_id3', 'mod_check', 'sonstiges_note', 'advice1_hide', 'advice2_hide', 'advice3_hide', 'advice1_name', 'advice2_name', 'advice3_name', 'advice1', 'advice2', 'advice3', 'active', 'eingestellt_status_2', 'km_entry_non_2',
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
            $data->status = 2;
            $data->deleted_by = auth()->id();
            $data->save();
            $data->delete();

            return ['DELETED', $data->id];
        } else {
            return ['Could not find .'];
        }
    }
}
