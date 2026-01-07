<?php

namespace App\Models;

use App\Helpers\AdminHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUpload extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $table = 'file_uploads';

    protected $fillable = [
        'src_id', 'src_table', 'upload_type', 'dir_path', 'filename', 'file_type', 'file_size', 'order_no', 'slot_no', 'module_name', 'status', 'created_by', 'created_at', 'updated_by', 'file_hash_id', 'uname', 'caption', 'alt_text',
    ];

    public $timestamps = true;

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = auth()->id();
            $model->file_hash_id = (string) Str::uuid();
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

    public function getImportStartedAtAttribute($value)
    {
        return ($value) ? AdminHelper::uk_date($value) : '';
    }

    public function getImportEndedAtAttribute($value)
    {
        return ($value) ? AdminHelper::uk_date($value) : '';
    }

    // public static function delete_model($id){
    //     $data 					= 	self::find($id);
    //     if ($data){
    //         $data->status		=	2;
    //         $data->deleted_by	=	auth()->id();
    //         $data->save();
    //         $data->delete();
    //         return array('DELETED',$data->id);
    //     }else{
    //         return array('Could not find record');
    //     }
    // }

    public static function delete_model($id)
    {
        $data = self::find($id);
        if ($data) {
            $data->status = 2;
            $data->deleted_by = auth()->id();
            $data->save();
            $data->delete();
            $path = storage_path().'/app/'.$data['dir_path'];
            if (File::exists($path)) {
                unlink($path);
            }

            return ['DELETED', $data->id];
        } else {
            return ['Could not find .'];
        }
    }

    public static function set_file_for_import($input)
    {
        $err_msg = '';

        if ((isset($input)) && array_key_exists('token', $input) && $input['token']) {
            // lets check if this token is valid
            $fileuploaded = FileUpload::query()->where('file_hash_id', '=', $input['token'])->first();
            if (! $fileuploaded) {
                $err_msg = 'Invalid token. File cannot be imported';
            } elseif ($fileuploaded->imported == 1) {
                $err_msg = 'File already imported';
            } elseif ($fileuploaded->imported == 3) {
                $err_msg = 'File import is running';
            } else {
                $filepath = $fileuploaded->dir_path;
            }
        } else {
            $err_msg = 'Invalid token.. File cannot be imported';
        }

        if ($err_msg != '') {
            return response()->json([
                'message' => $err_msg,
                'error' => 'SET_FOR_IMPORT_FAILED',
            ]);
        }

        if ((isset($filepath)) && (Storage::exists($filepath))) {
            // set for import in fileuploads
            $fileupdated = FileUpload::where('id', '=', $fileuploaded->id)->where('imported', '=', '0')->update(['imported' => 2]);
            if ($fileupdated) {
                return response()->json([
                    'message' => 'SET_FOR_IMPORT_SUCCESS',
                ]);
            } else {
                return response()->json([
                    'message' => 'Could not set for import.',
                    'error' => 'SET_FOR_IMPORT_FAILED',
                ]);
            }
        } else {
            return response()->json([
                'message' => 'File was not present.',
                'error' => 'SET_FOR_IMPORT_FAILED',
            ]);
        }

    }

    public static function status_list($module_name)
    {
        $GridField_array = ['GID' => 'id', 'Filename' => 'filename', 'Status' => 'imported', 'CreatedOn' => 'created_at', 'ImportedRows' => 'last_row_imported', 'ImportedStarteDate' => 'import_started_at', 'ImportedEndedDate' => 'import_ended_at'];

        $Query = FileUpload::query()->where('status', '=', 1)->where('module_name', '=', $module_name); // ->where('deleted_at', NULL);

        /*$request['Email']	=	trim($request['Email']);
        if($request['Email'])
        {
            $Query->where('email', 'LIKE', "{$request['Email']}%");
        }*/

        $total_data = $Query->get(DB::raw('count(id) as count_records'));

        $Query->orderBy('created_at', 'desc');

        // Get the results and return them.
        $data_array = $Query->get();

        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            foreach ($GridField_array as $grd_field => $db_field) {
                if (($db_field == 'created_at') || ($db_field == 'import_started_at') || ($db_field == 'import_ended_at')) {
                    $grid_data[$row_count][$grd_field] = str_replace('on', '', $data[$db_field]);
                } elseif ($db_field == 'last_row_imported') {
                    $grid_data[$row_count][$grd_field] = ($data[$db_field]) ? (int) ($data[$db_field] - 1) : 0;
                } else {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            }
            $row_count++;
        }

        // $grid['title']			=	array('Filename'=>'First name', 'SName'=>'Last name', 'Status'=>'Status');
        $grid['data'] = $grid_data;
        $grid['total_records'] = $total_data[0]['count_records'];

        return $grid;
    }
}
