<?php

namespace App\Http\Controllers;

use App\CustomClass\MISFunctions;
use App\Helpers\AdminHelper;
use App\Models\SickDay;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;

class SickDayReqController extends Controller
{
    // private $dbField_array		=	array('user_id'=>'user_id', 'approved'=>'approved', 'from_date'=>'from_date', 'to_date'=>'to_date', 'first_half'=>'first_half', 'last_half'=>'last_half', 'total_days'=>'total_days', 'type'=>'type');
    // private $GridField_array	=	array('GID'=>'id', 'Userid'=>'user_id', 'Approved'=>'approved', 'Fromdate'=>'from_date','Todate'=>'to_date', 'Firsthalf'=>'first_half', 'Lasthalf'=>'last_half', 'Totaldays'=>'total_days','Type'=>'type');
    // private $GridTitle_array	=	array('Userid'=>'user_id', 'Approved'=>'approved', 'Fromdate'=>'from_date','Todate'=>'to_date','Firsthalf'=>'first_half', 'Lasthalf'=>'last_half', 'Totaldays'=>'total_days','Type'=>'type');

    private $dbField_array = ['user_id' => 'user_id', 'approved' => 'approved', 'from_date' => 'from_date', 'to_date' => 'to_date', 'first_half' => 'first_half', 'last_half' => 'last_half', 'total_days' => 'total_days', 'type' => 'type'];

    private $GridField_array = ['GID' => 'id', 'user_id' => 'uname', 'approved' => 'approved', 'from_date' => 'from_date', 'to_date' => 'to_date', 'first_half' => 'first_half', 'last_half' => 'last_half', 'total_days' => 'total_days', 'type' => 'type'];

    private $GridTitle_array = ['user_id' => 'user_id', 'approved' => 'approved', 'from_date' => 'from_date', 'to_date' => 'to_date', 'first_half' => 'first_half', 'last_half' => 'last_half', 'total_days' => 'total_days', 'type' => 'type'];

    private $SickDay_Edit_array = ['GID' => 'id', 'user_id' => 'user_id', 'approved' => 'approved', 'from_date' => 'from_date', 'to_date' => 'to_date', 'first_half' => 'first_half', 'last_half' => 'last_half', 'total_days' => 'total_days', 'type' => 'type', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at'];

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
        $user = $request->user();

        $Query = SickDay::query()->join('users', 'users.id', '=', 'sickday_req.user_id')->where('sickday_req.status', 1); // ->where('deleted_at', NULL);

        $request['showLeaves'] = trim($request['showLeaves']);
        if ($request['showLeaves']) {
            $current_year = Carbon::now()->format('Y');
            $next_year = Carbon::now()->addYear()->format('Y');
            // $Query->whereIn( DB::raw('YEAR(from_date)'),array($current_year,$next_year));

            $Query->where(function ($query) use ($current_year, $next_year) {
                $query->where(DB::raw('YEAR(from_date)'), '=', $current_year)->orWhere(DB::raw('YEAR(to_date)'), '=', $current_year)->orWhere(DB::raw('YEAR(from_date)'), '=', $next_year)->orWhere(DB::raw('YEAR(to_date)'), '=', $next_year);
            });
        }

        $year = trim($request['year']);
        if ($year > 0) {
            $Query->where(function ($query) use ($year) {
                $query->where(DB::raw('YEAR(from_date)'), '=', $year)->orWhere(DB::raw('YEAR(to_date)'), '=', $year);
            });
            // $Query->where( DB::raw('YEAR(from_date)'),'=',$request['year']);
        }

        $month = trim($request['month']);
        if ($month > 0) {
            $Query->where(function ($query) use ($month) {
                $query->where(DB::raw('MONTH(from_date)'), '=', $month)->orWhere(DB::raw('MONTH(to_date)'), '=', $month);
            });
        }

        $request['fester'] = trim($request['fester']);
        if ($request['fester']) {
            $Query->where('users.fester', '=', $request['fester']);
        }

        $request['user_id'] = trim($request['user_id']);
        if ($request['user_id']) {
            $Query->where('sickday_req.user_id', '=', $request['user_id']);
        }

        $request['userid'] = trim($request['userid']);
        if ($request['userid'] != '' && ($user->limited_admin_rights === 0)) {
            $Query->where('sickday_req.user_id', '=', $request['userid']);
        }

        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check']) {
            $Query->where('users.mod_check', '=', $request['mod_check']);
        }

