<?php

namespace App\Http\Controllers;

use App\CustomClass\GenerateInvoicePdf;
use App\CustomClass\GeneratePdfFreelancer;
use App\CustomClass\InvoiceFreelancerFunctions;
use App\CustomClass\InvoiceFunctions;
use App\Models\MonthClosed;
use App\Models\MonthClosedIntegration;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Log;
use ZipArchive;

class InvoiceController extends Controller
{
    private $fpdf;

    private $log_sqls = true;
    // private $apply_new_invoice_layout_to = array(19);  # When its "Landratsamt Haßberge Jugendamt"
    // private $show_second_page_only_to = array(19); # When its "Landratsamt Haßberge Jugendamt" show only second page.

    public static $sortByOptions = [
        ['value' => 1, 'label' => 'Fallname'],
        ['value' => 2, 'label' => 'Rechungsbetrag aufsteigend'],
        ['value' => 3, 'label' => 'Rechungsbetrag absteigend'],
        ['value' => 4, 'label' => 'Rechnungsnummer'],
    ];

    public function __construct()
    {
        // if you wish to use a mix of translations and want to overide the setting in route.php
        // app('translator')->setLocale('de');
        // After you set  app('translator')->getLocale() should give you de;
        if ($this->log_sqls) {
            DB::enableQueryLog();
        }
    }

    // Fall/cases list
    public function fall_drop_list(Request $request)
    {
        $user = $request->user();
        $userId = trim($request['user_id']);
        $integration = (isset($request['integration'])) ? $request['integration'] : false;

        $Query = DB::table('stammdaten as s');
        $Query->select('s.id as value', 's.case_name as label', DB::raw("SUM(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none"));
        $Query->leftJoin('entries as e', 's.id', '=', 'e.case_id');
        if (is_object($user) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            // mail(":",":",'in');
            $Query->where('e.user_id', '=', $userId);
        } else {
            $Query->where('e.user_id', '>', 0);
        }
        $Query->where('s.mod_check', '=', (($integration) ? 1 : 0));
        $Query->groupBy('s.id');
        $Query->orderBy('s.case_name');
        $Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');

        // Log::info("-----fall_drop_list----");
        // Log::info($Query->toSql());

        return $Query->get();

    }

    // Month list
    public function month_drop_list(Request $request)
    {
        $user = $request->user();
        $userId = trim($request['user_id']);
        // get months for 1st invoice
        $case_id = (isset($request['case_id'])) && ($request['case_id'] != 'Alle') && ($request['case_id'] != '') ? $request['case_id'] : 0;
        $case_id = ((isset($request['case_id'])) && ($request['case_id'] == 'Alle')) ? 0 : $case_id;
        $integration = (isset($request['integration'])) ? $request['integration'] : false;

        $Query = DB::table('entries as e');
        // $Query->leftJoin('users as a','a.id','=','e.user_id');
        $Query->selectRaw("DATE_FORMAT(e.date, '%c') as month, DATE_FORMAT(e.date, '%Y') as year, SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none");
        $Query->where('e.case_id', '>', 0);

        $Query->join('stammdaten as s', 's.id', '=', 'e.case_id');
        $Query->where('s.mod_check', '=', (($integration) ? 1 : 0));

        // this was added else we do not get judg entries
        $Query->where('e.entry_judge', '>', 0);
        if (is_object($user) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            $Query->where('e.user_id', '=', $userId);
        } else {
            $Query->where('e.user_id', '>', 0);
        }
        if ($case_id > 0) {
            $Query->where('e.case_id', '=', $case_id);
        }
        $Query->where('e.date', '!=', '0000-00-00');
        $Query->orderBy('e.date', 'DESC');
        $Query->groupBy('e.date');
        $Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
        $dates = $Query->distinct()->get();

        // Log::info("-----month_drop_list----");
        // Log::info($Query->toSql());

        $return_data = null;
        $tmp = null;
        if ($dates && (count($dates) > 0)) {
            foreach ($dates as $k => $date) {
                $label = __('months.format_1.'.Str::padLeft($date->month, 2, '0')).' '.$date->year;
                $tmp[$label] = ['label' => $label, 'value' => $k, 'raw_label' => Str::padLeft($date->month, 2, '0').'-'.$date->year];
            }
            if (is_array($tmp)) {
                foreach ($tmp as $k => $date) {
                    $return_data[] = $date;
                }
            }
        } else {
            $return_data[] = ['label' => '', 'value' => '', 'raw_label' => ''];
        }

        return $return_data;
    }

