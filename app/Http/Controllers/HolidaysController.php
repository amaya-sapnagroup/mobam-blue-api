<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Log;
use Validator;

class HolidaysController extends Controller
{
    private $dbField_array = ['event' => 'event', 'holiday' => 'holiday', 'half_day' => 'half_day', 'yearly' => 'yearly'];

    // private $dbField_array		=	array('event'=>'event', 'half_day'=>'half_day', 'yearly'=>'yearly');
    private $GridField_array = ['GID' => 'id', 'Holiday' => 'event', 'Date' => 'holiday', 'Halfday' => 'half_day', 'Annual' => 'yearly'];

    private $GridTitle_array = ['Holiday' => 'event', 'Date' => 'holiday', 'Halfday' => 'half_day', 'Annual' => 'yearly'];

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
        // SELECT * FROM `bank_holiday` WHERE status=1 and ( (DATE_FORMAT(holiday, '%m')='12') and yearly='1' or (DATE_FORMAT(holiday, '%m-%Y')='12-2023'))

        $Query = Holiday::query()->where('status', [1, 0]);
        $year = trim($request['year']);
        $month = trim($request['month']);
        if ((isset($year) && $year > 0) && (isset($month) && $month > 0)) {
            $Query = Holiday::query()->where('status', [1, 0])->where(DB::raw("(DATE_FORMAT(holiday,'%m'))"), "$month")->where('yearly', 1)->orWhere(DB::raw("(DATE_FORMAT(holiday,'%m-%Y'))"), "$month-$year"); // ->where('deleted_at', NULL);
        }
        $request['Holiday'] = trim($request['Holiday']);
        if ($request['Holiday']) {
            $Query->where('event', 'LIKE', "{$request['Holiday']}%");
        }

        $holdate = date(format: 'Y.m.d');
        $request['Date'] = trim($request['Date']);
        if ($request['Date']) {
            $Query->where('holiday', 'LIKE', "%{$request['Date']}%");
            $Query->whereRaw('Date(holiday) = ?', [$holdate])->get();
            // $Query->whereRaw("Date(holiday) = '" . date(format:'Y.m.d') . "'")->get();

        }

        $request['Halfday'] = trim($request['Halfday']);
        if ($request['Halfday']) {
            $Query->where('half_day', 'LIKE', "%{$request['Halfday']}%");
        }

        if ($year > 0) {
            $Query->where(function ($query) use ($year) {
                $query->where(DB::raw('YEAR(holiday)'), '=', $year);
            });
            // $Query->where( DB::raw('YEAR(from_date)'),'=',$request['year']);
        }
        if ($month > 0) {
            $Query->where(function ($query) use ($month) {
                $query->where(DB::raw('MONTH(holiday)'), '=', $month);
            });
        }

        $request['Annual'] = trim($request['Annual']);
        if ($request['Annual']) {
            $Query->where('yearly', 'LIKE', "%{$request['Annual']}%");
        }
        // $total_data				=	$Query->get(DB::raw('count(id) as count_records'));

        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'holiday';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('holiday', 'asc');
            // $Query->orderBy('first_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        // $Query->selectRaw('Holiday.*,TRIM(CONCAT(DATE_FORMAT(Holiday.holiday, "%d.%m.%Y")');
        // $Query->whereRaw("Date(holiday) = '" . date(format:'dd-mm-yyyy') . "'")->get();

        $data_array = $Query->get();

        $grid_data = [];
        $grid = [];
        $row_count = 0;

        $year = ($request['year']) ? (int) $request['year'] : date('Y');

        $holiday_dates = [];
        $request['show_yearly'] = trim($request['show_yearly']);

