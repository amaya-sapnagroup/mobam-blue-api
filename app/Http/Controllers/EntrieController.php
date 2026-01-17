<?php

namespace App\Http\Controllers;

use App\CustomClass\ExportFunctions;
use App\Helpers\AdminHelper;
use App\Models\Entrie;
use App\Models\JudgeMonthlyData;
use App\Models\Tatig;
use App\Models\UsersOfficeData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Log;
use Validator;

class EntrieController extends Controller
{
    private $dbField_array = ['total_hours' => 'total_hours', 'name' => 'name', 'drive' => 'drive', 'km' => 'km', 'km_non' => 'km_non', 'hours_non' => 'hours_non', 'description' => 'description', 'date' => 'date', 'entry_type' => 'entry_type', 'hrs_from' => 'hrs_from', 'mins_from' => 'mins_from', 'hrs_to' => 'hrs_to', 'mins_to' => 'mins_to', 'case_id' => 'case_id', 'month_year' => 'month_year', 'user_id' => 'user_id', 'hours' => 'hours', 'total_hours_1' => 'total_hours_1', 'bamberg_date' => 'bamberg_date', 'entry_judge' => 'entry_judge', 'motivation' => 'motivation', 'prognose' => 'prognose', 'particular' => 'particular', 'stunden_option' => 'stunden_option', 'sonstiges' => 'sonstiges', 'mod_check' => 'mod_check', 'ort_uncheck' => 'ort_uncheck', 'ort_option' => 'ort_option', 'method' => 'method', 'ziel' => 'ziel', 'ziel_kein' => 'ziel_kein', 'ziel_urla' => 'ziel_urla', 'erreicht' => 'erreicht', 'code_val' => 'code_val', 'sonstiges_val' => 'sonstiges_val', 'method_val' => 'method_val'];

    private $GridField_array = ['GID' => 'id', 'cTotalhours' => 'total_hours', 'cDate' => 'date', 'cDrive' => 'drive', 'cHoursNon' => 'hours_non', 'cKm' => 'km', 'ckmNon' => 'km_non', 'cEntryType' => 'entry_type_label', 'cInitial' => 'initial', 'entry_date' => 'entry_date', 'stunden_option' => 'stunden_option', 'user_id' => 'user_id'];

    private $GridTitle_array = ['cTotalhours' => 'Hrs', 'cDate' => 'Datum', 'cDrive' => 'Fahrtzeit', 'cHoursNon' => 'Nicht abrechb. Hrs', 'cKm' => 'KM', 'ckmNon' => 'Nicht abrechb.', 'cEntryType' => 'Tätigkeit', 'cInitial' => 'MA', 'entry_date' => 'entry_date', 'stunden_option' => 'stunden_option'];

