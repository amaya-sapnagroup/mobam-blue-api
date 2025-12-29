<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Models\Jugendamt;
use App\Models\Rate;
use App\Models\RateKM;
use App\Models\Tatig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Validator;

class JugendamtController extends Controller
{
    private $dbField_array = ['name' => 'name', 'address' => 'address', 'postcode' => 'postcode', 'town' => 'town', 'tel_office' => 'tel_office', 'fax' => 'fax', 'comments' => 'comments', 'satz' => 'satz', 'km_judge' => 'km_judge', 'customer_account' => 'customer_account', 'name1' => 'name1', 'mod_check' => 'mod_check', 'km_selecttick' => 'km_selecttick', 'active' => 'active', 'apply_setting' => 'apply_setting', 'percent_judge' => 'percent_judge', 'apply_from' => 'apply_from', 'apply_till' => 'apply_till', 'new_layout_from' => 'new_layout_from', 'inv_user_initial_from' => 'inv_user_initial_from'];

    private $GridField_array = ['GID' => 'id', 'name' => 'name', 'address' => 'address', 'postcode' => 'postcode', 'Active' => 'active', 'mod_check' => 'mod_check'];

    private $GridTitle_array = ['name' => 'Jugendamt', 'address' => 'Adresse', 'postcode' => 'Postleitzahl', 'Active' => 'Active', 'mod_check' => 'mod_check'];

    // private $Va_Edit_array = =	array('GID'=>'id','name'=>'name', 'address'=>'address', 'postcode'=>'postcode', 'town'=>'town','tel_office'=>'tel_office','fax'=>'fax','comments'=>'comments','satz'=>'satz','km_judge'=>'km_judge','customer_account'=>'customer_account','name1'=>'name1','mod_check'=>'mod_check','km_selecttick'=>'km_selecttick','active'=>'active','createdAt' => 'created_at', 'updatedAt' => 'updated_at');
    private $Jugendamt_Edit_array = ['GID' => 'id', 'name' => 'name', 'address' => 'address', 'postcode' => 'postcode', 'town' => 'town', 'tel_office' => 'tel_office', 'fax' => 'fax', 'comments' => 'comments', 'satz' => 'satz', 'km_judge' => 'km_judge', 'customer_account' => 'customer_account', 'name1' => 'name1', 'mod_check' => 'mod_check', 'km_selecttick' => 'km_selecttick', 'active' => 'active', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at', 'apply_setting' => 'apply_setting', 'percent_judge' => 'percent_judge', 'apply_from' => 'apply_from', 'apply_till' => 'apply_till', 'new_layout_from' => 'new_layout_from', 'inv_user_initial_from' => 'inv_user_initial_from'];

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
        $Query = Jugendamt::query()->whereIn('active', [1, 0]); // ->where('deleted_at', NULL);

        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check'] == 'all') {
            $Query->whereIn('mod_check', ['0', '1']);
        } else {
            $Query->where('mod_check', "{$request['mod_check']}");

        }
        $request['name'] = trim($request['name']);
        if ($request['name']) {
            $Query->where('name', 'LIKE', "{$request['name']}%");
        }

        $request['postcode'] = trim($request['postcode']);
        if ($request['postcode']) {
            $Query->where('postcode', 'LIKE', "%{$request['postcode']}%");
        }

        // $total_data				=	$Query->get(DB::raw('count(id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'id';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);
        $Query->selectRaw('jugendamt.*,REPLACE (jugendamt.name, \'\n\',\' | \') as name, if(jugendamt.mod_check=0,\'Ambulanter Dienst\',\'Integration\') as mod_check');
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

