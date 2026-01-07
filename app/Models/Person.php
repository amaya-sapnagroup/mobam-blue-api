<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    use HasFactory;

    protected $table = 'persons';

    protected $fillable = [
        'surname', 'first_name', 'parents', 'organisation', 'description', 'dob', 'address', 'postcode', 'town', 'telprivat', 'teloffice', 'mobile', 'fax', 'email', 'comments', 'mother', 'case_id', 'created_by', 'updated_by',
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

            return ['DELETED', $data->id];
        } else {
            return ['Could not find.'];
        }
    }
}