    // Month list for second option Freie Mitarbeiter Rechnungen
    public function month_drop_list_2(Request $request)
    {
        $user = $request->user();
        $userId = trim($request['user_id']);
        $integration = (isset($request['integration'])) ? $request['integration'] : false;

        $Query = DB::table('stammdaten  as s');
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->leftJoin('users as a', 'a.id', '=', 'e.user_id');
        // $Query->leftJoin('users as a', function($join)
        // {
        //     $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
        // 	$join->orOn('a.id', '=', 'e.user_id');
        // });
        $Query->where('a.fester', '=', 1);
        // $Query->where('e.user_id','>',0);
        if (is_object($user) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            $Query->where('e.user_id', '=', $userId);
        } else {
            $Query->where('e.user_id', '>', 0);
        }
        $Query->where('s.mod_check', '=', (($integration) ? 1 : 0));
        $Query->where('e.date', '!=', '0000-00-00');
        /*if ((isset($request['month_2_raw_label'])) && ($request['month_2_raw_label'] != '')){
            $Query->where('e.month_year','=',$request['month_2_raw_label']);
        }*/
        $Query->selectRaw("DATE_FORMAT(e.date, '%c') as month, DATE_FORMAT(e.date, '%Y') as year, e.date as date");
        $Query->groupBy('e.date');

        // second list is from freelancer table
        $Query2 = DB::table('freelancers  as f');
        $Query2->leftJoin('users as a', 'a.id', '=', 'f.user_id');
        $Query2->where('f.status', '=', 1);
        if (is_object($user) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            $Query2->where('f.user_id', '=', $userId);
        } else {
            $Query2->where('f.user_id', '>', 0);
        }
        $Query2->where('a.mod_check', '=', (($integration) ? 1 : 0));
        $Query2->selectRaw("DATE_FORMAT(f.date, '%c') as month, DATE_FORMAT(f.date, '%Y') as year, f.date as date");

        $dates = $Query->union($Query2)->orderBy('date', 'DESC')->distinct()->get();

        // Log::info("-----month_drop_list_2----");
        // Log::info($Query->toSql());

        $return_data = null;
        $tmp = null;
        if ($dates && (count($dates) > 0)) {
            foreach ($dates as $k => $date) {
                $label = __('months.format_1.'.Str::padLeft($date->month, 2, '0')).' '.$date->year;
                $tmp[$label] = ['label' => $label, 'value' => $k, 'raw_label' => Str::padLeft($date->month, 2, '0').'-'.$date->year];
            }
            if (is_array($tmp)) {
                foreach ($tmp as $k => $date) {
                    $return_data[] = $date;
                }
            }
        } else {
            $return_data[] = ['label' => '', 'value' => '', 'raw_label' => ''];
        }

        return $return_data;

    }

