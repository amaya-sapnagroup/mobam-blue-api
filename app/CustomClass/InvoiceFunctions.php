<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use App\Models\InvoiceNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Log;

class InvoiceFunctions
{
    public static $ortVal = ['1' => 'bei Familie', '2' => 'Schule', '3' => 'KiGa', '4' => 'KiTa', '5' => 'Arzt/Therapeut', '6' => 'Jobcenter/Arge', '7' => 'Büro', '8' => 'Jugendamt', '9' => 'Sonstiges'];

    public static $methode = [1 => 'Gespräch', 2 => 'verhaltensorientierte Methoden', 3 => 'emotionale Methoden', 4 => 'Kognitive Methode', 5 => 'Sonstiges'];

    public static $erreicht = [1 => 'J', 2 => 'N', 3 => 'TW'];

    public static $apply_new_invoice_layout_to = [19];  // When its "Landratsamt Haßberge Jugendamt"

    public static $show_second_page_only_to = [19]; // When its "Landratsamt Haßberge Jugendamt" show only second page.

    /**
     * This function is used to return the method text. The methoid value is passed from entries table
     */
    public static function methodevalarr($method)
    {
        $methodevalarr = [];

        if ($method == 1) {
            $methodevalarr[1] = 'lösungsorientiert, ressourcenorientiert, lösungsfokussiert';
            $methodevalarr[2] = 'problemfokussiert';
            $methodevalarr[3] = 'systemisch, zirkulär';
            $methodevalarr[4] = 'zielorientiert, zielfindend';
            $methodevalarr[5] = 'reflektierend';
            $methodevalarr[6] = 'motivierend, empowerment';
            $methodevalarr[7] = 'Pacing';
            $methodevalarr[8] = 'Leading';
            $methodevalarr[9] = 'stabilisierend';
            $methodevalarr[10] = 'Krisen kompensatorisch';
            $methodevalarr[11] = '§ 8a bezogen';
            $methodevalarr[12] = 'Beratung: Kompetenzerweiterung';
        } elseif ($method == 2) {
            $methodevalarr[1] = 'gemeinsame Unternehmungen';
            $methodevalarr[2] = 'Verhaltensübungen';
            $methodevalarr[3] = 'strukturgebundenes Anleiten';
            $methodevalarr[4] = 'Lernen am Modell';
            $methodevalarr[5] = 'Lernen durch Verstärkung';
            $methodevalarr[6] = 'soziale Integration';
            $methodevalarr[7] = 'Umgang mit Medien';
        } elseif ($method == 3) {
            $methodevalarr[1] = 'Selbstwert steigern';
            $methodevalarr[2] = 'Reflexion';
            $methodevalarr[3] = 'Regulation';
        } elseif ($method == 4) {
            $methodevalarr[1] = 'Umstrukturierung:  finden neuer Bewertungen';
            $methodevalarr[2] = 'Erklären von Sachverhalten';
            $methodevalarr[3] = 'Reflexion eigener Kognitionen';
        }

        return $methodevalarr;
    }

    /**
     * Function to return the co_workers
     */
    public static function get_co_worker_names($asd = 0, $include_ids = [], $exclude_ids = [])
    {

        // get the list of co-workers

        $QueryCoWorkers = DB::table('users as u');
        $QueryCoWorkers->whereIn('u.id', $include_ids);
        if ((isset($exclude_ids)) && count($exclude_ids)) {
            $QueryCoWorkers->whereNotIn('u.id', $exclude_ids);
        }
        $QueryCoWorkers->where('u.id', '>', 0);
        if ($asd > 0) {
            $QueryCoWorkers->where('u.id', '!=', $asd);
        }
        $QueryCoWorkers->select(DB::raw("concat(u.first_name, ' ', u.last_name) as name"));
        $co_workers = $QueryCoWorkers->get();

        $co_worker_names_arr = [];
        $co_worker_names = '';
        if ((isset($co_workers)) && (is_object($co_workers)) && count($co_workers)) {
            foreach ($co_workers as $co_worker) {
                if ($co_worker->name != '') {
                    $co_worker_names_arr[] = $co_worker->name;
                }
            }
            if (count($co_worker_names_arr)) {
                $co_worker_names = implode(', ', $co_worker_names_arr);
                if (strlen($co_worker_names) > 32) {
                    $co_worker_names = substr($co_worker_names, 0, 37).'..';
                }
            }
        }

        return $co_worker_names;
    }

    /** same params as get_hourly_rate func
     * * There is a similar function  get_hourly_rate but this will get the latest hourly rate for a mm-yyyy.. irrespective of date of a month.
     */
    public static function get_hourly_rate_daily($params)
    {
        $fetch_alt_rate = 0;
        $hourly_rate_value = 0;
        $startDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $prevMonth = date('Y-m-d', strtotime('-1 day', strtotime($startDate)));

        // first check if there exists entry in the months_altrates to see if entry exists for case_id
        $Query = Db::table('months_altrates');
        $Query->where('case_id', $params['case_id']);
        $Query->where('month_year', $params['month'].'-'.$params['year']);
        $Query->select('id');
        $hourly_rate_check = $Query->first();
        if ((is_object($hourly_rate_check)) && ($hourly_rate_check->id != '')) {
            $fetch_alt_rate = 1;
        } elseif ((isset($params['case_apply_alternate_rates'])) && ($params['case_apply_alternate_rates'] == 1)) {
            $fetch_alt_rate = 1;
        }

        $date_ranges = [];
        $daily_rates = [];
        $daily_rates_tmp = [];
        $date_ranges_mod = [];
        $remainder_dates = [];

        // lets find the base rate.. this is applied if no recs exists for date ranges in given month

        $Query = Db::table('rates');
        $Query->where('main_id', $params['judge_id']);
        if ($params['integration'] == 1) {
            $Query->where('rate_for', 3);
        } // 1 - Jugement, 3- is for integration
        else {
            $Query->where('rate_for', 1);
        } // 1 - Jugement, 3- is for integration
        $Query->whereRaw(' (valid_from <= ?)', [$prevMonth]);
        $Query->orderBy('valid_from', 'DESC');
        $Query->select((($fetch_alt_rate == 1) ? 'rate_val_alt as rate_val' : 'rate_val'), 'valid_from');
        $hourly_rate_base = $Query->first();
        if ((is_object($hourly_rate_base)) && ($hourly_rate_base->rate_val != '') && ((float) $hourly_rate_base->rate_val > 0)) {
            $daily_rates_tmp[$startDate] = $hourly_rate_base->rate_val; // this will form the base rate and can get overwritten in the code below.
        }

        // now lets check for date ranges in given month e.g. 7-19, 20-31 etc
        $Query = Db::table('rates');
        $Query->where('main_id', $params['judge_id']);
        if ($params['integration'] == 1) {
            $Query->where('rate_for', 3);
        } // 1 - Jugement, 3- is for integration
        else {
            $Query->where('rate_for', 1);
        } // 1 - Jugement, 3- is for integration
        $Query->whereRaw(' (valid_from >= ?)', [$startDate]);
        $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
        $Query->orderBy('valid_from', 'ASC');
        $Query->select((($fetch_alt_rate == 1) ? 'rate_val_alt as rate_val' : 'rate_val'), 'valid_from');
        $hourly_rate = $Query->get();

        if ((isset($hourly_rate)) && is_object($hourly_rate) && (count($hourly_rate))) {
            $i = 0;
            foreach ($hourly_rate as $daily_rate) {
                $date_ranges['dates'][$i] = $daily_rate->valid_from;
                $date_ranges['hourly_rate'][$i] = (float) str_replace(',', '.', $daily_rate->rate_val);
                $i++;
            }

            if ((is_array($date_ranges)) && (count($date_ranges['dates']) > 0)) {
                $counter = 0;
                foreach ($date_ranges['dates'] as $k => $date_range) {
                    if ($counter > 0) {
                        $previous_day = date('Y-m-d', strtotime('-1 day', strtotime($date_range)));
                        $date_ranges_mod[$counter - 1]['end'] = $previous_day;
                    }
                    $date_ranges_mod[$counter]['start'] = $date_range;
                    $date_ranges_mod[$counter]['hourly_rate'] = $date_ranges['hourly_rate'][$k]; // we also need to store these hours to show it in report for each date range
                    $counter++;
                }
                $date_ranges_mod[$counter - 1]['end'] = $edDate;

                // get all the dates and their rate
                foreach ($date_ranges_mod as $k => $range_data) {
                    for ($i = strtotime($range_data['start']); $i <= strtotime($range_data['end']); $i = strtotime('+1 day', $i)) {
                        $daily_rates_tmp[date('Y-m-d', $i)] = $date_ranges_mod[$k]['hourly_rate'];
                        $date_ranges_mod[$k]['month_dates'][date('Y-m-d', $i)] = $date_ranges_mod[$k]['hourly_rate'];
                        $remainder_dates[date('Y-m-d', $i)] = $date_ranges_mod[$k]['hourly_rate'];
                    }
                }

            }

        }

        // lets also find the cached hourly rate for jugendment..
        // incase of 0 we will use this cached value
        // now lets check rate for the jug
        $Query = Db::table('monthly_judgement');
        $Query->where('judg_id', $params['judge_id']);
        $Query->where('month_id', $params['month'].'-'.$params['year']);
        $Query->select('satz');
        $hourly_rate_cached = $Query->first();
        if ((is_object($hourly_rate_cached)) && ($hourly_rate_cached->satz != '') && ((float) $hourly_rate_cached->satz > 0)) {
            $hourly_rate_cached_value = (float) str_replace(',', '.', $hourly_rate_cached->satz);
        } elseif (isset($params['jugendamt_satz'])) {
            $hourly_rate_cached_value = (float) str_replace(',', '.', $params['jugendamt_satz']);
        }

        // lets put a rate now for each date of the month. if no rate exists it will be zero
        for ($i = strtotime($startDate); $i <= strtotime($edDate); $i = strtotime('+1 day', $i)) {
            $daily_rates[date('Y-m-d', $i)] = str_replace(',', '.', (isset($daily_rates_tmp[date('Y-m-d', $i)])) ? $daily_rates_tmp[date('Y-m-d', $i)] : ((isset($daily_rates_tmp[$startDate])) ? $daily_rates_tmp[$startDate] : (((isset($hourly_rate_cached_value)) && ($hourly_rate_cached_value > 0)) ? $hourly_rate_cached_value : 0)));
        }
        // Log::info(1);
        // Log::info($date_ranges_mod);
        $j = 0;
        $c = 0;
        if (is_array($date_ranges_mod) && count($date_ranges_mod) > 0) {
            $c = count($date_ranges_mod);
        }

        foreach ($daily_rates as $dates => $rate) {
            if (! array_key_exists($dates, $remainder_dates)) {
                if ($j == 0) {
                    $date_ranges_mod[$c]['start'] = $dates;
                    $date_ranges_mod[$c]['hourly_rate'] = $rate;
                }
                $date_ranges_mod[$c]['end'] = $dates;
                $date_ranges_mod[$c]['month_dates'][$dates] = $rate;
                $j++;
            }
        }
        // Log::info(2);
        // Log::info($date_ranges_mod);
        $return['date_ranges'] = $date_ranges_mod;
        $return['daily_rates_for_a_month'] = $daily_rates;

        return $return;

    }

