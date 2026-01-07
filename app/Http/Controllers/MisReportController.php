<?php

namespace App\Http\Controllers;

use App\CustomClass\GenerateMISPdfFreelancer;
use App\CustomClass\MISFunctions;
use App\Exports\MISExport;
use App\Exports\MISFreelancerExport;
use App\Models\CachedBaseHoursV1;
use App\Models\CachedBaseHoursV2;
use App\Models\Entrie;
use App\Models\UserMonthlyData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Log;
use Maatwebsite\Excel\Facades\Excel;

class MisReportController extends Controller
{
    private $fpdf;

    private $log_sqls = false;

    public function __construct()
    {
        // if you wish to use a mix of translations and want to overide the setting in route.php
        // app('translator')->setLocale('de');
        // After you set  app('translator')->getLocale() should give you de;
        if ($this->log_sqls) {
            DB::enableQueryLog();
        }
    }

    public function year_drop_list($params)
    {

        $year = ((isset($params['year'])) && ($params['year'] > 0)) ? $params['year'] : 0;
        $skip_year = ((isset($params['skip_year'])) && ($params['skip_year'] > 0)) ? $params['skip_year'] : 0;
        $fester = ((isset($params['fester'])) && ($params['fester'] > 0)) ? $params['fester'] : 2;
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;
        $user_type = ((isset($params['user_type'])) && ($params['user_type'] == 1)) ? $params['user_type'] : 2;
        $user_admin_rights = ((isset($params['user_admin_rights'])) && ($params['user_admin_rights'] == 1)) ? $params['user_admin_rights'] : 0;

        // get all the years for which there are entries
        $Query = DB::table('entries as e');
        $Query->join('users as a', 'e.user_id', '=', 'a.id');
        $Query->join('stammdaten as s', 'e.case_id', '=', 's.id');
        $Query->where('a.fester', $fester);
        $Query->where('e.date', '!=', '0000-00-00');
        $Query->where('e.month_year', '!=', '');
        $Query->where('e.entry_judge', '!=', '');
        $Query->where('s.mod_check', $integration);
        $Query->where('a.mod_check', $integration);
        // if user is type=2 and no a dmin rights only show his entris
        if ($user_type == 2) {
            if ($user_admin_rights == 0) {
                $Query->where('a.id', Auth::id());
            }
        }
        if ($skip_year == 0) {
            if ($year > 0) {
                $Query->whereRaw("DATE_FORMAT(date,'%Y') = ?", [$year]);
            }
        }
        // $Query->orderBy('e.date','DESC');
        $Query->select(DB::raw('DISTINCT month_year as month_year'), 'e.date as entry_date');

        // for both type of employees we will chekc if there are hours added in freelancers table. permanent and freelancers can also add hours here
        $Query2 = DB::table('users as a');
        $Query2->join('freelancers as f', 'a.id', '=', 'f.user_id');
        $Query2->where('a.fester', $fester);
        $Query2->where('a.mod_check', $integration);
        if ($skip_year == 0) {
            if ($year > 0) {
                $Query2->whereRaw("DATE_FORMAT(f.date,'%Y') = ?", [$year]);
            }
        }
        // if user is type=2 and no a dmin rights only show his entris
        if ($user_type == 2) {
            if ($user_admin_rights == 0) {
                $Query2->where('a.id', Auth::id());
            }
        }
        $Query2->select(DB::raw('DISTINCT f.month_year as month_year'), 'f.date as entry_date');

        $years = $Query->union($Query2)->orderBy('entry_date', 'DESC')->get();

        // $years = $Query->get();

        $tmp_data_year = null;
        $return_data_year = null;
        $tmp_data_month = null;
        $return_data_month = null;
        if ($years && (count($years) > 0)) {
            foreach ($years as $k => $year_data) {
                if (strstr($year_data->month_year, '-')) {
                    $year_data_split = explode('-', $year_data->month_year);

                    $tmp_data_year[$year_data_split[1]] = ['label' => $year_data_split[1], 'value' => $year_data_split[1]];
                    $tmp_data_month[$year_data->month_year] = ['label' => $year_data->month_year, 'value' => $year_data->month_year];
                }
            }
        } else {
            $tmp_data_year[] = ['label' => '', 'value' => ''];
            $tmp_data_month[] = ['label' => '', 'value' => ''];
        }

        if (is_array($tmp_data_year)) {
            foreach ($tmp_data_year as $year_data) {
                $return_data_year[] = $year_data;
            }
        }
        if (is_array($tmp_data_month)) {
            foreach ($tmp_data_month as $month_data) {
                $return_data_month[] = $month_data;
            }
        }

        if ((isset($params['dropdown_updates'])) && (in_array($params['dropdown_updates'], [1, 4]))) {
            return $return_data_month;
        } elseif ($skip_year == 1) {
            return $return_data_year;
        } else {
            return $return_data_month;
        }
        // return array($return_data_year,$return_data_month);
    }