    private $Entrie_Edit_array = ['GID' => 'id', 'total_hours' => 'total_hours', 'name' => 'name', 'drive' => 'drive', 'km' => 'km', 'km_non' => 'km_non', 'hours_non' => 'hours_non', 'description' => 'description', 'date' => 'date', 'entry_type' => 'entry_type', 'hrs_from' => 'hrs_from', 'mins_from' => 'mins_from', 'hrs_to' => 'hrs_to', 'mins_to' => 'mins_to', 'case_id' => 'case_id', 'month_year' => 'month_year', 'user_id' => 'user_id', 'hours' => 'hours', 'total_hours_1' => 'total_hours_1', 'bamberg_date' => 'bamberg_date', 'entry_judge' => 'entry_judge', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at', 'sonstiges' => 'sonstiges', 'motivation' => 'motivation', 'prognose' => 'prognose', 'particular' => 'particular', 'stunden_option' => 'stunden_option', 'ort_uncheck' => 'ort_uncheck', 'ort_option' => 'ort_option', 'method' => 'method', 'ziel' => 'ziel', 'ziel_kein' => 'ziel_kein', 'ziel_urla' => 'ziel_urla', 'erreicht' => 'erreicht', 'code_val' => 'code_val', 'sonstiges_val' => 'sonstiges_val', 'method_val' => 'method_val'];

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
        $Query = Entrie::query()->where('case_id', $case_id); // ->where('deleted_at', NULL);
        $Query->leftJoin('stammdaten as s', 's.id', '=', 'entries.case_id');
        $Query->leftJoin('users as a', 'a.id', '=', 's.social_worker_id');
        $Query->leftJoin('users as a1', 'a1.id', '=', 'entries.user_id');
        $Query->leftJoin('tatig', 'entries.entry_type', '=', 'tatig.id');
        $Query->whereNotNull('entries.date');
        $Query->whereNotNull('entries.entry_judge');
        // $mod_check	=	trim($request['mod_check']);

        $request['mod_check'] = trim($request['mod_check']);

        $Query->where('entries.mod_check', '=', "{$request['mod_check']}");
        // if($mod_check == '0'){
        // $Query->where('entries.stunden_option','!=',2);
        // }
        $request['entry_user_id'] = trim($request['entry_user_id']);
        if (isset($request['entry_user_id']) && $request['entry_user_id'] > 0) {
            $Query->where('entries.user_id', $request['entry_user_id']);
        }

        $request['cTotalhours'] = trim($request['cTotalhours']);
        if ($request['cTotalhours']) {
            $Query->where('total_hours', 'LIKE', "{$request['cTotalhours']}%");
        }

        $request['month_year'] = trim($request['month_year']);
        if ($request['month_year']) {
            $Query->where('entries.month_year', '=', $request['month_year']);
        }

        $request['cDate'] = trim($request['cDate']);
        if ($request['cDate']) {
            $Query->where('date', 'LIKE', "%{$request['cDate']}%");
        }

        $request['cDrive'] = trim($request['cDrive']);
        if ($request['cDrive']) {
            $Query->where('drive', 'LIKE', "%{$request['cDrive']}%");
        }

        // $total_data				=	$Query->get(DB::raw('count(entries.id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'entries.date';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
            $Query->orderBy('stunden_option', 'asc');
        } else {
            $Query->orderBy('entries.date', 'desc');
            $Query->orderBy('stunden_option', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        $Query->selectRaw('entries.*, TRIM(DATE_FORMAT(entries.date, "%d.%m.%Y")) as date,tatig.name as entry_type_label, REPLACE(entries.hours, ",",".") as chours, REPLACE(entries.hours_non, ",",".") as chours_non,REPLACE(entries.total_hours, ",",".") as ctotal_hours,REPLACE(entries.km, ",",".") as ckm,REPLACE(entries.km_non, ",",".") as ckm_non,REPLACE(entries.drive, ",",".") as cdrive,SUBSTRING(a.first_name,1, 3) as stam_fname, SUBSTRING(a.last_name,1, 3) as stam_lname,    
		SUBSTRING(a1.first_name,1, 3) as entry_fname, SUBSTRING(a1.last_name,1, 3) as entry_lname,entries.date as entry_date, a1.id as user_id');

        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        $entries = [];
        foreach ($data_array as $k1 => $data) {
            $entries[$data['month_year']][$data['date']][$data['id']]['id'] = $data['id'];
            $entries[$data['month_year']][$data['date']][$data['id']]['date'] = $data['date'];
            $entries[$data['month_year']][$data['date']][$data['id']]['total_hours'] = $data['total_hours'];
            $entries[$data['month_year']][$data['date']][$data['id']]['drive'] = $data['drive'];
            $entries[$data['month_year']][$data['date']][$data['id']]['hours_non'] = $data['hours_non'];
            $entries[$data['month_year']][$data['date']][$data['id']]['km'] = $data['km'];
            $entries[$data['month_year']][$data['date']][$data['id']]['km_non'] = $data['km_non'];
            $entries[$data['month_year']][$data['date']][$data['id']]['month_year'] = $data['month_year'];
            $entries[$data['month_year']][$data['date']][$data['id']]['chours'] = $data['chours'];
            $entries[$data['month_year']][$data['date']][$data['id']]['chours_non'] = $data['chours_non'];
            $entries[$data['month_year']][$data['date']][$data['id']]['ctotal_hours'] = $data['ctotal_hours'];
            $entries[$data['month_year']][$data['date']][$data['id']]['ckm'] = $data['ckm'];
            $entries[$data['month_year']][$data['date']][$data['id']]['ckm_non'] = $data['ckm_non'];
            $entries[$data['month_year']][$data['date']][$data['id']]['cdrive'] = $data['cdrive'];
            $entries[$data['month_year']][$data['date']][$data['id']]['entry_date'] = $data['entry_date'];
            $entries[$data['month_year']][$data['date']][$data['id']]['stunden_option'] = $data['stunden_option'];
            $entries[$data['month_year']][$data['date']][$data['id']]['entry_type_label'] = '';
            if ($data['entry_type'] === 0) {
                $entries[$data['month_year']][$data['date']][$data['id']]['entry_type_label'] = 'Nicht abrechenbar';

            }
            if ($data['entry_type'] === -1) {
                $entries[$data['month_year']][$data['date']][$data['id']]['entry_type_label'] = $data['sonstiges'];

            }
            if ($data['entry_type'] > 0) {
                $entries[$data['month_year']][$data['date']][$data['id']]['entry_type_label'] = $data['entry_type_label'];

            }
            if ($data['user_id'] != 38) {
                if ($data['user_id']) {
                    $entries[$data['month_year']][$data['date']][$data['id']]['initial'] = $data['entry_fname'].$data['entry_lname'];
                } else {
                    $entries[$data['month_year']][$data['date']][$data['id']]['initial'] = $data['stam_fname'].$data['stam_lname'];
                }
            } else {
                $entries[$data['month_year']][$data['date']][$data['id']]['initial'] = 'SW';
            }
            $entries[$data['month_year']][$data['date']][$data['id']]['user_id'] = $data['user_id'];
        }
        // Log::info($entries);

        foreach ($entries as $key1 => $user_value) {
            $chours = 0;
            $chours_non = 0;
            $ctotal_hours = 0;
            $ckm = 0;
            $ckm_non = 0;
            $cdrive = 0;
            $user_entries_ids = [];
            foreach ($user_value as $userkey => $value1) {
                $user_chours = 0;
                $user_chours_non = 0;
                $user_ctotal_hours = 0;
                $user_ckm = 0;
                $user_ckm_non = 0;
                $user_cdrive = 0;
                $user_initial = '';
                foreach ($value1 as $key => $value) {
                    // $month_field = $data['month'];
                    // $year_field = $data['year'];
                    if ($value['stunden_option'] != 2) {

                        foreach ($this->GridField_array as $grd_field => $db_field) {
                            if ($db_field == 'total_hours') {
                                $value[$db_field] = AdminHelper::replace_hours($value[$db_field], ',', $value['entry_date']);
                            }
                            // $value[$db_field] = str_replace(",15", ",25", $value[$db_field]);
                            // $value[$db_field] = str_replace(",30", ",50", $value[$db_field]);
                            // $value[$db_field] = str_replace(",45", ",75", $value[$db_field]);

                            $grid_data[$row_count][$grd_field] = $value[$db_field];

                        }

                        $value['ctotal_hours'] = AdminHelper::replace_hours($value['ctotal_hours'], '', $value['entry_date']);
                        // $value['ctotal_hours'] = str_replace(".15", ".25", $value['ctotal_hours']);
                        // $value['ctotal_hours'] = str_replace(".30", ".50", $value['ctotal_hours']);
                        // $value['ctotal_hours'] = str_replace(".45", ".75", $value['ctotal_hours']);

                        $chours += (isset($value['chours']) && $value['chours'] != '') ? (float) $value['chours'] : 0;
                        $chours_non += (isset($value['chours_non']) && $value['chours_non'] != '') ? (float) $value['chours_non'] : 0;
                        $ctotal_hours += (isset($value['ctotal_hours']) && $value['ctotal_hours'] != '') ? (float) $value['ctotal_hours'] : 0;
                        $ckm += (isset($value['ckm']) && $value['ckm'] != '') ? (float) $value['ckm'] : 0;
                        $ckm_non += (isset($value['ckm_non']) && $value['ckm_non'] != '') ? (float) $value['ckm_non'] : 0;
                        $cdrive += (isset($value['cdrive']) && $value['cdrive'] != '') ? (float) $value['cdrive'] : 0;

                        if (! isset($user_entries_ids[$key1][$value['user_id']])) {
                            $user_entries_ids[$key1][$value['user_id']] = [
                                'user_chours' => 0,
                                'user_chours_non' => 0,
                                'user_ctotal_hours' => 0,
                                'user_ckm' => 0,
                                'user_ckm_non' => 0,
                                'user_cdrive' => 0,
                                'user_initial' => '',
                            ];
                        }

                        $user_chours = (isset($value['chours']) && $value['chours'] != '') ? (float) $value['chours'] : 0;
                        $user_entries_ids[$key1][$value['user_id']]['user_chours'] += $user_chours;

                        $user_chours_non = (isset($value['chours_non']) && $value['chours_non'] != '') ? (float) $value['chours_non'] : 0;
                        $user_entries_ids[$key1][$value['user_id']]['user_chours_non'] += $user_chours_non;

                        $user_ctotal_hours = (isset($value['ctotal_hours']) && $value['ctotal_hours'] != '') ? (float) $value['ctotal_hours'] : 0;
                        $user_entries_ids[$key1][$value['user_id']]['user_ctotal_hours'] += $user_ctotal_hours;

                        $user_ckm = (isset($value['ckm']) && $value['ckm'] != '') ? (float) $value['ckm'] : 0;
                        $user_entries_ids[$key1][$value['user_id']]['user_ckm'] += $user_ckm;

                        $user_ckm_non = (isset($value['ckm_non']) && $value['ckm_non'] != '') ? (float) $value['ckm_non'] : 0;
                        $user_entries_ids[$key1][$value['user_id']]['user_ckm_non'] += $user_ckm_non;

                        $user_cdrive = (isset($value['cdrive']) && $value['cdrive'] != '') ? (float) $value['cdrive'] : 0;
                        $user_entries_ids[$key1][$value['user_id']]['user_cdrive'] += $user_cdrive;

                        $user_initial = $value['initial'];
                        $user_entries_ids[$key1][$value['user_id']]['user_initial'] = $user_initial;

                        $row_count++;
                    }
                }

            }
            // Log::info($user_entries_ids);
            foreach ($user_entries_ids as $user_ent_val1) {
                foreach ($user_ent_val1 as $user_ent_k => $user_ent_val) {
                    foreach ($this->GridField_array as $grd_field1 => $db_field1) {
                        if ($grd_field1 == 'cDate') {
                            $grid_data[$row_count][$grd_field1] = $user_ent_val['user_initial'];
                        } elseif ($grd_field1 == 'cTotalhours') {
                            $grid_data[$row_count][$grd_field1] = number_format((float) $user_ent_val['user_ctotal_hours'], 2, ',', '.');
                        } elseif ($grd_field1 == 'cDrive') {
                            $grid_data[$row_count][$grd_field1] = number_format((float) $user_ent_val['user_cdrive'], 2, ',', '.');
                        } elseif ($grd_field1 == 'cHoursNon') {
                            $grid_data[$row_count][$grd_field1] = number_format((float) $user_ent_val['user_chours_non'], 2, ',', '.');
                        } elseif ($grd_field1 == 'cKm') {
                            $grid_data[$row_count][$grd_field1] = number_format((float) $user_ent_val['user_ckm'], 2, ',', '.');
                        } elseif ($grd_field1 == 'ckmNon') {
                            $grid_data[$row_count][$grd_field1] = number_format((float) $user_ent_val['user_ckm_non'], 2, ',', '.');
                        } elseif ($grd_field1 == 'GID') {
                            $grid_data[$row_count][$grd_field1] = 0;
                        } else {
                            $grid_data[$row_count][$grd_field1] = '';
                        }
                    }
                    $row_count++;
                }

            }
            $month_split = explode('-', $key1);
            $month_field = $month_split[0];
            $year_field = isset($month_split[1]) ? $month_split[1] : ' ';
            foreach ($this->GridField_array as $grd_field1 => $db_field1) {

                if ($grd_field1 == 'cDate') {
                    $label = __('months.format_1.'.Str::padLeft($month_field, 2, '0')).' '.$year_field;
                    $grid_data[$row_count][$grd_field1] = 'Gesamt '.$label;
                } elseif ($grd_field1 == 'cTotalhours') {
                    $grid_data[$row_count][$grd_field1] = number_format((float) $ctotal_hours, 2, ',', '.');
                } elseif ($grd_field1 == 'cDrive') {
                    $grid_data[$row_count][$grd_field1] = number_format((float) $cdrive, 2, ',', '.');
                } elseif ($grd_field1 == 'cHoursNon') {
                    $grid_data[$row_count][$grd_field1] = number_format((float) $chours_non, 2, ',', '.');
                } elseif ($grd_field1 == 'cKm') {
                    $grid_data[$row_count][$grd_field1] = number_format((float) $ckm, 2, ',', '.');
                } elseif ($grd_field1 == 'ckmNon') {
                    $grid_data[$row_count][$grd_field1] = number_format((float) $ckm_non, 2, ',', '.');
                } elseif ($grd_field1 == 'GID') {
                    $grid_data[$row_count][$grd_field1] = 0;
                } else {
                    $grid_data[$row_count][$grd_field1] = '';
                }
            }
            $row_count++;

            $now = Carbon::now()->format('Y-m-d');
            $Query1 = DB::table('judge_monthly_deta')->where('user_id', $case_id)->where('judge_monthly_deta.date_from', '<=', $now)->orderBy('judge_monthly_deta.date_from', 'DESC');

            $Query1->selectRaw('judge_monthly_deta.judge');
            // Get the results and return them.
            $data_array1 = $Query1->first();

            if (((isset($data_array1->judge)) && ($data_array1->judge == 1)) && ($value['stunden_option'] == 2)) {

                foreach ($this->GridField_array as $grd_field1 => $db_field1) {
                    if ($grd_field1 == 'cDate') {
                        $label = $month_field.'/'.$year_field;
                        $grid_data[$row_count][$grd_field1] = 'Fachliche Einschätzung'.' '.$label;
                    } elseif ($grd_field1 == 'cInitial') {
                        $grid_data[$row_count][$grd_field1] = $value['initial'];
                    } elseif ($grd_field1 == 'stunden_option') {
                        $grid_data[$row_count][$grd_field1] = $value['stunden_option'];
                    } elseif ($grd_field1 == 'GID') {
                        $grid_data[$row_count][$grd_field1] = $value['id'];
                    } else {
                        $grid_data[$row_count][$grd_field1] = '';
                    }
                }
                $row_count++;
            }
        }

        $grid['title'] = $this->GridTitle_array;
        $grid['data'] = $grid_data;

        // $grid['total_records']	=	$total_data[0]['count_records'];
        // mail("a","a",print_r($grid,1));
        return $grid;

    }

    public function monthYearDropDown(Request $request)
    {
        $current_month = date('m');
        $current_year = date('Y');
        $start_date = '2022-01-01';
        $end_date = date('Y-m-d', strtotime('+1 month'));
        $months = [];
        for ($i = strtotime($start_date); $i <= strtotime($end_date); $i = strtotime('+1 month', $i)) {
            $month = date('m', $i);
            $year = date('Y', $i);
            $months[] = $month.'-'.$year;
        }
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;

        $Query = Entrie::query();
        $Query->where('case_id', $case_id);
        $Query->where('entries.stunden_option', 2)->orderBy('entries.month_year', 'DESC');

        $Query->selectRaw('entries.*');
        // Get the results and return them.
        $data_array1 = $Query->get();
        $dropdown_data1 = [];
        foreach ($data_array1 as $k1 => $data) {
            $dropdown_data1[] = $data['month_year'];
        }
        $result = array_diff($months, $dropdown_data1);
        $result = array_reverse($result);

        return $result;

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

        $data = Entrie::query()->join('users', 'entries.user_id', '=', 'users.id')->leftJoin('tatig', 'entries.entry_type', '=', 'tatig.id')->where('entries.id', $input['GID'])->selectRaw('entries.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as super_user_label,tatig.name as entry_type_label')->get();

        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->Entrie_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];
                    $view_data['entry_type_label'] = $data1['entry_type_label'];
                    if ($data1['entry_type'] == -1) {
                        $view_data['entry_type_label'] = 'Sonstiges';
                    }
                    $view_data['super_user_name'] = $data1['super_user_label'];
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
                [$msg, $id] = Entrie::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function tatigDropDownList(Request $request)
    {
        // mail("1","1",print_r($request['entry_type'],1));
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;
        // mail("1","1",print_r($case_id,1));
        $current_month = Carbon::now()->format('m');
        $year = Carbon::now()->format('y');
        $month_year = $current_month.'-'.$year;
        $integration = (isset($request['mod_check'])) ? $request['mod_check'] : 0;
        $Que = DB::table('entries')->where('case_id', $case_id)->selectRaw('entries.mod_check,entries.entry_judge,entries.entry_type');
        $que = $Que->first();
        $entry_judge = '';
        if (isset($que->mod_check) && (is_object($que))) {
            $integration = $que->mod_check;
            $entry_judge = $que->entry_judge;
            $entry_type = $que->entry_type;
        }
        // foreach($Que as $k1=>$data)
        // {
        // 	$dropdown_data[]	=	$data->entry_type;
        // }
        // $dataList = collect(collect(array_filter($dropdown_data))->unique())->implode(',');
        // mail('12','12',print_r($entry_type,1));

        // get the jugendamt_id and variable
        $qry = DB::table('stammdaten')->leftJoin('variables', 'variables.id', '=', 'stammdaten.variable_id')->where('stammdaten.id', $case_id)->selectRaw('stammdaten.variable_id, variables.name')->get();
        if ((is_object($qry))) {
            $variable_id_entries = $qry[0]->name;
        }

        // get monthly  judgement values
        $judgeDetails = ExportFunctions::caseJudgement(['month_id' => $month_year, 'integration' => $integration, 'case_id' => $case_id, 'month' => $current_month, 'year' => $year]);
        if (isset($judgeDetails['judgeId']) && $judgeDetails['judgeId'] > 0) {
            $jugendamt_id_entries = $judgeDetails['name1'];
            $entry_judge = $judgeDetails['judgeId'];
        }

        //
        // $jugendamt_found = 0;
        $actual_judge_value = $entry_judge;

        $mabname = ExportFunctions::caseMabnahmeSageXML(['case_id' => $case_id, 'month_id' => $month_year]);
        if (isset($mabname['mabnahme'])) {
            $variable_id_entries = $mabname['mabnahme'];
        }

        // $Que1 = DB::table('entries')->where('entry_judge',$entry_judge)->selectRaw('entries.case_id,entries.entry_judge');
        // $que1 = $Que1->distinct()->get();

        // foreach($que1 as $k2=>$data2)
        // {
        // 	$ecase[]	=	$data2->case_id;
        // }
        // mail("11","11",print_r($ecase,1));

        // if(in_array($case_id, $ecase)){
        // 	$Query	=	Tatig::query()->join('entries','entries.entry_judge', '=', 'tatig.judgement_id')->where('entries.case_id',$case_id)->where('tatig.judgement_id','=',$entry_judge)->whereNotIn('tatig.id', [11,10,18,23,24,44]);
        // 			// mail("1","1",print_r($Query,1));
        // }else {
        $Query = Tatig::query()->where('tatig.judgement_id', '=', $entry_judge)->whereNotIn('tatig.id', [11, 10, 18, 23, 24, 44]);
        // mail("2","2","in");
        // }

        if (isset($entry_type) && $entry_type > 0) {
            $Query->whereRaw("(tatig.active ='1' or tatig.id =?)", [$entry_type]);
            // $Query->whereRaw("(tatig.active ='1' or tatig.id in ($entry_type))");
        } else {
            $Query->where('tatig.active', 1);
        }

        if ($actual_judge_value == 2 && ($variable_id_entries == 'Betreutes Wohnen')) {
            $Query->whereIn('tatig.name', ['Wohnungssuche',
                'Basisversorgung (Einkauf, Essenzubereitung, Wohnungseinrichtung)',
                'Hausbesuch sonstiges',
                'Begleitung bei Ämtern und Institutionen',
                'Begleitung bei Sonstigem',
                'Gespräch persönliche Entwicklung',
                'Krisenintervention',
                'Hilfeplangespräch',
                'Berufl. u. schulische Begleitung',
                'Freizeitpädagogische Maßnahme',
                'Elternkontakt',
                'Kontakte mit dem sozialen Umfeld des Jugendlichen',
                'Krisenintervention']
            );

        } elseif ($actual_judge_value == 1) {
            $Query->where('tatig.name', 'Bürotermin1');
        }

        $Query->orderBy('tatig.name', 'asc');
        // Get the results and return them.
        $Query->selectRaw('tatig.*');

        $data_array = $Query->get();
        // mail("11","11",print_r($data_array,1));
        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data['id']] = $data['name'];
            $bamberg_jugendamt_id = $data['jugendamt_id'];
        }
        if (isset($judgeDetails['judgeId']) && $judgeDetails['judgeId'] > 0) {
            $bamberg_jugendamt_id = $judgeDetails['name1'];
        }

        return [$dropdown_data, $bamberg_jugendamt_id];

    }

