<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\Kug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Validator;

class KugController extends Controller
{
    private $dbField_array = ['hours' => 'hours', 'date' => 'date', 'month_year' => 'month_year', 'user_id' => 'user_id', 'remarks' => 'remarks'];

    private $GridField_array = ['GID' => 'id', 'hours' => 'hours', 'date' => 'date', 'remarks' => 'remarks', 'uname' => 'uname', 'month_year' => 'month_year'];

    private $GridTitle_array = ['hours' => 'hours', 'date' => 'date', 'remarks' => 'remarks', 'uname' => 'uname', 'month_year' => 'month_year'];

    private $Kug_Edit_array = ['hours' => 'hours', 'user_id' => 'user_id', 'date' => 'date', 'remarks' => 'remarks', 'uname' => 'uname', 'month_year' => 'month_year', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at'];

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
        $Query = Kug::query()->join('users', 'users.id', '=', 'kug.user_id')->where('kug.status', 1); // ->where('deleted_at', NULL);

        $request['user_id'] = trim($request['user_id']);
        // if($request['user_id'])
        // {
        $Query->where('kug.user_id', '=', $request['user_id']);
        // }

        // $total_data				=	$Query->get(DB::raw('count(kug.id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'kug.date';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('kug.date', 'desc');
        }

        $Query->selectRaw('kug.*,DATE_FORMAT(kug.date, "%c") as month, DATE_FORMAT(kug.date, "%Y") as year,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname,DATE_FORMAT(kug.date,"%d.%m.%Y") as date, REPLACE(kug.hours, ",",".") as chours');

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        $data_array = $Query->get();

        $grid_data = [];
        $grid = [];
        $row_count = 0;

        $month_year = 0;
        $chours = 0;

        $entries = [];
        foreach ($data_array as $k1 => $data) {
            $entries[$data['month_year']][$data['id']]['id'] = $data['id'];
            $entries[$data['month_year']][$data['id']]['date'] = $data['date'];
            $entries[$data['month_year']][$data['id']]['hours'] = $data['hours'];
            $entries[$data['month_year']][$data['id']]['remarks'] = $data['remarks'];
            $entries[$data['month_year']][$data['id']]['uname'] = $data['uname'];
            $entries[$data['month_year']][$data['id']]['month_year'] = $data['month_year'];
            $entries[$data['month_year']][$data['id']]['chours'] = $data['chours'];

        }

        foreach ($entries as $key1 => $value1) {
            $month_hours = 0;
            foreach ($value1 as $key => $value) {
                // $month_field = $data['month'];
                // $year_field = $data['year'];
                foreach ($this->GridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $value[$db_field];
                }
                $month_hours += $value['chours'];
                $row_count++;
            }
            $month_split = explode('-', $key1);
            $month_field = $month_split[0];
            $year_field = $month_split[1];
            foreach ($this->GridField_array as $grd_field1 => $db_field1) {
                if ($grd_field1 == 'date') {
                    $label = __('months.format_1.'.Str::padLeft($month_field, 2, '0')).' '.$year_field;
                    $grid_data[$row_count][$grd_field1] = 'Gesamt '.$label;
                } elseif ($grd_field1 == 'hours') {
                    $grid_data[$row_count][$grd_field1] = number_format((float) $month_hours, 2, ',', '.');
                } elseif ($grd_field1 == 'GID') {
                    $grid_data[$row_count][$grd_field1] = 0;
                } else {
                    $grid_data[$row_count][$grd_field1] = '';
                }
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

        // $data 					= 	Kug::find($input['GID']);
        $data = Kug::query()->join('users', 'users.id', '=', 'kug.user_id')->where('kug.id', $input['GID'])->selectRaw('kug.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname, REPLACE(kug.hours, ",",".") as chours')->get();
        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->Kug_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];
                }
                $view_data['uname'] = $data1['uname'];
            }
            $view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);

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
                [$msg, $id] = Kug::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function save(Request $request)
    {
        $input = $request->all();
        $validfields_array = [
            'hours' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        try {
            $userArr = isset($input['user_id']) ? array_map('intval', explode(',', $input['user_id'])) : [];
            // return $userArr;
            foreach ($userArr as $user_id) {
                $input['user_id'] = $user_id;
                if (array_key_exists('GID', $input) && $input['GID']) {
                    $workOffice = Kug::find($input['GID']);

                    foreach ($input as $key => $val) {
                        if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                            $workOffice->{$this->dbField_array[$key]} = $val;
                        }
                    }
                    $workOffice->save();
                    $msg = 'UPDATED';
                } else {
                    $field_array = $this->getDBFields($input);
                    $workOffice = Kug::create($field_array);
                    $msg = 'CREATED';
                }
            }

            return response()->json(['GID' => $workOffice->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }
}
