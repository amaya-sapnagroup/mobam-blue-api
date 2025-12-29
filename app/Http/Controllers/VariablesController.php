<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\Variable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;

class VariablesController extends Controller
{
    private $dbField_array = ['name' => 'name', 'active' => 'active', 'booking_acc_er' => 'booking_acc_er', 'booking_acc_ar' => 'booking_acc_ar', 'mod_check' => 'mod_check'];

    private $GridField_array = ['GID' => 'id', 'cName' => 'name', 'cBookingAccER' => 'booking_acc_er', 'cBookingAccAR' => 'booking_acc_ar', 'Active' => 'active', 'mod_check' => 'mod_check'];

    private $GridTitle_array = ['cName' => 'Name', 'cBookingAccER' => 'Booking Acc ER', 'cBookingAccAR' => 'Booking Acc AR', 'Active' => 'Active', 'mod_check' => 'mod_check'];

    private $Variable_Edit_array = ['GID' => 'id', 'name' => 'name', 'active' => 'active', 'booking_acc_er' => 'booking_acc_er', 'booking_acc_ar' => 'booking_acc_ar', 'mod_check' => 'mod_check', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at'];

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

        $Query = Variable::query()->whereIn('active', [1, 0]); // ->where('deleted_at', NULL);

        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check'] == 'all') {
            $Query->whereIn('mod_check', ['0', '1']);
        } else {
            $Query->where('mod_check', "{$request['mod_check']}");

        }
        $request['cName'] = trim($request['cName']);
        if ($request['cName']) {
            $Query->where('name', 'LIKE', "{$request['cName']}%");
        }

        $request['cBookingAccER'] = trim($request['cBookingAccER']);
        if ($request['cBookingAccER']) {
            $Query->where('booking_acc_er', 'LIKE', "%{$request['cBookingAccER']}%");
        }

        $request['cBookingAccAR'] = trim($request['cBookingAccAR']);
        if ($request['cBookingAccAR']) {
            $Query->where('booking_acc_ar', 'LIKE', "%{$request['cBookingAccAR']}%");
        }

        // $total_data				=	$Query->get(DB::raw('count(id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'id';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('name', 'asc');
            // $Query->orderBy('first_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);
        $Query->selectRaw('variables.*,if(variables.mod_check=0,\'Ambulanter Dienst\',\'Integration\') as mod_check');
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

        $data = Variable::find($input['GID']);
        $view_data = null;
        if ($data) {
            foreach ($this->Variable_Edit_array as $grd_field => $db_field) {
                $view_data[$grd_field] = $data[$db_field];
            }
            $view_data['createdBy'] = AdminHelper::owner_info($data->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data->updated_by_user);

            return $view_data;
        } else {
            return response()->json(['message' => 'Invalid request'], 404);
        }
    }

    public function delete($GID)
    {
        $input['GID'] = $GID;
        try {
            $msg = '';
            $id = 0;
            if ($input['GID']) {
                [$msg, $id] = Variable::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function varDropDownList(Request $request)
    {
        $Query = Variable::where('active', 1);
        $request['mod_check'] = trim($request['mod_check']);
        $Query->where('mod_check', '=', $request['mod_check']);
        $Query->orderBy('name', 'asc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            // $dropdown_data[$data['id']]	=	$data['name'];
            $dropdown_data[] = ['label' => $data['name'], 'value' => $data['id']];
        }

        return $dropdown_data;

    }

    public function save(Request $request)
    {
        // echo $user = $request->user()->modules;  exit;

        $input = $request->all();
        $validfields_array = [
            'name' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $variable = Variable::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $variable->{$this->dbField_array[$key]} = $val;
                    }
                }
                $variable->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'UPDATED';
            } else {
                $variable = Variable::create($field_array);
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $variable->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }
}
