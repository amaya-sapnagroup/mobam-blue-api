<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Helpers\AdminHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function update_login_attempt($attempt_status = '')
    {
        switch ($attempt_status) {

            case 'SUCCESS':
                $this->login_attempts = 0;
                $this->locked = 'N';
                break;

            default:
                $this->login_attempts++;

                if ($this->login_attempts >= env('REACT_ADMIN_APP_LOGIN_MAXATTEMPT')) {
                    $this->locked = 'Y';
                    $this->locked_datetime = Carbon::now();
                }
                break;

        }

        $this->save();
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
            return ['Could not find user.'];
        }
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

    public static function usersForDropdown()
    {
        $Query = self::query(); // ->where('deleted_at', NULL);
        $Query->where('status', 1);
        // $Query->where('fake_user','N');
        $Query->where('first_name', '!=', 'XXX');
        $user_id = auth()->id();
        if ($user_id > 0) {
            $Query->where('id', '<>', $user_id);
        }
        $Query->orderBy('first_name', 'asc');
        $data_array = $Query->get();
        $dropdown_data = [];

        /*foreach($data_array as $k1=>$data)
        {
            $dropdown_data[$k1]	=	["value" => $data['id'], "label" => $data['first_name']." ".$data['last_name'].( (($data['other_name1'] != '') && ($data['other_name1'] != 'null')) ? ", ".$data['other_name1'] : '').((($data['other_name2'] != '') && ($data['other_name2'] != 'null')) ? ", ".$data['other_name2'] : '').(($data['email'] != '' && $data['fake_user'] != 'Y') ? " (".$data['email'].")" : '')];
        }
        */
        return $dropdown_data;
    }

    public function get_module_list($request, $role_id = 0, $user_type = 0)
    {
        if ((! empty($request['role_id']) && $request['role_id'] != 'undefined') || $role_id > 0) {
            if (! empty($request['role_id']) && $request['role_id'] != 'undefined') {
                $user_role = $request['role_id'];
            } else {
                $user_role = $role_id;
            }
            $Query = Module::query()->leftJoin('modules as m1', 'modules.id', '=', 'm1.parent_module_id');
            $Query->leftJoin('role_module as rm', function ($join) use ($user_role) {
                $join->on('rm.module_id', '=', 'modules.id');
                $join->where('rm.user_role_id', '=', $user_role)->orWhereNull('rm.user_role_id');
            });
            $Query->whereIn('modules.status', [1]);
            $Query->groupBy('modules.id');
            $Query->orderBy('modules.order_no');
            $Query->selectRaw('modules.*,rm.read_perm,rm.create_perm,rm.delete_perm,COUNT(DISTINCT(m1.id)) as cnt');
            $data_array = $Query->get();
            $dropdown_data = [];
            foreach ($data_array as $k1 => $data) {
                if ($data['webpath'] == '/downloads') {
                    $data['read_perm'] = 1;
                    $data['create_perm'] = 1;
                    $data['delete_perm'] = 1;
                } else {
                    $data['read_perm'] = (isset($data['read_perm']) && $data['read_perm'] != null) ? $data['read_perm'] : 0;
                    $data['create_perm'] = (isset($data['create_perm']) && $data['create_perm'] != null) ? $data['create_perm'] : 0;
                    $data['delete_perm'] = (isset($data['delete_perm']) && $data['delete_perm'] != null) ? $data['delete_perm'] : 0;
                }

                $dropdown_data[] = ['mainID' => $data['id'], 'name' => $data['name'], 'webpath' => $data['webpath'], 'icon' => $data['module_icon'], 'parent_module_id' => $data['parent_module_id'], 'read_perm' => $data['read_perm'], 'create_perm' => $data['create_perm'], 'delete_perm' => $data['delete_perm'], 'sub_cnt' => $data['cnt'], 'apipath' => $data['apipath'], 'module_path' => $data['module_path']];
            }
        } elseif (! empty($user_type) && $user_type == 1) {
            $Query = Module::query()->leftJoin('modules as m1', 'modules.id', '=', 'm1.parent_module_id')->whereIn('modules.status', [1]);
            $Query->groupBy('modules.id');
            $Query->orderBy('modules.order_no');
            $Query->selectRaw('modules.*,COUNT(DISTINCT(m1.id)) as cnt');
            $data_array = $Query->get();
            $dropdown_data = [];
            foreach ($data_array as $k1 => $data) {
                $dropdown_data[] = ['mainID' => $data['id'], 'name' => $data['name'], 'webpath' => $data['webpath'], 'icon' => $data['module_icon'], 'parent_module_id' => $data['parent_module_id'], 'read_perm' => 1, 'create_perm' => 1, 'delete_perm' => 1, 'sub_cnt' => $data['cnt'], 'apipath' => $data['apipath'], 'module_path' => $data['module_path']];
            }
        } else {
            $Query = Module::query()->leftJoin('modules as m1', 'modules.id', '=', 'm1.parent_module_id')->whereIn('modules.status', [1]);
            $Query->groupBy('modules.id');
            $Query->orderBy('modules.order_no');
            $Query->selectRaw('modules.*,COUNT(DISTINCT(m1.id)) as cnt');
            $data_array = $Query->get();
            $dropdown_data = [];
            foreach ($data_array as $k1 => $data) {
                if ($data['webpath'] == '/downloads') {
                    $data['read_perm'] = 1;
                    $data['create_perm'] = 1;
                    $data['delete_perm'] = 1;
                } else {
                    $data['read_perm'] = 0;
                    $data['create_perm'] = 0;
                    $data['delete_perm'] = 0;
                }
                $dropdown_data[] = ['mainID' => $data['id'], 'name' => $data['name'], 'webpath' => $data['webpath'], 'icon' => $data['module_icon'], 'parent_module_id' => $data['parent_module_id'], 'read_perm' => $data['read_perm'], 'create_perm' => $data['create_perm'], 'delete_perm' => $data['delete_perm'], 'sub_cnt' => $data['cnt'], 'apipath' => $data['apipath'], 'module_path' => $data['module_path']];
            }
        }

        return $dropdown_data;
    }
}
