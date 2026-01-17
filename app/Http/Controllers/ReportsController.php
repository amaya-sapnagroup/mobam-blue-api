<?php

namespace App\Http\Controllers;

use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;
use App\Exports\CaseAgentDetailsExport;
use App\Exports\CaseDetailsExport;
use App\Exports\CaseStatisticsExport;
use App\Exports\CaseStatisticsOfficesExport;
use App\Exports\ExportList;
use App\Exports\InvoiceUnpaidExport;
use App\Exports\MonthlyAllowanceExport;
use App\Exports\MonthlyCheckHoursReport;
use App\Exports\MonthlyCheckInvExport;
use App\Exports\MonthlyContractReport;
use App\Exports\MonthlyDriveExport;
use App\Exports\MonthlyHoursReport;
use App\Exports\MonthlyInvoiceExport;
use App\Exports\PaymentStatusExport;
use App\Helpers\AdminHelper;
use App\Models\Entrie;
use App\Models\InvoiceNumber;
use App\Models\Settings;
use App\Models\Stammdaten;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Log;
use Maatwebsite\Excel\Facades\Excel;
use Validator;

class ReportsController extends Controller
{
    private $GridField_array = ['GID' => 'id', 'cName' => 'case_name', 'cStartDate' => 'approval_until_date'];

    private $GridTitle_array = ['GID' => 'id', 'cName' => 'Case name', 'cStartDate' => 'approval_until_date'];

    private $MonthHoursGridField_array = ['GID' => 'id', 'jud_name' => 'jud_name', 'case_name' => 'case_name', 'studen' => 'studen', 'case_studen' => 'case_studen', 'case_hours' => 'case_hours', 'case_hours_m' => 'case_hours_m', 'user_name1' => 'user_name1', 'user_name2' => 'user_name2', 'user_name3' => 'user_name3', 'more_hrs' => 'more_hrs'];

    private $MonthHoursGridTitle_array = ['GID' => 'id', 'jud_name' => 'Jugendamt', 'case_name' => 'Fall', 'studen' => 'Bewilligte Stunden', 'case_studen' => 'Fall Studen', 'case_hours' => 'Abgerechnete Stunden', 'case_hours_m' => 'Abgerechnete Stunden Gesamt', 'user_name1' => 'Betreuer 1', 'user_name2' => 'Betreuer 2', 'user_name3' => 'Betreuer 3', 'more_hrs' => 'Mehrstunden'];

    private $MonthlyInvoiceGridField_array = ['GID' => 'id', 'case_name' => 'case_name', 'jud_name' => 'jud_name', 'grandMonthHours' => 'grandMonthHours', 'grandMonthHoursNon' => 'grandMonthHoursNon', 'grandMonthKm' => 'grandMonthKm', 'grandMonthKmNon' => 'grandMonthKmNon', 'grandTotalDrive' => 'grandTotalDrive', 'grandTotal' => 'grandTotal'];

    private $MonthlyInvoiceGridTitle_array = ['GID' => 'id', 'case_name' => 'Fall', 'jud_name' => 'Jugendamt', 'grandMonthHours' => 'Abrechenbare Stunden', 'grandMonthHoursNon' => 'Nicht abrechenbare Stunden', 'grandMonthKm' => 'Abgerechnete km', 'grandMonthKmNon' => 'Nicht abrechenbare km', 'grandTotalDrive' => 'Fahrzeit', 'grandTotal' => 'Rechnung Amt'];

    private $MonthlyContractGridField_array = ['GID' => 'id', 'case_name' => 'case_name', 'user_name' => 'user_name', 'approvedHrsShow' => 'approvedHrsShow', 'form' => 'form', 'case_hoursShow' => 'case_hoursShow', 'quote' => 'quote'];

    private $MonthlyContractGridTitle_array = ['GID' => 'id', 'case_name' => 'Fall', 'user_name' => 'Betreuer', 'approvedHrsShow' => 'Bewilligte Stunden', 'form' => 'Form', 'case_hoursShow' => 'Abgerechnete Stunden', 'quote' => 'Quote'];

    private $MonthCheckInvGridField_array = ['GID' => 'id', 'entry_date' => 'entry_date', 'case_name' => 'case_name', 'postcode' => 'postcode', 'km_entry' => 'km_entry', 'km' => 'km', 'km_non' => 'km_non', 'hrs_from' => 'hrs_from', 'hrs_to' => 'hrs_to', 'month_hours' => 'month_hours', 'hours_non' => 'hours_non', 'drive' => 'drive'];

    private $MonthCheckInvGridTitle_array = ['GID' => 'id', 'entry_date' => 'Datum', 'case_name' => 'Fall', 'postcode' => 'Ort', 'km_entry' => 'Km', 'km' => 'Km Abrechnenbar', 'km_non' => 'Km Nicht Abrechenbar', 'hrs_from' => 'Anfangszeit', 'hrs_to' => 'Endzeit', 'month_hours' => 'Abrechenbare Stunden', 'hours_non' => 'Nicht abrechenbare Stunden', 'drive' => 'Fahrzeit'];