    public function jugen_drop_list(Request $request)
    {
        $user = $request->user();
        $userId = trim($request['user_id']);

        $case_id = (isset($request['case_id'])) && ($request['case_id'] != 'Alle') && ($request['case_id'] != '') ? $request['case_id'] : 0;
        $case_id = ((isset($request['case_id'])) && ($request['case_id'] == 'Alle')) ? 0 : $case_id;
        $integration = (isset($request['integration'])) ? $request['integration'] : false;

        /*select distinct(j.id), j.name , COUNT(e.id) as entry_count , SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none,	s.jugendamt_id, e.month_year
        from stammdaten as s left join entries as e on (s.id=e.case_id)
        where s.mod_check = 1 and e.month_year='11-2021'
        group by j.id
        order by j.name
        having entry_count>0 and (sum_hours_none>0 or sum_hours>0)*/

        // normal invoices
        $Query = DB::table('stammdaten as s');
        $Query->leftJoin('entries as e', 's.id', '=', 'e.case_id');
        $Query->join('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->where('s.mod_check', (($integration) ? 1 : 0));
        $Query->where('e.case_id', '>', 0);
        $Query->where('e.entry_judge', '>', 0);
        $Query->where('e.date', '!=', '0000-00-00');
        if (isset($request['first_month'])) {
            $Query->where('e.month_year', '=', $request['first_month']);
        }
        if ($case_id > 0) {
            $Query->where('s.id', '=', $case_id);
        }

        if (is_object($user) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            $Query->where('e.user_id', '=', $userId);
        }
        $Query->groupBy('j.id');
        $Query->havingRaw('entry_count>0 and (sum_hours_none>0 or sum_hours>0)');
        $Query->orderBy('j.name', 'ASC');
        $Query->selectRaw("distinct(j.id), j.name , COUNT(e.id) as entry_count , SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none,	s.jugendamt_id, e.month_year");
        $jugen = $Query->get();

        // Log::info("-----jugen_drop_list----");
        // Log::info($Query->toSql());

        $return_data = null;
        if ($jugen && (count($jugen) > 0)) {
            foreach ($jugen as $k => $jugen_data) {
                $jugen_data->name = str_replace('\r\n', ' ', $jugen_data->name);
                $jugen_data->name = trim($jugen_data->name);
                $return_data[] = ['label' => $jugen_data->name, 'value' => $jugen_data->id];
            }
        } else {
            $return_data[] = ['label' => '', 'value' => ''];
        }

        return $return_data;
    }

    public function users_drop_list(Request $request)
    {
        $user = $request->user();
        $userId = trim($request['user_id']);
        // if the month value is empty send empty array of users
        if ((isset($request['month_2_raw_label'])) && ($request['month_2_raw_label'] == '')) {
            $return_data[] = ['label' => '', 'value' => ''];

            return $return_data;
        }
        $integration = (isset($request['integration'])) ? $request['integration'] : false;
        $Query = DB::table('stammdaten  as s');
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->leftJoin('users as a', 'a.id', '=', 'e.user_id');
        $Query->where('a.fester', '=', 1);
        if ((isset($user)) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            $Query->where('e.user_id', '=', $userId);
        } else {
            $Query->where('e.user_id', '>', 0);
        }
        $Query->where('s.mod_check', '=', (($integration) ? 1 : 0));
        if ((isset($request['month_2_raw_label'])) && ($request['month_2_raw_label'] != '')) {
            $Query->where('e.month_year', '=', $request['month_2_raw_label']);
        }
        $Query->selectRaw("DISTINCT a.id, concat(a.first_name, ' ',a.last_name) as name");

        $Query2 = DB::table('freelancers  as f');
        $Query2->leftJoin('users as a', 'a.id', '=', 'f.user_id');
        $Query2->where('a.fester', '=', 1);
        if ((isset($user)) && ($user->limited_admin_rights === 0) && ($user->user_type === 2)) {
            $Query2->where('f.user_id', '=', $userId);
        } else {
            $Query2->where('f.user_id', '>', 0);
        }
        $Query2->where('a.mod_check', '=', (($integration) ? 1 : 0));
        if ((isset($request['month_2_raw_label'])) && ($request['month_2_raw_label'] != '')) {
            $Query2->where('f.month_year', '=', $request['month_2_raw_label']);
        }
        $Query2->selectRaw("DISTINCT a.id, concat(a.first_name, ' ',a.last_name) as name");

        $users = $Query->union($Query2)->orderBy('name', 'ASC')->distinct()->get();

        $return_data = null;
        if ($users && (count($users) > 0)) {
            foreach ($users as $k => $user_data) {
                $return_data[] = ['label' => $user_data->name, 'value' => $user_data->id];
            }
        } else {
            $return_data[] = ['label' => '', 'value' => ''];
        }

        return $return_data;
    }

    public function load_users(Request $request)
    {
        $return_data['userDrpOptions'] = $this->users_drop_list($request);

        return $return_data;
    }

    public function invoice_init(Request $request)
    {
        // Log::info("dropdwn updates: ".$request['dropdown_updates']);
        $initial_load = ((isset($request['dropdown_updates'])) && ($request['dropdown_updates'] == 1)) ? false : true;
        // Log::info("initial_load: ".$initial_load);
        if ($initial_load) {
            // this is the default
            $return_data['sortByOptionsDefaultIndex'] = 0;
            $return_data['sortByOptions'] = self::$sortByOptions;
            $return_data['caseDrpOptions'] = $this->fall_drop_list($request);
            $return_data['monthDrp2Options'] = $this->month_drop_list_2($request);
            $return_data['userDrpOptions'] = $this->users_drop_list($request);
        } else {
            if ((isset($request['month_raw_label'])) && ($request['month_raw_label'] != '')) {
                $request['first_month'] = $request['month_raw_label'];
            } else {
                $return_data['monthDrpOptions'] = $this->month_drop_list($request);
                if ((isset($return_data['monthDrpOptions'])) && (count($return_data['monthDrpOptions'])) && ($return_data['monthDrpOptions'][0]['raw_label'] != '')) {
                    $request['first_month'] = $return_data['monthDrpOptions'][0]['raw_label'];
                }
            }
            $return_data['jugenDrpOptions'] = $this->jugen_drop_list($request);
        }

        // if ($this->log_sqls) Log::info((DB::getQueryLog()));
        return $return_data;
    }

    /**
     * Function to generate the pdf using FPDF library
     * request should take params
     * month_id
     * case_id
     * the_judge_id
     * sortBy
     * printInvoice
     * secondPage = 0 or 1 , 1 is set when jug=19 from UI
     */
    public function pdf_generate(Request $request)
    {
        $user = $request->user();
        $userId = trim($request['user_id']);
        $year = $month = 0;
        $integration = (isset($request->integration)) ? $request->integration : false;
        if (isset($request->month_id)) {
            $month_split = explode('-', $request->month_id);
            $month_id = $request->month_id;
            $month = $month_split[0];
            $year = $month_split[1];
        }
        $month_id = $request->month_id;
        $case_id = ($request->case_id == 'Alle') ? 0 : $request->case_id;
        $the_judge_id = ($request->the_judge_id == 'Alle') ? 0 : $request->the_judge_id;
        $sort_by = $request->sort_by;
        $second_page = ((isset($request->secondPage)) && ($request->secondPage == 1)) ? 1 : 0;
        $glacier_store = ((isset($request->glacier_store)) && ($request->glacier_store == 1)) ? 1 : 0;

        // Pending:
        // after invoice generated no need to keep on server....

        if ((isset($request->position)) && ((int) $request->position == 2)) {
            return response(['message' => 'FAILURE', 'reason' => 'Wrong function called'], 201);
        }

        // We first run swls to fetch data and generate the invoice number. This function also returns
        // required data of entries so we do not run sqls again. In next step we will left join with this create invoice number
        $invoice_data = InvoiceFunctions::generate_and_save_invoice_number_db_entry(['month_id' => $month_id, 'integration' => $integration, 'case_id' => $case_id, 'the_judge_id' => $the_judge_id, 'month' => $month, 'year' => $year]);
        // Log::info($invoice_data);
        // $show_only_second_page = 0; // to be checked again for 19.. one more button needs to id PENDING

        // Again query cases left join with this create invoice number this time since we we sort data
        $case_data = InvoiceFunctions::case_data_main(['month_id' => $month_id, 'integration' => $integration, 'case_id' => $case_id, 'the_judge_id' => $the_judge_id, 'sort_by' => $sort_by, 'join_invoice_number' => 1, 'user_id' => $userId, 'user_details' => $user]);

        // Log::info($Query->toSql());
        // if ($this->log_sqls) Log::info((DB::getQueryLog()));

        // return $invoice_data ;

        if ((isset($case_data)) && (is_object($case_data)) && count($case_data)) {

            if (Storage::disk('local')->has('invoices')) {
                Storage::deleteDirectory('invoices');
            }

            if ($glacier_store == 0) {
                $this->fpdf = new GenerateInvoicePdf('P', 'mm', 'A4');
                $this->fpdf->setShowHeaderRow(true);
                $this->fpdf->setShowLogo(true);
                $this->fpdf->SetLeftMargin(15);
                $this->fpdf->SetTopMargin(5);
                // we create a single pdf with all cases when we are generating on the fly.
                $this->fpdf->AddPage('P', 'A4');
            }

            // loop through each record of the case. if case ID was passed only one  record exists
            $total_Cases = count($case_data);

            for ($i = 0; $i < count($case_data); $i++) {

                // lets loop through entries
                if ((isset($invoice_data[$case_data[$i]->case_id])) && (is_array($invoice_data[$case_data[$i]->case_id]))) {
                    $off = 0;
                    foreach ($invoice_data[$case_data[$i]->case_id] as $jud_id => $ent) {
                        foreach ($ent as $k => $case_judge_entries) {

                            if ($k > 0) {
                                $this->fpdf->AddPage('P', 'A4');
                            }

                            if ($glacier_store == 1) {
                                // we create a new pdf for every invoice when storing in zip
                                $this->fpdf = new GenerateInvoicePdf('P', 'mm', 'A4');
                                $this->fpdf->setShowHeaderRow(true);
                                $this->fpdf->setShowLogo(true);
                                $this->fpdf->SetLeftMargin(15);
                                $this->fpdf->SetTopMargin(5);
                                $this->fpdf->AddPage('P', 'A4');
                            }

                            $params['current_date_judge'] = (isset($case_judge_entries['current_date_judge'])) ? $case_judge_entries['current_date_judge'] : '';
                            $params['date_march_2011'] = (isset($case_judge_entries['date_march_2011'])) ? $case_judge_entries['date_march_2011'] : '';
                            $params['date_march_2014'] = (isset($case_judge_entries['date_march_2014'])) ? $case_judge_entries['date_march_2014'] : '';
                            $params['date_2010'] = (isset($case_judge_entries['date_2010'])) ? $case_judge_entries['date_2010'] : '';
                            $params['date_nov_2021'] = (isset($case_judge_entries['date_nov_2021'])) ? $case_judge_entries['date_nov_2021'] : '';
                            $params['date_aug_2020'] = (isset($case_judge_entries['date_aug_2020'])) ? $case_judge_entries['date_aug_2020'] : '';
                            $params['date_oct_2025'] = (isset($case_judge_entries['date_oct_2025'])) ? $case_judge_entries['date_oct_2025'] : '';
                            $params['amd_name'] = (isset($case_judge_entries['amd_name'])) ? $case_judge_entries['amd_name'] : '';
                            $params['invoice_type'] = (isset($case_judge_entries['invoice_type'])) ? $case_judge_entries['invoice_type'] : '';
                            $params['actual_judge'] = $jud_id;
                            $params['actual_jugendamt_name'] = (isset($case_judge_entries['jugendamt_name'])) ? $case_judge_entries['jugendamt_name'] : '';
                            $params['actual_jugendamt_address'] = (isset($case_judge_entries['jugendamt_address'])) ? $case_judge_entries['jugendamt_address'] : '';
                            $params['actual_jugendamt_postcode'] = (isset($case_judge_entries['jugendamt_postcode'])) ? $case_judge_entries['jugendamt_postcode'] : '';
                            $params['actual_jugendamt_town'] = (isset($case_judge_entries['jugendamt_town'])) ? $case_judge_entries['jugendamt_town'] : '';
                            $params['new_layout_from'] = (isset($case_judge_entries['new_layout_from'])) ? $case_judge_entries['new_layout_from'] : '';
                            $params['case_id'] = $case_data[$i]->case_id;
                            $params['month'] = $month;
                            $params['year'] = $year;
                            $params['case_data'] = $case_data[$i];
                            $params['ignore_kunde'] = 0; // this we need to fetch from monthly_case_ignorekunde
                            $params['ansprechpartner_name'] = (isset($case_judge_entries['asd_name'])) ? $case_judge_entries['asd_name'] : '';
                            $params['hourly_rate'] = (isset($case_judge_entries['hourly_rate'])) ? $case_judge_entries['hourly_rate'] : 0;
                            $params['co_worker_names'] = ((isset($case_judge_entries['co_worker_names'])) ? $case_judge_entries['co_worker_names'] : '');
                            $params['betreuer_from_entries'] = (isset($case_data[$i]->betreuer_from_entries)) ? $case_data[$i]->betreuer_from_entries : '';
                            $params['variable_name'] = (isset($case_judge_entries['variable_name'])) ? $case_judge_entries['variable_name'] : 0;
                            $params['other_hours'] = InvoiceFunctions::second_page_other_hours(['jud_id' => $jud_id, 'variable_name' => $params['variable_name']]);
                            $params['entries'] = (isset($case_judge_entries['entries'])) ? $case_judge_entries['entries'] : null;
                            $params['invoice_amount_row'] = (isset($case_judge_entries['invoice_amount_row'])) ? $case_judge_entries['invoice_amount_row'] : 0; // when there was only one rate for entire month we would use this... for new invoices we can have multiple rates in given month
                            $params['invoice_number'] = (isset($case_judge_entries['invoice_number'])) ? $case_judge_entries['invoice_number'] : '';
                            $params['invoice_amount_grand_total'] = (isset($case_judge_entries['invoice_amount_grand_total'])) ? $case_judge_entries['invoice_amount_grand_total'] : 0;
                            $params['case_studen'] = (isset($case_judge_entries['case_studen'])) ? $case_judge_entries['case_studen'] : null;
                            $params['case_km_entry'] = (isset($case_judge_entries['case_km_entry'])) ? $case_judge_entries['case_km_entry'] : 0;
                            $params['show_in_km_entry'] = (isset($case_judge_entries['show_in_km_entry'])) ? $case_judge_entries['show_in_km_entry'] : 0;
                            $params['km_charge'] = (isset($case_judge_entries['km_charge'])) ? $case_judge_entries['km_charge'] : 0;
                            $params['case_km_hide'] = (isset($case_judge_entries['case_km_hide'])) ? $case_judge_entries['case_km_hide'] : 0;
                            $params['integration'] = $integration;
                            $params['case_ignore_kunde'] = (isset($case_judge_entries['case_ignore_kunde'])) ? $case_judge_entries['case_ignore_kunde'] : 0;
                            $params['date_from_formatted'] = (isset($case_judge_entries['date_from_formatted'])) ? $case_judge_entries['date_from_formatted'] : '';
                            $params['entry_special_vals'] = (isset($case_judge_entries['entry_special_vals'])) ? $case_judge_entries['entry_special_vals'] : null;
                            $params['handgeld'] = (isset($case_judge_entries['handgeld'])) ? $case_judge_entries['handgeld'] : 0;
                            $params['betreuer'] = InvoiceFunctions::betreuer_name(['integration' => $integration, 'betreuer' => $params['case_data']->betreuer, 'betreuer_from_entries' => $params['betreuer_from_entries'], 'hourly_rate_username' => $params['hourly_rate']['user_name']]);
                            $params['secondPage'] = $second_page;
                            $params['hourly_rate_daily'] = (isset($case_judge_entries['hourly_rate_daily'])) ? $case_judge_entries['hourly_rate_daily'] : null;
                            $params['km_charge_daily'] = (isset($case_judge_entries['km_charge_daily'])) ? $case_judge_entries['km_charge_daily'] : null;
                            $params['invoice_amount_row_km'] = (isset($case_judge_entries['invoice_amount_row_km'])) ? $case_judge_entries['invoice_amount_row_km'] : 0; // when there was only one rate for entire month we would use this... for new invoices we can have multiple rates in given month
                            if ((isset($case_judge_entries['inv_user_initial_from'])) && ($case_judge_entries['inv_user_initial_from'] != '') && (strtotime($params['current_date_judge']) >= strtotime($case_judge_entries['inv_user_initial_from']))) {
                                $params['show_entry_user_initials'] = true;
                            } else {
                                $params['show_entry_user_initials'] = false;
                            }

                            // mark the invoice as opened
                            // InvoiceFunctions::set_invoice_as_opened(); -> uses invoice_copy table, but searched to see where this table is used and couldnt find

                            $this->fpdf->printData($params);

                            // Log::info("---Before: ".$case_data[$i]->case_id."==".$params['invoice_number']."==".$off."==".count($invoice_data[$case_data[$i]->case_id])."==".(count($invoice_data[$case_data[$i]->case_id])-1) );

                            // Log::info("---After: ".$case_data[$i]->case_id."==".$params['invoice_number']."==".$off."==".count($invoice_data[$case_data[$i]->case_id])."==".(count($invoice_data[$case_data[$i]->case_id])-1) );

                        }
                        // Log::info(count($invoice_data[$case_data[$i]->case_id]));
                        if (count($invoice_data[$case_data[$i]->case_id]) > 1) {
                            if ($off <= (count($invoice_data[$case_data[$i]->case_id][$jud_id]) - 1)) {
                                $this->fpdf->AddPage('P', 'A4');
                            }
                        }
                        $off++;
                    }

                    if ($glacier_store == 1) {
                        $generated_file = $this->fpdf->Output('S');
                        $file_name = 'jugendamtrechnungen '.$params['invoice_number'].'-'.InvoiceFunctions::replace_chars($case_data[$i]->case_name).'-'.$month_id.'.pdf';
                        $file_folder = (($integration == 1) ? 'integration-' : '').'jugendamtrechnungen/'.(($integration == 1) ? 'Integration-' : 'Mobam-').'Mobile-Betreuung-Bamberg-'.$params['year'].'-'.$params['month'];
                        $file_path = $file_folder.'/'.$file_name;
                        Storage::disk('invoice_zip_path')->put($file_path, $generated_file);

                        $zip = new ZipArchive;
                        $Zipfilename = Storage::disk('invoice_zip_path')->path('').$file_folder.'.zip';
                        if ($zip->open($Zipfilename, ZipArchive::CREATE) !== true) {
                            exit("cannot open <$Zipfilename>\n");
                        }
                        $zip->addFile(Storage::disk('invoice_zip_path')->path('').$file_path, $file_name);
                        // Log::info("---Zip created for month: ".$params['year']."-".$params['month']);
                    }
                }

                if ($glacier_store == 0) {
                    if ($i < ($total_Cases - 1)) {
                        $this->fpdf->AddPage('P', 'A4');
                    }
                }
            }

            if ($glacier_store == 1) {
                $zip->close();
                $src = Storage::disk('invoice_zip_path')->path($file_folder);
                $dir = $this->rrmdir($src);
            }

            if ($glacier_store == 0) {
                $generated_file = $this->fpdf->Output('S');
                $second_page_name = ($second_page == 1) ? 'page2_' : '';
                $filename = 'invoices/invoice_'.$second_page_name.time().'.pdf';
                Storage::disk('local')->put($filename, $generated_file);

                // Storage::putFileAs('invs', $generated_file ,"invoice_".time().'.pdf');
                return response(['message' => 'SUCCESS', 'path' => $filename, 'invoice_number' => $params['invoice_number'], 'month_id' => $month_id, 'second_page' => $second_page], 200);
            } else {
                return response(['message' => 'SUCCESS', 'path' => $file_folder], 200);
            }
        } else {
            return response(['message' => 'FAILURE', 'reason' => 'Empty case data'], 201);
        }

    }

    public function download_invoice(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        return Storage::download($request->file, 'rechnungen-'.((isset($request->invoice_number) && ($request->invoice_number != 'undefined')) ? $request->invoice_number : 'mobam').((isset($request->month_id)) ? '-'.$request->month_id : '').'.pdf');
    }

    /**Freelancer pdfs
     *
     */
    public function freelancer_pdf_generate(Request $request)
    {

        $year = $month = 0;
        $integration = (isset($request->integration)) ? $request->integration : false;
        if (isset($request->month_2_id)) {
            $month_split = explode('-', $request->month_2_id);
            $month_id = $request->month_2_id;
            $month = $month_split[0];
            $year = $month_split[1];
        }
        $month_id = $request->month_2_id;
        $user_id = ($request->user_id == '') ? 0 : $request->user_id;
        $user_id = ($request->user_id != 'Alle') ? $user_id : 0;
        $glacier_store = ((isset($request->glacier_store)) && ($request->glacier_store == 1)) ? 1 : 0;

        // lets gets all the invoice data for freelancers. Entries for this user in diff cases is fetched.
        $invoice_data = InvoiceFreelancerFunctions::freelancer_invoice_data(['user_id' => $user_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id, 'integration' => $integration, 'userArr' => $request['userArr']]);

        // if ($this->log_sqls) Log::info((DB::getQueryLog()));

        $f_case_data = InvoiceFreelancerFunctions::case_data_main_freelancer(['user_id' => $user_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id, 'integration' => $integration, 'userArr' => $request['userArr']]);

        if (((isset($invoice_data)) && (isset($invoice_data['case_data'])) && count($invoice_data['case_data'])) || (count($f_case_data) > 0)) {

            if (Storage::disk('local')->has('invoices')) {
                Storage::deleteDirectory('invoices');
            }

            if ($glacier_store == 0) {
                $this->fpdf = new GeneratePdfFreelancer('P', 'mm', 'A4');
                $this->fpdf->setShowHeaderRow(true);
                $this->fpdf->setShowLogo(true);
                $this->fpdf->SetLeftMargin(15);
                $this->fpdf->SetTopMargin(5);
                $this->fpdf->AddPage('P', 'A4');
            }
            $total_Cases = count($invoice_data['case_data']);

            $previous_free_id = 0;
            $file_folder = '';
            if (count($invoice_data['case_data']) > 0) {
                for ($i = 0; $i < count($invoice_data['case_data']); $i++) {

                    if ($glacier_store == 1) {
                        if (($previous_free_id == 0) || ($previous_free_id != $invoice_data['case_data'][$i]->freelancer_id)) {
                            $this->fpdf = new GeneratePdfFreelancer('P', 'mm', 'A4');
                            $this->fpdf->setShowHeaderRow(true);
                            $this->fpdf->setShowLogo(true);
                            $this->fpdf->SetLeftMargin(15);
                            $this->fpdf->SetTopMargin(5);
                            $this->fpdf->AddPage('P', 'A4');
                        }

                        if (($previous_free_id > 0) && ($i < ($total_Cases - 1))) {
                            $this->fpdf->AddPage('P', 'A4');
                        }
                    }

                    $params['case_data'] = $invoice_data['case_data'][$i];
                    $params['month'] = $month;
                    $params['year'] = $year;
                    $this->fpdf->printData($params);

                    // check if any entry exists in the freelancer table
                    if (($i == ($total_Cases - 1)) || ((isset($invoice_data['case_data'][$i + 1]->freelancer_id)) && ($invoice_data['case_data'][$i]->freelancer_id != $invoice_data['case_data'][$i + 1]->freelancer_id))) {
                        $entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers(['user_id' => $invoice_data['case_data'][$i]->freelancer_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id]);
                        if ((isset($entries)) && is_array($entries) && count($entries)) {
                            $this->fpdf->AddPage('P', 'A4');
                            $params['entries'] = $entries;
                            $this->fpdf->printEntries($params);
                        }
                    }

                    if (($glacier_store == 1) && ((isset($invoice_data['case_data'][$i + 1]->freelancer_id)) && ($invoice_data['case_data'][$i + 1]->freelancer_id != $invoice_data['case_data'][$i]->freelancer_id))) {

                        // if the next id exists and its same as current then we add to same pdf
                        if ((isset($invoice_data['case_data'][$i + 1]->freelancer_id)) && ($invoice_data['case_data'][$i + 1]->freelancer_id > 0) && ($invoice_data['case_data'][$i]->freelancer_id == $invoice_data['case_data'][$i + 1]->freelancer_id)) {
                            // we add to same pdf
                            if ($i < ($total_Cases - 1)) {
                                $this->fpdf->AddPage('P', 'A4');
                            }
                        } else {
                            $generated_file = $this->fpdf->Output('S');

                            $file_name = 'Rechnungen '.$invoice_data['case_data'][$i]->freelancer_id.'-'.InvoiceFunctions::replace_chars($invoice_data['case_data'][$i]->case_name).'-'.$month_id.'.pdf';
                            $file_folder = (($integration == 1) ? 'integration-' : '').'freie_mitarbeiter_rechnungen/'.(($integration == 1) ? 'Integration-' : 'Mobam-').'Freie-Mobile-Betreuung-Bamberg-'.$params['year'].'-'.$params['month'];
                            $file_path = $file_folder.'/'.$file_name;
                            Storage::disk('invoice_zip_path')->put($file_path, $generated_file);

                            $zip = new ZipArchive;
                            $Zipfilename = Storage::disk('invoice_zip_path')->path('').$file_folder.'.zip';
                            if ($zip->open($Zipfilename, ZipArchive::CREATE) !== true) {
                                exit("cannot open <$Zipfilename>\n");
                            }
                            $zip->addFile(Storage::disk('invoice_zip_path')->path('').$file_path, $file_name);
                        }

                    }

                    if (($glacier_store == 0)) {
                        if ($i < ($total_Cases - 1)) {
                            $this->fpdf->AddPage('P', 'A4');
                        }
                    }

                    $previous_free_id = $invoice_data['case_data'][$i]->freelancer_id;

                }
            } elseif (count($f_case_data) > 0) {
                // new case added on 13/05/2025 to allow generating freelancer invoices which dont have case data but only team hours
                $this->fpdf = new GeneratePdfFreelancer('P', 'mm', 'A4');
                $this->fpdf->setShowHeaderRow(true);
                $this->fpdf->setShowLogo(true);
                $this->fpdf->SetLeftMargin(15);
                $this->fpdf->SetTopMargin(5);
                $this->fpdf->AddPage('P', 'A4');

                $params['month'] = $month;
                $params['year'] = $year;

                for ($i = 0; $i < count($f_case_data); $i++) {

                    $params['case_data'] = $f_case_data[$i];

                    $entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers(['user_id' => $f_case_data[$i]->freelancer_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id]);

                    if ((isset($entries)) && is_array($entries) && count($entries)) {
                        $params['entries'] = $entries;
                        $this->fpdf->printEntries($params);
                    }

                    if ($i < (count($f_case_data) - 1)) {
                        $this->fpdf->AddPage('P', 'A4');
                    }
                }
            }

            if (($glacier_store == 1) && (isset($zip))) {
                $zip->close();
                $src = Storage::disk('invoice_zip_path')->path($file_folder);
                $dir = $this->rrmdir($src);
            }

            if ($glacier_store == 0) {
                $generated_file = $this->fpdf->Output('S');
                $filename = 'invoices/invoice_'.time().'.pdf';
                Storage::disk('local')->put($filename, $generated_file);

                return response(['message' => 'SUCCESS', 'path' => $filename, 'month_id' => $month_id], 200);
            } else {
                return response(['message' => 'SUCCESS', 'path' => $file_folder], 200);
            }
        } else {
            return response(['message' => 'FAILURE', 'reason' => 'Empty case data'], 201);
        }

        // return $invoice_entries;

    }

    public function rrmdir($src)
    {
        $dir = opendir($src);
        while (false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..') && (! strstr($file, '.zip'))) {
                $full = $src.'/'.$file;
                if (is_dir($full)) {
                    $this->rrmdir($full);
                } else {
                    unlink($full);
                }
            }
        }
        closedir($dir);
        rmdir($src);
    }

