<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\RoleModule;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;

class UserRoleController extends Controller
{
    private $dbField_array = ['status' => 'status', 'role_name' => 'role_name'];

    private $GridField_array = ['GID' => 'id', 'RName' => 'role_name', 'Status' => 'status'];

    private $GridTitle_array = ['RName' => 'Role name', 'Status' => 'Status'];

    private $UserRole_Edit_array = ['GID' => 'id', 'role_name' => 'role_name', 'status' => 'status', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at'];

    public function getDBFields($input)
    {
        foreach ($input as $key => $value) {
            $key1 = (array_key_exists($key, $this->dbField_array) && $this->dbField_array[$key]) ? $this->dbField_array[$key] : $key;
            $field_array[$key1] = $value;
        }

        return $field_array;
    }

    public function list(Request $request)
    {

        $Query = UserRole::query()->whereIn('status', [1, 0]); // ->where('deleted_at', NULL);

        $request['RName'] = trim($request['RName']);
        if ($request['RName']) {
            $Query->where('role_name', 'LIKE', "{$request['RName']}%");
        }

        // $total_data				=	$Query->get(DB::raw('count(id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'id';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('role_name', 'asc');
            // $Query->orderBy('first_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 10;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        $data_array = $Query->get();

        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            foreach ($this->GridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }

        $grid['title'] = $this->GridTitle_array;
        $grid['data'] = $grid_data;
        // $grid['total_records']	=	$total_data[0]['count_records'];

        return $grid;

    }

    public function view($GID)
    {
        $validfields_array = [
            'GID' => 'required|numeric',
        ];

        $input['GID'] = $GID;

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Validation errors', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $data = UserRole::find($input['GID']);
        $view_data = null;
        if ($data) {
            foreach ($this->UserRole_Edit_array as $grd_field => $db_field) {
                $view_data[$grd_field] = $data[$db_field];
            }
            $view_data['createdBy'] = AdminHelper::owner_info($data->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data->updated_by_user);

            return $view_data;
        } else {
            return response()->json(['message' => 'Invalid request'], 404);
        }
    }

    /*public function delete($GID)
    {
        $input['GID'] 					= 	$GID;
        try
        {

            if($input['GID'])
            {
                $data 				= 	UserRole::find($input['GID']);
                $data->status	=	2;
                $data->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg	=	'DELETED';
            }
            return response()->json(['GID' => $data->id, 'message' => $msg], 201);

        }
        catch (\Exception $e)
        {
          return response()->json(print_r($e, 1));
        }
    }
    */
    public function delete($GID)
    {
        $input['GID'] = $GID;
        try {
            $msg = '';
            $id = 0;
            if ($input['GID']) {
                [$msg, $id] = UserRole::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function userRoleDrpList(Request $request)
    {
        $Query = UserRole::where('status', 1);
        $Query->orderBy('role_name', 'asc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data['id']] = $data['role_name'];
        }

        return $dropdown_data;

    }

    public function save(Request $request)
    {
        // echo $user = $request->user()->modules;  exit;

        $input = $request->all();
        $validfields_array = [
            'role_name' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {
            $fixed_modules = [17, 18];
            if (array_key_exists('GID', $input) && $input['GID']) {
                $userrole = UserRole::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $userrole->{$this->dbField_array[$key]} = $val;
                    }
                }
                $userrole->save();

                $role_details = $input['role_module_details'];
                $role_details = json_decode($role_details, true);
                if (is_array($role_details) || is_object($role_details)) {
                    $roleDel = RoleModule::where('user_role_id', $userrole->id);
                    $roleDel->delete();
                    foreach ($role_details as $mKey => $mVal) {
                        // if(!empty($mVal['read_perm']) || !empty($mVal['create_perm']) || !empty($mVal['delete_perm'])){
                        $MabData_array = [];
                        $MabData_array['user_role_id'] = $userrole->id;
                        $MabData_array['module_id'] = $mVal['module_id'];
                        $MabData_array['read_perm'] = $mVal['read_perm'];
                        $MabData_array['create_perm'] = $mVal['create_perm'];
                        $MabData_array['delete_perm'] = $mVal['delete_perm'];
                        $mab = RoleModule::create($MabData_array);
                        // }
                    }
                    /*foreach($fixed_modules as $fKey=>$fVal){
                        $fmData_array = array();
                        $fmData_array['user_role_id']=$userrole->id;
                        $fmData_array['module_id']=$fVal;
                        $fmData_array['read_perm']=1;
                        $fmData_array['create_perm']=1;
                        $fmData_array['delete_perm']=1;
                        $fm = RoleModule::create($fmData_array);
                    }*/
                }
                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'UPDATED';
            } else {
                $userrole = UserRole::create($field_array);
                $role_details = $input['role_module_details'];
                $role_details = json_decode($role_details, true);
                if (is_array($role_details) || is_object($role_details)) {
                    foreach ($role_details as $mKey => $mVal) {
                        $MabData_array = [];
                        $MabData_array['user_role_id'] = $userrole->id;
                        $MabData_array['module_id'] = $mVal['module_id'];
                        $MabData_array['read_perm'] = $mVal['read_perm'];
                        $MabData_array['create_perm'] = $mVal['create_perm'];
                        $MabData_array['delete_perm'] = $mVal['delete_perm'];
                        $mab = RoleModule::create($MabData_array);
                    }
                    /*foreach($fixed_modules as $fKey=>$fVal){
                        $fmData_array = array();
                        $fmData_array['user_role_id']=$userrole->id;
                        $fmData_array['module_id']=$fVal;
                        $fmData_array['read_perm']=1;
                        $fmData_array['create_perm']=1;
                        $fmData_array['delete_perm']=1;
                        $fm = RoleModule::create($fmData_array);
                    }*/
                }
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $userrole->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }

    public function userRoleDrp(Request $request)
    {
        $Query = UserRole::where('status', 1);
        $Query->orderBy('id', 'asc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data['id']] = $data['role_name'];
        }

        return $dropdown_data;

    }
}