    public function approvalPeriodlist(Request $request)
    {
        $Query = Stammdaten::query()->where('stammdaten.active', 1)->where('stammdaten.old_status', 1);
        $request['mod_check'] = trim($request['mod_check']);

        $Query->where('stammdaten.mod_check', '=', "{$request['mod_check']}");

        // $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
        $Query->groupBy('stammdaten.id');
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';
        $request['OrderBy'] = 'stammdaten.case_name';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('stammdaten.case_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $Query->selectRaw('stammdaten.*,IFNULL(DATE_FORMAT(stammdaten.approval_until_date,"%d.%m.%Y"),\'00.00.0000\') AS approval_until_date');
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

    public function viewEmail($GID)
    {
        $validfields_array = [
            'GID' => 'required|numeric',
        ];

        $input['GID'] = $GID;

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Validation errors', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $data = Settings::find($input['GID']);
        $view_data = null;
        if ($data) {
            $view_data['email'] = $data['value'];
            $view_data['GID'] = $data['id'];
            $view_data['createdBy'] = AdminHelper::owner_info($data->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data->updated_by_user);

            return $view_data;
        } else {
            return response()->json(['message' => 'Invalid request'], 404);
        }
    }

    public function saveEmail(Request $request)
    {
        $input = $request->all();
        $validfields_array = [
            'email' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        } else {
            $settings = Settings::find($input['GID']);
            $settings->value = $input['email'];
            $settings->save();

            return response()->json(['GID' => $settings->id, 'message' => 'updated', 'smessage' => __('general_messages.SuccesMessage')], 201);
        }
    }

    public function monthlyHourslist(Request $request)
    {
        if (isset($request['month_year'])) {
            $month_split = explode('-', $request['month_year']);
            $month_year = $request['month_year'];
            $month = $month_split[0];
            $year = $month_split[1];
        }
        $jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;

        $edDateStart = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));

        $edDate = date('Y-m-d', mktime(0, 0, 0, $month, date('t', mktime(0, 0, 0, $month, 1, $year)), $year));
        $Query = Stammdaten::query();
        // $Query->join('entries as e','stammdaten.id','=','e.case_id');
        $Query->leftJoin('entries as e', function ($join) use ($month_year) {
            $join->on('stammdaten.id', '=', 'e.case_id')->where('e.month_year', $month_year);
        });
        $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->leftJoin('users as a', 'stammdaten.social_worker_id', '=', 'a.id');
        $Query->leftJoin('users as b', 'stammdaten.co_worker_id', '=', 'a.id');
        $Query->leftJoin('users as c', 'stammdaten.co_worker_id2', '=', 'a.id');
        $request['mod_check'] = trim($request['mod_check']);
        // if($request['mod_check'])
        // {
        $Query->where('stammdaten.mod_check', '=', $request['mod_check']);
        // }
        if ($jugId > 0) {
            $Query->where('e.entry_judge', '=', $jugId);
        }
        // $Query->where('stammdaten.status',1);
        $Query->where('stammdaten.old_status', 1);
        // $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';
        $request['OrderBy'] = 'stammdaten.case_name';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('stammdaten.case_name', 'asc');
        }

        $Query->groupBy('stammdaten.id');

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $Query->selectRaw('stammdaten.id, stammdaten.case_name,concat(a.first_name,\' \', a.last_name)  as user_name1,concat(b.first_name,\' \', b.last_name)  as user_name2, concat(c.first_name,\' \', c.last_name)  as user_name3,j.name as jud_name,stammdaten.jugendamt_id');

        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            $case_id = $data['id'];
            $data['jud_name'] = '';
            $Query = DB::table('jugendamt as j');
            $Query->join('judge_monthly_deta as m', 'm.judge', '=', 'j.id');
            $Query->select('j.id as judgeId', 'j.name as jud_name');
            $Query->where('m.user_id', $case_id);
            $Query->where('m.date_from', '<=', $edDate);
            $Query->orderBy('m.date_from', 'DESC');
            $judge_data = $Query->first();
            if ((is_object($judge_data)) && $judge_data->jud_name != '') {
                $data['jud_name'] = $judge_data->jud_name;
            } elseif ($data['jud_name'] != '') {
                $data['jud_name'] = $data['jud_name'];
            } else {
                $data['jud_name'] = $data['jugendamt_id'];
            }

            $data['case_hours_m'] = '';
            $Query = DB::table('entries as e');
            $Query->where('e.case_id', $case_id);
            $Query->selectRaw('REPLACE(e.hours, \',\',\'.\') as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total, e.date as db_entry_dt');
            $entries_data = $Query->get();
            $month_hours = 0;
            if ($entries_data && (count($entries_data) > 0)) {
                foreach ($entries_data as $k => $val) {
                    if ($val->case_hours) {
                        $case_hours = (float) $val->case_hours;
                        $month_hours += $case_hours;
                    } else {
                        $case_hours_total = (float) $val->case_hours_total;
                        $case_hours_total = AdminHelper::replace_hours($case_hours_total, '', $val->db_entry_dt);
                        // $case_hours_total = (float) str_replace(".15", ".25", $val->case_hours_total);
                        // $case_hours_total = (float) str_replace(".30", ".50", $val->case_hours_total);
                        // $case_hours_total = (float) str_replace(".45", ".75", $val->case_hours_total);
                        $month_hours += $case_hours_total;
                    }
                }
                $data['case_hours_m'] = number_format((float) $month_hours, 2, ',', '.');
            }