    /**
     * fester : 2=> permanent employees, 1= freelancer
     */
    public function users(Request $request, $fester = 2)
    {
        $integration = ((isset($request->integration)) && ($request->integration == 1)) ? $request->integration : 0;
        $Query = DB::table('entries as e');
        $Query->join('users as a', 'e.user_id', '=', 'a.id');
        $Query->join('stammdaten as s', 'e.case_id', '=', 's.id');
        $Query->where('a.fester', $fester);
        $Query->where('s.mod_check', $integration);
        $Query->where('a.mod_check', $integration);
        $Query->where('e.date', '!=', '0000-00-00');
        $Query->where('e.entry_judge', '!=', '');
        if ((isset($request->freelancer_month_ids)) && ($request->freelancer_month_ids != '') && ($request->freelancer_month_ids != 'Alle')) {
            $months = explode(',', $request->freelancer_month_ids);
            if ((is_array($months)) && (count($months))) {
                $Query->whereIn('e.month_year', $months);
            }
        } elseif ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')) {
            $Query->where('e.month_year', $request->month_id);
        } elseif ((isset($request->year)) && ($request->year != '') && ($request->year != 'Alle') && ($request->year > 0)) {
            $Query->whereRaw("DATE_FORMAT(e.date,'%Y') = ?", [$request->year]);
        }
        // mail("d1","d1",print_r($request->user()->limited_admin_rights,1));
        if (($request->user()->user_type == 2) && ($request->user()->limited_admin_rights == 0)) {
            // mail("d0","d0","inn");
            $Query->where('a.id', Auth::id());
        }

        $Query->select(DB::raw('DISTINCT user_id as user_id'), DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"));

        // for both type of employees we will chekc if there are hours added in freelancers table. permanent and freelancers can also add hours here
        $Query2 = DB::table('users as a');
        $Query2->join('freelancers as f', 'a.id', '=', 'f.user_id');
        $Query2->where('a.fester', $fester);
        $Query2->where('a.mod_check', $integration);
        if ((isset($request->freelancer_month_ids)) && ($request->freelancer_month_ids != '') && ($request->freelancer_month_ids != 'Alle')) {
            $months = explode(',', $request->freelancer_month_ids);
            if ((is_array($months)) && (count($months))) {
                $Query2->whereIn('f.month_year', $months);
            }
        } elseif ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')) {
            $Query2->where('f.month_year', $request->month_id);
        } elseif ((isset($request->year)) && ($request->year != '') && ($request->year != 'Alle') && ($request->year > 0)) {
            $Query2->whereRaw("DATE_FORMAT(f.date,'%Y') = ?", [$request->year]);
        }
        if (($request->user()->user_type == 2) && ($request->user()->limited_admin_rights != 1)) {
            $Query2->where('a.id', Auth::id());
        }
        $Query2->select(DB::raw('DISTINCT user_id as user_id'), DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"));

        $users = $Query->union($Query2)->orderBy('user_name')->get();

        if ($users && (count($users) > 0)) {
            foreach ($users as $k => $user_data) {
                $return_data[] = ['label' => $user_data->user_name, 'value' => $user_data->user_id];
            }
        } else {
            $return_data[] = ['label' => '', 'value' => ''];
        }

        return $return_data;
    }