        foreach ($data_array as $k1 => $data) {
            $holiday_dates[] = $data['holiday'];
            foreach ($this->GridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $request['holidaylist'] = trim($request['holidaylist']);
            if ($request['holidaylist'] == 1) {
                $grid_data[$row_count]['weekend'] = 0;
            }
            $row_count++;
            // Log::info($request['show_yearly']);
            if ($data['yearly'] == 1 && $request['show_yearly'] == 1) {

                $date_arr = explode('-', $data['holiday']);
                $new_date = date('Y-m-d', mktime(0, 0, 0, $date_arr[1], $date_arr[2], $year));
                if (! in_array($new_date, $holiday_dates)) {
                    for ($y = $year - 2; $y <= date('Y') + 1; $y++) {
                        $new_date1 = date('Y-m-d', mktime(0, 0, 0, $date_arr[1], $date_arr[2], $y));
                        $grid_data[$row_count]['Holiday'] = $data['event'];
                        $grid_data[$row_count]['Date'] = $new_date1;
                        $grid_data[$row_count]['Halfday'] = $data['half_day'];
                        if (date('w', mktime(0, 0, 0, $date_arr[1], $date_arr[2], $y)) == 0 || date('w', mktime(0, 0, 0, $date_arr[1], $date_arr[2], $y)) == 6) {
                            $grid_data[$row_count]['weekend'] = 1; // if its sat/sunday
                        } else {
                            $grid_data[$row_count]['weekend'] = 0;
                        }

                        $row_count++;
                    }
                }
            }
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

        $data = Holiday::find($input['GID']);
        $view_data = null;
        if ($data) {
            foreach ($this->dbField_array as $grd_field => $db_field) {
                $view_data[$grd_field] = $data[$db_field];
            }

            return $view_data;
        } else {
            return response()->json(['message' => 'Invalid request'], 404);
        }
    }

    public function delete($GID)
    {
        $input['GID'] = $GID;
        try {

            if ($input['GID']) {
                $data = Holiday::find($input['GID']);
                $data->status = 2;
                $data->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'DELETED';
            }

            return response()->json(['GID' => $data->id, 'message' => $msg], 201);

        } catch (\Exception $e) {
            return response()->json(print_r($e, 1));
        }
    }

    public function holEventList(Request $request)
    {
        $Query = Holiday::where('status', 1);
        $Query->orderBy('holiday', 'asc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $color = '#0000FF';
            $half_day = '';
            if ($data['half_day'] == 1) {
                $color = '#4D4DFF';
                $half_day = ' (HT)';
            }
            $color = 'rgb(27 106 62)';
            $backgroundcolor = 'rgb(60, 179, 113, 0.3)';
            $dropdown_data[$data['id']]['title'] = $data['event'].$half_day;
            $dropdown_data[$data['id']]['from_date'] = $data['holiday'];
            $dropdown_data[$data['id']]['to_date'] = $data['holiday'];
            $dropdown_data[$data['id']]['color'] = $color;
            $dropdown_data[$data['id']]['backgroundcolor'] = $backgroundcolor;
            $dropdown_data[$data['id']]['user_id'] = $data['user_id'];
        }

        return $dropdown_data;
    }

    public function hyDropDownList(Request $request)
    {
        $Query = Holiday::query()->where([['bank_holiday.status', '=', 1]]); // ->where('deleted_at', NULL);
        $Query->selectRaw('holiday,substr(holiday,1, 4) as year');
        $Query->orderBy('holiday', 'desc');
        $Query->groupBy('year');

        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[] = ['label' => $data['year'], 'value' => $data['year']];
        }

        return $dropdown_data;

    }

    // public function monthDropDownList(Request $request)
    // {

    // 	$Query	=	Holiday::query()->where([['bank_holiday.status','=',1]]);//->where('deleted_at', NULL);
    // 	$Query->selectRaw('holiday,substr(holiday,6, 2) as month');
    // 	$Query->orderBy('holiday', 'desc');
    // 	$Query->groupBy('month');

    // 	// Get the results and return them.
    // 	$data_array		=	$Query->get();

    // 	$dropdown_data	=	array();
    // 	foreach($data_array as $k1=>$data)
    // 	{
    // 		$dropdown_data[] = ['label' => $data['month'], 'value' => $data['month'] ];
    // 	}

    // 	return $dropdown_data;

    // }

    public function save(Request $request)
    {
        // echo $user = $request->user()->modules;  exit;

        $input = $request->all();
        $validfields_array = [
            'event' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $holiday = Holiday::find($input['GID']);

                foreach ($input as $key => $val) {
                    if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                        $holiday->{$this->dbField_array[$key]} = $val;
                    }
                }
                $holiday->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'UPDATED';
            } else {
                $holiday = Holiday::create($field_array);
                $msg = 'CREATED';
            }

            return response()->json(['GID' => $holiday->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }

    public function duplicate_holidays(Request $request)
    {
        $dupli_ids = isset($request['dupli_ids']) ? array_map('intval', explode(',', $request['dupli_ids'])) : [];
        if (count($dupli_ids) > 0) {
            $year = Carbon::now()->format('Y');
            $year = (($year) + 1);
            $Query = DB::table('bank_holiday as bh');
            if (count($dupli_ids) > 0) {
                $Query->whereIn('bh.id', $dupli_ids);
            }
            $Query->orderBy('bh.id');
            $holiday_data = $Query->get();
            if ((isset($holiday_data)) && (is_object($holiday_data)) && count($holiday_data)) {
                for ($i = 0; $i < count($holiday_data); $i++) {

                    $holiday = $holiday_data[$i]->holiday;
                    $date_e = explode('-', $holiday);
                    $new_date = $year.'-'.$date_e[1].'-'.$date_e[2];
                    $new_date = Carbon::parse($new_date)->format('Y-m-d');

                    $Query = DB::table('bank_holiday as bh');
                    $Query->where('bh.holiday', $new_date);
                    $holiday_date = $Query->get();
                    if (count($holiday_date) <= 0) {
                        $fData_array = [];
                        $fData_array['event'] = $holiday_data[$i]->event;
                        $fData_array['holiday'] = $new_date;
                        $fData_array['half_day'] = $holiday_data[$i]->half_day;
                        $fData_array['yearly'] = $holiday_data[$i]->yearly;
                        $duplicated = Holiday::create($fData_array);
                    }
                }
            }

            return response()->json(['message' => 'duplicated'], 201);
        } else {
            return response()->json(['message' => 'Error:', 'errors' => 'Something went wrong! Please try again later.'], 409);
        }

    }
}