    public function store_glacier_integration_normal()
    {
        $this->store_glacier(['integration' => 1, 'position' => 1]);
    }

    public function store_glacier_integration_freelancer()
    {
        $this->store_glacier(['integration' => 1, 'position' => 2]);
    }

    public function store_glacier_mobam_normal()
    {
        $this->store_glacier(['integration' => 0, 'position' => 1]);
    }

    public function store_glacier_mobam_freelancer()
    {
        $this->store_glacier(['integration' => 0, 'position' => 2]);
    }

    /** storing of Normal Integration invoices */
    public function store_glacier($params)
    {

        /*$file_folder = "freie_mitarbeiter_rechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-01";
        echo $src= Storage::disk('invoice_zip_path')->path($file_folder);
        $dir = $this->rrmdir($src);
        exit;*/

        // lets delete the file
        // unlink(Storage::disk('invoice_zip_path')->path("")."integration-freie_mitarbeiter_rechnungen/Integration-Freelancer-Mobile-Betreuung-Bamberg-2022-05.zip");
        // unlink(Storage::disk('invoice_zip_path')->path("")."freie_mitarbeiter_rechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-03.zip");
        // unlink(Storage::disk('invoice_zip_path')->path("")."freie_mitarbeiter_rechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-04.zip");
        // unlink(Storage::disk('invoice_zip_path')->path("")."freie_mitarbeiter_rechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-07.zip");

        // unlink(Storage::disk('invoice_zip_path')->path("")."integration-jugendamtrechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-07.zip");
        // $this->rrmdir(Storage::disk('invoice_zip_path')->path("")."/jugendamtrechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-03");
        // $this->rrmdir(Storage::disk('invoice_zip_path')->path("")."/jugendamtrechnungen/");
        // exit;

        /*unlink(Storage::disk('invoice_zip_path')->path("")."freie_mitarbeiter_rechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-02/Rechnungen 115-Zamzam Scharian/Kräml-02-2022.pdf");
        //rmdir(Storage::disk('invoice_zip_path')->path("")."/freie_mitarbeiter_rechnungen/Mobam-Mobile-Betreuung-Bamberg-2022-02/Rechnungen 115-Zamzam Scharian");
        //rmdir(Storage::disk('invoice_zip_path')->path("")."/freie_mitarbeiter_rechnungen");
        exit;*/

        if ($params['integration'] == 1) {
            $month_closed = MonthClosedIntegration::get_month_closed_for_invoice_zip($params);
        } else {
            $month_closed = MonthClosed::get_month_closed_for_invoice_zip($params);
        }

        /*echo "<pre>";
        print_r($month_closed);

        exit;*/

        if ((isset($month_closed)) && (is_object($month_closed)) && count($month_closed)) {
            for ($i = 0; $i < count($month_closed); $i++) {

                if ($params['position'] == 1) {
                    $request = new Request([
                        'integration' => $params['integration'],
                        'month_id' => $month_closed[$i]->month_id,
                        'case_id' => 0,
                        'the_judge_id' => 0,
                        'sort_by' => 1,
                        'secondPage' => 0,
                        'position' => $params['position'], // normal invoice
                        'glacier_store' => 1,
                    ]);
                    $response = $this->pdf_generate($request);
                } else {

                    $request = new Request([
                        'integration' => $params['integration'],
                        'month_2_id' => $month_closed[$i]->month_id,
                        'user_id' => 0,
                        'position' => $params['position'], // normal invoice
                        'glacier_store' => 1,
                    ]);
                    $response = $this->freelancer_pdf_generate($request);
                }

                if ($response) {
                    $json_res_decode = json_decode($response->getContent());

                    if ($json_res_decode->message == 'SUCCESS') {
                        if ($params['integration'] == 1) {
                            MonthClosedIntegration::update_month_closed_for_invoice_zip($month_closed[$i]->id, $params['position']);
                        } else {
                            MonthClosed::update_month_closed_for_invoice_zip($month_closed[$i]->id, $params['position']);
                        }
                        echo '<br/>PDF generated for the month of '.$month_closed[$i]->month_id;
                    } else {
                        echo '<br/>PDF generation failed for the month of '.$month_closed[$i]->month_id.'. Reason: '.$json_res_decode->reason;
                    }
                }

                // echo "<pre>";
                // print_r($response);

            }
            echo '<br/>Done!!';
        } else {
            echo 'No months to generate invoices for.';
        }

    }
}