    public function youth_office(Request $request, $fester = 2)
    {

        $integration = ((isset($request->integration)) && ($request->integration == 1)) ? $request->integration : 0;

        $Query = DB::table('entries as e');
        $Query->join('users as a', 'e.user_id', '=', 'a.id');
        $Query->join('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->join('stammdaten as s', 'e.case_id', '=', 's.id');
        $Query->where('a.fester', $fester);

        $Query->where('s.mod_check', $integration);
        $Query->where('a.mod_check', $integration);

        $Query->where('e.date', '!=', '0000-00-00');
        if ((isset($request->freelancer_month_ids)) && ($request->freelancer_month_ids != '') && ($request->freelancer_month_ids != 'Alle')) {
            $months = explode(',', $request->freelancer_month_ids);
            if ((is_array($months)) && (count($months))) {
                $Query->whereIn('e.month_year', $months);
            }
        } elseif ((isset($request->month_id)) && ($request->month_id != '') && ($request->month_id != 'Alle')) {
            $Query->where('e.month_year', $request->month_id);
        } elseif ((isset($request->year)) && ($request->year != '') && ($request->year != 'Alle') && ($request->year > 0)) {
            $Query->whereRaw("DATE_FORMAT(e.date,'%Y') = ?", [$request->year]);
        }

        if ((isset($request->freelancer_year)) && ($request->freelancer_year != '') && ($request->freelancer_year != 'Alle')) {
            $Query->whereRaw("DATE_FORMAT(e.date,'%Y') = ?", [$request->freelancer_year]);
        }

        if ((isset($request->freelancer_user_id)) && ($request->freelancer_user_id != '') && ($request->freelancer_user_id != 'Alle')) {
            $Query->where('e.user_id', $request->freelancer_user_id);
        } elseif ((isset($request->user_id)) && ($request->user_id != '') && ($request->user_id != 'Alle')) {
            $Query->where('e.user_id', $request->user_id);
        }
        if ($request->user()->user_type == 2) {
            if ($request->user()->limited_admin_rights == 0) {
                $Query->where('a.id', Auth::id());
            }
        }
        $Query->select(DB::raw('DISTINCT entry_judge as entry_judge'), 'j.name', 's.mod_check as mod_check');
        $Query->orderBy('name');
        $offices = $Query->get();
        if ($offices && (count($offices) > 0)) {
            foreach ($offices as $k => $office_data) {
                $return_data[] = ['label' => $office_data->name, 'value' => $office_data->entry_judge, 'integration' => $office_data->mod_check];
            }
        } else {
            $return_data[] = ['label' => '', 'value' => 0, 'integration' => $integration];
        }

        return $return_data;
    }

    /**
     * Gives the range of dates (starting of the month) between two dates.
     */
    public static function date_range($first, $last, $step = '+1 month', $output_format = 'd/m/Y')
    {

        $dates = [];
        $current = strtotime($first);
        $last = strtotime($last);

        while ($current <= $last) {

            $dates[] = date($output_format, $current);
            $current = strtotime($step, $current);
        }

        return $dates;
    }

    public function mis_init(Request $request)
    {

        $return_data = null;
        $initial_load = ((isset($request['dropdown_updates'])) && ($request['dropdown_updates'] >= 1)) ? false : true;
        $year = ((isset($request->year)) && ($request->year > 0) && ($request->year != 'Alle')) ? $request->year : 0;
        $freelancer_year = ((isset($request->freelancer_year)) && ($request->freelancer_year > 0) && ($request->freelancer_year != 'Alle')) ? $request->freelancer_year : 0;

        $return_data['cUId'] = Crypt::encrypt($request->User()->id);

        if ($initial_load) {
            // this is default
            $return_data['yearDrpOptions'] = $this->year_drop_list(['integration' => $request->integration, 'year' => $year, 'fester' => 2, 'user_type' => $request->user()->user_type, 'user_admin_rights' => $request->user()->limited_admin_rights, 'skip_year' => 1]);
            $return_data['monthDrpOptions'] = $this->year_drop_list(['integration' => $request->integration, 'year' => $year, 'fester' => 2, 'user_type' => $request->user()->user_type, 'user_admin_rights' => $request->user()->limited_admin_rights]);

            $return_data['freelancerYearDrpOptions'] = $this->year_drop_list(['integration' => $request->integration, 'year' => $year, 'fester' => 1, 'user_type' => $request->user()->user_type, 'user_admin_rights' => $request->user()->limited_admin_rights, 'skip_year' => 1]);
            $return_data['freelancerMonthDrpOptions'] = $this->year_drop_list(['integration' => $request->integration, 'year' => $year, 'fester' => 1, 'user_type' => $request->user()->user_type, 'user_admin_rights' => $request->user()->limited_admin_rights]);

            $return_data['userDrpOptions'] = self::users($request, 2);
            $return_data['freelancerUserDrpOptions'] = self::users($request, 1);
            $return_data['officeDrpOptions'] = self::youth_office($request, 2);
            $return_data['freelancerOfficeDrpOptions'] = self::youth_office($request, 1);

            return $return_data;
        } elseif ($request->dropdown_updates == 1) {
            $return_data['monthDrpOptions'] = $this->year_drop_list(['integration' => $request->integration, 'year' => $year, 'dropdown_updates' => $request->dropdown_updates, 'fester' => 2, 'user_type' => $request->user()->user_type, 'user_admin_rights' => $request->user()->limited_admin_rights]);
            $return_data['officeDrpOptions'] = self::youth_office($request, 2);
            $return_data['userDrpOptions'] = self::users($request, 2);

            return $return_data;
        } elseif ($request->dropdown_updates == 2) {
            $return_data['userDrpOptions'] = self::users($request, 2);
            $return_data['officeDrpOptions'] = self::youth_office($request, 2);

            return $return_data;
        } elseif ($request->dropdown_updates == 3) {
            $return_data['officeDrpOptions'] = self::youth_office($request, 2);

            return $return_data;
        } elseif ($request->dropdown_updates == 4) {
            $return_data['freelancerMonthDrpOptions'] = $this->year_drop_list(['integration' => $request->integration, 'year' => $freelancer_year, 'dropdown_updates' => $request->dropdown_updates, 'fester' => 1, 'user_type' => $request->user()->user_type, 'user_admin_rights' => $request->user()->limited_admin_rights]);
            $months = [];
            if (is_array($return_data['freelancerMonthDrpOptions'])) {
                foreach ($return_data['freelancerMonthDrpOptions'] as $freelancerMonthDrpOption) {
                    $months[] = $freelancerMonthDrpOption['value'];
                }
                $request->freelancer_month_ids = implode(',', $months);
            }
            $return_data['freelancerUserDrpOptions'] = self::users($request, 1);
            $return_data['freelancerOfficeDrpOptions'] = self::youth_office($request, 1);

            return $return_data;
        } elseif ($request->dropdown_updates == 5) {
            $return_data['freelancerUserDrpOptions'] = self::users($request, 1);
            $return_data['freelancerOfficeDrpOptions'] = self::youth_office($request, 1);

            return $return_data;
        } elseif ($request->dropdown_updates == 6) {
            $return_data['freelancerOfficeDrpOptions'] = self::youth_office($request, 1);

            return $return_data;
        }

    }

    /**
     * Function to generate the report.
     */
    public function store_report_normal(Request $request)
    {

        /*if (Storage::disk('local')->has('mis-exports')){
            Storage::deleteDirectory('mis-exports');
        }*/

        $filename = 'mis-exports/misexport-'.Auth::id().'.xlsx';

        if ((isset($request->month_id)) && ($request->month_id != 'Alle')) {
            $month_id = $request->month_id;
        } else {
            $month_id = '';
        }

        if ($month_id != '') {
            $month_split = explode('-', $month_id);
            $month = $month_split[0];
            $year = $month_split[1];
        } else {
            $month = 0;
            $year = 0;
        }

        // If the year is passed then we take that year. Report will be generated for the entire year.
        if (($year == 0) && (isset($request->year)) && ($request->year != 'Alle')) {
            $year = $request->year;
        }

        if ((isset($request->user_id)) && ($request->user_id != 'Alle')) {
            $user_id = $request->user_id;
        } else {
            $user_id = 0;
        }

        if ((isset($request->jud_id)) && ($request->jud_id != 'Alle')) {
            $jud_id = $request->jud_id;
        } else {
            $jud_id = 0;
        }

        // When "Alle" option is selected and if he can see all users
        if (($user_id == 0) && ($request->user()->user_type == 2) && ($request->user()->limited_admin_rights == 0)) {

            $user_id = $request->user()->id;
        }
        $cached = ((isset($request->cached)) && ($request->cached == 1)) ? 1 : 0;
        $integration = ((isset($request->integration)) && ($request->integration == 1)) ? 1 : 0;

        // if ($this->log_sqls) Log::info("START OF EXPORT");

        $excel = Excel::store(new MISExport([
            'month' => (int) $month,
            'year' => (int) $year,
            'user_id' => (int) $user_id,
            'jud_id' => (int) $jud_id,
            'cached' => (int) $cached,
            'integration' => (int) $integration,
            'request_user_type' => $request->user()->user_type,
            'request_user_right' => $request->user()->limited_admin_rights,
        ]), $filename);

        // if ($this->log_sqls) Log::info((DB::getQueryLog()));
        // if ($this->log_sqls) Log::info("END OF EXPORT");
        return response(['message' => 'SUCCESS', 'path' => $filename], 200);

    }

    /**
     * Function to download an already created report. Filepath is needed.
     */
    public function download_statistics_report_normal(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        return Storage::download($request->file, 'MIS_Feste_Mitarbeiter.xlsx');
    }

    /**
     * Function to download an already created report. Filepath is needed.
     */
    public function download_statistics_report_freelancer(Request $request)
    {
        if (! $request->file) {
            return null;
        }
        if ((isset($request->pdf_generate)) && ($request->pdf_generate == 1)) {
            return Storage::download($request->file, 'MIS_Freie_Mitarbeiter.pdf');
        } else {
            return Storage::download($request->file, 'MIS_Freie_Mitarbeiter.xlsx');
        }

    }

    /**
     * This is executed when the report is generated for entire year from the UI
     */
    public function store_report_normal_download(Request $request)
    {

        $filename = 'mis-exports/misexport-'.$request->year.'.xlsx';

        if (Storage::disk('local')->has($filename)) {
            unlink(Storage::disk('local')->path('').$filename);
        }

        if (! isset($request->year)) {
            echo 'No year selected';
            exit;
        }

        $cached = ((isset($request->cached)) && ($request->cached == 1)) ? 1 : 0;
        $integration = ((isset($request->integration)) && ($request->integration == 1)) ? 1 : 0;

        if ($this->log_sqls) {
            Log::info('START OF EXPORT');
        }

        $excel = Excel::store(new MISExport([
            'month' => 0,
            'year' => $request->year,
            'user_id' => 0,
            'jud_id' => 0,
            'cached' => (int) $cached,
            'integration' => (int) $integration,
            'request_user_type' => $request->utpe,
            'request_cuid' => $request->cu,
        ]), $filename);

        // if ($this->log_sqls) Log::info((DB::getQueryLog()));
        if ($this->log_sqls) {
            Log::info('END OF EXPORT');
        }

        if (Storage::disk('local')->has($filename)) {
            return Storage::download($filename, 'MIS_Feste_Mitarbeiter-'.$request->year.'.xlsx');
        }

    }

    /** we are running this from the begining when the cotract started
     * /v1/cron/cron_base_hours_mobam?offset=10&limit=20
     *
     * @offset = skip records, initally it will be 0
     *
     * @limit = how many records to fetch at a time
     * 0-20 (offset 0, limit 20), 20-20 (offset 20, limit 20), 40-20(offset 40, limit 20)
     * to get the next offset, add the previous offset + limit, limit will remain constant
     */
    public function cron_base_hours_mobam(Request $request)
    {
        set_time_limit(0);
        mail('clarissa@sapnagroup.com', 'cron_base_hours_mobam', 'ran for '.$request->offset.' to '.$request->limit);
        $this->cron_base_hours_calc(['from_contract_dt' => 1, 'integration' => 0, 'calculate_for_current_year' => 0, 'offset' => $request->offset, 'limit' => $request->limit]);
    }

    /** we are running this only for last two years */
    public function cron_base_hours_mobam_yearly()
    {
        set_time_limit(0);
        mail('clarissa@sapnagroup.com', 'cron_base_hours_mobam_yearly', 'ran started ');
        $this->cron_base_hours_calc(['from_contract_dt' => 1, 'integration' => 0, 'calculate_for_current_year' => 1]);
    }

    /** we are running this from the begining when the cotract started */
    public function cron_base_hours_integration(Request $request)
    {
        set_time_limit(0);
        mail('clarissa@sapnagroup.com', 'cron_base_hours_integration', 'ran for '.$request->offset.' to '.$request->limit);
        $this->cron_base_hours_calc(['from_contract_dt' => 1, 'integration' => 1, 'calculate_for_current_year' => 0, 'offset' => $request->offset, 'limit' => $request->limit]);
    }

    /** we are running this only for last two years */
    public function cron_base_hours_integration_yearly()
    {
        set_time_limit(0);
        mail('clarissa@sapnagroup.com', 'cron_base_hours_integration_yearly', 'ran started ');
        $this->cron_base_hours_calc(['from_contract_dt' => 1, 'integration' => 1, 'calculate_for_current_year' => 1]);
    }

    private function cron_base_hours_calc($params)
    {
        set_time_limit(0);

        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? 1 : 0;
        $calculate_for_current_year = ((isset($params['calculate_for_current_year'])) && ($params['calculate_for_current_year'] == 1)) ? 1 : 0;
        $offset = ((isset($params['offset'])) && ($params['offset'] > 0)) ? $params['offset'] : 0;
        $limit = ((isset($params['limit'])) && ($params['limit'] > 0)) ? $params['limit'] : 0;

        if ($this->log_sqls) {
            Log::info('CRON started');
        }

        $Query = DB::table('users as a');
        $Query->select('a.id', DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"), 'a.week_hours', 'a.week_days', 'a.sallery', 'a.mod_check');
        $Query->where('a.fester', 2);
        // $Query->where('a.id',203);//177 Häßner Jutta (Integration), 133 Matthias Hülß (Normal), Bruno Bär (Integration)
        $Query->orderBy('a.first_name');
        if (($calculate_for_current_year == 0) && ($limit > 0)) {
            $Query->offset($offset)->limit($limit); // 0-20, 20-20, 40-20, 60-20
        }
        $users = $Query->get();

        $total_users = count($users);

        // for each user find when the contract begins
        if ((isset($users)) && (is_object($users)) && ($total_users > 0)) {
            for ($i = 0; $i < $total_users; $i++) {

                echo '<br/>User Id: '.$users[$i]->id;

                // check if the user is integration
                if ((int) $users[$i]->mod_check != (int) $integration) {
                    echo '<br/>User mod_check not matching';

                    continue;
                }

                $dts = null;
                $from_month_contract = $from_year_contract = $from_month = $from_year = 0;

                // if we need to run for this user from the start of contract
                if ((isset($params['from_contract_dt'])) && ($params['from_contract_dt'] == 1)) {
                    // $userContractDt = UserMonthlyData::where('user_id', $users[$i]->id)->where("for_task",1)->orderBy('date_till')->selectRaw('date_format(date_till,"%m") as month ,date_format(date_till,"%Y") as year')->first();

                    /*if ((is_object($userContractDt)) && ($userContractDt->month)){
                        $from_year = $userContractDt->year;
                        $from_month =  $userContractDt->month;
                        $from_dt = date("Y-m-d", mktime(0, 0, 0, $from_month , 1, $from_year));
                    }else{*/
                    // lets find out from where he started adding entries
                    $Query1 = Entrie::where('user_id', $users[$i]->id)->where('date', '!=', '0000-00-00')->where('mod_check', $integration)->orderBy('date')->selectRaw('date_format(date,"%m") as month ,date_format(date,"%Y") as year, date as entry_date');

                    $Query2 = DB::table('users as a');
                    $Query2->join('freelancers as f', 'a.id', '=', 'f.user_id');
                    $Query2->where('a.fester', 2);
                    $Query2->where('f.user_id', $users[$i]->id);
                    $Query2->where('a.mod_check', $integration);
                    $Query2->selectRaw('date_format(f.date,"%m") as month ,date_format(f.date,"%Y") as year, f.date as entry_date');

                    $userContractDt = $Query1->union($Query2)->orderBy('entry_date', 'ASC')->first();

                    if ((is_object($userContractDt)) && ($userContractDt->month) && ($userContractDt->month != '00')) {
                        echo '<br/>'.$from_year = $userContractDt->year;
                        echo '<br/>'.$from_month = $userContractDt->month;
                        $from_dt = date('Y-m-d', mktime(0, 0, 0, $from_month, 1, $from_year));
                    }

                    $userContractDtOri = UserMonthlyData::where('user_id', $users[$i]->id)->where('for_task', 1)->orderBy('date_till')->selectRaw('date_format(date_till,"%m") as month ,date_format(date_till,"%Y") as year')->first();
                    if ($userContractDtOri) {
                        $from_year_contract = $userContractDtOri->year;
                        $from_month_contract = $userContractDtOri->month;
                        $from_dt_contract = date('Y-m-d', mktime(0, 0, 0, $from_month_contract, 1, $from_year_contract));
                    }

                    /* } */

                    if (($from_year == 0) && ($from_year == 0)) {
                        echo 'For user either no entries present and no contract date.';

                        continue;
                    }

                    // check if the contract dt is before the entries dt, then use that
                    if ((isset($from_dt_contract)) && (isset($from_dt))) {
                        echo '<br/>from_dt_contract: '.$from_dt_contract;
                        echo '<br/>'.$from_dt;
                        if (strtotime($from_dt) > strtotime($from_dt_contract)) {
                            echo '<br/>fron_dt is later to from_dt_contract - '.$from_dt_contract;
                            $from_dt = $from_dt_contract;
                        }
                    }

                    if (strtotime($from_dt) <= strtotime('2022-11-01')) {
                        echo '<br/>from dt is earlier than Nov-2022 so we will use Nov-22';
                        $from_dt = '2022-11-01';
                    }

                    $to_year = date('Y');
                    $to_month = date('m');

                    $to_dt = date('Y-m-d', mktime(0, 0, 0, $to_month, 1, $to_year));

                    $dts = self::date_range($from_dt, $to_dt, '+1 month', 'm/d/Y');

                }

                if ((isset($dts)) && (! is_array($dts))) {
                    continue;
                }

                // echo "<br/>final from dt: ".$from_dt;
                // exit;

                echo '<pre>';
                print_r($dts);
                // exit;

                $users_youth_offices_t = [];
                $users_youth_offices = [];

                // lets get the judg for this user for which the entries exist
                $request = new Request([
                    'user_id' => $users[$i]->id,
                    'integration' => $integration,
                ]);
                $users_youth_offices[$users[$i]->id] = $this->youth_office($request);
                $add_empty_judge = true;
                if (is_array($users_youth_offices[$users[$i]->id])) {
                    foreach ($users_youth_offices[$users[$i]->id] as $k => $youth_office) {
                        if ($youth_office['value'] == 0) {
                            $add_empty_judge = false;
                        }
                    }
                }

                if ($add_empty_judge) {
                    // we also add one option for entry_judge=0
                    // so that it calculates base hours for all youth offices for that user
                    $users_youth_offices[$users[$i]->id][] = ['label' => '', 'value' => 0, 'integration' => $integration];
                }

                // Once we have the dt range lets find the values
                $previous_month_total = [];
                if (is_array($dts)) {
                    // for each dt range we will find base hours for each youth office
                    foreach ($dts as $dt) {

                        $month = substr($dt, 0, 2);
                        $year = substr($dt, 6, 4);
                        echo '<hr/>';
                        echo '<br/>** '.$month.' = '.$year;

                        // when we run the cron daily, we will calc base hours for all users for last 2 years.
                        if (($calculate_for_current_year == 1) && (! in_array($year, [(date('Y') - 2), (date('Y') - 1), date('Y')]))) {
                            continue;
                        }

                        echo '<br/>calcuating for '.$month.'-'.$year;

                        if (is_array($users_youth_offices[$users[$i]->id])) {

                            // for the mm-yy we find out the week hours assigned. Each week he is supposed to work for XX hours
                            $week_hours = MISFunctions::user_week_hours(['month' => $month, 'year' => $year, 'user_id' => $users[$i]->id, 'week_hours' => $users[$i]->week_hours]);
                            echo '<br/>week hours: '.$week_hours;

                            // for each youth office
                            foreach ($users_youth_offices[$users[$i]->id] as $k => $youth_office) {

                                echo '<br/>-------------------------------------------------------------------------------';
                                echo '<br/>Judge: '.$youth_office['value'];
                                $hours_user_worked_in_month = 0;
                                $hours_user_worked_in_month = MISFunctions::base_hours(['user_id' => $users[$i]->id, 'month' => $month, 'year' => $year, 'week_days' => $users[$i]->week_days, 'week_hours' => $week_hours, 'judge_id' => $youth_office['value'], 'integration' => $youth_office['integration']]);

                                $previous_month_dt = date('Y-m-d', mktime(0, 0, 0, $month - 1, 1, $year));
                                $previous_month = date('m', strtotime($previous_month_dt));
                                $previous_year = date('Y', strtotime($previous_month_dt));

                                // this will set previous month value to 0 if there are no records
                                // if (!isset($previous_month_total[$youth_office['value']])) $previous_month_total[$youth_office['value']] = 0;
                                if (! isset($previous_month_total[$youth_office['value']])) {

                                    // if we are running the yearly cron then we need to get the value from cached table for the first month in that year
                                    if (($month == '01') && ($year == (date('Y') - 2))) {
                                        // mostly Jan month, so we need to fetch of previous month

                                        $valPresent = CachedBaseHoursV2::where('user_id', $users[$i]->id)->where('month_year', $previous_month.'-'.$previous_year)->where('judge_id', $youth_office['value'])->where('mod_check', $youth_office['integration'])->select('id', 'base_hours')->first();
                                        if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                            $previous_month_total[$youth_office['value']] = $valPresent->base_hours;
                                            echo '<br/><font color=red>Month: '.$month.' ==='.$year.'</font>';
                                            echo '<br/><font color=red>Month: '.$youth_office['value'].'=='.$valPresent->base_hours.'</font>';
                                        } else {
                                            $previous_month_total[$youth_office['value']] = 0;
                                        }

                                    } elseif ($from_dt == '2022-11-01') {
                                        // If we are calculating for Nov 2022 onwards
                                        $valPresent = CachedBaseHoursV1::where('user_id', $users[$i]->id)->where('month_year', $previous_month.'-'.$previous_year)->where('judge_id', $youth_office['value'])->select('id', 'base_hours')->first();
                                        if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                            $previous_month_total[$youth_office['value']] = $valPresent->base_hours;
                                        } else {
                                            $previous_month_total[$youth_office['value']] = 0;
                                        }

                                    } else {
                                        $previous_month_total[$youth_office['value']] = 0;
                                    }

                                }

                                echo '<br/>hours_user_worked_in_month:'.$hours_user_worked_in_month;
                                echo '<br/>previous_month_total:'.$previous_month_total[$youth_office['value']];

                                // here the previous month value is added to current hours
                                $previous_month_total[$youth_office['value']] += $hours_user_worked_in_month;

                                echo '<br/>base_hrs:'.$previous_month_total[$youth_office['value']];

                                // if the entry exists we update the base hrs if different
                                $valPresent = CachedBaseHoursV2::where('user_id', $users[$i]->id)->where('month_year', $month.'-'.$year)->where('judge_id', $youth_office['value'])->where('mod_check', $youth_office['integration'])->select('id', 'base_hours')->first();

                                if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                    // if entry is presentwe will update only if the base hrs dont match
                                    $valPresent->base_hours = $previous_month_total[$youth_office['value']];
                                    $valPresent->save();
                                } else {
                                    echo '<br/>Creatign new';
                                    // we create new record
                                    $field_array['user_id'] = $users[$i]->id;
                                    $field_array['month_year'] = $month.'-'.$year;
                                    $field_array['judge_id'] = $youth_office['value'];
                                    $field_array['base_hours'] = $previous_month_total[$youth_office['value']];
                                    $field_array['mod_check'] = $youth_office['integration'];
                                    $field_array['base_hours_type'] = 'OLD';
                                    CachedBaseHoursV2::create($field_array);
                                    echo 'Created new: <pre>';
                                    print_r($field_array);
                                }

                            }
                        }

                        // exit;
                    }

                }

                // exit;
            }
        } else {
            echo 'No user found.';
            if ($limit == 0) {
                echo '<br/>limit is set to 0';
            }
        }

