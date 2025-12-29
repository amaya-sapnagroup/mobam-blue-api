<?php

namespace App\Http\Controllers;

use App\CustomClass\ExportFunctions;
use App\Models\Jugendamt;
use App\Models\MonthClosed;
use App\Models\MonthClosedIntegration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MonthClosedController extends Controller
{
    private $dbField_array = ['month' => 'month', 'open_closed' => 'open_closed', 'judgement_id_val' => 'judgement_id_val', 'month_locked' => 'month_locked', 'pdf_generated' => 'pdf_generated', 'archiveId' => 'archiveId', 'archive_name' => 'archive_name', 'dateTime' => 'dateTime', 'pdf_generated_freelencer' => 'pdf_generated_freelencer', 'archiveId_freelencer' => 'archiveId_freelencer', 'archive_name_freelencer' => 'archive_name_freelencer', 'dateTime_freelencer' => 'dateTime_freelencer', 'team_meeting_closed' => 'team_meeting_closed', 'month_id' => 'month_id'];

    private $GridField_array = ['GID' => 'id', 'month' => 'month', 'open_closed' => 'open_closed', 'judgement_id_val' => 'judgement_id_val', 'month_locked' => 'month_locked', 'pdf_generated' => 'pdf_generated', 'archiveId' => 'archiveId', 'archive_name' => 'archive_name', 'dateTime' => 'dateTime', 'pdf_generated_freelencer' => 'pdf_generated_freelencer', 'archiveId_freelencer' => 'archiveId_freelencer', 'archive_name_freelencer' => 'archive_name_freelencer', 'dateTime_freelencer' => 'dateTime_freelencer', 'team_meeting_closed' => 'team_meeting_closed', 'month_id' => 'month_id'];

    private $GridTitle_array = ['month' => 'month', 'open_closed' => 'open_closed', 'judgement_id_val' => 'judgement_id_val', 'month_locked' => 'month_locked', 'pdf_generated' => 'pdf_generated', 'archiveId' => 'archiveId', 'archive_name' => 'archive_name', 'dateTime' => 'dateTime', 'pdf_generated_freelencer' => 'pdf_generated_freelencer', 'archiveId_freelencer' => 'archiveId_freelencer', 'archive_name_freelencer' => 'archive_name_freelencer', 'dateTime_freelencer' => 'dateTime_freelencer', 'team_meeting_closed' => 'team_meeting_closed', 'month_id' => 'month_id'];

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
        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check'] == '1') {
            $Query = MonthClosedIntegration::query()->where('status', 1);
        } else {
            $Query = MonthClosed::query()->where('status', 1);
        }
        // ->where('month_locked',1);//->where('deleted_at', NULL);

        $request['month'] = trim($request['month']);
        if ($request['month']) {
            $Query->where('month', 'LIKE', "%{$request['month']}%");
        }

        $request['open_closed'] = trim($request['open_closed']);
        if ($request['open_closed']) {
            $Query->where('open_closed', 'LIKE', "%{$request['open_closed']}%");
        }

        $request['judgement_id_val'] = trim($request['judgement_id_val']);
        if ($request['judgement_id_val']) {
            $Query->where('judgement_id_val', 'LIKE', "%{$request['judgement_id_val']}%");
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
        $page_limit = (is_numeric($request['Page_Limit'])) ? $request['Page_Limit'] : 100;
        $Query->offset(($page - 1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        $data_array = $Query->get();

        $grid_data = [];
        $grid = [];
        $row_count = 0;

        $Query1 = Jugendamt::query()->whereIn('active', [1, 0]); // ->where('deleted_at', NULL);
        $Query1->where('mod_check', '=', "{$request['mod_check']}");

        $data_array1 = $Query1->get();
        foreach ($data_array as $k1 => $data) {
            $dataJugdeArr = isset($data['judgement_id_val']) ? array_map('intval', explode(',', $data['judgement_id_val'])) : [];
            $total_judge_count = 0;
            if (count($data_array1) == count($dataJugdeArr)) {
                $total_judge_count = 1;
            }
            $judgement_arr = [];
            foreach ($data_array1 as $k2 => $data1) {
                $judgement_arr[$data1['id']] = ['id' => $data1['id'], 'name' => $data1['name'], 'checked' => 0, 'disabled' => 0];
                if (in_array($data1['id'], $dataJugdeArr)) {
                    $judgement_arr[$data1['id']]['checked'] = 1;
                }
                if ($data['month_locked'] == 1) {
                    $judgement_arr[$data1['id']]['disabled'] = 1;
                }
            }

            foreach ($this->GridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $grid_data[$row_count]['judge_arr'] = $judgement_arr;
            $grid_data[$row_count]['total_judge_count'] = $total_judge_count;
            $row_count++;
        }

        $grid['title'] = $this->GridTitle_array;
        $grid['data'] = $grid_data;
        // $grid['total_records']	=	$total_data[0]['count_records'];

        return $grid;

    }

    public function yearDropDownList(Request $request)
    {
        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check'] == '1') {
            $Query = MonthClosedIntegration::where('status', 1);
        } else {
            $Query = MonthClosed::where('status', 1);
        }
        // $Query->split(" ");
        // $Query->slice(1);
        $Query->orderBy('month', 'asc');

        $Query->selectRaw('month,substr(month,-4) as year');
        $Query->orderBy('year', 'desc');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data['year']] = $data['year'];
        }
        $collection = collect($dropdown_data);
        $sorted = $collection->sortDesc();

        return $sorted->values()->all();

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

    public function update_month_close(Request $request)
    {

        if (isset($request['month_id']) && ! empty($request['month_id'])) {
            $request['mod_check'] = trim($request['mod_check']);
            $month_locked = $request['month_locked'];
            if ($month_locked == '1') {
                if ($request['mod_check'] == '1') {
                    $affected = DB::table('month_closed_integration as m');
                } else {
                    $affected = DB::table('month_closed as m');
                }
                $affected->where('m.month_id', $request['month_id']);
                $affected->update(['month_locked' => $month_locked]);
            } else {
                $judge_details = $request['judge_arr'];
                $judge_details = json_decode($judge_details, true);
                $judgement_id_val = 0;
                if (is_array($judge_details) || is_object($judge_details)) {

                    $final_jugde_val = [];
                    foreach ($judge_details as $mKey => $mVal) {
                        if ($mVal['checked'] == '1') {
                            $final_jugde_val[$mVal['id']] = $mVal['id'];
                        }
                    }
                    if (count($final_jugde_val) > 0) {
                        $judgement_id_val = implode(',', $final_jugde_val);
                    }
                }
                if ($request['mod_check'] == '1') {
                    $affected = DB::table('month_closed_integration as m');
                } else {
                    $affected = DB::table('month_closed as m');
                }
                $affected->where('m.month_id', $request['month_id']);
                $affected->update(['open_closed' => $request['open_closed'], 'team_meeting_closed' => $request['team_meeting_closed'], 'judgement_id_val' => $judgement_id_val]);
            }

            return response()->json(['message' => 'month close updated'], 201);
        } else {
            return response()->json(['message' => 'Error:', 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }

    public function download_zip_file(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        $base_file_path = base_path($request->file);
        $base_file_path = Str::replace('admin-api/', '', $base_file_path);
        if (file_exists($base_file_path)) {
            return response()->download($base_file_path);
        } else {
            return null;
        }
        // return Storage::download($request->file, 'csv-downloaded-'.time().'.csv')->delete($request->file);
    }

    public function month_close_check(Request $request)
    {
        if (isset($request['case_id']) && ! empty($request['case_id'])) {
            $request['mod_check'] = trim($request['mod_check']);
            $save_entry = 1;
            $case_id = $request['case_id'];
            $entry_date = Carbon::parse($request['date'])->format('Y-m-d');
            [$curYre, $curMnt, $curDay] = explode('-', $entry_date);
            $month_id = $curMnt.'-'.$curYre;
            $label = __('months.format_1.'.Str::padLeft($curMnt, 2, '0')).' '.$curYre;
            $judgeDetails = ExportFunctions::caseJudgement(['month_id' => $month_id, 'integration' => $request['mod_check'], 'case_id' => $case_id, 'month' => $curMnt, 'year' => $curYre]);
            // var_dump($month_id);
            // var_dump($judgeDetails);
            if ((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)) {

                if ($request['mod_check'] == '1') {
                    $Query = Db::table('month_closed_integration as m');
                } else {
                    $Query = Db::table('month_closed as m');
                }

                $Query->where('m.open_closed', 1);
                $Query->where('m.status', 1);
                $Query->where('m.month_id', $month_id);
                $Query->selectRaw('id,judgement_id_val');
                $month_closed_res = $Query->first();
                if ((is_object($month_closed_res)) && ($month_closed_res->judgement_id_val != '')) {
                    $verifyArr = explode(',', $month_closed_res->judgement_id_val);
                    if (count($verifyArr) > 0) {
                        if (in_array($judgeDetails['judgeId'], $verifyArr)) {
                            $save_entry = 0;
                        }
                    } else {
                        if ($judgeDetails['judgeId'] == $month_closed_res->judgement_id_val) {
                            $save_entry = 0;
                        }
                    }
                }
            }

            return response()->json(['message' => 'month close updated', 'save_entry' => $save_entry, 'month_label' => $label], 201);
        } else {
            return response()->json(['message' => 'Error:', 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }
}
