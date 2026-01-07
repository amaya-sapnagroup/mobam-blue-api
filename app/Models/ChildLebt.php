<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Helpers\AdminHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildLebt extends Model
{
    use HasFactory;

    protected $table = 'child_lebt';

    protected $fillable = [
        'child_id', 'parent_id', 'comment', 'created_by', 'updated_by',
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
        $data = self::where('child_id', $id)->get();

        if ($data->isNotEmpty()) {
            foreach ($data as $item) {
                $item->deleted_by = auth()->id();
                $item->delete();
            }

            return ['DELETED', $data->pluck('id')];
        } else {
            return ['Could not find.'];
        }
    }
}