            $data['case_hours'] = '';
            $Query = DB::table('entries as e');
            $Query->where('e.case_id', $case_id);
            $Query->where('e.month_year', $month_year);
            $Query->selectRaw('REPLACE (e.hours, \',\',\'.\') as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total, e.date as db_entry_dt');
            $entries_data = $Query->get();
            $month_hours = 0;
            if ($entries_data && (count($entries_data) > 0)) {
                foreach ($entries_data as $k => $val) {
                    if ($val->case_hours) {
                        $month_hours += (float) $val->case_hours;
                    } else {
                        $case_hours_total = (float) $val->case_hours_total;
                        $case_hours_total = AdminHelper::replace_hours($case_hours_total, '', $val->db_entry_dt);
                        // $case_hours_total = (float) str_replace(".15", ".25", $val->case_hours_total);
                        // $case_hours_total = (float) str_replace(".30", ".50", $val->case_hours_total);
                        // $case_hours_total = (float) str_replace(".45", ".75", $val->case_hours_total);
                        $month_hours += $case_hours_total;
                    }
                }
                // $data['case_hours'] = number_format((float) $month_hours, 2, ',', '.');
                $data['case_hours'] = $month_hours;
            }

            $data['studen'] = '';
            $data['case_studen'] = '';
            $data['more_hrs'] = '';
            $Query = DB::table('case_monthly_deta as cm');
            $Query->where('cm.user_id', $case_id);
            $Query->selectRaw('REPLACE(cm.month_hours_user, \',\',\'.\') as month_hours_user,cm.case_studen,cm.date_from,cm.date_till');
            $Query->where(function ($query) use ($edDateStart, $edDate) {
                $query->whereRaw('(? between cm.date_from and cm.date_till)', [$edDateStart]);
                // $query->whereRaw("'".$edDateStart."' between cm.date_from and cm.date_till");
                $query->orWhere('cm.date_from', '<=', $edDate)->whereNull('cm.date_till');
            });
            $Query->orderBy('cm.date_from', 'DESC');
            $case_data = $Query->first();
            if ((is_object($case_data))) {
                $data['studen'] = $case_data->month_hours_user;
                $data['case_studen'] = $case_data->case_studen;
                // return $data;
                $date_from = (isset($case_data->date_from) && $case_data->date_from != '') ? $case_data->date_from : $edDateStart;

                if (isset($case_data->date_till) && $case_data->date_till != '') {
                    $date_till_arr = explode('-', $case_data->date_till);
                    $date_till = $date_till_arr[0].'-'.$date_till_arr[1].'-31';

                } else {
                    $date_till = Carbon::now()->format('Y-m').'-31';
                }
                if ($data['case_studen'] == 'Gesamtstunden') {
                    $Query = DB::table('entries as e');
                    $Query->where('e.case_id', $case_id);
                    $Query->where('e.date', '>=', $date_from);
                    $Query->where('e.date', '<=', $date_till);
                    $Query->selectRaw('REPLACE (e.hours, \',\',\'.\') as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total, e.date as db_entry_dt');
                    $entries_data = $Query->get();
                    $month_hours = 0;
                    if ($entries_data && (count($entries_data) > 0)) {
                        foreach ($entries_data as $k => $val) {
                            if ($val->case_hours) {
                                $month_hours += $val->case_hours;
                            } else {
                                $case_hours_total = (float) $val->case_hours_total;
                                $case_hours_total = AdminHelper::replace_hours($case_hours_total, '', $val->db_entry_dt);
                                // $case_hours_total = (float) str_replace(".15", ".25", $case_hours_total);
                                // $case_hours_total = (float) str_replace(".30", ".50", $case_hours_total);
                                // $case_hours_total = (float) str_replace(".45", ".75", $case_hours_total);
                                $month_hours += $case_hours_total;
                            }
                        }
                        $data['hours'] = $month_hours;
                        /*if($case_id == '2812'){
                            var_dump($date_from."****".$date_till."-----".$data['hours']);
                        }*/
                    }
                }
                $total_hrs = $data['studen'];
                $inv_hrs = $data['case_hours'];
                $more_hrs = 0;

                switch ($data['case_studen']) {
                    case 'Monatsstunden':
                        $more_hrs = (float) $total_hrs - (float) $inv_hrs;
                        break;
                    case 'Wochenstunden':
                        $more_hrs = (((float) $total_hrs * (4.3)) - (float) $inv_hrs);
                        break;
                    case 'Gesamtstunden':

                        $more_hrs = (float) $total_hrs - (float) $data['hours'];
                        break;
                }
                $data['more_hrs'] = number_format($more_hrs, 2, ',', '.');

            }

            $data['case_studen'] = $data['case_studen'];
            $data['case_hours'] = number_format((float) $data['case_hours'], 2, ',', '.');
            foreach ($this->MonthHoursGridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }

        $grid['title'] = $this->MonthHoursGridTitle_array;
        $grid['data'] = $grid_data;
        // $grid['total_records']	=	$total_data[0]['count_records'];

