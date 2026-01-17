<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;

// use App\Traits\FileUploadTrait;

class PersonController extends Controller
{
    private $dbField_array = ['surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'address' => 'address', 'postcode' => 'postcode', 'town' => 'town', 'telprivat' => 'telprivat', 'teloffice' => 'teloffice', 'mobile' => 'mobile', 'fax' => 'fax', 'email' => 'email', 'comments' => 'comments', 'mother' => 'mother', 'case_id' => 'case_id'];

    private $GridField_array = ['GID' => 'id', 'surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'address' => 'address', 'postcode' => 'postcode', 'town' => 'town', 'telprivat' => 'telprivat', 'teloffice' => 'teloffice', 'mobile' => 'mobile', 'fax' => 'fax', 'email' => 'email', 'comments' => 'comments', 'mother' => 'mother', 'case_id' => 'case_id', 'del_check' => 'del_check'];

    private $GridTitle_array = ['surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'address' => 'address', 'postcode' => 'postcode', 'town' => 'town', 'telprivat' => 'telprivat', 'teloffice' => 'teloffice', 'mobile' => 'mobile', 'fax' => 'fax', 'email' => 'email', 'comments' => 'comments', 'mother' => 'mother', 'case_id' => 'case_id', 'del_check' => 'del_check'];

    private $Persons_Edit_array = ['GID' => 'id', 'surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'address' => 'address', 'postcode' => 'postcode', 'town' => 'town', 'telprivat' => 'telprivat', 'teloffice' => 'teloffice', 'mobile' => 'mobile', 'fax' => 'fax', 'email' => 'email', 'comments' => 'comments', 'mother' => 'mother', 'case_id' => 'case_id'];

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
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;
        $Query = Person::query()->where('persons.case_id', $case_id)->where('persons.status', 1);
        $Query->leftJoin('child_parents as cp', 'persons.id', '=', 'cp.parent_id');
        $Query->leftJoin('child_lebt as cl', 'persons.id', '=', 'cl.parent_id');

        // $total_data	= $Query->get(DB::raw('count(persons.id) as count_records'));

        $Query->groupBy('persons.id');
        $Query->selectRaw('persons.*,if((count(cp.id) > 0 or count(cl.id) > 0), 1, 0) as del_check');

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

    public function save(Request $request)
    {
        $input = $request->all();
        $validfields_array = [
            'surname' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $persons = Person::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $persons->{$this->dbField_array[$key]} = $val;
                    }
                }
                $persons->save();
                $msg = 'UPDATED';
            } else {
                $persons = Person::create($field_array);
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $persons->id, 'CID' => $persons->case_id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);
            // return response()->json(['GID' => $persons->id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            // return response()->json(['message' => 'Error:','errors' => 'Something is wrong!'], 409);
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);

        }
    }

    public function personDropDownList(Request $request)
    {
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;
        $Query = Person::where('persons.case_id', $case_id);
        $Query->where('persons.status', 1);
        $Query->orderBy('first_name', 'asc');
        $Query->selectRaw('persons.*');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            if (! empty($data['description'])) {
                $dropdown_data[$data['id']] = $data['first_name'].' '.$data['surname'].' '.'('.$data['description'].')';
            } else {
                $dropdown_data[$data['id']] = $data['first_name'].' '.$data['surname'];
            }
        }

        return $dropdown_data;

    }

    public function personCheckboxList(Request $request)
    {
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;
        $Query = Person::where('persons.case_id', $case_id);
        $Query->orderBy('first_name', 'asc');
        $Query->selectRaw('persons.*');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {

            $dropdown_data[$data['id']] = $data['first_name'].' '.$data['surname'];
        }

        return $dropdown_data;

    }

    public function view(Request $request)
    {

        $validfields_array = [
            'GID' => 'required|numeric',
        ];

        $input['GID'] = $request['GID'];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Validation errors', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $data = Person::query()->where('persons.id', $input['GID'])->selectRaw('persons.*')->get();

        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->Persons_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];

                }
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
                [$msg, $id] = Person::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }
}