    public function judgval(Request $request)
    {
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;
        $now = Carbon::now()->format('Y-m-d');
        $Query = JudgeMonthlyData::query()->where('user_id', $case_id)->where('judge_monthly_deta.date_from', '<=', $now)->orderBy('judge_monthly_deta.date_from', 'DESC');

        $Query->selectRaw('judge_monthly_deta.judge');
        // Get the results and return them.
        $data_array1 = $Query->distinct()->get();
        $dropdown_data = [];
        foreach ($data_array1 as $k1 => $data) {
            // $dropdown_data[$data['id']]	=	$data['judge'];
            $dropdown_data[] = $data['judge'];
        }

        // mail("a","a",print_r($dropdown_data,1));
        return $dropdown_data;

    }

    public function save(Request $request)
    {
        $input = $request->all();
        /*$validfields_array		=	[
                                        'date'=>'required|string|max:255',
                                    ];

        $validator 				= 	Validator::make($input, $validfields_array);
        if($validator->fails())
        {
            return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }*/
        $now = Carbon::now();
        $startOfMonth = $now->startOfMonth('Y-m-d');
        // $endOfMonth = $now->endOfMonth()->format('Y-m-d');
        $endOfMonth = date('Y-m-t', strtotime($input['date'])); // we need to take the netry date to get correct youth office
        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $variable = Entrie::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $variable->{$this->dbField_array[$key]} = $val;
                    }
                }

                if (isset($input['stunden_option']) && $input['stunden_option'] == '2') {
                    if (! empty($input['month_year'])) {
                        $d = explode('-', $input['month_year']);
                        $variable->date = date('Y-m-d', mktime(0, 0, 0, $d[0], 1, $d[1]));
                    }
                }

                $variable->save();

                $entry_judge = 0;

                $data = JudgeMonthlyData::query()->leftJoin('jugendamt', 'jugendamt.id', '=', 'judge_monthly_deta.judge')->leftJoin('ansprechpartner', 'ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->where('judge_monthly_deta.user_id', $input['case_id'])->where('judge_monthly_deta.date_from', '<=', $endOfMonth)->selectRaw('jugendamt.id as entry_judge')->get();
                if ($data) {
                    foreach ($data as $k1 => $data1) {
                        $entry_judge = $data1['entry_judge'];
                    }
                }
                if (isset($input['stunden_option']) && $input['stunden_option'] == '2') {
                    $entry_judge = 1;
                }
                $upd_entries = Entrie::find($variable->id);
                $upd_entries->entry_judge = $entry_judge;
                $upd_entries->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'UPDATED';
            } else {
                $entry_judge = 0;
                $ent_details = $input['ent_details'];
                $ent_details = json_decode($ent_details, true);
                if (is_array($ent_details) || is_object($ent_details)) {

                    $endOfMonth = date('Y-m-t', strtotime('01-'.$input['month_year']));
                    $data = JudgeMonthlyData::query()->leftJoin('jugendamt', 'jugendamt.id', '=', 'judge_monthly_deta.judge')->leftJoin('ansprechpartner', 'ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->where('judge_monthly_deta.user_id', $input['case_id'])->where('judge_monthly_deta.date_from', '<=', $endOfMonth)->selectRaw('jugendamt.id as entry_judge')->get();
                    if ($data) {
                        foreach ($data as $k1 => $data1) {
                            $entry_judge = $data1['entry_judge'];
                        }
                    }

                    foreach ($ent_details as $mKey => $mVal) {
                        // if(empty($entry_id)){
                        if (! empty($mVal['entry_hours']) || ! empty($mVal['entry_hours_non']) || ! empty($mVal['entry_km']) || ! empty($mVal['entry_km_non'])) {
                            if (empty($mVal['entry_id'])) {
                                // $entData = Entrie::where([['case_id','=',$input['case_id']],['date','=',$mVal['entry_date']]]);
                                // $entData->delete();
                                $MabData_array = [];
                                $MabData_array['case_id'] = $input['case_id'];
                                $MabData_array['date'] = $mVal['entry_date'];
                                $MabData_array['hours'] = $mVal['entry_hours'];
                                $MabData_array['total_hours'] = $mVal['entry_hours'];
                                $MabData_array['hours_non'] = $mVal['entry_hours_non'];
                                $MabData_array['km'] = $mVal['entry_km'];
                                $MabData_array['km_non'] = $mVal['entry_km_non'];
                                $MabData_array['drive'] = $mVal['entry_drive'];
                                $MabData_array['hrs_from'] = 0;
                                $MabData_array['mins_from'] = 0;
                                $MabData_array['hrs_to'] = 0;
                                $MabData_array['mins_to'] = 0;
                                $MabData_array['month_year'] = $input['month_year'];
                                $MabData_array['entry_type'] = $input['entry_type'];
                                $MabData_array['user_id'] = $input['user_id'];
                                $MabData_array['bamberg_date'] = $input['bamberg_date'];
                                $MabData_array['stunden_option'] = $input['stunden_option'];
                                $MabData_array['sonstiges'] = $input['sonstiges'];
                                $MabData_array['mod_check'] = $input['mod_check'];
                                $MabData_array['entry_judge'] = $entry_judge;
                                $variable = Entrie::create($MabData_array);
                            } else {
                                $upd_entries = Entrie::find($mVal['entry_id']);
                                $upd_entries->hours = $mVal['entry_hours'];
                                $upd_entries->total_hours = $mVal['entry_hours'];
                                $upd_entries->hours_non = $mVal['entry_hours_non'];
                                $upd_entries->km = $mVal['entry_km'];
                                $upd_entries->km_non = $mVal['entry_km_non'];
                                $upd_entries->drive = $mVal['entry_drive'];
                                $upd_entries->save();
                            }
                        }
                        // }
                    }
                    $msg = 'CREATED';

                    return response()->json(['GID' => 1, 'CID' => $input['case_id'], 'message' => $msg], 201);
                } else {
                    $d = explode('-', $input['month_year']);
                    $variable = Entrie::create($field_array);

                    $data = JudgeMonthlyData::query()->leftJoin('jugendamt', 'jugendamt.id', '=', 'judge_monthly_deta.judge')->leftJoin('ansprechpartner', 'ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->where('judge_monthly_deta.user_id', $input['case_id'])->where('judge_monthly_deta.date_from', '<=', $endOfMonth)->selectRaw('jugendamt.id as entry_judge')->get();
                    if ($data) {
                        foreach ($data as $k1 => $data1) {
                            $entry_judge = $data1['entry_judge'];
                        }
                    }
                    if (isset($input['stunden_option']) && $input['stunden_option'] == '2') {
                        $entry_judge = 1;
                    }

                    $upd_entries = Entrie::find($variable->id);
                    $upd_entries->entry_judge = $entry_judge;
                    if (empty($upd_entries['date'])) {
                        $upd_entries['date'] = date('Y-m-d', mktime(0, 0, 0, $d[0], 1, $d[1]));
                    }
                    $upd_entries->save();
                }
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $variable->id, 'CID' => $variable->case_id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);
            // return response()->json(['GID' => $variable->id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            // return response()->json(['message' => 'Error:','errors' => 'Something is wrong!'], 409);
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);

        }
    }

    public function checkOfficeData(Request $request)
    {
        $user_id = (is_numeric($request['user_id'])) ? $request['user_id'] : 0;
        $date = ($request['date']) ? $request['date'] : '';
        if ($user_id > 0 && ! empty($date)) {
            $Query = UsersOfficeData::query()->where('user_id', $user_id)
                ->where('users_office_data.valid_from', '<=', $date);
            $Query->where(function ($query) use ($date) {
                $query->where('users_office_data.valid_till', '>=', $date)->orWhereNull('users_office_data.valid_till');
            });
            $Query->where('users_office_data.office', '=', 2);
            $Query->orderBy('users_office_data.valid_from', 'DESC');
            $data_array1 = $Query->distinct()->get();

            return count($data_array1);
        } else {
            return 0;
        }

    }
}