        // $data 					= 	Jugendamt::find($input['GID']);
        $data = Jugendamt::query()
            ->leftJoin('rates', 'jugendamt.id', '=', 'rates.main_id')
            ->leftJoin('tatig', 'jugendamt.id', '=', 'tatig.judgement_id')
            ->leftJoin('rates_km', 'jugendamt.id', '=', 'rates_km.main_id')
            ->where('jugendamt.id', $input['GID'])
            ->orderBy('rates.valid_from', 'asc')
            ->orderBy('rates_km.valid_from', 'asc')
            ->selectRaw('jugendamt.*,rates.valid_from,rates.rate_val,rates.id as rates_id,rates.rate_val_alt as km_rates_val,rates.rate_for as rates_rate_for,tatig.id as tatig_id,tatig.name as tatig_name,rates_km.valid_from as km_valid_from,rates_km.rate_val as rate_km_val,rates_km.id as rates_km_id,rates_km.rate_for as rate_for')
            ->get();
        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->Jugendamt_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];
                }

                if ($data1['mod_check'] === 0) {
                    if (! empty($data1['rate_val']) && $data1['rates_rate_for'] === 1) {
                        $view_data['rate_details'][$data1['valid_from']] = ['valid_from' => $data1['valid_from'],
                            'rate_val' => $data1['rate_val'], 'rate_val_alt' => $data1['km_rates_val']];
                    }
                } else {
                    if (! empty($data1['rate_val']) && $data1['rates_rate_for'] === 3) {
                        $view_data['rate_details'][$data1['valid_from']] = ['valid_from' => $data1['valid_from'],
                            'rate_val' => $data1['rate_val'], 'rate_val_alt' => $data1['km_rates_val']];
                    }
                }
                if (! empty($data1['tatig_name'])) {
                    $view_data['tatig_details'][$data1['tatig_id']] = ['tatig_name' => $data1['tatig_name']];
                }
                if (! empty($data1['rate_km_val'])) {
                    if ($data1['rate_for'] === 1) {
                        $view_data['rate_km_details'][$data1['km_valid_from']] = ['valid_from' => $data1['km_valid_from'],
                            'rate_val' => $data1['rate_km_val'], 'rate_for' => $data1['rate_for']];
                    }
                    if ($data1['rate_for'] === 2) {
                        $view_data['rate_km_details1'][$data1['km_valid_from']] = ['valid_from' => $data1['km_valid_from'],
                            'rate_val' => $data1['rate_km_val'], 'rate_for' => $data1['rate_for']];
                    }
                }

            }
            $view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);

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
                $data 				= 	Jugendamt::find($input['GID']);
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
    }*/
    public function delete($GID)
    {
        $input['GID'] = $GID;
        try {
            $msg = '';
            $id = 0;
            if ($input['GID']) {
                [$msg, $id] = Jugendamt::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function jugDropDownList(Request $request)
    {
        $Query = Jugendamt::where('active', 1);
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
        $input = $request->all();
        if (empty($input['apply_from'])) {
            $input['apply_from'] = null;
        }
        if (empty($input['apply_till'])) {
            $input['apply_till'] = null;
        }
        if (empty($input['new_layout_from'])) {
            $input['new_layout_from'] = null;
        }
        if (empty($input['inv_user_initial_from'])) {
            $input['inv_user_initial_from'] = null;
        }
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
                $workOffice = Jugendamt::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $workOffice->{$this->dbField_array[$key]} = $val;
                    }
                }
                $workOffice->save();
                $rate_details = $input['rate_details'];
                $rate_details = json_decode($rate_details, true);
                if (is_array($rate_details) || is_object($rate_details)) {
                    $rateDel = Rate::where('main_id', $workOffice->id)->where('main_id', '>', 0)->whereIn('rate_for', [1, 3]);
                    $rateDel->delete();
                    foreach ($rate_details as $mKey => $mVal) {
                        if (! empty($mVal['valid_from_p'])) {
                            $rateData_array = [];
                            $rateData_array['main_id'] = $workOffice->id;
                            $rateData_array['valid_from'] = (isset($mVal['valid_from_p'])) ? $mVal['valid_from_p'] : '';
                            $rateData_array['rate_val'] = (isset($mVal['rate_val'])) ? $mVal['rate_val'] : '';
                            $rateData_array['rate_val_alt'] = (isset($mVal['rate_val_alt'])) ? $mVal['rate_val_alt'] : '';
                            $rateData_array['rate_for'] = ($request['mod_check'] == 0) ? 1 : 3;
                            $rateData_array['modified_by'] = Auth::id();
                            $rateData_array['created_by'] = Auth::id();
                            // $rateData_array['created_at']=$mVal['created_at'];
                            $rate_id = Rate::create($rateData_array);
                        }
                    }
                }
                $rate_km_details = $input['rate_km_details'];
                $rate_km_details = json_decode($rate_km_details, true);
                if (is_array($rate_km_details) || is_object($rate_km_details)) {
                    $rateDel = RateKM::where('main_id', $workOffice->id)->where('main_id', '>', 0)->where('rate_for', 1);
                    $rateDel->delete();
                    foreach ($rate_km_details as $mKey => $mVal) {
                        if (! empty($mVal['valid_from_p'])) {
                            $ratekmData_array = [];
                            $ratekmData_array['main_id'] = $workOffice->id;
                            $ratekmData_array['valid_from'] = $mVal['valid_from_p'];
                            $ratekmData_array['rate_val'] = $mVal['rate_val'];
                            $ratekmData_array['rate_for'] = 1;
                            $ratekmData_array['modified_by'] = Auth::id();
                            $ratekmData_array['created_by'] = Auth::id();
                            $rate_km_id = RateKM::create($ratekmData_array);
                        }
                    }
                }
                $rate_km_details1 = $input['rate_km_details1'];
                $rate_km_details1 = json_decode($rate_km_details1, true);
                if (is_array($rate_km_details1) || is_object($rate_km_details1)) {
                    $rateDel = RateKM::where('main_id', $workOffice->id)->where('main_id', '>', 0)->where('rate_for', 2);
                    $rateDel->delete();
                    foreach ($rate_km_details1 as $mKey => $mVal) {
                        if (! empty($mVal['valid_from_p'])) {
                            $ratekmData_array1 = [];
                            $ratekmData_array1['main_id'] = $workOffice->id;
                            $ratekmData_array1['valid_from'] = $mVal['valid_from_p'];
                            $ratekmData_array1['rate_val'] = $mVal['rate_val'];
                            $ratekmData_array1['rate_for'] = 2;
                            $ratekmData_array1['modified_by'] = Auth::id();
                            $ratekmData_array1['created_by'] = Auth::id();
                            $rate_km_id1 = RateKM::create($ratekmData_array1);
                        }
                    }
                }
                // there was a bug that needeed fix. Earlier we used to delete tatig and insert new but these ids are linked to entry_type in entries table.
                $tatig_details = $input['tatig_details'];
                $tatig_details = json_decode($tatig_details, true);
                if (is_array($tatig_details) || is_object($tatig_details)) {
                    foreach ($tatig_details as $mKey => $mVal) {
                        if (! empty($mVal['tatig_name'])) {
                            $judgement_name_save = str_replace("\r\n", ' ', $workOffice->name);
                            $judgement_name_save = str_replace("\n", ' ', $judgement_name_save);
                            $judgement_name_save = str_replace("\r", ' ', $judgement_name_save);

                            // if its a new record
                            if ((isset($mVal['new_record'])) && ($mVal['new_record'] == 1)) {
                                $tatigData_array = [];
                                $tatigData_array['name'] = $mVal['tatig_name'];
                                $tatigData_array['judgement_id'] = $workOffice->id;
                                $tatigData_array['judgement_name_save'] = $judgement_name_save;
                                $tatig_id = Tatig::create($tatigData_array);
                            } elseif (($mVal['deleted_rec'] == 1) && (isset($mVal['tatig_id'])) && ($mVal['tatig_id'] > 0)) {
                                // if the tagtig is deleted then, also delete from db
                                $tatigDel = Tatig::where('id', $mVal['tatig_id']);
                                $tatigDel->delete();
                            } elseif ((isset($mVal['tatig_id'])) && ($mVal['tatig_id'] > 0) && (isset($mVal['tatig_name']))) {
                                // lets update the record
                                $tatigRec = Tatig::find($mVal['tatig_id']);
                                $tatigRec->name = $mVal['tatig_name'];
                                $tatigRec->save();
                            }

                        }
                    }
                }
                $msg = 'UPDATED';
            } else {
                $workOffice = Jugendamt::create($field_array);
                $rate_details = $input['rate_details'];
                $rate_details = json_decode($rate_details, true);
                if (is_array($rate_details) || is_object($rate_details)) {
                    foreach ($rate_details as $mKey => $mVal) {
                        if (! empty($mVal['valid_from_p'])) {
                            $rateData_array = [];
                            $rateData_array['main_id'] = $workOffice->id;
                            $rateData_array['valid_from'] = (isset($mVal['valid_from_p'])) ? $mVal['valid_from_p'] : '';
                            $rateData_array['rate_val'] = (isset($mVal['rate_val'])) ? $mVal['rate_val'] : '';
                            $rateData_array['rate_val_alt'] = (isset($mVal['rate_val_alt'])) ? $mVal['rate_val_alt'] : '';
                            $rateData_array['rate_for'] = ($request['mod_check'] == 0) ? 1 : 3;
                            $rateData_array['modified_by'] = Auth::id();
                            $rateData_array['created_by'] = Auth::id();
                            $rate_id = Rate::create($rateData_array);
                        }
                    }
                }
                $rate_km_details = $input['rate_km_details'];
                $rate_km_details = json_decode($rate_km_details, true);
                if (is_array($rate_km_details) || is_object($rate_km_details)) {
                    foreach ($rate_km_details as $mKey => $mVal) {
                        if (! empty($mVal['valid_from_p'])) {
                            $ratekmData_array = [];
                            $ratekmData_array['main_id'] = $workOffice->id;
                            $ratekmData_array['valid_from'] = $mVal['valid_from_p'];
                            $ratekmData_array['rate_val'] = $mVal['rate_val'];
                            $ratekmData_array['rate_for'] = 1;
                            $ratekmData_array['modified_by'] = Auth::id();
                            $ratekmData_array['created_by'] = Auth::id();
                            $rate_km_id = RateKM::create($ratekmData_array);
                        }
                    }
                }
                $rate_km_details1 = $input['rate_km_details1'];
                $rate_km_details1 = json_decode($rate_km_details1, true);
                if (is_array($rate_km_details1) || is_object($rate_km_details1)) {
                    foreach ($rate_km_details1 as $mKey => $mVal) {
                        if (! empty($mVal['valid_from_p'])) {
                            $ratekmData_array1 = [];
                            $ratekmData_array1['main_id'] = $workOffice->id;
                            $ratekmData_array1['valid_from'] = $mVal['valid_from_p'];
                            $ratekmData_array1['rate_val'] = $mVal['rate_val'];
                            $ratekmData_array1['rate_for'] = 2;
                            $ratekmData_array1['modified_by'] = Auth::id();
                            $ratekmData_array1['created_by'] = Auth::id();
                            $rate_km_id1 = RateKM::create($ratekmData_array1);
                        }
                    }
                }
                $tatig_details = $input['tatig_details'];
                $tatig_details = json_decode($tatig_details, true);
                if (is_array($tatig_details) || is_object($tatig_details)) {
                    foreach ($tatig_details as $mKey => $mVal) {
                        if (! empty($mVal['tatig_name'])) {
                            $judgement_name_save = str_replace("\r\n", ' ', $workOffice->name);
                            $judgement_name_save = str_replace("\n", ' ', $judgement_name_save);
                            $judgement_name_save = str_replace("\r", ' ', $judgement_name_save);

                            $tatigData_array = [];
                            $tatigData_array['name'] = $mVal['tatig_name'];
                            $tatigData_array['judgement_id'] = $workOffice->id;
                            $tatigData_array['judgement_name_save'] = $judgement_name_save;
                            $tatig_id = Tatig::create($tatigData_array);
                        }
                    }
                }
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $workOffice->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }
}