    /**
     * This function will be used for getting the latest hourly rate. this will get the latest hourly rate for a mm-yyyy.. irrespective of date of a month. This will not be really used for invoices as the new function get_hourly_rate_daily was then written.
     *  There is a similar function  get_hourly_rate_daily but this will get the rates for each day in month..
     * params case_id -> case ID
     * month - MM
     * year - YYYY
     * integration = 1, else 0 for normal
     * case_satz - this is default rate from case table
     * judge_id - Jug ID
     * jugendamt_satz - User hourly rate from Youth office
     */
    public static function get_hourly_rate($params)
    {
        // this section is for old invoices
        // date check needs to be done to see if its before a certain date

        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

        $old_integration_calc = true;

        // for new invoices we will fetch values from youth office rates table
        $live_dt = env('APP_GO_LIVE_MONTH');
        if (($params['integration'] == 1) && ($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
            $old_integration_calc = false;
        }

        if (($params['integration'] == 1) && ($old_integration_calc)) {

            $hourly_rate_value = 0;
            $user_name = '';

            // Get the hourly rate for user
            $Query = DB::table('hour_rate_monthly_deta as h');
            $Query->where('h.user_id', $params['case_id']);
            $Query->where('h.date_from', '<=', $edDate);
            $Query->orderBy('h.date_from', 'DESC');
            $Query->select('h.user_name', 'h.hourly_rate');
            $hourly_rate = $Query->first();
            if ((is_object($hourly_rate)) && ($hourly_rate->user_name) && ($hourly_rate->hourly_rate != '')) {
                $user_name = $hourly_rate->user_name;
                $hourly_rate_value = $hourly_rate->hourly_rate;

            } else {
                // check in the case cached table if any rate is saved
                $Query = DB::table('monthly_case_satz as h');
                $Query->where('h.case_id', $params['case_id']);
                $Query->where('h.month_id', $params['month'].'-'.$params['year']);
                $Query->select('h.stundensatz');
                $hourly_rate = $Query->first();
                if ((is_object($hourly_rate)) && ($hourly_rate->stundensatz != '')) {
                    $hourly_rate_value = $hourly_rate->stundensatz;
                } elseif (isset($params['case_satz'])) {
                    $hourly_rate_value = $params['case_satz'];
                }
            }

            return ['user_name' => $user_name, 'rate' => (float) str_replace(',', '.', $hourly_rate_value)];

        } else {

            // for normal mobam invoices the logic is different and it uses the jug ID and checks different tables

            $fetch_alt_rate = 0;
            $hourly_rate_value = 0;

            // first check if there exists entry in the months_altrates to see if entry exists for case_id
            $Query = Db::table('months_altrates');
            $Query->where('case_id', $params['case_id']);
            $Query->where('month_year', $params['month'].'-'.$params['year']);
            $Query->select('id');
            $hourly_rate_check = $Query->first();
            if ((is_object($hourly_rate_check)) && ($hourly_rate_check->id != '')) {
                $fetch_alt_rate = 1;
            } elseif ((isset($params['case_apply_alternate_rates'])) && ($params['case_apply_alternate_rates'] == 1)) {
                $fetch_alt_rate = 1;
            }

            $Query = Db::table('rates');
            $Query->where('main_id', $params['judge_id']);
            if ($params['integration'] == 1) {
                $Query->where('rate_for', 3);
            } // 1 - Jugement, 3- is for integration
            else {
                $Query->where('rate_for', 1);
            } // 1 - Jugement, 3- is for integration
            $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
            $Query->orderBy('valid_from', 'DESC');
            $Query->select((($fetch_alt_rate == 1) ? 'rate_val_alt as rate_val' : 'rate_val'));
            $hourly_rate = $Query->first();

            if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '') && ((float) $hourly_rate->rate_val > 0)) {
                $hourly_rate_value = $hourly_rate->rate_val;
            } else {
                // now lets check rate for the jug
                $Query = Db::table('monthly_judgement');
                $Query->where('judg_id', $params['judge_id']);
                $Query->where('month_id', $params['month'].'-'.$params['year']);
                $Query->select('satz');
                $hourly_rate = $Query->first();
                if ((is_object($hourly_rate)) && ($hourly_rate->satz != '') && ((float) $hourly_rate->satz > 0)) {
                    $hourly_rate_value = $hourly_rate->satz;
                } elseif (isset($params['jugendamt_satz'])) {
                    $hourly_rate_value = $params['jugendamt_satz'];
                }
            }

            return ['user_name' => '', 'rate' => (float) str_replace(',', '.', $hourly_rate_value)];

        }

        // for new invoices we need to query salary table thats pending
        // .......