        $request['from_date'] = trim($request['from_date']);
        if ($request['from_date']) {
            $Query->where('from_date', 'LIKE', "%{$request['from_date']}%");

        }
        $request['Todate'] = trim($request['Todate']);
        if ($request['Todate']) {
            $Query->where('to_date', 'LIKE', "%{$request['Todate']}%");

        }

        $request['Firsthalf'] = trim($request['Firsthalf']);
        if ($request['Firsthalf']) {
            $Query->where('first_half', 'LIKE', "%{$request['Firsthalf']}%");
        }

        $request['Lasthalf'] = trim($request['Lasthalf']);
        if ($request['Lasthalf']) {
            $Query->where('last_half', 'LIKE', "%{$request['Lasthalf']}%");
        }

        // $total_data				=	$Query->get(DB::raw('count(sickday_req.id) as count_records'));

        $sum_total_days = $Query->get(DB::raw('sum(sickday_req.total_days) as sum_total_days'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'from_date';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('sickday_req.user_id', 'asc');
            // $Query->orderBy('first_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        $Query->selectRaw('sickday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname,date_format(sickday_req.from_date,"%m") as from_month,date_format(sickday_req.to_date,"%m") as to_month');

        $data_array = $Query->get();

        $grid_data = [];
        $grid = [];
        $row_count = 0;

        $month_data_fetched = [];
        $sum_total_days = 0;

        foreach ($data_array as $k1 => $data) {
            // if ($db_field == "holiday"){
            // 	$grid_data[$row_count][$grd_field]	=	str_replace("on","",$data[$db_field]);
            // }
            if ($data['from_month'] != $data['to_month']) {
                $xy = strtotime($data['from_date']);
                $xi = strtotime($data['to_date']);
                $rows = [];

                $counter = 0;
                $startDate = date('Y-m-d', $xy);
                $endDate = date('Y-m-d', $xi);

                $c = 0;

                while ($xy <= $xi) {
                    $currDate = date('Y-m-d', $xy);

                    $month_check = date('m', $xy);
                    $year_check = date('Y', $xy);

                    if (! isset($month_data_fetched[$month_check.'-'.$year_check])) {
                        $month_data = [];
                        [$month_data['working_days'], $month_data['holidays'], $month_data['all_month_days']] = MISFunctions::working_days_of_month(['month' => $month_check, 'year' => $year_check]);
                        $month_data_fetched[$month_check.'-'.$year_check] = $month_data;
                    }

                    if ((isset($previous_month)) && ($previous_month != '') && ($previous_month != $month_check)) {
                        // next month started
                        $counter++;
                        $rows[$counter]['tot_days'] = 0;
                        // here we need to start new grid row
                        $rows[$counter]['start'] = $currDate;
                    }

                    if ($c == 0) {
                        $rows[$counter]['start'] = $currDate;
                        $rows[$counter]['tot_days'] = 0;
                    }
                    $rows[$counter]['end'] = $currDate;

                    // check if this date is a weekend / monthly holiday/
                    if (in_array(date('w', strtotime($currDate)), [0, 6])) {
                        // skip adding weekends
                    } elseif ((isset($month_data_fetched[$month_check.'-'.$year_check])) && (isset($month_data_fetched[$month_check.'-'.$year_check]['holidays'])) && (isset($month_data_fetched[$month_check.'-'.$year_check]['holidays'][$currDate]))) {
                        if ($month_data_fetched[$month_check.'-'.$year_check]['holidays'][$currDate] == 1) {
                            // we leave out the public holidays
                        } elseif ($month_data_fetched[$month_check.'-'.$year_check]['holidays'][$currDate] == 0.5) {
                            $rows[$counter]['tot_days'] = $rows[$counter]['tot_days'] + 0.5;
                        }
                    } elseif ($year_check != $year) {
                        // if the leave if of a different year than what is selected we skip that.
                    } else {
                        $rows[$counter]['tot_days']++;
                    }

                    $rows[$counter]['year_check'] = $year_check;
                    $previous_month = $month_check;
                    $xy = strtotime('+1 day', $xy);
                    $c++;
                }

                $row_text_from_date = $row_text_to_date = '';
                $row_text_tot_days = 0;
                if (is_array($rows)) {
                    foreach ($rows as $i => $row_data) {

                        // if the row is of different yera we skip printing this.
                        if ($row_data['year_check'] != $year) {
                            continue;
                        }

                        foreach ($this->GridField_array as $grd_field => $db_field) {
                            if ($db_field == 'from_date') {
                                //								$grid_data[$row_count][$grd_field]	=	$row_data['start'];
                                $row_text_from_date .= Carbon::parse($row_data['start'])->format('d.m.Y')."\r\n";
                            } elseif ($db_field == 'to_date') {
                                // $grid_data[$row_count][$grd_field]	=	$row_data['end'];
                                $row_text_to_date .= Carbon::parse($row_data['end'])->format('d.m.Y')."\r\n";
                            } elseif ($db_field == 'total_days') {
                                $row_text_tot_days += $row_data['tot_days'];
                                // $grid_data[$row_count][$grd_field]	=	$row_data['tot_days'];
                                // $sum_total_days += $row_data['tot_days'];
                            }
                        }
                        // $row_count++;
                    }
                }

                foreach ($this->GridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                    if ($db_field == 'from_date') {
                        $grid_data[$row_count]['from_date'] = Carbon::parse($data[$db_field])->format('d.m.Y');
                    } elseif ($db_field == 'to_date') {
                        $grid_data[$row_count]['to_date'] = Carbon::parse($data[$db_field])->format('d.m.Y');
                    }
                }
                $grid_data[$row_count]['from_date_str'] = $row_text_from_date;
                $grid_data[$row_count]['to_date_str'] = $row_text_to_date;
                if (($data['last_half'] == 1) || ($data['first_half'] == 1)) {
                    $row_text_tot_days = $row_text_tot_days - 0.5;
                }
                $grid_data[$row_count]['tot_days_str'] = AdminHelper::format_number_only_replace($row_text_tot_days);
                $sum_total_days += $row_text_tot_days;
                $row_count++;
            } else {
                foreach ($this->GridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                    if ($db_field == 'from_date') {
                        $grid_data[$row_count]['from_date_str'] = Carbon::parse($data[$db_field])->format('d.m.Y');
                        $grid_data[$row_count]['from_date'] = Carbon::parse($data[$db_field])->format('d.m.Y');
                    } elseif ($db_field == 'to_date') {
                        $grid_data[$row_count]['to_date_str'] = Carbon::parse($data[$db_field])->format('d.m.Y');
                        $grid_data[$row_count]['to_date'] = Carbon::parse($data[$db_field])->format('d.m.Y');
                    } elseif ($db_field == 'total_days') {
                        $grid_data[$row_count]['tot_days_str'] = AdminHelper::format_number_only_replace($data[$db_field]);
                    }
                }
                $sum_total_days += $data['total_days'];
                $row_count++;
            }
        }

        $grid['title'] = $this->GridTitle_array;
        $grid['data'] = $grid_data;
        $grid['sum_total_days'] = $sum_total_days; // $sum_total_days[0]['sum_total_days'];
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

        // $data 					= 	SickDay::find($input['GID']);
        $data = SickDay::query()->join('users', 'users.id', '=', 'sickday_req.user_id')
            ->where('sickday_req.id', $input['GID'])
            ->orderBy('users.first_name', 'asc')
            ->selectRaw('sickday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as users_name')
            ->get();
        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->SickDay_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];
                }
                $view_data['users_name'] = $data1['users_name'];
            }
            $view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);

            return $view_data;
        } else {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function delete($GID)
    {
        $input['GID'] = $GID;
        try {
            $msg = '';
            $id = 0;
            if ($input['GID']) {
                [$msg, $id] = SickDay::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function sickDropDownList(Request $request)
    {
        // $Query				=	SickDay::where('status', 1);
        $Query = SickDay::query()->join('users', 'users.id', '=', 'sickday_req.user_id')->where([['sickday_req.status', '=', 1], ['sickday_req.approved', '=', 1], ['users.fester', '=', 2]]); // ->where('deleted_at', NULL);

        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check']) {
            $Query->where('users.mod_check', '=', $request['mod_check']);
        }

        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check'] >= 0) {
            $Query->where('users.mod_check', '=', $request['mod_check']);
        }

        $request['userId'] = trim($request['userId']);
        if ($request['userId'] != '') {
            $Query->where('sickday_req.user_id', '=', $request['userId']);
        }
        $year = trim($request['year']);
        if ($year > 0) {
            $Query->where(function ($query) use ($year) {
                $query->where(DB::raw('YEAR(from_date)'), '=', $year)->orWhere(DB::raw('YEAR(to_date)'), '=', $year);
            });
            // $Query->where( DB::raw('YEAR(from_date)'),'=',$request['year']);
        }

        // $month = isset($request['month']) ? array_map('intval', explode(',', $request['month'])) : [];
        // if($month > 0)
        // {
        // 	$Query->where(function ($query) use($month){
        // 		$query->whereIn(DB::raw('MONTH(from_date)'),$month)->orWhereIn(DB::raw('MONTH(to_date)'),$month);
        // 	});
        // }
        $Query->orderBy('user_id', 'asc');
        $Query->selectRaw('sickday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $color = '#FFA500';
            $half_day = '';
            if ($data['last_half'] == 1) {
                $color = '#FFC04D';
                $half_day = ' (HT)';
            }

            if ($data['first_half'] == 1) {
                $color = '#FFC04D';
                $half_day = ' (HT)';
            }
            $color = 'rgb(0 0 202)';
            $backgroundcolor = ' rgb(0, 0, 255, 0.3)';
            $dropdown_data[$data['id']]['title'] = $data['uname'].$half_day;
            $dropdown_data[$data['id']]['from_date'] = $data['from_date'];
            $dropdown_data[$data['id']]['to_date'] = $data['to_date'];
            $dropdown_data[$data['id']]['color'] = $color;
            $dropdown_data[$data['id']]['backgroundcolor'] = $backgroundcolor;
            $dropdown_data[$data['id']]['user_id'] = $data['user_id'];
        }

        return $dropdown_data;

    }

    public function holidayreqDropDownList(Request $request)
    {
        $Query = SickDay::whereIn('status', [2, 1]);
        $Query->orderBy('user_id', 'asc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data['user_id']] = $data['from_date'];
        }

        return $dropdown_data;

    }

    public function save(Request $request)
    {
        // echo $user = $request->user()->modules;  exit;

        $input = $request->all();
        $validfields_array = [
            'user_id' => 'required|numeric',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $holiday = SickDay::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $holiday->{$this->dbField_array[$key]} = $val;
                    }
                }
                $holiday->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'UPDATED';
            } else {
                $holiday = SickDay::create($field_array);
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $holiday->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
            // return response()->json(print_r($e, 1));

        }
    }

    public function yearDropDownList(Request $request)
    {
        $Query = SickDay::query()->join('users', 'users.id', '=', 'sickday_req.user_id')->where([['sickday_req.status', '=', 1], ['sickday_req.approved', '=', 1],
        ]); // ->where('deleted_at', NULL);
        $Query->selectRaw('to_date,substr(to_date,1, 4) as year');
        $Query->orderBy('to_date', 'desc');
        $Query->groupBy('year');

        $request['fester'] = trim($request['fester']);
        if ($request['fester']) {
            $Query->where('users.fester', '=', $request['fester']);
        }
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[] = ['label' => $data['year'], 'value' => $data['year']];
        }

        return $dropdown_data;
    }
}
