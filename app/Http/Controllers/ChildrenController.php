<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\Child;
use App\Models\ChildLebt;
use App\Models\ChildParents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;

// use App\Traits\FileUploadTrait;

class ChildrenController extends Controller
{
    private $dbField_array = ['surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'mobile' => 'mobile', 'child_lives_with' => 'child_lives_with', 'case_id' => 'case_id'];

    private $GridField_array = ['GID' => 'id', 'surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'mobile' => 'mobile', 'child_lives_with' => 'child_lives_with', 'case_id' => 'case_id', 'child_lebt' => 'child_lebt'];

    private $GridTitle_array = ['surname' => 'surname', 'first_name' => 'first_name', 'parents' => 'parents', 'organisation' => 'organisation', 'description' => 'description', 'dob' => 'dob', 'mobile' => 'mobile', 'child_lives_with' => 'child_lives_with', 'case_id' => 'case_id', 'child_lebt' => 'child_lebt'];

    private $Children_Edit_array = ['GID' => 'id', 'surname' => 'surname', 'first_name' => 'first_name', 'dob' => 'dob', 'mobile' => 'mobile', 'child_lives_with' => 'child_lives_with', 'case_id' => 'case_id'];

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

        $Query = Child::query()->leftJoin('child_lebt as cl', 'children.id', '=', 'cl.child_id')->leftJoin('persons as pl', 'pl.id', '=', 'cl.parent_id')->where('children.case_id', $case_id)->where('children.status', 1);

        // $total_data				=	$Query->get(DB::raw('count(children.id) as count_records'));
        $Query->groupBy('children.id');
        $Query->selectRaw('children.*,TRIM(DATE_FORMAT(children.dob, "%d.%m.%Y")) as dob, GROUP_CONCAT(DISTINCT(concat(pl.first_name,\' \',pl.surname)) SEPARATOR ", ") as child_lebt');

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
                $children = Child::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $children->{$this->dbField_array[$key]} = $val;
                    }
                }
                $children->save();

                $child_parents = isset($input['child_parents']) ? array_map('intval', explode(',', $input['child_parents'])) : [];
                if (count($child_parents) > 0) {
                    $childDel = ChildParents::where('child_id', $children->id);
                    $childDel->delete();
                    foreach ($child_parents as $parent_id) {
                        // mail("1","1",print_r($parent_id,1));
                        $ChildParents_array = [];
                        $ChildParents_array['child_id'] = $children->id;
                        $ChildParents_array['parent_id'] = $parent_id;
                        $chPer = ChildParents::create($ChildParents_array);
                    }
                }

                $child_lebt = $input['childlebt_details'];
                $child_lebt = json_decode($child_lebt, true);
                if (is_array($child_lebt) || is_object($child_lebt)) {
                    $caseDel = ChildLebt::where('child_id', $children->id);
                    $caseDel->delete();
                    foreach ($child_lebt as $mKey => $mVal) {
                        if ($mVal['childlebt_check'] == 1) {
                            $ChildLebt_array = [];
                            $ChildLebt_array['child_id'] = $children->id;
                            $ChildLebt_array['parent_id'] = $mVal['person_id'];
                            $ChildLebt_array['comment'] = $mVal['childlebt_comment'];
                            $chLebt = ChildLebt::create($ChildLebt_array);
                        }
                    }
                }

                $msg = 'UPDATED';
            } else {
                $children = Child::create($field_array);
                $children->save();
                $child_parents = isset($input['child_parents']) ? array_map('intval', explode(',', $input['child_parents'])) : [];
                if (count($child_parents) > 0) {
                    $childDel = ChildParents::where('child_id', $children->id);
                    $childDel->delete();
                    foreach ($child_parents as $parent_id) {
                        $ChildParents_array = [];
                        $ChildParents_array['child_id'] = $children->id;
                        $ChildParents_array['parent_id'] = $parent_id;
                        $chPer = ChildParents::create($ChildParents_array);
                    }
                }

                $child_lebt = $input['childlebt_details'];
                $child_lebt = json_decode($child_lebt, true);
                if (is_array($child_lebt) || is_object($child_lebt)) {
                    $childDel = ChildLebt::where('child_id', $children->id);
                    $childDel->delete();
                    foreach ($child_lebt as $mKey => $mVal) {
                        if ($mVal['childlebt_check'] == 1) {
                            $ChildLebt_array = [];
                            $ChildLebt_array['child_id'] = $children->id;
                            $ChildLebt_array['parent_id'] = $mVal['person_id'];
                            $ChildLebt_array['comment '] = $mVal['childlebt_comment'];
                            $chLebt = ChildLebt::create($ChildLebt_array);
                        }
                    }
                }

                $msg = 'CREATED';
            }

            return response()->json(['GID' => $children->id, 'CID' => $children->case_id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);
            // return response()->json(['GID' => $children->id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            // return response()->json(['message' => 'Error:','errors' => 'Something is wrong!'], 409);
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);

        }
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

        $data = Child::query()->leftJoin('child_parents as cp', 'children.id', '=', 'cp.child_id')->leftJoin('persons as p', 'p.id', '=', 'cp.parent_id')->leftJoin('child_lebt as cl', 'children.id', '=', 'cl.child_id')->leftJoin('persons as pl', 'pl.id', '=', 'cl.parent_id')->where('children.id', $input['GID'])->selectRaw('children.*,p.id as parent_id, p.first_name as parent_first_name, p.surname as parent_surname, p.description as parent_description, pl.id as parent_childlebt, pl.first_name as parent_first_name_childlebt, pl.surname as parent_surname_childlebt, pl.description as parent_description_childlebt, cl.comment as comment_childlebt')->get();

        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->Children_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];

                }
                if (! empty($data1['parent_id'])) {
                    if (! empty($data1['description'])) {
                        $view_data['child_parents'][$data1['parent_id']] = $data1['parent_first_name'].' '.$data1['parent_surname'].' '.'('.$data1['parent_description'].')';
                    } else {
                        $view_data['child_parents'][$data1['parent_id']] = $data1['parent_first_name'].' '.$data1['parent_surname'];
                    }

                }
                if (! empty($data1['parent_childlebt'])) {
                    if (! empty($data1['parent_description_childlebt'])) {
                        $parent_lebt_name = $data1['parent_first_name_childlebt'].' '.$data1['parent_surname_childlebt'].' '.'('.$data1['parent_description_childlebt'].')';
                    } else {
                        $parent_lebt_name = $data1['parent_first_name_childlebt'].' '.$data1['parent_surname_childlebt'];
                    }
                    $view_data['childlebt_details'][$data1['parent_childlebt']] = ['person_id' => $data1['parent_childlebt'],
                        'person_name' => $parent_lebt_name,
                        'childlebt_check' => 1,
                        'childlebt_comment' => $data1['comment_childlebt']];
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
                [$msg, $id] = Child::delete_model($input['GID']);
                [$msg, $id] = ChildParents::delete_model($input['GID']);
                [$msg, $id] = ChildLebt::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }
}