        return null;
    }

    /**
     * case_id - case id
     * month_id - MM-YYYY
     * tatig - entry type
     * two_tasks - not sure
     * actual_judge - JUdg ID
     * date_range - array of from_date and till_date
     * join_with_tatig - 0,1 this is done to avoid unncessary joins
     * integration = 0,1
     * replace_hours = 0,1
     * freelancer_entries = If 1, we fetch the records for a freelancer user
     * freelancer_user_id
     */
    public static function get_invoice_entries($params)
    {

        /*
        select e.id, DATE_FORMAT(e.date, "%d.%m.%Y") as date, e.hours
        from entries as e
        left join tatig as t on (e.entry_type=t.id)
        where e.case_id= and e.month_year= and e.entry_judge
        order by e.date
        */

        $params['replace_hours'] = ((isset($params['replace_hours'])) && ($params['replace_hours'] == 1)) ? $params['replace_hours'] : 0;

        $live_dt = env('APP_GO_LIVE_MONTH');
        if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
            // this was added asborken because if we corerct the names the old invoice totals do not match.
            // for new invoices we need to start using correct names.
            $special_tatig_array = ['Bürotermin', 'Hausbesuch mit Schwerpunkt Erziehungsberatung',
                'Hausbesuch mit Schwerpunkt Grundversorgung',
                'Hausbesuch - Sonstiges',
                'Begleitung bei Ämtergängen/Institutionen',
                'Begleitung bei - Sonstiges',
                'Ressourcenerschließung innerhalb/außerhalb der Familie',
                'Ressourcenerschließung - Soziale Integration',
                'Ressourcenerschließung - Sonstiges',
                'Freizeitangebote',
                'Hilfeplan / Helferkonferenz',
                'Ressourcenerschließung - soziale Integration',
                'Geplatzter Termin'];
        } else {
            // this was added asborken because if we corerct the names the old invoice totals do not match.
            // for new invoices we need to start using correct names.
            $special_tatig_array = ['Bï¿½rotermin', 'Hausbesuch mit Schwerpunkt Erziehungsberatung',
                'Hausbesuch mit Schwerpunkt Grundversorgung',
                'Hausbesuch - Sonstiges',
                'Begleitung bei ï¿½mtergï¿½ngen/Institutionen',
                'Begleitung bei - Sonstiges',
                'Ressourcenerschlieï¿½ung innerhalb/auï¿½erhalb der Familie',
                'Ressourcenerschlieï¿½ung - Soziale Integration',
                'Ressourcenerschlieï¿½ung - Sonstiges',
                'Freizeitangebote',
                'Hilfeplan / Helferkonferenz',
                'Ressourcenrschlieï¿½ung - soziale Integration',
                'Geplatzter Termin'];
        }

        $integration = $params['integration'];

        $Query = DB::table('entries as e');
        $Query->leftJoin('users as a', 'e.user_id', '=', 'a.id');
        if (isset($params['case_id'])) {
            $Query->where('e.case_id', $params['case_id']);
        }

        if ((isset($params['month_id'])) && ($params['month_id'] != '')) {
            $Query->where('e.month_year', '=', $params['month_id']);
        }
        if (isset($params['fetch_year'])) {
            $Query->whereRaw("DATE_FORMAT(e.date,'%Y') = ? ", [$params['fetch_year']]);
        }
        if ((isset($params['judge_id'])) && ($params['judge_id'] > 0)) {
            $Query->where('e.entry_judge', '=', $params['judge_id']);
        }

        if ((isset($params['permanent_employee_entries'])) && ($params['permanent_employee_entries'] == 1) && (isset($params['employee_user_id'])) && ($params['employee_user_id'] > 0)) {
            $Query->where('e.user_id', '=', $params['employee_user_id']);
        } else {
            if ((isset($params['freelancer_entries'])) && ($params['freelancer_entries'] == 1) && (isset($params['freelancer_user_id'])) && ($params['freelancer_user_id'] > 0)) {
                $Query->where('e.user_id', '=', $params['freelancer_user_id']);
            }

            if ((isset($params['freelancer_entries'])) && ($params['freelancer_entries'] == 1)) {
                $Query->whereRaw(" (REPLACE (hours, ',','.')>0 or (e.total_hours_1 !='' and e.total_hours_1 != '00.0') or (e.km != '') or (e.km_non != '')  or (e.hours_non != ''))");
            } elseif ((isset($params['mis_report'])) && ($params['mis_report'] == 1)) {
                $Query->whereRaw(" (REPLACE (hours, ',','.')>0 or (e.total_hours_1 !='' and e.total_hours_1 != '00.0') or (e.km != '') or (e.km_non != '')  or (e.hours_non != ''))");
            } else {
                $Query->whereRaw("(REPLACE (hours, ',','.')>0 or (e.total_hours_1 !='' and e.total_hours_1!='00.0') )");
            }

        }

        if ((isset($params['date_range'])) && (is_array($params['date_range']))) {
            $Query->whereRaw(' e.date >= ? and e.date <= ?', [$params['date_range']['date_from'], $params['date_range']['date_till']]);
        }

        if ((isset($params['hourly_rate_daily']['start'])) && (isset($params['hourly_rate_daily']['end'])) && ((isset($params['show_in_invoice'])) && $params['show_in_invoice'] == 1)) {
            $Query->whereRaw(' e.date >= ? and e.date <= ?', [$params['hourly_rate_daily']['start'], $params['hourly_rate_daily']['end']]);
        }

        $Query->select('e.id', 'e.date as db_date', DB::raw('DATE_FORMAT(e.date, "%d.%m.%Y") as date'), 'e.hours', 'e.hours_non', 'e.total_hours_1', 'e.km', 'e.km_non', 'e.sonstiges', 'e.entry_type', 'e.hrs_from', 'e.mins_from', 'e.hrs_to', 'e.mins_to', 'e.ort_option', 'e.sonstiges_val', 'e.method_val', 'e.method', 'e.ziel', 'e.erreicht', 'e.user_id', DB::raw(" concat(a.first_name,' ', a.last_name)  as betreuer_name_from_entries"), DB::raw('SUBSTRING(a.first_name,1, 3) as entry_fname'), DB::raw('SUBSTRING(a.last_name,1, 3) as entry_lname'), 'e.case_id', 'e.drive', 'e.entry_judge', 'e.stunden_option');

        if ((isset($params['join_with_tatig'])) && ($params['join_with_tatig'] == 1)) {

            $Query->leftJoin('tatig as t', 'e.entry_type', '=', 't.id');

            $Query->addSelect('t.id as tatig_id', 't.name as entry_name');

            if (((isset($integration)) && ($integration == 0) && (isset($params['invoice_layout_type']) && in_array($params['invoice_layout_type'], [1, 3]))) || ((isset($integration)) && ($integration == 0) && (isset($params['agenda_export'])) && ($params['agenda_export'] == 1))) {
                // for normal mobam invoices, we get a single entry if invoice layout type =1
                $Query->whereRaw(" ( BINARY t.name in ('".implode("','", $special_tatig_array)."') or e.entry_type='-1') ");
            }

        }

        $Query->where('e.mod_check', (($integration == 1) ? 1 : 0));
        $Query->where('e.stunden_option', '!=', 2);
        $Query->orderBy('e.date');
        $entries = $Query->get();

        $entry_array = [];
        $entry_case_array = [];
        $invoice_table_1_hours_tmp = [];
        $invoice_table_1_kms_tmp = [];
        $invoice_table_1_non_hours_tmp = [];

        $return_array = [];
        $month_hours_total = 0;
        $month_hours_non_total = 0;
        $month_km_total = 0;
        $month_km_non_total = 0;
        $month_drive_total = 0;
        $user_ids = null;
        if ((isset($entries)) && is_object($entries) && (count($entries))) {

            foreach ($entries as $key => $entry_values) {
                $entry_array[$entry_values->id]['date'] = $entry_values->date;
                $entry_array[$entry_values->id]['db_date'] = $entry_values->db_date;

                $live_dt = env('APP_GO_LIVE_MONTH');
                if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
                    // Hourly rate
                    if ((isset($params['show_in_invoice'])) && $params['show_in_invoice'] == 1) {
                        if ((isset($params['hourly_rate_daily']['month_dates'][$entry_values->db_date])) && ($params['hourly_rate_daily']['month_dates'][$entry_values->db_date] > 0)) {
                            $entry_array[$entry_values->id]['entry_hourly_rate'] = (float) $params['hourly_rate_daily']['month_dates'][$entry_values->db_date];
                        } else {
                            $entry_array[$entry_values->id]['entry_hourly_rate'] = 0;
                        }
                    } else {
                        if ((isset($params['hourly_rate_daily']['daily_rates_for_a_month'][$entry_values->db_date])) && ($params['hourly_rate_daily']['daily_rates_for_a_month'][$entry_values->db_date] > 0)) {
                            $entry_array[$entry_values->id]['entry_hourly_rate'] = (float) $params['hourly_rate_daily']['daily_rates_for_a_month'][$entry_values->db_date];
                        } else {
                            $entry_array[$entry_values->id]['entry_hourly_rate'] = 0;
                        }
                    }
                    // km charge
                    if ((isset($params['km_charge_daily']['daily_rates_for_a_month'][$entry_values->db_date])) && ($params['km_charge_daily']['daily_rates_for_a_month'][$entry_values->db_date] > 0)) {
                        $entry_array[$entry_values->id]['entry_km_charge'] = (float) $params['km_charge_daily']['daily_rates_for_a_month'][$entry_values->db_date];
                    } else {
                        $entry_array[$entry_values->id]['entry_km_charge'] = 0;
                    }
                } else {
                    $entry_array[$entry_values->id]['entry_hourly_rate'] = 0;
                    $entry_array[$entry_values->id]['entry_km_charge'] = 0;
                }

                if ((isset($params['judge_id'])) && ($params['judge_id'] > 0) && ($params['judge_id'] == '1') && ((isset($params['mis_report'])) && ($params['mis_report'] == 1))) {
                    $total_hours_1 = (float) str_replace(',', '.', (($entry_values->total_hours_1 != '')) ? $entry_values->total_hours_1 : 0);
                    if (! empty($total_hours_1)) {
                        $entry_array[$entry_values->id]['total_hours_1_extra'] = $total_hours_1;

                        $total_hours_1 = AdminHelper::replace_hours($total_hours_1, '', $entry_array[$entry_values->id]['db_date']);

                        $entry_array[$entry_values->id]['hours'] = $total_hours_1;
                    } else {
                        $entry_array[$entry_values->id]['hours'] = (float) str_replace(',', '.', ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : 0);
                    }
                } else {
                    $entry_array[$entry_values->id]['hours'] = (float) str_replace(',', '.', ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : (($entry_values->total_hours_1 != '') ? $entry_values->total_hours_1 : 0));
                }

                $entry_array[$entry_values->id]['hours'] = number_format((float) $entry_array[$entry_values->id]['hours'], 2, '.', '');

                // special case foe jug=1 where some hours are replaced
                // this code can be improved if we have a new field in tagig table with a flag
                // if ( ((isset($params['judge_id'])) && ($params['judge_id'] == 1) && (isset($entry_values->tatig_id)) && (in_array($entry_values->tatig_id, $special_tatig_array))) || ($params['replace_hours'] == 1) ) {
                if ((isset($params['mis_report'])) && ($params['mis_report'] == 1)) {
                    // no replace hpurs
                } else {
                    // Used in invoices
                    $entry_array[$entry_values->id]['hours'] = AdminHelper::replace_hours($entry_array[$entry_values->id]['hours'], '', $entry_array[$entry_values->id]['db_date']);
                }
                // }

                $entry_array[$entry_values->id]['hours_non'] = (float) str_replace(',', '.', (($entry_values->hours_non != '') ? $entry_values->hours_non : 0));
                $entry_array[$entry_values->id]['hours_non'] = number_format((float) $entry_array[$entry_values->id]['hours_non'], 2, '.', '');

                if ((isset($params['mis_report'])) && ($params['mis_report'] == 1)) {
                    // no replace hpurs
                } else {
                    $entry_array[$entry_values->id]['hours_non'] = AdminHelper::replace_hours($entry_array[$entry_values->id]['hours_non'], '', $entry_array[$entry_values->id]['db_date']);
                }

                $entry_array[$entry_values->id]['km'] = (float) str_replace(',', '.', (($entry_values->km) ? $entry_values->km : 0));
                $entry_array[$entry_values->id]['km_non'] = (float) str_replace(',', '.', (($entry_values->km_non) ? $entry_values->km_non : 0));
                $entry_array[$entry_values->id]['drive'] = (float) str_replace(',', '.', (($entry_values->drive) ? $entry_values->drive : 0));

                // this is added specially for permanent employees where they need the total per case	. Used in MIS reports
                $entry_values->drive = (float) str_replace(',', '.', ((isset($entry_values->drive)) && ($entry_values->drive != '')) ? $entry_values->drive : 0);
                if (! isset($entry_case_array['billable_hrs'][$entry_values->case_id])) {
                    $entry_case_array['case_details'][$entry_values->case_id]['judge_id'] = $entry_values->entry_judge;
                    $entry_case_array['case_details'][$entry_values->case_id]['multi_judge_id'][$entry_values->entry_judge] = $entry_values->entry_judge;
                    $entry_case_array['billable_hrs'][$entry_values->case_id] = $entry_array[$entry_values->id]['hours'];
                    $entry_case_array['nonbillable_hrs'][$entry_values->case_id] = $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['total_hrs'][$entry_values->case_id] = $entry_array[$entry_values->id]['hours'] + $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['drive'][$entry_values->case_id] = $entry_values->drive;
                    $entry_case_array['stunden_option'][$entry_values->case_id] = $entry_values->stunden_option;
                    $entry_case_array['billable_kms'][$entry_values->case_id] = $entry_array[$entry_values->id]['km'];
                    $entry_case_array['nonbillable_kms'][$entry_values->case_id] = $entry_array[$entry_values->id]['km_non'];

                } else {
                    $entry_case_array['case_details'][$entry_values->case_id]['judge_id'] = $entry_values->entry_judge;
                    $entry_case_array['case_details'][$entry_values->case_id]['multi_judge_id'][$entry_values->entry_judge] = $entry_values->entry_judge;
                    $entry_case_array['billable_hrs'][$entry_values->case_id] += $entry_array[$entry_values->id]['hours'];
                    $entry_case_array['nonbillable_hrs'][$entry_values->case_id] += $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['total_hrs'][$entry_values->case_id] += $entry_array[$entry_values->id]['hours'] + $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['drive'][$entry_values->case_id] += $entry_values->drive;
                    $entry_case_array['stunden_option'][$entry_values->case_id] = $entry_values->stunden_option;
                    $entry_case_array['billable_kms'][$entry_values->case_id] += $entry_array[$entry_values->id]['km'];
                    $entry_case_array['nonbillable_kms'][$entry_values->case_id] += $entry_array[$entry_values->id]['km_non'];

                }

                // new changes done per youth office hrs to be shown in mis report
                if (isset($entry_case_array['total_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"])) {
                    $entry_case_array['total_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] += $entry_array[$entry_values->id]['hours'] + $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['billable_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] += $entry_array[$entry_values->id]['hours'];
                    $entry_case_array['nonbillable_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] += $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['drive_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] += $entry_values->drive;
                    $entry_case_array['billable_kms_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] += $entry_array[$entry_values->id]['km'];
                    $entry_case_array['nonbillable_kms_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] += $entry_array[$entry_values->id]['km_non'];
                } else {
                    $entry_case_array['total_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] = $entry_array[$entry_values->id]['hours'] + $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['billable_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] = $entry_array[$entry_values->id]['hours'];
                    $entry_case_array['nonbillable_hrs_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] = $entry_array[$entry_values->id]['hours_non'];
                    $entry_case_array['drive_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] = $entry_values->drive;
                    $entry_case_array['billable_kms_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] = $entry_array[$entry_values->id]['km'];
                    $entry_case_array['nonbillable_kms_each_youth_off']["'".$entry_values->entry_judge.'-'.$entry_values->case_id."'"] = $entry_array[$entry_values->id]['km_non'];
                }

                $entry_array[$entry_values->id]['hrs_from'] = (float) str_replace(',', '.', (($entry_values->hrs_from) ? $entry_values->hrs_from.(($entry_values->mins_from) ? '.'.$entry_values->mins_from : '') : 0));

                $entry_array[$entry_values->id]['hrs_to'] = (float) str_replace(',', '.', (($entry_values->hrs_to) ? $entry_values->hrs_to.(($entry_values->mins_to) ? '.'.$entry_values->mins_to : '') : 0));
                $entry_array[$entry_values->id]['ort_option'] = $entry_values->ort_option;
                $entry_array[$entry_values->id]['ort_option_text'] = (($entry_values->ort_option != 9) && ($entry_values->ort_option > 0)) ? self::$ortVal[$entry_values->ort_option] : $entry_values->sonstiges_val;
                $entry_array[$entry_values->id]['sonstiges_val'] = $entry_values->sonstiges_val;
                $entry_array[$entry_values->id]['ziel'] = $entry_values->ziel;
                $entry_array[$entry_values->id]['erreicht_id'] = $entry_values->erreicht;
                $entry_array[$entry_values->id]['erreicht_label'] = ($entry_values->erreicht > 0) ? self::$erreicht[$entry_values->erreicht] : '';
                if ($entry_values->betreuer_name_from_entries != '') {
                    $return_array['entry_user_names'][$entry_values->user_id] = $entry_values->betreuer_name_from_entries;
                }
                if ($entry_values->entry_fname != '') {
                    $return_array['entry_user_initials'][$entry_values->user_id] = $entry_values->entry_fname.$entry_values->entry_lname;
                    $entry_array[$entry_values->id]['entry_user_initials'] = $entry_values->entry_fname.$entry_values->entry_lname;
                }

                $method_val = '';
                if ($entry_values->method > 0) {
                    $methodevalarr = self::methodevalarr($entry_values->method);

                    if (((int) $entry_values->method_val > 0) && ($methodevalarr[$entry_values->method_val])) {
                        $method_val = $methodevalarr[$entry_values->method_val];
                    } else {
                        if ($entry_values->method != 5) {
                            $method_val = self::$methode[$entry_values->method];
                        } else {
                            $method_val = ($entry_values->method_val != '') ? $entry_values->method_val : self::$methode[$entry_values->method];
                        }
                    }
                }

                $entry_array[$entry_values->id]['method_val'] = $method_val;

                if ((isset($entry_values->sonstiges)) && ($entry_values->sonstiges != '')) {
                    // for older records entry name is may be saved in sonstiges field
                    $entry_array[$entry_values->id]['entry_name'] = $entry_values->sonstiges;
                } elseif ((isset($entry_values->entry_name)) && ($entry_values->entry_name != '')) {
                    $entry_array[$entry_values->id]['entry_name'] = $entry_values->entry_name;
                } elseif ($entry_values->entry_type == -1) {
                    // if the entry name is not found then we will find out from the entry type
                    $entry_array[$entry_values->id]['entry_name'] = 'Sonstiges';
                } else {
                    $entry_array[$entry_values->id]['entry_name'] = 'Nicht abrechenbar';
                }

                $entry_array[$entry_values->id]['tatigmeth'] = (! $entry_values->sonstiges) ? $entry_array[$entry_values->id]['entry_name'] : $entry_values->sonstiges;
                $entry_array[$entry_values->id]['youth_office_id'] = $entry_values->entry_judge;

                if (($method_val != '') && isset($params['current_date_judge']) && isset($params['date_oct_2025']) && (strtotime($params['current_date_judge']) <= strtotime($params['date_oct_2025']))) {
                    $entry_array[$entry_values->id]['tatigmeth'] .= ' ('.$method_val.')';
                }

                $month_hours_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['hours']);

                $month_km_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['km']);
                $month_hours_non_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['hours_non']);
                $month_km_non_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['km_non']);
                $month_drive_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['drive']);

                $invoice_table_1_hours_tmp["'".$entry_array[$entry_values->id]['entry_hourly_rate']."'"][] = (float) str_replace(',', '.', $entry_array[$entry_values->id]['hours']);
                if (isset($params['freelancer_entries']) && $params['freelancer_entries'] == 1) {
                    $invoice_table_1_kms_tmp["'".$entry_array[$entry_values->id]['entry_km_charge']."'"][] = ((float) str_replace(',', '.', $entry_array[$entry_values->id]['km']) + (float) str_replace(',', '.', $entry_array[$entry_values->id]['km_non']));
                } else {
                    $invoice_table_1_kms_tmp["'".$entry_array[$entry_values->id]['entry_km_charge']."'"][] = (float) str_replace(',', '.', $entry_array[$entry_values->id]['km']);
                }

                $invoice_table_1_non_hours_tmp["'".$entry_array[$entry_values->id]['entry_hourly_rate']."'"][] = (float) str_replace(',', '.', $entry_array[$entry_values->id]['hours_non']);

            }
        }

        $return_array['entry_array'] = $entry_array;
        $return_array['entry_case_array'] = $entry_case_array;
        /*$return_array['entry_case_array_billable_hrs'] 	= $entry_case_array['billable_hrs'];
        $return_array['entry_case_array_nonbillable_hrs'] 	= $entry_case_array['nonbillable_hrs'];
        $return_array['entry_case_array_total_hrs'] 	= $entry_case_array['total_hrs'];
        $return_array['entry_case_array_drive'] 	= $entry_case_array['drive'];
        $return_array['entry_case_array_billable_kms'] 	= $entry_case_array['billable_kms'];
        $return_array['entry_case_array_nonbillable_kms'] 	= $entry_case_array['nonbillable_kms'];*/
        $return_array['month_hours_total'] = $month_hours_total;
        $return_array['month_hours_total_actual'] = $month_hours_total;
        $return_array['month_km_total'] = $month_km_total;
        $return_array['month_hours_non_total'] = $month_hours_non_total;
        $return_array['month_km_non_total'] = $month_km_non_total;
        $return_array['month_drive_total'] = $month_drive_total;
        $return_array['month_addi_percent'] = 0;
        $return_array['percent_judge_display'] = '';

        if ((isset($params['apply_setting'])) && (isset($params['current_date_judge'])) && (isset($params['apply_from']))) {
            if (isset($params['apply_till'])) {
                $current_date = Carbon::parse($params['current_date_judge']);
                // $current_date = Carbon::createFromFormat('m-Y', $params['month_id']);
                $apply_till_date = Carbon::parse($params['apply_till']);
                $apply_from_date = Carbon::parse($params['apply_from']);
                if (strtotime($current_date) <= strtotime($apply_till_date)) {
                    $return_array['percent_judge_display'] = $params['percent_judge'].'% Vor-/Nachbereitung';
                    if ($params['apply_setting'] == 1 && (strtotime($current_date) >= strtotime($apply_from_date))) {
                        $return_array['month_addi_percent'] = bcdiv((($params['percent_judge'] / 100) * $return_array['month_hours_total']), 1, 2);
                        $return_array['month_hours_total'] = $return_array['month_hours_total'] + $return_array['month_addi_percent'];
                    }
                }
            } else {
                $current_date = Carbon::parse($params['current_date_judge']);
                $apply_from_date = Carbon::parse($params['apply_from']);
                $return_array['percent_judge_display'] = $params['percent_judge'].'% Vor-/Nachbereitung';
                // if($params['judge_id'] == 4 && $params['current_date_judge'] > $params['date_nov_2021']){
                if ($params['apply_setting'] == 1 && (strtotime($current_date) >= strtotime($apply_from_date))) {
                    $return_array['month_addi_percent'] = bcdiv((($params['percent_judge'] / 100) * $return_array['month_hours_total']), 1, 2);
                    $return_array['month_hours_total'] = $return_array['month_hours_total'] + $return_array['month_addi_percent'];
                }
            }
        }
        $return_array['month_addi_percent_total'] = ($return_array['month_addi_percent'] > 0) ? $month_hours_total + $return_array['month_addi_percent'] : 0;

        // for hourly rates
        $invoice_table_1_hours = [];
        if ((is_array($invoice_table_1_hours_tmp)) && (count($invoice_table_1_hours_tmp) > 0)) {
            foreach ($invoice_table_1_hours_tmp as $k => $val_arr) {
                $invoice_table_1_hours[$k] = (is_array($val_arr)) ? array_sum($val_arr) : 0;

            }
        }
        $return_array['invoice_table_1_hours'] = $invoice_table_1_hours;

        // for non-hrs
        $invoice_table_1_hours_non = [];
        if ((is_array($invoice_table_1_non_hours_tmp)) && (count($invoice_table_1_non_hours_tmp) > 0)) {
            foreach ($invoice_table_1_non_hours_tmp as $k => $val_arr) {
                $invoice_table_1_hours_non[$k] = (is_array($val_arr)) ? array_sum($val_arr) : 0;
            }
        }
        $return_array['invoice_table_1_hours_non'] = $invoice_table_1_hours_non;

        // for kms
        $invoice_table_1_kms = [];
        if ((is_array($invoice_table_1_kms_tmp)) && (count($invoice_table_1_kms_tmp) > 0)) {
            foreach ($invoice_table_1_kms_tmp as $k => $val_arr) {
                $invoice_table_1_kms[$k] = (is_array($val_arr)) ? array_sum($val_arr) : 0;

            }
        }
        $return_array['invoice_table_1_kms'] = $invoice_table_1_kms;

        return $return_array;
    }

    /** This function is written to purely return all the entries for selected month
     * case_id
     * month_id
     * jugendamt_id
     */
    public static function get_invoice_entries_for_month($params)
    {
        $Query = DB::table('entries as e');
        $Query->where('e.case_id', $params['case_id']);
        if (isset($params['month_id'])) {
            $Query->where('e.month_year', '=', $params['month_id']);
        }
        if (isset($params['jugendamt_id'])) {
            $Query->where('e.entry_judge', '=', $params['jugendamt_id']);
        }
        $Query->select('e.id', DB::raw('DATE_FORMAT(e.date, "%d.%m.%Y") as date'), 'e.hours', 'e.total_hours_1', 'e.km', 'e.sonstiges', 'e.entry_type', 'e.hrs_from', 'e.hrs_to', 'e.ort_option', 'e.sonstiges_val', 'e.method_val', 'e.method', 'e.ziel', 'e.erreicht', 'e.stunden_option', 'e.motivation', 'e.prognose', 'e.particular');
        $Query->orderBy('e.date');
        $entries = $Query->get();

        $return_array = [];

        if ((isset($entries)) && is_object($entries) && (count($entries))) {
            $return_array['entries'] = $entries;

            foreach ($entries as $key => $entry_values) {
                if (($entry_values->stunden_option != '') && ($entry_values->stunden_option == '2') && (($entry_values->motivation != '') || ($entry_values->prognose != '') || ($entry_values->particular != ''))) {
                    $return_array['motivation'] = trim($entry_values->motivation);
                    $return_array['prognose'] = trim($entry_values->prognose);
                    $return_array['particular'] = trim($entry_values->particular);
                }
            }
        }

        return $return_array;

    }

    public static function case_km_hide($params)
    {
        if (isset($params['case_km_hide'])) {

            // if jug is 16 do not show kms
            if ((isset($params['judge_id'])) && (isset($params['current_date_judge'])) && (isset($params['date_aug_2020'])) && $params['judge_id'] == 16) {

                if ($params['current_date_judge'] >= $params['date_aug_2020']) {
                    return 1;
                }
            }

            return $params['case_km_hide'];
        } else {
            return 0;
        }
    }

    /**
     * This function returns 0,1 depending on whether to show kms or no
     * It also uses the cases table value
     * integration - 0 ,1
     * jugendamt_id - youth office ID
     */
    public static function show_in_km_entry($params)
    {

        // for Integration module we need to check the checkbox value. For normal Mobam cases this is not checked
        if ((isset($params['integration'])) && ($params['integration'] == 0)) {

            // if jug is 16 do not show kms
            if ((isset($params['jugendamt_id'])) && (isset($params['current_date_judge'])) && (isset($params['date_aug_2020'])) && $params['jugendamt_id'] == 16) {

                if ($params['current_date_judge'] >= $params['date_aug_2020']) {
                    return 0;
                }
            }

            return 1;
        } else {

            $Query = DB::table('monthly_case_km as m');
            $Query->where('case_id', $params['case_id']);
            $Query->where('month_id', $params['month_id']);
            $Query->select('show_in_km_entry');
            $km = $Query->first();
            if ($km && ($km->show_in_km_entry >= 0)) {
                return $km->show_in_km_entry;
            } else {
                return ($params['show_in_km_entry'] == 1) ? 1 : 0;
            }
        }

    }

    public static function case_data_main($params)
    {

        $user = (isset($params['user_details'])) ? $params['user_details'] : '';
        $userId = (isset($params['user_id'])) ? $params['user_id'] : 0;
        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $case_id = $params['case_id'];
        $the_judge_id = $params['the_judge_id'];
        $sort_by = $params['sort_by'];
        $join_invoice_number = (isset($params['join_invoice_number'])) ? $params['join_invoice_number'] : 0;
        $group_by_office = ((isset($params['group_by_office'])) && ($params['group_by_office'] == 1)) ? 1 : 0;

        // show_in_km_entry is used to determine whether to show km in entry tablle pn page 1 in pdf
        // km_hide is used to determine if we show the km column in table on page 2 in pdf
        $Query = DB::table('stammdaten as s');
        $Query->select('s.id as case_id', 's.case_name', 's.address as case_address', 's.plz as case_postcode', 's.postcode as case_location', 's.km_entry', 's.show_in_km_entry', 's.km_hide', 's.km_charge', 's.stundensatz', 's.co_worker_id', 's.co_worker_id2', 's.co_worker_id3', 's.variable_id', 's.mab_text', 's.ignore_kunde', 's.asd', 'j.id as jugendamt_id', 'j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town', 'j.km_judge as jugendamt_km_judge', 'j.satz as jugendamt_satz', DB::raw("SUM(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none"), DB::raw(" IF (s.user_id_text != '', s.user_id_text, concat(a.first_name,' ', a.last_name))  as betreuer"), DB::raw(" concat(b.first_name,' ', b.last_name)  as betreuer_from_entries"), DB::raw('SUBSTRING(b.first_name,1, 3) as entry_fname'), DB::raw('SUBSTRING(b.last_name,1, 3) as entry_lname'), 'b.id as betreuer_from_entries_id', 's.apply_alternate_rates', 'j.apply_setting', 'j.percent_judge', 'j.apply_from', 'j.apply_till', 'j.km_selecttick');

        $Query->leftJoin('entries as e', 's.id', '=', 'e.case_id');
        $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->leftJoin('users as a', 's.social_worker_id', '=', 'a.id');
        $Query->leftJoin('users as b', 'e.user_id', '=', 'b.id');

        $Query->where('e.mod_check', '=', (($integration) ? 1 : 0));
        $Query->where('j.mod_check', '=', (($integration) ? 1 : 0));
        $Query->where('b.mod_check', '=', (($integration) ? 1 : 0));

        if (is_object($user) && ($user->limited_admin_rights === 0) && ($user->user_type === 2) && ($userId > 0)) {
            $Query->where('e.user_id', '=', $userId);
        }

        if ($join_invoice_number == 1) {
            $Query->leftJoin('invoice_number as ins', 's.id', '=', 'ins.case_id');
            $Query->where('ins.month_year_num', '=', $month_id);
            // ->where('ins.invoice_amount', '>',0) commented as we generate invoices with 0 value as well
        }
        if ($month_id != '') {
            $Query->where('e.month_year', $month_id);
        }
        $Query->where('s.mod_check', '=', (($integration) ? 1 : 0));
        if ($case_id > 0) {
            $Query->where('s.id', $case_id);
        }
        if ($the_judge_id > 0) {
            $Query->where('e.entry_judge', $the_judge_id);
        }
        $Query->where('e.entry_judge', '>', 0);
        if ($group_by_office == 1) {
            $Query->groupBy('s.id', 'e.entry_judge');
        } else {
            $Query->groupBy('s.id');
        }

        $Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
        if ($join_invoice_number) {
            if ($sort_by == 2) { // invoice_amount asc
                $Query->orderBy('ins.invoice_amount');
            } elseif ($sort_by == 3) { // invoice_amount desc
                $Query->orderBy('ins.invoice_amount', 'DESC');
            } elseif ($sort_by == 4) { // invoice asc
                $Query->orderBy('ins.invoice');
            } else {
                $Query->orderBy('s.case_name');	// default case name
            }
        } else {
            $Query->orderBy('s.case_name');
        }

        return $Query->get();

    }

    /**
     * Fucntion to determine the invoce type
     * jud_id - jud ID
     */
    public static function invoice_layout_type($params)
    {
        $invoice_type = 2;
        if ((isset($params['jud_id'])) && ($params['jud_id'] == 1)) {
            $invoice_type = 1;

            if (isset($params['current_date_judge']) && isset($params['date_2010']) && strtotime($params['current_date_judge']) > strtotime($params['date_2010'])) {
                $invoice_type = 1;
            } else {
                $invoice_type = 3;
            }
        }
        if ((isset($params['jud_id'])) && (in_array($params['jud_id'], self::$apply_new_invoice_layout_to))) {
            $invoice_type = 4;
        }

        return $invoice_type;
    }

    /**
     * This function will generate required data for invoice_number table. This is needed to be done first
     * since they have ordering based on invoice numbers and amount when many cases are to be included in the invoice
     */
    public static function generate_and_save_invoice_number_db_entry($params)
    {

        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $case_id = $params['case_id'];
        $the_judge_id = $params['the_judge_id'];
        $month = $params['month'];
        $year = $params['year'];

        // here we do not send any sorting since its done again at invoice generation
        // If no case_id is passed (i.e. Alle is selected) it will get all the cases
        $case_data = self::case_data_main(['month_id' => $month_id, 'integration' => $integration, 'case_id' => $case_id, 'the_judge_id' => $the_judge_id, 'sort_by' => '', 'group_by_office' => 1]);

        if (! $case_data) {
            return null;
        }

        $return_data = null;

        $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $date_march_2011 = date('Y-m-d', mktime(0, 0, 0, 02, 27, 2011));
        $date_march_2014 = date('Y-m-d', mktime(0, 0, 0, 02, 27, 2014));
        $date_2010 = date('Y-m-d', mktime(0, 0, 0, 12, 31, 2010));
        $date_nov_2021 = date('Y-m-d', mktime(0, 0, 0, 10, 30, 2021));
        $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));
        $date_oct_2025 = date('Y-m-d', mktime(0, 0, 0, 9, 30, 2025));
        $date_check_for_amd_name = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

        // lets loop through the cases one by one and
        if ((isset($case_data)) && (is_object($case_data)) && count($case_data)) {

            $total_Cases = count($case_data);
            for ($i = 0; $i < count($case_data); $i++) {

                // get Judgement for case from cached table
                $QueryJudMonth = DB::table('case_month_judge as cm');
                $QueryJudMonth->join('jugendamt as j', 'cm.judgement_id', '=', 'j.id');
                $QueryJudMonth->select('j.id as jugendamt_id', 'j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town', 'j.km_judge as jugendamt_km_judge', 'j.satz as jugendamt_satz', 'j.new_layout_from', 'j.inv_user_initial_from');
                if ($case_data[$i]->jugendamt_id > 0) {
                    $QueryJudMonth->where('cm.judgement_id', $case_data[$i]->jugendamt_id);
                }
                if ($case_data[$i]->case_id > 0) {
                    $QueryJudMonth->where('cm.case_id', $case_data[$i]->case_id);
                }
                if ($month_id != '') {
                    $QueryJudMonth->where('cm.month_id', $month_id);
                }
                $jud_data = $QueryJudMonth->first();
                if ((is_object($jud_data)) && ($jud_data->jugendamt_id > 0)) {
                    // satz not fetched yet
                    $case_data[$i]->actual_judge = $jud_data->jugendamt_id;
                    $case_data[$i]->jugendamt_name = $jud_data->jugendamt_name;
                    $case_data[$i]->jugendamt_address = $jud_data->jugendamt_address;
                    $case_data[$i]->jugendamt_postcode = $jud_data->jugendamt_postcode;
                    $case_data[$i]->jugendamt_town = $jud_data->jugendamt_town;
                    $case_data[$i]->jugendamt_km_judge = $jud_data->jugendamt_km_judge;
                    $case_data[$i]->jugendamt_satz = $jud_data->jugendamt_satz;
                    $case_data[$i]->new_layout_from = $jud_data->new_layout_from;
                    $case_data[$i]->inv_user_initial_from = $jud_data->inv_user_initial_from;
                }

                // Find out if kms need to be shown.
                $show_in_km_entry = self::show_in_km_entry(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id, 'show_in_km_entry' => $case_data[$i]->show_in_km_entry, 'integration' => $integration, 'jugendamt_id' => $case_data[$i]->jugendamt_id, 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);

                // get the handgeld_value
                $handgeld = self::get_handgeld_value(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id]);

                // gte the variable name
                $variable_name = self::get_variable_name(['case_id' => $case_data[$i]->case_id, 'case_variable_id' => $case_data[$i]->variable_id, 'case_mab_text' => $case_data[$i]->mab_text, 'month' => $month, 'year' => $year]);

                // get ignore junde address flag
                $ignore_kunde = self::ignore_kunden(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id, 'case_ignore_kunde' => $case_data[$i]->ignore_kunde]);

                // get the latest judgement linked to cases
                $edDate = date('Y-m-d', mktime(0, 0, 0, $month, date('t', mktime(0, 0, 0, $month, 1, $year)), $year));
                $QueryJudMonth = DB::table('judge_monthly_deta as m');
                $QueryJudMonth->leftJoin('ansprechpartner as a', 'm.judgeAsd', '=', 'a.id');
                $QueryJudMonth->leftJoin('jugendamt as j', 'm.judge', '=', 'j.id');
                if ($case_data[$i]->jugendamt_id > 0) {
                    $QueryJudMonth->where('m.judge', $case_data[$i]->jugendamt_id);
                }
                if ($case_data[$i]->case_id > 0) {
                    $QueryJudMonth->where('m.user_id', $case_data[$i]->case_id);
                }
                $QueryJudMonth->where('m.date_from', '<=', $edDate);
                $QueryJudMonth->orderBy('m.date_from', 'DESC');
                $QueryJudMonth->select('m.id', DB::raw("concat(a.first_name, ' ', a.surname) as asdName"), 'm.judge', 'm.judgeAsd', DB::raw("DATE_FORMAT(m.date_from, '%d.%m.%Y') as date_from_formatted"), 'j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town', 'j.km_judge as jugendamt_km_judge', 'j.satz as jugendamt_satz', 'j.apply_setting', 'j.percent_judge', 'j.apply_from', 'j.apply_till', 'j.km_selecttick', 'j.new_layout_from', 'j.inv_user_initial_from');
                $judge_monthly_data_arr = $QueryJudMonth->get();
                $judge_monthly_data = [];
                if ((isset($judge_monthly_data_arr)) && (is_object($judge_monthly_data_arr)) && count($judge_monthly_data_arr)) {
                    for ($j = 0; $j < count($judge_monthly_data_arr); $j++) {
                        if (! isset($judge_monthly_data[$judge_monthly_data_arr[$j]->judge])) {
                            $judge_monthly_data[$judge_monthly_data_arr[$j]->judge] = $judge_monthly_data_arr[$j];
                        }
                    }
                }

                if ((isset($judge_monthly_data)) && (is_array($judge_monthly_data)) && count($judge_monthly_data)) {

                    foreach ($judge_monthly_data as $j => $judge_monthly_data_values) {

                        // Find out the charge per km
                        $km_charge = self::get_case_km_charge(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id, 'km_charge' => $case_data[$i]->km_charge, 'integration' => $integration, 'jugendamt_id' => $judge_monthly_data_values->judge, 'jugendamt_km_judge' => $judge_monthly_data_values->jugendamt_km_judge, 'month' => $month, 'year' => $year]);

                        // daily rates
                        $km_charge_daily = self::get_case_km_charge_daily(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id, 'km_charge' => $case_data[$i]->km_charge, 'integration' => $integration, 'jugendamt_id' => $judge_monthly_data_values->judge, 'jugendamt_km_judge' => $judge_monthly_data_values->jugendamt_km_judge, 'month' => $month, 'year' => $year]);

                        // get hourly rate for cases. Cached tables are also checked here
                        $hourly_rate = self::get_hourly_rate(['case_id' => $case_data[$i]->case_id, 'judge_id' => $judge_monthly_data_values->judge, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_data[$i]->stundensatz, 'jugendamt_satz' => $judge_monthly_data_values->jugendamt_satz, 'case_apply_alternate_rates' => $case_data[$i]->apply_alternate_rates]);

                        $hourly_rate_daily = self::get_hourly_rate_daily(['case_id' => $case_data[$i]->case_id, 'judge_id' => $judge_monthly_data_values->judge, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_data[$i]->stundensatz, 'jugendamt_satz' => $judge_monthly_data_values->jugendamt_satz, 'case_apply_alternate_rates' => $case_data[$i]->apply_alternate_rates]);
                        /*Log::info($judge_monthly_data_values->judge);
                        Log::info($integration);
                        Log::info($case_data[$i]->case_id);
                        Log::info($case_data[$i]->stundensatz);
                        Log::info($judge_monthly_data_values->jugendamt_satz);
                        Log::info($case_data[$i]->apply_alternate_rates);
                        Log::info($hourly_rate_daily);*/
                        // case related data
                        foreach ($hourly_rate_daily['date_ranges'] as $jKey => $date_ranges) {

                            $invoice_type = self::invoice_layout_type(['jud_id' => (((isset($judge_monthly_data_values->judge)) && ($judge_monthly_data_values->judge > 0)) ? $judge_monthly_data_values->judge : 0), 'current_date_judge' => $current_date_judge, 'date_2010' => $date_2010, '']);

                            // entries
                            $case_entries_array = [];
                            $case_entries_array = InvoiceFunctions::get_invoice_entries([
                                'case_id' => $case_data[$i]->case_id,
                                'month_id' => $month_id,
                                'judge_id' => $judge_monthly_data_values->judge,
                                'apply_setting' => $judge_monthly_data_values->apply_setting,
                                'percent_judge' => $judge_monthly_data_values->percent_judge,
                                'apply_from' => $judge_monthly_data_values->apply_from,
                                'apply_till' => $judge_monthly_data_values->apply_till,
                                'join_with_tatig' => 1,
                                'integration' => $integration,
                                'replace_hours' => 1,
                                'invoice_layout_type' => $invoice_type,
                                'current_date_judge' => $current_date_judge,
                                'date_nov_2021' => $date_nov_2021,
                                'hourly_rate_daily' => $date_ranges,
                                'show_in_invoice' => 1,
                                'km_charge_daily' => $km_charge_daily,
                                'date_oct_2025' => $date_oct_2025]);

                            if (count($case_entries_array['entry_array']) > 0) {
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['entries'] = $case_entries_array;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['km_selecttick'] = $judge_monthly_data_values->km_selecttick;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['jugendamt_name'] = $judge_monthly_data_values->jugendamt_name; // not sure where this is actually used in older system.
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['jugendamt_address'] = $judge_monthly_data_values->jugendamt_address; // not sure where this is actually used in older system.
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['jugendamt_postcode'] = $judge_monthly_data_values->jugendamt_postcode; // not sure where this is actually used in older system.
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['jugendamt_town'] = $judge_monthly_data_values->jugendamt_town; // not sure where this is actually used in older system.
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['new_layout_from'] = $judge_monthly_data_values->new_layout_from; // not sure where this is actually used in older system.
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['inv_user_initial_from'] = $judge_monthly_data_values->inv_user_initial_from;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['case_km_entry'] = $case_data[$i]->km_entry; // not sure where this is actually used in older system.
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['show_in_km_entry'] = $show_in_km_entry;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['km_charge'] = $km_charge;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['variable_name'] = $variable_name;
                                // I don't think we can rely on this field anymore
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['case_km_hide'] = self::case_km_hide(['judge_id' => $judge_monthly_data_values->judge, 'case_km_hide' => $case_data[$i]->km_hide, 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['case_ignore_kunde'] = $ignore_kunde;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['betreuer_from_entries'] = $case_data[$i]->betreuer_from_entries;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['asd_name'] = $judge_monthly_data_values->asdName;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_from_formatted'] = $judge_monthly_data_values->date_from_formatted;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_type'] = $invoice_type;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['current_date_judge'] = $current_date_judge;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_march_2011'] = $date_march_2011;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_march_2014'] = $date_march_2014;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_2010'] = $date_2010;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_nov_2021'] = $date_nov_2021;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_aug_2020'] = $date_aug_2020;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['date_oct_2025'] = $date_oct_2025;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['amd_name'] = self::case_amd_name($case_data[$i]->case_id, $date_check_for_amd_name);

                                $case_studen = self::get_case_stunden(['case_id' => $case_data[$i]->case_id, 'jugendamt_id' => $judge_monthly_data_values->judge, 'month' => $month, 'year' => $year, 'integration' => $integration, 'invoice_type' => $invoice_type]);

                                $return_data[$case_data[$i]->case_id][$j][$jKey]['case_studen'] = $case_studen;

                                $return_data[$case_data[$i]->case_id][$j][$jKey]['hourly_rate'] = $hourly_rate;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['hourly_rate_daily'] = $date_ranges;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['km_charge_daily'] = $km_charge_daily;

                                $include_arr = [$case_data[$i]->co_worker_id, $case_data[$i]->co_worker_id2, $case_data[$i]->co_worker_id3];
                                if (isset($return_data[$case_data[$i]->case_id][$j]['entries']['entry_user_names'])) {
                                    $include_arr = array_merge($include_arr, array_keys($return_data[$case_data[$i]->case_id][$j]['entries']['entry_user_names']));
                                }

                                // related to looped jug ID
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['co_worker_names'] = InvoiceFunctions::get_co_worker_names($judge_monthly_data_values->judgeAsd, $include_arr, [$case_data[$i]->betreuer_from_entries_id]);

                                $return_data[$case_data[$i]->case_id][$j][$jKey]['handgeld'] = $handgeld;

                                $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row'] = null;
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] = 0;

                                // for new invoices this invoice rows will be multiple
                                $live_dt = env('APP_GO_LIVE_MONTH');
                                $km_tick_changes = env('APP_KM_TICK_CHANGES');
                                if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {

                                    // table with rows for hourly rate
                                    if (is_array($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['invoice_table_1_hours'])) {
                                        $month_addi_percent = isset($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_addi_percent']) ? $return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_addi_percent'] : 0;
                                        foreach ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['invoice_table_1_hours'] as $k => $v) {
                                            $v = (($v) + ($month_addi_percent));
                                            // for each rate we will ahve a total associated
                                            $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row'][$k] = $v * (float) str_replace("'", '', $k);

                                            $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] += $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row'][$k];
                                        }

                                    }

                                    // table with rows for kms
                                    if (strtotime(date('Y-m-d')) >= strtotime($km_tick_changes)) {
                                        if ($judge_monthly_data_values->km_selecttick == 1) {

                                            if (is_array($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['invoice_table_1_kms'])) {
                                                foreach ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['invoice_table_1_kms'] as $k => $v) {
                                                    // for each rate we will ahve a total associated
                                                    $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row_km'][$k] = $v * (float) str_replace("'", '', $k);

                                                    $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] += $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row_km'][$k];
                                                }
                                            }
                                        }
                                    } else {
                                        if ($show_in_km_entry == 1) {

                                            if (is_array($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['invoice_table_1_kms'])) {
                                                foreach ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['invoice_table_1_kms'] as $k => $v) {
                                                    // for each rate we will ahve a total associated
                                                    $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row_km'][$k] = $v * (float) str_replace("'", '', $k);

                                                    $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] += $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row_km'][$k];
                                                }
                                            }
                                        }
                                    }

                                    $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] += $handgeld;

                                    $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total_case'] = 1;

                                } else {
                                    if (($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_hours_total'] != '') && ($hourly_rate['rate'] > 0)) {
                                        $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row'] = ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_hours_total'] * $hourly_rate['rate']);
                                    } else {
                                        $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_row'] = 0;
                                    }

                                    if ($show_in_km_entry == 1) {
                                        // old system $total = (($satz_value*$month_hours)+($km_value*$total_km)+($handgeld_value));
                                        // Formula total = ( total month hours * rate ) + (total kms * km_charge)
                                        $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] = ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_hours_total'] * $hourly_rate['rate']) + ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_km_total'] * $km_charge) + $handgeld;

                                    } else {
                                        $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'] = ($return_data[$case_data[$i]->case_id][$j][$jKey]['entries']['month_hours_total'] * $hourly_rate['rate']) + $handgeld;
                                    }
                                }

                                $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total_case'] = 2;

                                // Invoice number generation
                                // Log::info($date_ranges['hourly_rate']);
                                $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_number'] = InvoiceNumber::generate_invoice_number($params['month'], $params['year'], ((isset($case_data[$i])) ? $case_data[$i]->case_name : ''), $case_data[$i]->case_id, 1, $judge_monthly_data_values->judge, $return_data[$case_data[$i]->case_id][$j][$jKey]['invoice_amount_grand_total'], $date_ranges['hourly_rate']);

                                $return_data[$case_data[$i]->case_id][$j][$jKey]['entry_special_vals'] = self::get_invoice_entries_for_month(['case_id' => $case_data[$i]->case_id, 'jugendamt_id' => $judge_monthly_data_values->judge, 'month_id' => $month_id]);
                            }
                        }

                    }
                } else {

                    // this block is for cases where youth office is not added in multibox
                    // and is directly added in textbox. Use for old invoices

                    // get hourly rate for cases. Cached tables are also checked here
                    $hourly_rate = self::get_hourly_rate(['case_id' => $case_data[$i]->case_id, 'judge_id' => $case_data[$i]->jugendamt_id, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_data[$i]->stundensatz, 'jugendamt_satz' => $case_data[$i]->jugendamt_satz, 'case_apply_alternate_rates' => $case_data[$i]->apply_alternate_rates]);

                    $hourly_rate_daily = self::get_hourly_rate_daily(['case_id' => $case_data[$i]->case_id, 'judge_id' => $case_data[$i]->jugendamt_id, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_data[$i]->stundensatz, 'jugendamt_satz' => $case_data[$i]->jugendamt_satz, 'case_apply_alternate_rates' => $case_data[$i]->apply_alternate_rates]);

                    // Find out the charge per km
                    $km_charge = self::get_case_km_charge(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id, 'km_charge' => $case_data[$i]->km_charge, 'integration' => $integration, 'jugendamt_id' => $case_data[$i]->jugendamt_id, 'month' => $month, 'year' => $year]);

                    // daily rates
                    $km_charge_daily = self::get_case_km_charge_daily(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id, 'km_charge' => $case_data[$i]->km_charge, 'integration' => $integration, 'jugendamt_id' => $case_data[$i]->jugendamt_id, 'jugendamt_km_judge' => $case_data[$i]->jugendamt_km_judge, 'month' => $month, 'year' => $year]);

                    // when no entries exist in the judge_monthly_deta table
                    // case related data returned
                    foreach ($hourly_rate_daily['date_ranges'] as $jKey => $date_ranges) {

                        $invoice_type = self::invoice_layout_type(['jud_id' => (((isset($case_data[$i]->jugendamt_id)) && ($case_data[$i]->jugendamt_id > 0)) ? $case_data[$i]->jugendamt_id : 0), 'current_date_judge' => $current_date_judge, 'date_2010' => $date_2010]);

                        $case_entries_array = [];
                        $case_entries_array = InvoiceFunctions::get_invoice_entries([
                            'case_id' => $case_data[$i]->case_id,
                            'month_id' => $month_id,
                            'join_with_tatig' => 1,
                            'integration' => $integration,
                            'judge_id' => $case_data[$i]->jugendamt_id,
                            'apply_setting' => $case_data[$i]->apply_setting,
                            'percent_judge' => $case_data[$i]->percent_judge,
                            'apply_from' => $case_data[$i]->apply_from,
                            'apply_till' => $case_data[$i]->apply_till,
                            'replace_hours' => 1,
                            'invoice_layout_type' => $invoice_type,
                            'current_date_judge' => $current_date_judge,
                            'date_nov_2021' => $date_nov_2021,
                            'hourly_rate_daily' => $date_ranges,
                            'km_charge_daily' => $km_charge_daily,
                            'date_oct_2025' => $date_oct_2025]);

                        if (count($case_entries_array['entry_array']) > 0) {
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries'] = $case_entries_array;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['jugendamt_name'] = $case_data[$i]->jugendamt_name;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['jugendamt_address'] = $case_data[$i]->jugendamt_address;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['jugendamt_postcode'] = $case_data[$i]->jugendamt_postcode;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['jugendamt_town'] = $case_data[$i]->jugendamt_town;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['new_layout_from'] = $case_data[$i]->new_layout_from;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['inv_user_initial_from'] = $case_data[$i]->inv_user_initial_from;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['case_km_entry'] = $case_data[$i]->km_entry;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['show_in_km_entry'] = $show_in_km_entry;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['km_charge'] = $km_charge;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['variable_name'] = $variable_name;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['case_km_hide'] = self::case_km_hide(['judge_id' => $case_data[$i]->jugendamt_id, 'case_km_hide' => $case_data[$i]->km_hide, 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['case_ignore_kunde'] = $ignore_kunde;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['betreuer_from_entries'] = $case_data[$i]->betreuer_from_entries;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['asd_name'] = $case_data[$i]->asd;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_type'] = $invoice_type;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['current_date_judge'] = $current_date_judge;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['date_march_2011'] = $date_march_2011;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['date_march_2014'] = $date_march_2014;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['date_2010'] = $date_2010;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['date_nov_2021'] = $date_nov_2021;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['date_aug_2020'] = $date_aug_2020;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['date_oct_2025'] = $date_oct_2025;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['amd_name'] = self::case_amd_name($case_data[$i]->case_id, $date_check_for_amd_name);

                            $case_studen = self::get_case_stunden(['case_id' => $case_data[$i]->case_id, 'jugendamt_id' => $case_data[$i]->jugendamt_id, 'month' => $month, 'year' => $year, 'integration' => $integration, 'invoice_type' => $invoice_type]);

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['case_studen'] = $case_studen;

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['hourly_rate'] = $hourly_rate;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['hourly_rate_daily'] = $hourly_rate_daily;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['km_charge_daily'] = $km_charge_daily;

                            // entries

                            // related to looped jug ID
                            // $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id]['co_worker_names'] = InvoiceFunctions::get_co_worker_names($case_data[$i]->jugendamt_id, array($case_data[$i]->co_worker_id , $case_data[$i]->co_worker_id2 , $case_data[$i]->co_worker_id3) , array($case_data[$i]->betreuer_from_entries_id));

                            $include_arr = [$case_data[$i]->co_worker_id, $case_data[$i]->co_worker_id2, $case_data[$i]->co_worker_id3];
                            if (isset($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['entry_user_names'])) {
                                $include_arr = array_merge($include_arr, array_keys($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['entry_user_names']));
                            }

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['co_worker_names'] = InvoiceFunctions::get_co_worker_names($case_data[$i]->jugendamt_id, $include_arr, [$case_data[$i]->betreuer_from_entries_id]);

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_grand_total'] = 0;

                            if (is_array($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['invoice_table_1_hours'])) {
                                $month_addi_percent = isset($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['month_addi_percent']) ? $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['month_addi_percent'] : 0;
                                foreach ($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['invoice_table_1_hours'] as $k => $v) {
                                    $v = (($v) + ($month_addi_percent));
                                    // for each rate we will ahve a total associated
                                    $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_row'][$k] = $v * (float) str_replace("'", '', $k);

                                    $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_grand_total'] += $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_row'][$k];

                                }

                            } else {
                                $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_row'] = null;
                            }

                            // table with rows for kms
                            if ($show_in_km_entry == 1) {

                                if (is_array($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['invoice_table_1_kms'])) {
                                    foreach ($return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entries']['invoice_table_1_kms'] as $k => $v) {
                                        // for each rate we will ahve a total associated
                                        $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_row_km'][$k] = $v * (float) str_replace("'", '', $k);

                                        $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_grand_total'] += $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_row_km'][$k];
                                    }
                                }
                            }

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['handgeld'] = $handgeld;
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_grand_total'] += $handgeld;

                            // Invoice number generation
                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_number'] = InvoiceNumber::generate_invoice_number($params['month'], $params['year'], ((isset($case_data[$i])) ? $case_data[$i]->case_name : ''), $case_data[$i]->case_id, 1, $case_data[$i]->jugendamt_id, $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_grand_total'], $date_ranges['hourly_rate']);

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['entry_special_vals'] = self::get_invoice_entries_for_month(['case_id' => $case_data[$i]->case_id, 'jugendamt_id' => $case_data[$i]->jugendamt_id, 'month_id' => $month_id]);

                            $return_data[$case_data[$i]->case_id][$case_data[$i]->jugendamt_id][$jKey]['invoice_amount_grand_total_case'] = 3;
                        }
                    }
                }
            }
        }

        return $return_data;

    }

    /**
     * Function to set if a invoice is opened else make an entry
     * This is copied from old system.
     * Not sure where this is finally useful so commented
     */
    /*static function set_invoice_as_opened($params){
        if (!$params['month_id']) return;
        $Query = DB::table('invoice_copy')->where('month_id',$params['month_id']);
        $Query->where('case_id',$params['case_id']);
        $Query->where('type',$params['type']);
        $Query->select('id');
        $data = $Query->first();
        if ($data && ($data->id)){
            return 1;
        }

    }*/

    /**
     * This function is similar to get_case_km_charge, but returns rate per day.
     * get_case_km_charge returns the latest charge
     */
    public static function get_case_km_charge_daily($params)
    {
        $startDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $live_dt = env('APP_GO_LIVE_MONTH');
        $prevMonth = date('Y-m-d', strtotime('-1 day', strtotime($startDate)));

        $date_ranges = [];
        $daily_rates = [];
        $daily_rates_tmp = [];
        $date_ranges_mod = [];

        // get the rate of previous month if exists. This is used incase we do not get rate for current month
        $Query = Db::table('rates_km');
        $Query->where('main_id', $params['jugendamt_id']);
        if ((isset($params['freelancer'])) && ($params['freelancer'] == 1)) {
            $Query->where('rate_for', 2); // 2 - User
        } else {
            $Query->where('rate_for', 1); // 1 - Jugement
        }
        $Query->whereRaw(' (valid_from <= ?)', [$prevMonth]);
        $Query->orderBy('valid_from', 'DESC');
        $Query->select('rate_val', 'valid_from');
        $km_rate_base = $Query->first();
        if ((is_object($km_rate_base)) && ($km_rate_base->rate_val != '')) {
            $daily_rates_tmp[$startDate] = (float) str_replace(',', '.', $km_rate_base->rate_val); // this will form the base rate and can get overwritten in the code below.
        }

        $Query = Db::table('rates_km');
        $Query->where('main_id', $params['jugendamt_id']);
        if ((isset($params['freelancer'])) && ($params['freelancer'] == 1)) {
            $Query->where('rate_for', 2); // 2 - User
        } else {
            $Query->where('rate_for', 1); // 1 - Jugement
        }
        $Query->whereRaw(' (valid_from >= ?)', [$startDate]);
        $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
        $Query->orderBy('valid_from', 'ASC');
        $Query->select('rate_val', 'valid_from');
        $km_rate = $Query->get();

        if ((isset($km_rate)) && is_object($km_rate) && (count($km_rate))) {
            $i = 0;
            foreach ($km_rate as $daily_rate) {
                $date_ranges['dates'][$i] = $daily_rate->valid_from;
                $date_ranges['km_rate'][$i] = (float) str_replace(',', '.', $daily_rate->rate_val);
                $i++;
            }

            if ((is_array($date_ranges)) && (count($date_ranges['dates']) > 0)) {
                $counter = 0;
                foreach ($date_ranges['dates'] as $k => $date_range) {
                    if ($counter > 0) {
                        $previous_day = date('Y-m-d', strtotime('-1 day', strtotime($date_range)));
                        $date_ranges_mod[$counter - 1]['end'] = $previous_day;
                    }
                    $date_ranges_mod[$counter]['start'] = $date_range;
                    $date_ranges_mod[$counter]['km_rate'] = $date_ranges['km_rate'][$k]; // we also need to store these hours to show it in report for each date range
                    $counter++;
                }
                $date_ranges_mod[$counter - 1]['end'] = $edDate;

                // get all the dates and their rate
                foreach ($date_ranges_mod as $k => $range_data) {
                    for ($i = strtotime($range_data['start']); $i <= strtotime($range_data['end']); $i = strtotime('+1 day', $i)) {
                        $daily_rates_tmp[date('Y-m-d', $i)] = $date_ranges_mod[$k]['km_rate'];
                    }
                }

            }
        }

        // now lets check rate for the jug in cached table
        $Query = Db::table('monthly_km_judge');
        $Query->where('judg_id', $params['jugendamt_id']);
        $Query->where('month_id', $params['month'].'-'.$params['year']);
        $Query->select('km');
        $km_rate_cached = $Query->first();
        if ((is_object($km_rate_cached)) && ($km_rate_cached->km != '') && ((float) $km_rate_cached->km > 0)) {
            $km_charge_cached_value = $km_rate_cached->km;
        } elseif (isset($params['jugendamt_km_judge']) && ($params['jugendamt_km_judge'] != '')) {
            $km_charge_cached_value = $params['jugendamt_km_judge'];
        } elseif (($params['km_charge'] >= 0) && ($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
            // this should only be in case of old invoices. if this affects new invoices then we need to add a condition
            $kmval[0] = 0.35;
            $kmval[1] = 0.25;
            $kmval[2] = 0.30;
            $km_charge_cached_value = (isset($kmval[$params['km_charge']]) && $kmval[$params['km_charge']]) ? $kmval[$params['km_charge']] : 0;
        }

        // lets put a rate now for each date of the month. if no rate exists it will be zero
        for ($i = strtotime($startDate); $i <= strtotime($edDate); $i = strtotime('+1 day', $i)) {
            $daily_rates[date('Y-m-d', $i)] = str_replace(',', '.', (isset($daily_rates_tmp[date('Y-m-d', $i)])) ? $daily_rates_tmp[date('Y-m-d', $i)] : ((isset($daily_rates_tmp[$startDate])) ? $daily_rates_tmp[$startDate] : (((isset($km_charge_cached_value)) && ($km_charge_cached_value > 0)) ? $km_charge_cached_value : 0)));
        }

        $return['date_ranges'] = $date_ranges_mod;
        $return['daily_rates_for_a_month'] = $daily_rates;

        return $return;
    }

    /**
     * Kilometergeld: This is different from hourly rate for user
     * Function to get the charge per kms. This is used by integration module. For Mobam invoices special case is added and it queries diff table
     * This is older system function
     * case_id - Case ID
     * month_id - MM-YYYY selected in the UI form
     * km_charge - this is fetched from cases table
     * integration = 0, 1
     * jugendamt_id - jugendamt Id
     * jugendamt_km_judge - youth office charge
     * * freelancer = 0,1
     */
    public static function get_case_km_charge($params)
    {
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;

        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

        $integration_old_calc = true;

        // for new invoices the km rate charge will be picked from youth office from “KM-Satz freie Mitarbeiter” and not from case module
        $live_dt = env('APP_GO_LIVE_MONTH');
        if (($integration == 1) && ($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
            $integration_old_calc = false;
        }

        $km_charge = 0;
        if (($integration == 1) && ($integration_old_calc)) {
            // Lets first get the km charge saved for a given case + month
            $Query = DB::table('monthly_case_km')->where('case_id', $params['case_id'])->where('month_id', $params['month_id']);
            $Query->select('km_charge');
            $monthly_case_km = $Query->first();

            if ($monthly_case_km && $monthly_case_km->km_charge != '') {
                $km_charge = $monthly_case_km->km_charge;
            } elseif ($params['km_charge'] >= 0) {
                $kmval[0] = 0.35;
                $kmval[1] = 0.25;
                $kmval[2] = 0.30;
                $km_charge = $kmval[$params['km_charge']];
            }

        } else {
            $Query = Db::table('rates_km');
            $Query->where('main_id', $params['jugendamt_id']);
            if ((isset($params['freelancer'])) && ($params['freelancer'] == 1)) {
                $Query->where('rate_for', 2); // 2 - User
            } else {
                $Query->where('rate_for', 1); // 1 - Jugement
            }
            $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
            $Query->orderBy('valid_from', 'DESC');
            $Query->select('rate_val');
            $km_rate = $Query->first();

            if ((is_object($km_rate)) && ($km_rate->rate_val != '')) {
                $km_charge = $km_rate->rate_val;
            } else {
                // now lets check rate for the jug in cached table
                $Query = Db::table('monthly_km_judge');
                $Query->where('judg_id', $params['jugendamt_id']);
                $Query->where('month_id', $params['month'].'-'.$params['year']);
                $Query->select('km');
                $km_rate = $Query->first();
                if ((is_object($km_rate)) && ($km_rate->km != '') && ((float) $km_rate->km > 0)) {
                    $km_charge = $km_rate->km;
                } elseif (isset($params['jugendamt_km_judge']) && ($params['jugendamt_km_judge'] != '')) {
                    $km_charge = $params['jugendamt_km_judge'];
                } elseif (($params['km_charge'] >= 0) && ($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
                    // this should only be in case of old invoices. if this affects new invoices then we need to add a condition
                    $kmval[0] = 0.35;
                    $kmval[1] = 0.25;
                    $kmval[2] = 0.30;
                    $km_charge = $kmval[$params['km_charge']];
                }
            }

        }

        return (float) str_replace(',', '.', $km_charge);

    }

    /**
     * Function to get the handgeld per case. This money value is used when storing the total for invoices
     * This is older system function
     * case_id - Case ID
     * month_id - MM-YYYY selected in the UI form
     * km_charge - this is fetched from cases table
     */
    public static function get_handgeld_value($params)
    {

        // Lets first get the km charge saved for a given case + month
        $Query = DB::table('handgeld')->where('case_id', $params['case_id'])->where('month_id', $params['month_id']);
        $Query->select('money');
        $handgeldRes = $Query->first();
        $handgeld = 0;
        if ($handgeldRes && $handgeldRes->money != '') {
            $handgeld = $handgeldRes->money;
        }

        return (float) str_replace(',', '.', $handgeld);

    }

    /**
     * Function that returns some more case details. case_studen is returned
     * case_id - Case Id
     * jugendamt_id = jugendamt ID
     * month= MM
     * year = YYYY
     * entries_form default is 0
     * integration = 0,1
     */
    public static function get_case_stunden($params)
    {

        $entries_form = ((isset($params['entries_form'])) && ($params['entries_form'] > 0)) ? $params['entries_form'] : 0;
        $return_data = null;

        $edDateStart = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

        $Query = DB::table('case_monthly_deta as c');
        $Query->leftJoin('stammdaten as s', 's.id', '=', 'c.user_id');
        $Query->where('user_id', $params['case_id']);
        $Query->whereRaw('( (? between date_from and date_till) or (date_from <= ? and ( date_till = ? or date_till IS NULL ) )) ', [$edDateStart, $edDate, '0000-00-00']);
        $Query->orderBy('c.date_from', 'DESC');
        $Query->select('c.month_hours_user as hours', 'c.case_studen', DB::raw("DATE_FORMAT(c.date_from, '%d.%m.%Y') as from_date"), 'c.date_from as raw_from_date', 's.stand_der', DB::raw("DATE_FORMAT(c.date_till, '%d.%m.%Y') as db_date_till"));
        $data = $Query->first();

        if ((is_object($data)) && ($data->case_studen)) {
            $return_data['case_studen'] = $data->case_studen;
            $return_data['studen'] = $data->hours;
            $return_data['from_date'] = $data->from_date;
            $return_data['stand_der'] = $data->stand_der;
            $return_data['till_date'] = $edDate;
            $return_data['db_date_till'] = $data->db_date_till;

            // lets find the total hrs between the from_date in case_monthely date table and end date will be the selected month/year
            if ($data->from_date != '') {

                if ($data->case_studen == 'Gesamtstunden') {
                    // we get the entry hours for a range of two dates
                    $entry_hrs = self::get_invoice_entries(['case_id' => $params['case_id'], 'date_range' => ['date_from' => $data->raw_from_date, 'date_till' => $return_data['till_date']], 'join_with_tatig' => 0, 'integration' => $params['integration'], 'invoice_layout_type' => $params['invoice_type']]);
                    $return_data['date_range_total'] = 1;
                } else {
                    // we get the total hours for specific month
                    $entry_hrs = self::get_invoice_entries(['case_id' => $params['case_id'], 'month_id' => $params['month'].'-'.$params['year'], 'join_with_tatig' => 0, 'integration' => $params['integration'], 'replace_hours' => 1, 'invoice_layout_type' => $params['invoice_type']]);
                    $return_data['date_range_total'] = 0;
                }

            }

            $return_data['hours'] = ((isset($entry_hrs['month_hours_total'])) && ($entry_hrs['month_hours_total'] > 0)) ? (float) $entry_hrs['month_hours_total'] : 0;

        }

        return $return_data;
    }

    /**
     * This is used in Page 2 for some cases
     * case_studen
     */
    public static function studenValues($params)
    {
        $studenValue = '';
        $flsValue = '';
        $caseGesamt = 0;
        $flsVal = '';
        $befristetBisVal = '';
        $current_date_judge = (isset($params['current_date_judge'])) ? $params['current_date_judge'] : date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $date_2010 = (isset($params['date_2010'])) ? $params['date_2010'] : date('Y-m-d', mktime(0, 0, 0, 12, 31, 2010));
        $hoursLabel = $studenLabel = '';
        $studen = 0;

        if ((isset($params['case_studen'])) && ($params['case_studen']['case_studen'] != '')) {

            $befristetBisVal = $params['case_studen']['db_date_till'];
            $studen = str_replace(',', '.', $params['case_studen']['studen']);

            if (($params['invoice_type'] = 1) && (strtotime($current_date_judge) > strtotime($date_2010))) {
                if (($params['case_studen']['case_studen'] == 'Gesamtstunden') || ($params['case_studen']['case_studen'] == 'Monatsstunden')) {
                    $flsVal = $studen.' '.$params['case_studen']['case_studen'];
                    $studenLabel = 'Bewilligte '.utf8_decode($params['case_studen']['case_studen']);
                    $hoursLabel = ($params['case_studen']['case_studen'] == 'Monatsstunden') ? 'Abgerechnet' : 'Bisher abgerechnet';
                } else {
                    $studen = (float) $studen * 4.33;
                    $flsVal = self::format_number($studen).' Monatsstunden';
                    $studenLabel = 'Bewilligte Monatsstunden';
                    $hoursLabel = 'Abgerechnet';
                }
            } else {
                $flsVal = self::format_number($studen).' Monatsstunden';
                $studenLabel = 'Bewilligte '.utf8_decode($params['case_studen']);
                $hoursLabel = ($params['case_studen']['case_studen'] == 'Monatsstunden') ? 'Abgerechnet' : 'Bisher abgerechnet';
            }

            if ($params['case_studen']['case_studen'] == 'Monatsstunden') {
                $studenValue = 'Monatsstunden';
                $flsValue = $params['case_studen']['case_studen'];
            } elseif ($params['case_studen']['case_studen'] == 'Wochenstunden') {
                $studenValue = 'Monatsstunden';
                $flsValue = (float) $params['case_studen']['studen'];
            } elseif ($params['case_studen']['case_studen'] == 'Gesamtstunden') {
                $studenValue = '';
                $flsValue = $params['case_studen']['case_studen'];
                $caseGesamt = $params['case_studen']['studen'] - $params['case_studen']['hours'];
            }

        }

        return [$studenValue, $flsValue, $flsVal, $caseGesamt, $befristetBisVal, $studen, $studenLabel, $hoursLabel];
    }

    /**
     * Function will return the variable name needed for invoices
     * Accepts case_variable_id from stamdatten table
     */
    public static function get_variable_name($params)
    {

        if ((isset($params['case_mab_text'])) && ($params['case_mab_text'] != '')) {
            // this is what is set in stamdatten table. Aplicable for old invoices
            return $params['case_mab_text'];
        } else {
            // check month
            $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

            $Query = DB::table('mab_monthly_deta as m');
            $Query->join('variables as v', 'm.mab', '=', 'v.id');
            $Query->where('m.user_id', $params['case_id']);
            $Query->where('m.date_from', '<=', $edDate);
            $Query->select('v.name');
            $Query->orderBy('m.date_from', 'DESC');
            $variableData = $Query->first();
            if ($variableData && ($variableData->name)) {
                return $variableData->name;
            } elseif ((isset($params['case_variable_id'])) && ($params['case_variable_id'] > 0)) {
                $Query = DB::table('variables as v');
                $Query->where('id', $params['case_variable_id']);
                $Query->select('name');
                $variableData = $Query->first();
                if ($variableData && ($variableData->name)) {
                    return $variableData->name;
                }
            }
        }

        return '';
    }

    /**
     * This function will return a flag whether to show the office address in invoce
     * case_id - Casee ID
     * month_id - MM-YYYY
     * case_ignore_kunde -> this is ignore_kunde from stammdaten table
     */
    public static function ignore_kunden($params)
    {
        $ignore_kunde = 0;

        // lets check in the cached table
        $Query = DB::table('monthly_case_ignorekunde');
        $Query->where('case_id', $params['case_id']);
        $Query->where('month_id', $params['month_id']);
        $Query->select('ignore_kunde');
        $data = $Query->first();
        if ((is_object($data)) && ($data->ignore_kunde == 1)) {
            $ignore_kunde = 1;
        } elseif ((isset($params['case_ignore_kunde'])) && ($params['case_ignore_kunde'] == 1)) {
            $ignore_kunde = 1;
        }

        return $ignore_kunde;
    }

    /**
     * This function is used to determine if otehr hrs are to be shown on page 2 instead of teh entries table
     * jud_id - Youth office ID
     * variable_name - variable name
     */
    public static function second_page_other_hours($params)
    {

        if (isset($params['jud_id']) && ($params['jud_id'] == 2) && ($params['variable_name'] == 'Betreutes Wohnen')) {
            return 1;
        }

        return 0;
    }

    public static function variable_name_check_image($str, $variable_name)
    {
        $filename = 'empty_check.jpg';
        if ($str == $variable_name) {
            $filename = 'filled_check.jpg';
        }
        $image_name = AdminHelper::public_path().'/images/'.$filename;

        return $image_name;
    }

    /**
     * integration = 0 , 1
     * betreuer - user name
     */
    public static function betreuer_name($params)
    {
        $betreuer_name = '';
        // for new invoices we will fetch values from youth office rates table
        $live_dt = env('APP_GO_LIVE_MONTH');
        if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
            $betreuer_name = $params['betreuer_from_entries'];
        } else {
            if ($params['integration'] == 1) {
                if (((isset($params['betreuer'])) && ($params['betreuer'] != '')) || ($params['hourly_rate_username'] != '')) {
                    $betreuer_name = ($params['hourly_rate_username'] != '') ? utf8_decode($params['hourly_rate_username']) : utf8_decode($params['betreuer']);
                }
            } else {
                if (isset($params['betreuer_from_entries'])) {
                    $betreuer_name = $params['betreuer_from_entries'];
                }
            }
        }

        return $betreuer_name;

    }

    public static function format_number($number)
    {
        return number_format((float) $number, 2, ',', '.');
    }

    public static function format_time($time, $clock_time = false)
    {
        if ($clock_time) {
            $time = str_replace('.25', '.15', $time);
            $time = str_replace('.50', '.30', $time);
            $time = str_replace('.75', '.45', $time);
        }

        return number_format((float) $time, 2, ':');
    }

    public static function replace_chars($str)
    {
        $str = $str;

        $str = str_replace('Ä', 'Ae', $str);
        $str = str_replace('ä', 'ae', $str);
        $str = str_replace('Ö', 'Oe', $str);
        $str = str_replace('ö', 'oe', $str);
        $str = str_replace('Ü', 'Ue', $str);
        $str = str_replace('ü', 'ue', $str);
        $str = str_replace('ß', 'ss', $str);
        $str = str_replace('ß', 'ss', $str);
        $str = str_replace('à', 'a', $str);
        $str = str_replace(' / ', '-', $str);
        $str = str_replace('/', '-', $str);
        $str = str_replace(' ', '-', $str);

        return $str;
    }

    public static function case_amd_name($case_id, $date_check_for_amd_name)
    {
        $Query = DB::table('ansprechpartner as a');
        $Query->join('agent_monthly_deta as amd', 'a.id', '=', 'amd.agentAsd');
        $Query->where('amd.user_id', $case_id);
        $Query->whereRaw(' (amd.date_from <= ?)', [$date_check_for_amd_name]);
        $Query->where('amd.show_invoice', 1);
        $Query->select(DB::raw("concat(a.first_name, ' ', a.surname) as amdName"));
        $data = $Query->first();
        if ((is_object($data)) && ($data->amdName != '')) {
            return $data->amdName;
        }

        return null;
    }
}
