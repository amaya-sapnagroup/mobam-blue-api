<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\ContactPartner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;

class ContactPartnerController extends Controller
{
    private $dbField_array = ['jugendamt_id' => 'jugendamt_id', 'category' => 'category', 'surname' => 'surname', 'first_name' => 'first_name', 'direct_number' => 'direct_number', 'mobile' => 'mobile', 'email' => 'email', 'fax' => 'fax', 'active' => 'active'];

    private $GridField_array = ['GID' => 'id', 'surname' => 'surname', 'first_name' => 'first_name', 'email' => 'email', 'Active' => 'active', 'category' => 'category'];

    private $GridTitle_array = ['surname' => 'Name', 'first_name' => 'Vorname', 'email' => 'E-Mail', 'Active' => 'Active', 'category' => 'category'];

    private $ContactPartner_Edit_array = ['GID' => 'id', 'jugendamt_id' => 'jugendamt_id', 'category' => 'category', 'surname' => 'surname', 'first_name' => 'first_name', 'direct_number' => 'direct_number', 'mobile' => 'mobile', 'email' => 'email', 'fax' => 'fax', 'active' => 'active', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at'];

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
        $Query = ContactPartner::query()->join('jugendamt', 'jugendamt.id', '=', 'ansprechpartner.jugendamt_id')->where('ansprechpartner.active', 1); // ->where('deleted_at', NULL);

        $request['surname'] = trim($request['surname']);
        if ($request['surname']) {
            $Query->where('ansprechpartner.surname', 'LIKE', "{$request['surname']}%");
        }

        $request['first_name'] = trim($request['first_name']);
        if ($request['first_name']) {
            $Query->where('ansprechpartner.first_name', 'LIKE', "%{$request['first_name']}%");
        }
        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check']) {
            $Query->where('jugendamt.mod_check', '=', $request['mod_check']);
        }

        // $total_data				=	$Query->get(DB::raw('count(ansprechpartner.id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'ansprechpartner.id';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('ansprechpartner.surname', 'asc');
        }

        $Query->selectRaw('ansprechpartner.*');

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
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

        // ContactPartner::find()$input['GID']
        $data = ContactPartner::query()->join('jugendamt',
            'ansprechpartner.jugendamt_id', '=', 'jugendamt.id')->where('ansprechpartner.id', $input['GID'])->selectRaw('ansprechpartner.*,jugendamt.id,jugendamt.name')->get();
        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->ContactPartner_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];
                }
                $view_data['jug_name'] = $data1['name'];

            }
            $view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);

            return $view_data;
        } else {
            return response()->json(['message' => 'Invalid request'], 404);
        }
    }

    public function cpDropDownList($GID)
    {
        if ($GID > 0) {
            $Query = ContactPartner::where([
                ['active', '=', 1],
                ['jugendamt_id', '=', $GID],
            ]);
        } else {
            $Query = ContactPartner::where([
                ['active', '=', 1],
                ['category', '=', 'WJH'],
            ]);
        }
        $Query->orderBy('first_name', 'asc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            // $dropdown_data[$data['id']]	=	$data['first_name']." ".$data['surname'];
            $dropdown_data[] = ['label' => $data['first_name'].' '.$data['surname'], 'value' => $data['id']];
        }

        return $dropdown_data;

    }

    /*public function delete($GID)
    {
        $input['GID'] 					= 	$GID;
        try
        {

            if($input['GID'])
            {
                $data 				= 	ContactPartner::find($input['GID']);
                $data->active	=	2;
                $data->save();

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
                [$msg, $id] = ContactPartner::delete_model($input['GID']);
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
            'surname' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $workOffice = ContactPartner::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $workOffice->{$this->dbField_array[$key]} = $val;
                    }
                }
                $workOffice->save();
                $msg = 'UPDATED';
            } else {
                $workOffice = ContactPartner::create($field_array);
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $workOffice->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }
}