        return $grid;

    }

    public function monthlyDrivelist(Request $request)
    {
        $grid = MonthlyDriveExport::monthlyDrivelist(['month_year' => $request['month_year'], 'user_id' => $request['user_id'], 'mod_check' => $request['mod_check'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function monthlyAllowancelist(Request $request)
    {
        $grid = MonthlyAllowanceExport::monthlyAllowancelist(['month_year' => $request['month_year'], 'user_id' => $request['user_id'], 'mod_check' => $request['mod_check'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function invoiceUnpaidlist(Request $request)
    {
        $grid = InvoiceUnpaidExport::invoiceUnpaidlist(['year' => $request['year'], 'month_year' => $request['month_year'], 'jugId' => $request['jugId'], 'mod_check' => $request['mod_check'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function invoice_update_paidamt(Request $request)
    {
        if ($request['id'] > 0) {
            $invoice_update = InvoiceNumber::update_paid_amount($request['id'], $request['paid_amount'], $request['grandTotal']);
        }

        return $invoice_update;
    }

    public function generate_monthly_drive_export()
    {
        // $request = request()->all();
        $filename = 'exports/Stunden_per_Mitarbeiter.xlsx';
        $excel = Excel::store(new MonthlyDriveExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function generate_monthly_allowance_export()
    {
        // $request = request()->all();
        $filename = 'exports/Verpflegungsmehraufwand.xlsx';
        $excel = Excel::store(new MonthlyAllowanceExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function monthlyInvoicelist(Request $request)
    {
        $month_arr = [];
        if ($request['month'] != '') {
            $month_arr[] = $request['month_year'];
        } else {
            for ($m = 1; $m <= 12; $m++) {
                $month_arr[] = date('m', mktime(0, 0, 0, $m, 1, $request['year'])).'-'.$request['year'];
            }
        }
        // return $month;
        $integration = $request['mod_check'];
        $jugId = $request['jugId'];
        $jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;
        $Query = Stammdaten::query()->where('stammdaten.active', 1);
        // $Query->join('entries as e','stammdaten.id','=','e.case_id');
        $Query->join('entries as e', function ($join) {
            $join->on('stammdaten.id', '=', 'e.case_id')->where('e.stunden_option', '!=', 2);
        });
        $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->where('stammdaten.mod_check', '=', $integration);
        $ryear = $request['year'];
        if ($request['month'] != '') {
            $Query->where('e.month_year', '=', $request['month_year']);
        } else {
            $Query->whereRaw('DATE_FORMAT(e.date, "%Y") =? ', [$ryear]);
            // $Query->whereRaw('DATE_FORMAT(e.date, "%Y") = '.$request['year'].'');
        }
        // $Query->where('stammdaten.id','=','2541');
        if ($jugId > 0) {
            $Query->where('e.entry_judge', '=', $jugId);
        }

        // $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('stammdaten.case_name', 'asc');
        }

        $Query->groupBy('stammdaten.id');
        $Query->havingRaw('entry_count > 0 and (sum_hours_none > 0 or sum_hours > 0)');
        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $Query->selectRaw("stammdaten.id, stammdaten.case_name,COUNT(e.id) as entry_count,
		sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
		stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge,  
		j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name,j.apply_setting,j.percent_judge,j.apply_from,j.apply_till,stammdaten.apply_alternate_rates,stammdaten.show_in_km_entry,j.km_selecttick");

        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            foreach ($month_arr as $month_value) {
                if (isset($month_value)) {
                    $month_split = explode('-', $month_value);
                    $month_year = $month_value;
                    $month = $month_split[0];
                    $year = $month_split[1];
                }
                $case_id = $data['id'];
                $stundensatz = $data['stundensatz'];
                $km_charge = $data['km_charge'];
                $apply_alternate_rates = $data['apply_alternate_rates'];
                $show_in_km_entry = $data['show_in_km_entry'];
                $km_selecttick = $data['km_selecttick'];

                $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));

                $judgeDetails = ExportFunctions::caseJudgement(['month_id' => $month_year, 'integration' => $integration, 'case_id' => $case_id, 'month' => $month, 'year' => $year, 'judge_id' => $data['actual_judge']]);
                if ((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)) {
                    $actual_judge = $judgeDetails['judgeId'];
                    $j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
                    $j_satz = str_replace(',', '.', $j_satz);
                    $j_name = $judgeDetails['name'];
                    $j_km_judge = $judgeDetails['km_judge'];
                    $apply_setting = $judgeDetails['apply_setting'];
                    $percent_judge = $judgeDetails['percent_judge'];
                    $apply_from = $judgeDetails['apply_from'];
                    $apply_till = $judgeDetails['apply_till'];
                } else {
                    $actual_judge = $data['actual_judge'];
                    $j_satz = ((isset($data['satz']) && $data['satz'] > 0) ? $data['satz'] : 0);
                    $j_satz = str_replace(',', '.', $j_satz);
                    $j_name = $data['name'];
                    $j_km_judge = $data['km_judge'];
                    $apply_setting = $data['apply_setting'];
                    $percent_judge = $data['percent_judge'];
                    $apply_from = $data['apply_from'];
                    $apply_till = $data['apply_till'];
                }

                $show_in_km_entry = InvoiceFunctions::show_in_km_entry(['case_id' => $case_id, 'month_id' => $month_year, 'show_in_km_entry' => $show_in_km_entry, 'integration' => $integration, 'jugendamt_id' => $actual_judge, 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);

                $hourly_rate = InvoiceFunctions::get_hourly_rate(['judge_id' => $actual_judge, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'case_satz' => $stundensatz, 'jugendamt_satz' => $j_satz]);
                /*if(isset($hourly_rate['rate'])){
                    $j_satz = str_replace(",", ".", $hourly_rate['rate']);
                }*/

                $hourly_rate_daily = InvoiceFunctions::get_hourly_rate_daily(['judge_id' => $actual_judge, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'case_satz' => $stundensatz, 'jugendamt_satz' => $j_satz, 'case_apply_alternate_rates' => $apply_alternate_rates]);
                // Log::info($actual_judge);
                // Log::info($integration);
                // Log::info($case_id);
                // Log::info($stundensatz);
                // Log::info($j_satz);
                // Log::info($apply_alternate_rates);
                // Log::info($hourly_rate_daily);
                $km_charge = InvoiceFunctions::get_case_km_charge(['jugendamt_id' => $actual_judge, 'month_id' => $month_year, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'jugendamt_km_judge' => $j_km_judge, 'km_charge' => $km_charge]);

                $km_charge_daily = InvoiceFunctions::get_case_km_charge_daily(['jugendamt_id' => $actual_judge, 'month_id' => $month_year, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'jugendamt_km_judge' => $j_km_judge, 'km_charge' => $km_charge]);

                $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                $date_nov_2021 = date('Y-m-d', mktime(0, 0, 0, 10, 30, 2021));

                foreach ($hourly_rate_daily['date_ranges'] as $jKey => $date_ranges) {
                    if ($actual_judge == '1') {
                        $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 1, 'agenda_export' => 1, 'month_id' => $month_year, 'case_id' => $case_id, 'apply_setting' => $apply_setting, 'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                        $handgeld = 0;
                    } else {
                        $handgeld = InvoiceFunctions::get_handgeld_value(['case_id' => $case_id, 'month_id' => $month_year]);
                        $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 0, 'agenda_export' => 1, 'month_id' => $month_year, 'case_id' => $case_id, 'apply_setting' => $apply_setting, 'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                    }

                    $live_dt = env('APP_GO_LIVE_MONTH');
                    $betrag = 0;
                    $total_km = 0;
                    if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_hours'])) && (count($retArr['invoice_table_1_hours']) > 0)) {
                        $month_addi_percent = isset($retArr['month_addi_percent']) ? $retArr['month_addi_percent'] : 0;
                        foreach ($retArr['invoice_table_1_hours'] as $k => $v) {
                            $v = (($v) + ($month_addi_percent));
                            $data['grandMonthHours'] += (float) $v;
                            $tot_betrag = $v * (float) str_replace("'", '', $k);
                            $betrag += $tot_betrag;
                        }
                    } else {
                        if (isset($retArr['month_hours_total'])) {
                            $betrag = $retArr['month_hours_total'];
                        }
                        $data['grandMonthHours'] += (float) $betrag;
                        if ($j_satz > 0) {
                            $betrag = (($betrag) * ($j_satz));
                        }
                    }

                    $total_km = 0;
                    $data['grandMonthKm'] = 0;

                    $km_tick_changes = env('APP_KM_TICK_CHANGES');
                    if (strtotime(date('Y-m-d')) >= strtotime($km_tick_changes)) {
                        if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_kms'])) && (count($retArr['invoice_table_1_kms']) > 0) && ($km_selecttick == 1)) {
                            foreach ($retArr['invoice_table_1_kms'] as $k => $v) {
                                $data['grandMonthKm'] += (float) $v;
                                $tot_km = $v * (float) str_replace("'", '', $k);
                                $total_km += $tot_km;
                            }
                        } elseif ($km_selecttick == 0) {
                            if (isset($retArr['month_km_total'])) {
                                $total_km = $retArr['month_km_total'];
                            }
                            $data['grandMonthKm'] += (float) $total_km;
                            if ($km_charge > 0) {
                                $total_km = (($total_km) * ($km_charge));
                            }
                        }
                    } else {
                        if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_kms'])) && (count($retArr['invoice_table_1_kms']) > 0) && ($show_in_km_entry == 1)) {
                            foreach ($retArr['invoice_table_1_kms'] as $k => $v) {
                                $data['grandMonthKm'] += (float) $v;
                                $tot_km = $v * (float) str_replace("'", '', $k);
                                $total_km += $tot_km;
                            }
                        } elseif ($show_in_km_entry == 1) {
                            if (isset($retArr['month_km_total'])) {
                                $total_km = $retArr['month_km_total'];
                            }
                            $data['grandMonthKm'] += (float) $total_km;
                            if ($km_charge > 0) {
                                $total_km = (($total_km) * ($km_charge));
                            }
                        }
                    }

                    if ($km_selecttick == 1) {
                        $total = (($betrag) + ($total_km) + ($handgeld));
                    } else {
                        $total = (($betrag) + ($handgeld));
                    }

                    $data['grandMonthHoursNon'] += (float) $retArr['month_hours_non_total'];
                    $data['grandMonthKmNon'] += (float) $retArr['month_km_non_total'];
                    $data['grandTotalDrive'] += (float) $retArr['month_drive_total'];

                    $data['grandTotal'] += (float) $total;
                }

            }
            $data['grandMonthHours'] = number_format((float) $data['grandMonthHours'], 2, ',', '.');
            $data['grandMonthHoursNon'] = number_format((float) $data['grandMonthHoursNon'], 2, ',', '.');
            $data['grandMonthKm'] = number_format((float) $data['grandMonthKm'], 2, ',', '.');
            $data['grandMonthKmNon'] = number_format((float) $data['grandMonthKmNon'], 2, ',', '.');
            $data['grandTotalDrive'] = number_format((float) $data['grandTotalDrive'], 2, ',', '.');
            $data['grandTotal'] = number_format((float) $data['grandTotal'], 2, ',', '.');
            foreach ($this->MonthlyInvoiceGridField_array as $grd_field => $db_field) {
                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }
        $grid['title'] = $this->MonthlyInvoiceGridTitle_array;
        $grid['data'] = $grid_data;

        // $grid['total_records']	=	$total_data[0]['count_records'];
        return $grid;
    }

    public function monthlyCheckInvlist(Request $request)
    {
        $grid = MonthlyCheckInvExport::monthlyCheckInvlist(['month_year' => $request['month_year'], 'user_id' => $request['user_id'], 'mod_check' => $request['mod_check'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function monthlyContractlist(Request $request)
    {
        if (isset($request['month_year'])) {
            $month_split = explode('-', $request['month_year']);
            $month_year = $request['month_year'];
            $month = $month_split[0];
            $year = $month_split[1];
        }
        $user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
        $grid_data = [];
        $grid = [];
        $row_count = 0;
        // if($user_id > 0){
        $edDate = date('Y-m-d', mktime(0, 0, 0, $month, date('t', mktime(0, 0, 0, $month, 1, $year)), $year));
        $Query = Stammdaten::query();
        // $Query->join('entries as e','stammdaten.id','=','e.case_id');
        $Query->join('entries as e', function ($join) use ($month_year) {
            $join->on('stammdaten.id', '=', 'e.case_id')->where('e.month_year', $month_year);
        });
        $Query->leftJoin('users as a', 'stammdaten.social_worker_id', '=', 'a.id');
        $request['mod_check'] = trim($request['mod_check']);
        $Query->where('stammdaten.mod_check', '=', $request['mod_check']);
        $Query->where('e.month_year', '=', $month_year);
        if ($user_id > 0) {
            $Query->where('stammdaten.social_worker_id', '=', $user_id);
        }
        $Query->where('stammdaten.active', 1);
        // $Query->where('stammdaten.old_status',1);
        // $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';
        $request['OrderBy'] = 'stammdaten.case_name';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('stammdaten.case_name', 'asc');
        }

        $Query->groupBy('stammdaten.id');

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $Query->selectRaw('stammdaten.id, stammdaten.case_name,concat(a.first_name,\' \', a.last_name)  as user_name');

        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            $case_id = $data['id'];
            $month_hours = 0;
            $data['approvedHrsShow'] = '';
            $Query = DB::table('case_monthly_deta as cm');
            $Query->where('cm.user_id', $case_id);
            $Query->where('cm.date_from', '<=', $edDate);
            $Query->selectRaw('REPLACE(cm.month_hours_user, \',\',\'.\') as month_hours_user,cm.case_studen,cm.date_from,cm.date_till');
            $Query->orderBy('cm.date_from', 'DESC');
            $case_data = $Query->first();
            if ((is_object($case_data))) {
                $month_hours_user = $case_data->month_hours_user;
                $case_studen = $case_data->case_studen;
                $data['form'] = $case_studen;
                if ($case_studen == 'Monatsstunden' || $case_studen == 'Gesamtstunden') {
                    $approvedHrs = (float) $month_hours_user;
                } else {
                    $approvedHrs = ((float) $month_hours_user * (4.3));
                }
                $data['approvedHrsShow'] = str_replace('.', ',', $approvedHrs);
                $month_hours = 0;
                if ($case_studen != 'Gesamtstunden') {
                    $Query = DB::table('entries as e');
                    $Query->where('e.case_id', $case_id);
                    $Query->where('e.month_year', $month_year);
                    $Query->selectRaw('(REPLACE (e.hours, \',\',\'.\')) as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total, e.date as db_entry_dt ');
                    $entries_data = $Query->get();
                    if ($entries_data && (count($entries_data) > 0)) {
                        foreach ($entries_data as $k => $val) {
                            if ($val->case_hours) {
                                $month_hours += (float) $val->case_hours;
                            } else {
                                $case_hours_total = (float) $val->case_hours_total;
                                $case_hours_total = AdminHelper::replace_hours($case_hours_total, '', $val->db_entry_dt);
                                // $case_hours_total = (float) str_replace(".15", ".25", $case_hours_total);
                                // $case_hours_total = (float) str_replace(".30", ".50", $case_hours_total);
                                // $case_hours_total = (float) str_replace(".45", ".75", $case_hours_total);
                                $month_hours += $case_hours_total;
                            }
                        }
                    }
                } else {
                    $Query = DB::table('entries as e');
                    $Query->where('e.case_id', $case_id);
                    // $Query->where("e.month_year",$month_year);
                    $Query->selectRaw('(REPLACE (e.hours, \',\',\'.\')) as case_hours,REPLACE (e.total_hours_1, \',\',\'.\') as case_hours_total, e.date as db_entry_dt ');
                    $entries_data = $Query->get();
                    if ($entries_data && (count($entries_data) > 0)) {
                        foreach ($entries_data as $k => $val) {
                            if ($val->case_hours) {
                                $month_hours += (float) $val->case_hours;
                            } else {
                                $case_hours_total = (float) $val->case_hours_total;
                                $case_hours_total = AdminHelper::replace_hours($case_hours_total, '', $val->db_entry_dt);
                                // $case_hours_total = (float) str_replace(".15", ".25", $case_hours_total);
                                // $case_hours_total = (float) str_replace(".30", ".50", $case_hours_total);
                                // $case_hours_total = (float) str_replace(".45", ".75", $case_hours_total);
                                $month_hours += $case_hours_total;
                            }
                        }
                    }
                }

            }
            $data['case_hoursShow'] = number_format((float) $month_hours, 2, ',', '.');
            if ($month_hours > 0 && $approvedHrs > 0) {
                $quote = ($month_hours / $approvedHrs) * 100;
                $quote = round($quote);
            } else {
                $quote = 0;
            }
            $data['quote'] = $quote.'%';
            foreach ($this->MonthlyContractGridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }

        $grid['title'] = $this->MonthlyContractGridTitle_array;
        $grid['data'] = $grid_data;

        // $grid['total_records']	=	$total_data[0]['count_records'];
        /*}else{
            $grid['title']			=	$this->MonthlyContractGridTitle_array;
            $grid['data']			=	$grid_data;
            $grid['total_records']	=	0;
        }*/
        return $grid;

    }

    public function caseDetailslist(Request $request)
    {
        $grid = CaseDetailsExport::caseDetailslist(['status_arr' => $request['status_arr'], 'jugId' => $request['jugId'], 'jud_name' => $request['jud_name'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function caseAgentDetailslist(Request $request)
    {
        $grid = CaseAgentDetailsExport::caseAgentDetailslist(['jugId' => $request['jugId'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function monthlyCheckHourslist(Request $request)
    {
        if (isset($request['month_year'])) {
            $month_split = explode('-', $request['month_year']);
            $month_year = $request['month_year'];
            $month = $month_split[0];
            $year = $month_split[1];
        }
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        $Query = Entrie::query();
        // $Query = Stammdaten::query()->where('stammdaten.status',1);
        $Query->join('stammdaten', 'stammdaten.id', '=', 'entries.case_id');
        $Query->where('stammdaten.mod_check', '=', "{$request['mod_check']}");
        if (isset($request['month_year']) && $month > 0 && $year > 0) {
            $Query->where('entries.month_year', '=', $request['month_year']);
        }

        $hours_search = trim($request['hours_search']);
        if (isset($hours_search) && $hours_search != '') {

            $Query->where(function ($query) use ($hours_search) {
                $query->where('entries.total_hours_1', '>=', $hours_search);
                $query->orWhere('entries.hours', '>=', $hours_search);
            });

        }
        // /
        $Query->whereRaw('((REPLACE (entries.hours, \',\',\'.\') > 0) or (REPLACE(entries.total_hours_1, \',\',\'.\') > 0) or (REPLACE (entries.drive, \',\',\'.\') > 0) or (REPLACE(entries.hours_non, \',\',\'.\') > 0))');

        // $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));

        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('stammdaten.case_name', 'asc');
        }
        $Query->orderBy('entries.hrs_from', 'desc');
        $Query->orderBy('entries.hrs_to', 'desc');
        $Query->orderBy('entries.mins_from', 'desc');
        $Query->orderBy('entries.mins_to', 'desc');
        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $Query->selectRaw('entries.id,stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.hours, entries.total_hours_1, entries.hours_non, entries.drive, entries.drive, entries.hrs_from, entries.hrs_to, entries.mins_from, entries.mins_to, entries.km, entries.km_non, stammdaten.km_entry,entries.date as db_entry_date');

        $data_array = $Query->get();

        foreach ($data_array as $k1 => $data) {
            $month_hours = '';
            if ($data['hours']) {
                $data['hours'] = (float) str_replace(',', '.', (($data['hours'] != '')) ? $data['hours'] : 0);
                $month_hours = (float) $data['hours'];
            } else {
                $total_hours_1 = (float) str_replace(',', '.', (($data['total_hours_1'] != '')) ? $data['total_hours_1'] : 0);
                $total_hours_1 = AdminHelper::replace_hours($total_hours_1, '', $data['db_entry_date']);
                // $total_hours_1 = (float) str_replace(".15", ".25", $total_hours_1);
                // $total_hours_1 = (float) str_replace(".30", ".50", $total_hours_1);
                // $total_hours_1 = (float) str_replace(".45", ".75", $total_hours_1);
                $month_hours = $total_hours_1;
            }
            $month_hours = number_format((float) $month_hours, 2, '.', '');
            $data['month_hours'] = number_format((float) $month_hours, 2, ',', '.');
            $hrs_from = '';
            $hrs_to = '';
            $hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].':'.$data['mins_from'] : '';
            $hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].':'.$data['mins_to'] : '';
            $data['hrs_from'] = $hrs_from;
            $data['hrs_to'] = $hrs_to;

            foreach ($this->MonthCheckInvGridField_array as $grd_field => $db_field) {
                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }

            $row_count++;
        }

        $grid['title'] = $this->MonthCheckInvGridTitle_array;
        $grid['data'] = $grid_data;

        // $grid['total_records']	=	$total_data[0]['count_records'];
        return $grid;
    }

    public function generate_monthly_check_inv_export()
    {
        // $request = request()->all();
        $filename = 'exports/Monatsprüfung_Rechnungen.xlsx';
        $excel = Excel::store(new MonthlyCheckInvExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function generate_invoice_unpaid_export()
    {
        // $request = request()->all();
        $filename = 'exports/Offene_Posten.xlsx';
        $excel = Excel::store(new InvoiceUnpaidExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function generate_case_details_export()
    {
        // $request = request()->all();
        $filename = 'exports/Fallbegleitung_Betreuer.xlsx';
        $excel = Excel::store(new CaseDetailsExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function generate_case_agent_details_export()
    {
        // $request = request()->all();
        $filename = 'exports/Wirtschaftlicher_Bearbeiter.xlsx';
        $excel = Excel::store(new CaseAgentDetailsExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function caseStatisticslist(Request $request)
    {
        $grid = CaseStatisticsExport::caseStatisticslist(['jugId' => $request['jugId'], 'jud_name' => $request['jud_name'], 'mod_check' => $request['mod_check'], 'year' => $request['year'], 'month_year' => $request['month_year'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function generate_case_statistics_export()
    {
        $request = request()->all();
        if (isset($request['year']) && $request['year'] > 0) {
            $filename = 'exports/Fallstatistik_Liste.xlsx';
        } else {
            $filename = 'exports/Fallstatistik_pro_Monat.xlsx';
        }
        $excel = Excel::store(new CaseStatisticsExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function caseStatisticsOfficeslist(Request $request)
    {
        $grid = CaseStatisticsOfficesExport::caseStatisticsOfficeslist(['jugId' => $request['jugId'], 'jud_name' => $request['jud_name'], 'mod_check' => $request['mod_check'], 'year' => $request['year'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function generate_case_statistics_offices_export()
    {
        // $request = request()->all();
        $filename = 'exports/Fallstatistik_alle_Ämter.xlsx';
        $excel = Excel::store(new CaseStatisticsOfficesExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function paymentStatuslist(Request $request)
    {
        $grid = PaymentStatusExport::paymentStatuslist(['invoice_number' => $request['invoice_number'], 'mod_check' => $request['mod_check'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy'], 'Page' => $request['Page'], 'jugId' => $request['jugId'], 'show_paid' => $request['show_paid']]);

        return $grid;
    }

    public function updatePaymentStatus(Request $request)
    {
        $input = $request->all();
        $validfields_array = [
            'payment_status' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        } else {
            $invNumber = InvoiceNumber::find($input['GID']);
            $invNumber->payment_status = $input['payment_status'];
            if ($input['payment_status'] == 1) {
                $invNumber->payment_date = Carbon::now();
            }
            $invNumber->save();

            return response()->json(['GID' => $invNumber->id, 'message' => 'updated', 'smessage' => __('general_messages.SuccesMessage')], 201);
        }
    }

    public function generate_payment_export()
    {
        $filename = 'exports/Offene_Posten.xlsx';
        $excel = Excel::store(new PaymentStatusExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function exportList(Request $request)
    {
        $grid = ExportList::exportList(['mod_check' => $request['mod_check'], 'jugId' => $request['jugId'], 'Page' => $request['Page']]);

        return $grid;
    }

    public function generate_export_list()
    {
        $filename = 'exports/Listen.xlsx';
        $excel = Excel::store(new ExportList, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function monthly_invoice_export()
    {
        $filename = 'exports/monthly-invoice-report.xlsx';
        $excel = Excel::store(new MonthlyInvoiceExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function download_monthly_invoice_export(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        return Storage::download($request->file, 'monthly-invoice-report.xlsx');
    }

    public function monthly_hours_report()
    {
        $filename = 'exports/monthly-hours-report.xlsx';
        $excel = Excel::store(new MonthlyHoursReport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function download_monthly_hours_report(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        return Storage::download($request->file, 'monthly-hours-report.xlsx');
    }

    public function monthly_contract_report()
    {
        $filename = 'exports/monthly-contract-report.xlsx';
        $excel = Excel::store(new MonthlyContractReport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function download_monthly_contract_report(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        return Storage::download($request->file, 'monthly-contract-report.xlsx');
    }

    public function monthly_check_hours_report()
    {
        $filename = 'exports/monthly-check-hours-report.xlsx';
        $excel = Excel::store(new MonthlyCheckHoursReport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function download_monthly_check_hours_report(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        return Storage::download($request->file, 'monthly-check-hours-report.xlsx');
    }
}