        echo '<br/>Done!';

        if ($this->log_sqls) {
            Log::info('CRON COMPLETED');
        }

    }

    /**
     * This is executed when the report is generated for entire year from the UI
     */
    public function report_freelancer(Request $request)
    {

        $filename = 'mis-exports/freelancer-misexport-new.xlsx';

        if (Storage::disk('local')->has($filename)) {
            unlink(Storage::disk('local')->path('').$filename);
        }

        $month_years = '';
        if ((isset($request->freelancer_months)) && ($request->freelancer_months != '')) {
            $request->freelancer_months = str_replace('Alle,', '', $request->freelancer_months);
            $request->freelancer_months = str_replace('Alle', '', $request->freelancer_months);
            $month_years = explode(',', $request->freelancer_months);
        }

        $correction_number = (isset($request->correction_number)) ? $request->correction_number : '';
        $freelancer_jug_id = ((isset($request->freelancer_jug_id)) && ($request->freelancer_jug_id != 'Alle')) ? $request->freelancer_jug_id : 0;
        $freelancer_user_id = ((isset($request->freelancer_user_id)) && ($request->freelancer_user_id != 'Alle')) ? $request->freelancer_user_id : 0;
        $integration = ((isset($request->integration)) && ($request->integration == 1)) ? 1 : 0;

        if ($this->log_sqls) {
            Log::channel('cron_mis_freelancer')->info('START OF EXPORT new');
        }
        $excel = Excel::store(new MISFreelancerExport([
            'user_id' => $freelancer_user_id,
            'jud_id' => $freelancer_jug_id,
            'month_years' => $month_years,
            'correction_number' => $correction_number,
            'integration' => $integration,
            'request_user_type' => $request->user()->user_type,
            'request_user_right' => $request->user()->limited_admin_rights,
        ]), $filename);

        // if ($this->log_sqls) Log::info((DB::getQueryLog()));
        if ($this->log_sqls) {
            Log::channel('cron_mis_freelancer')->info('END OF EXPORT new');
        }

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);

    }

    public function report_freelancer_pdf(Request $request)
    {

        $filename = 'mis-exports/freelancer-misexport-'.Auth::id().'.pdf';
        if (Storage::disk('local')->has($filename)) {
            unlink(Storage::disk('local')->path('').$filename);
        }

        $month_years = '';
        if ((isset($request->freelancer_months)) && ($request->freelancer_months != '')) {
            $request->freelancer_months = str_replace('Alle,', '', $request->freelancer_months);
            $request->freelancer_months = str_replace('Alle', '', $request->freelancer_months);
            $month_years = explode(',', $request->freelancer_months);
        }

        $correction_number = (isset($request->correction_number)) ? $request->correction_number : '';
        $freelancer_jug_id = ((isset($request->freelancer_jug_id)) && ($request->freelancer_jug_id != 'Alle')) ? $request->freelancer_jug_id : 0;
        $freelancer_user_id = ((isset($request->freelancer_user_id)) && ($request->freelancer_user_id != 'Alle')) ? $request->freelancer_user_id : 0;
        $pdf_generate = (isset($request->pdf_generate)) ? $request->pdf_generate : 0;
        $integration = ((isset($request->integration)) && ($request->integration == 1)) ? 1 : 0;

        $excelObj = new MISFreelancerExport([
            'user_id' => $freelancer_user_id,
            'jud_id' => $freelancer_jug_id,
            'month_years' => $month_years,
            'correction_number' => $correction_number,
            'pdf_generate' => $pdf_generate,
            'integration' => $integration,
        ]);
        [$excel_data, $final_totals] = $excelObj->array();

        Log::info(print_r($request, 1));
        // generate the report
        $this->fpdf = new GenerateMISPdfFreelancer('P', 'mm', 'A4');
        $this->fpdf->setShowHeaderRow(true);
        $this->fpdf->setShowLogo(true);
        $this->fpdf->SetLeftMargin(15);
        $this->fpdf->SetTopMargin(5);
        // we create a single pdf with all cases when we are generating on the fly.
        $this->fpdf->AddPage('P', 'A4');
        $params['grand_total_mobam_to_invoice'] = $final_totals['G'];
        $params['taxable_taxable_travel_expenses_reimbursed_red'] = ($final_totals['D'] + $final_totals['E']) * 0.05;
        $params['taxable_taxable_travel_expenses_reimbursed_pink'] = ($final_totals['D'] + $final_totals['E']) * 0.3;

        $params['taxable_taxable_travel_expenses_reimbursed_blue'] = ($params['grand_total_mobam_to_invoice'] - $params['taxable_taxable_travel_expenses_reimbursed_red'] - $params['taxable_taxable_travel_expenses_reimbursed_pink']) + (float) (str_replace(',', '.', str_replace('.', '', $correction_number)));

        if ($freelancer_user_id > 0) {
            $Query = DB::table('users as a');
            $Query->where('a.id', $freelancer_user_id);
            $Query->select('a.id', 'a.last_name', 'a.gender');
            $user_freelancer = $Query->first();

            $params['user_gender_salute'] = ($user_freelancer->gender == 1) ? 'geehrte Frau' : 'geehrter Herr';
            $params['user_surname'] = $user_freelancer->last_name;
        }
        $params['freelancer_year'] = $request->freelancer_year;
        $this->fpdf->printData($params);

        $generated_file = $this->fpdf->Output('S');
        Storage::disk('local')->put($filename, $generated_file);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }
}
