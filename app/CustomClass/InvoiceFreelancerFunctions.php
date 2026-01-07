<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use App\Models\InvoiceNumberFreelancer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceFreelancerFunctions
{
    public static function show_in_km_entry($params)
    {
        $check_month_km = date('Y-m-t', mktime(0, 0, 0, (int) $params['month'], 1, $params['year']));
        $compare_with = date('Y-m-t', mktime(0, 0, 0, 03, 19, 2010));
        if ($check_month_km > $compare_with) {
            return 1;
        }

        return 0;
    }

    public static function get_case_km_charge($params)
    {
        // for new invoices the km rate charge will be picked from youth office from “KM-Satz freie Mitarbeiter” and not from case module
        $live_dt = env('APP_GO_LIVE_MONTH');
        if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt))) {
            return self::get_youthoffice_km_charge($params);
        } else {
            return 0.7;
            // the case km charge is used for freelancers.
            if ($params['case_km_charge'] == 1) {
                return 0.25;
            } else {
                return 0.35;
            }
        }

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
     * freelancer = 0,1
     */
    public static function get_youthoffice_km_charge($params)
    {

        return InvoiceFunctions::get_case_km_charge($params);
        /*
        // we will call here the same invoice function
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;

        $edDate = date("Y-m-d", mktime(0, 0, 0, $params['month'], date("t", mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

        $km_charge = 0;
        $integration_old_calc = true;
        // for new invoices the km rate charge will be picked from youth office from “KM-Satz freie Mitarbeiter” and not from case module
        $live_dt =  env("APP_GO_LIVE_MONTH");
        if ( ($integration == 1) && ($live_dt != '') && (  strtotime(date("Y-m-d")) >= strtotime($live_dt) ) ) {
            $integration_old_calc = false;
        }

        if (($integration == 1) && ($integration_old_calc)){
            // Lets first get the km charge saved for a given case + month
            $Query = DB::table('monthly_case_km')->where('case_id',$params['case_id'])->where('month_id',$params['month_id']);
            $Query->select('km_charge');
            $monthly_case_km = $Query->first();

            if ($monthly_case_km && $monthly_case_km->km_charge !=''){
                $km_charge = $monthly_case_km->km_charge;
            }else if ($params['km_charge'] >= 0){
                $kmval[0]= 0.35;
                $kmval[1]= 0.25;
                $kmval[2]= 0.30;
                $km_charge =  $kmval[$params['km_charge']];
            }

        }else{
            $Query = Db::table('rates_km');
            $Query->where('main_id',$params['jugendamt_id']);
            if ((isset($params['freelancer'])) && ($params['freelancer'] == 1)){
                $Query->where('rate_for',2); // 2 - User
            }else{
                $Query->where('rate_for',1); // 1 - Jugement
            }
            $Query->whereRaw(' (valid_from <= ?)',[$edDate]);
            $Query->orderBy('valid_from','DESC');
            $Query->select("rate_val");
            $km_rate = $Query->first();

            if ((is_object($km_rate)) && ($km_rate->rate_val != '')){
                $km_charge = $km_rate->rate_val;
            }else{
                // now lets check rate for the jug in cached table
                $Query = Db::table('monthly_km_judge');
                $Query->where('judg_id',$params['jugendamt_id']);
                $Query->where('month_id',$params['month']."-".$params['year']);
                $Query->select('km');
                $km_rate = $Query->first();
                if ((is_object($km_rate)) && ($km_rate->km != '') && ((float) $km_charge > 0 )){
                    $km_charge = $km_rate->km;
                }else if (isset($params['jugendamt_km_judge']) && ($params['jugendamt_km_judge'] != '') ){
                    $km_charge = $params['jugendamt_km_judge'];
                }
            }

        }
        return (float) str_replace(",", ".", $km_charge);*/

    }

    /**
     * This function will be used for getting the hourly rate for calculation
     * params user_id -> Freelancer User ID (users table)
     * month - MM
     * year - YYYY
     */
    public static function get_hourly_rate($params)
    {
        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

        // check in monthly salary
        $Query = Db::table('monthly_sallery');
        $Query->where('user_id', $params['user_id']);
        $Query->where('user_id', '>', 0);
        $Query->where('month_id', $params['month'].'-'.$params['year']);
        $Query->select('satz');
        $hourly_rate = $Query->first();

        $hourly_rate_value = 0;
        if ((is_object($hourly_rate)) && ($hourly_rate->satz != '') && ((float) $hourly_rate->satz > 0)) {
            $hourly_rate_value = $hourly_rate->satz;
        }

        $Query = Db::table('rates');
        $Query->where('main_id', $params['user_id']);
        $Query->where('rate_for', 2); // 2 - User
        $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
        $Query->orderBy('valid_from', 'DESC');
        $Query->select('rate_val');
        $hourly_rate = $Query->first();
        if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '') && ((float) $hourly_rate->rate_val > 0)) {
            $hourly_rate_value = $hourly_rate->rate_val;
        }

        return ['user_name' => '', 'rate' => (float) str_replace(',', '.', $hourly_rate_value)];
    }

    public static function get_hourly_rate_daily($params)
    {
        $hourly_rate_value = 0;
        $startDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $prevMonth = date('Y-m-d', strtotime('-1 day', strtotime($startDate)));

        $date_ranges = [];
        $daily_rates = [];
        $daily_rates_tmp = [];
        $date_ranges_mod = [];

        // lets find the base rate.. this is applied if no recs exists for date ranges in given month

        $Query = Db::table('rates');
        $Query->where('main_id', $params['user_id']);
        $Query->where('rate_for', 2); // 2 - users, 3- is for integration
        $Query->whereRaw(' (valid_from <= ?)', [$prevMonth]);
        $Query->orderBy('valid_from', 'DESC');
        $Query->select('rate_val', 'valid_from');
        $hourly_rate_base = $Query->first();
        if ((is_object($hourly_rate_base)) && ($hourly_rate_base->rate_val != '') && ((float) $hourly_rate_base->rate_val > 0)) {
            $daily_rates_tmp[$startDate] = $hourly_rate_base->rate_val; // this will form the base rate and can get overwritten in the code below.
        }

        // now lets check for date ranges in given month e.g. 7-19, 20-31 etc
        $Query = Db::table('rates');
        $Query->where('main_id', $params['user_id']);
        $Query->where('rate_for', 2); // 2 - users, 3- is for integration
        $Query->whereRaw(' (valid_from >= ?)', [$startDate]);
        $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
        $Query->orderBy('valid_from', 'ASC');
        $Query->select('rate_val', 'valid_from');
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
                    }
                }

            }
        }
        // lets put a rate now for each date of the month. if no rate exists it will be zero
        for ($i = strtotime($startDate); $i <= strtotime($edDate); $i = strtotime('+1 day', $i)) {
            $daily_rates[date('Y-m-d', $i)] = str_replace(',', '.', (isset($daily_rates_tmp[date('Y-m-d', $i)])) ? $daily_rates_tmp[date('Y-m-d', $i)] : ((isset($daily_rates_tmp[$startDate])) ? $daily_rates_tmp[$startDate] : 0));
        }
        $return['date_ranges'] = $date_ranges_mod;
        $return['daily_rates_for_a_month'] = $daily_rates;

        return $return;
    }

    public static function get_handgeld_value($params)
    {
        // Lets first get the km charge saved for a given case + month
        $Query = DB::table('handgeld_meter')->where('case_id', $params['case_id'])->where('month_id', $params['month_id']);
        $Query->select('money');
        $handgeldRes = $Query->first();
        $handgeld = 0;
        if ($handgeldRes && $handgeldRes->money != '') {
            $handgeld = $handgeldRes->money;
        }

        return (float) str_replace(',', '.', $handgeld);
    }

    public static function case_data_main($params)
    {
        if (! $params['month_id']) {
            return null;
        }
        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
        $userArr = isset($params['userArr']) ? array_map('intval', explode(',', $params['userArr'])) : [];

        $Query = DB::table('stammdaten as s');
        $Query->leftJoin('entries as e', 's.id', '=', 'e.case_id');
        $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->leftJoin('users as a', 'e.user_id', '=', 'a.id');

        $Query->where('s.mod_check', '=', (($integration) ? 1 : 0));
        $Query->where('e.mod_check', '=', (($integration) ? 1 : 0));
        $Query->where('j.mod_check', '=', (($integration) ? 1 : 0));
        $Query->where('a.mod_check', '=', (($integration) ? 1 : 0));

        if ($month_id != '') {
            $Query->where('e.month_year', $month_id);
        }
        $Query->where('a.fester', 1);
        if (count($userArr) > 0) {
            $Query->whereIn('e.user_id', $userArr);
        } elseif ($user_id > 0) {
            $Query->where('e.user_id', $user_id);
        }
        $Query->select('s.id as case_id', 's.case_name', 's.case_ref_id', 's.postcode', 's.variable_id', 's.mab_text', 's.start_date', 's.invoice_show_start_date', 's.km_charge as case_km_charge', 'a.bic', 'a.iban', 'a.vendor_account', 'a.first_name as freelancer_first_name', 'a.last_name as freelancer_last_name', DB::raw(" concat(a.first_name,' ', a.last_name)  as freelancer_name"), 'a.address as freelancer_address', 'a.postcode as freelancer_postcode', 'a.town as freelancer_town', 'e.user_id as freelancer_id', 'j.id as judge_id', 'j.km_judge as jugendamt_km_judge');
        $Query->groupBy('s.id', 'a.id');
        $Query->orderBy('a.id', 'asc');
        $Query->orderBy('s.case_ref_id', 'asc');

        return $Query->get();
    }

    public static function freelancer_invoice_data($params)
    {
        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $user_id = $params['user_id'];
        $month = $params['month'];
        $year = $params['year'];
        $userArr = $params['userArr'];

        $case_data = self::case_data_main($params);
        if (! $case_data) {
            return null;
        }

        $return_data['case_data'] = $case_data;
        if ((isset($case_data)) && (isset($case_data)) && count($case_data)) {
            $total_Cases = count($case_data);
            for ($i = 0; $i < count($case_data); $i++) {
                $return_data['case_data'][$i]->variable_name = InvoiceFunctions::get_variable_name(['case_id' => $case_data[$i]->case_id, 'case_variable_id' => $case_data[$i]->variable_id, 'case_mab_text' => $case_data[$i]->mab_text, 'month' => $month, 'year' => $year]);

                $hourly_rate_daily = self::get_hourly_rate_daily(['user_id' => $case_data[$i]->freelancer_id, 'month' => $month, 'year' => $year]);

                $km_charge_daily = InvoiceFunctions::get_case_km_charge_daily(['km_charge' => $case_data[$i]->case_km_charge, 'case_km_charge' => $case_data[$i]->case_km_charge, 'integration' => $integration, 'month' => $month, 'year' => $year, 'freelancer' => 1,  'jugendamt_id' => $case_data[$i]->judge_id, 'jugendamt_km_judge' => $case_data[$i]->jugendamt_km_judge, 'case_id' => $case_data[$i]->case_id, 'month_id' => $month_id]);
                // Log::info($hourly_rate_daily);
                $return_data['case_data'][$i]->hourly_rate_daily = $hourly_rate_daily;
                $return_data['case_data'][$i]->km_charge_daily = $km_charge_daily;
                // Log::info($hourly_rate_daily);
                $return_data['case_data'][$i]->entries = InvoiceFunctions::get_invoice_entries([
                    'case_id' => $case_data[$i]->case_id,
                    'month_id' => $month_id,
                    'join_with_tatig' => 1,
                    'integration' => $integration,
                    'replace_hours' => 1,
                    'freelancer_entries' => 1,
                    'freelancer_user_id' => $case_data[$i]->freelancer_id,
                    'hourly_rate_daily' => $hourly_rate_daily,
                    'km_charge_daily' => $km_charge_daily,
                ]);
                // Log::info($return_data['case_data'][$i]->entries);
                $return_data['case_data'][$i]->hourly_rate = self::get_hourly_rate(['user_id' => $case_data[$i]->freelancer_id, 'month' => $month, 'year' => $year]);

                $return_data['case_data'][$i]->show_in_km_entry = self::show_in_km_entry(['month_id' => $month_id,   'integration' => $integration, 'month' => $month, 'year' => $year]);

                $return_data['case_data'][$i]->case_km_charge = self::get_case_km_charge(['km_charge' => $case_data[$i]->case_km_charge, 'case_km_charge' => $case_data[$i]->case_km_charge, 'integration' => $integration, 'month' => $month, 'year' => $year, 'freelancer' => 1,  'jugendamt_id' => $case_data[$i]->judge_id, 'jugendamt_km_judge' => $case_data[$i]->jugendamt_km_judge, 'case_id' => $case_data[$i]->case_id, 'month_id' => $month_id]);

                $return_data['case_data'][$i]->handgeld = self::get_handgeld_value(['case_id' => $case_data[$i]->case_id, 'month_id' => $month_id]);

                $month_hours_total = $return_data['case_data'][$i]->entries['month_hours_total'] + $return_data['case_data'][$i]->entries['month_hours_non_total'];

                $live_dt = env('APP_GO_LIVE_MONTH');
                $total = 0;

                if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($return_data['case_data'][$i]->entries['invoice_table_1_hours'])) && (count($return_data['case_data'][$i]->entries['invoice_table_1_hours']) > 0)) {
                    // in new invoices there could be multiple rates in given month
                    $month_addi_percent = isset($return_data['case_data'][$i]->entries['month_addi_percent']) ? $return_data['case_data'][$i]->entries['month_addi_percent'] : 0;
                    foreach ($return_data['case_data'][$i]->entries['invoice_table_1_hours'] as $k => $v) {
                        $v = (($v) + ($month_addi_percent));

                        // lets add hrs + nonhrs
                        if ((isset($return_data['case_data'][$i]->entries['invoice_table_1_hours_non'][$k])) && ($return_data['case_data'][$i]->entries['invoice_table_1_hours_non'][$k] > 0)) {
                            $v += $return_data['case_data'][$i]->entries['invoice_table_1_hours_non'][$k];
                        }

                        // if both hour value and rate value are 0 then we skip showing in table
                        if (((float) $v == 0) && ((float) $k == 0)) {
                            continue;
                        }
                        $invoice_amount_row = 0;
                        $invoice_amount_row = ((($v) * (float) str_replace("'", '', $k)) + ($month_addi_percent));
                        // Log::info($invoice_amount_row);
                        $total += $invoice_amount_row;
                        // Log::info($total);

                    }

                } else {
                    $total = $month_hours_total * $return_data['case_data'][$i]->hourly_rate['rate'];
                }

                if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($return_data['case_data'][$i]->entries['invoice_table_1_kms'])) && (count($return_data['case_data'][$i]->entries['invoice_table_1_kms']) > 0) && ($return_data['case_data'][$i]->show_in_km_entry == 1)) {
                    // in new invoices there could be multiple rates in given month
                    $tot_km = $return_data['case_data'][$i]->entries['month_km_total'] + $return_data['case_data'][$i]->entries['month_km_non_total'];
                    // $tot_km = $params['case_data']->entries['month_km_total'];
                    foreach ($return_data['case_data'][$i]->entries['invoice_table_1_kms'] as $k => $v) {

                        // if both hour value and rate value are 0 then we skip showing in table
                        if (((float) $v == 0) && ((float) $k == 0)) {
                            continue;
                        }
                        $invoice_amount_row_km = 0;
                        $invoice_amount_row_km = $v * (float) str_replace("'", '', $k);
                        $total += $invoice_amount_row_km;
                    }
                } elseif ($return_data['case_data'][$i]->show_in_km_entry == 1) {
                    $tot_km = $return_data['case_data'][$i]->entries['month_km_total'] + $return_data['case_data'][$i]->entries['month_km_non_total'];
                    // $tot_km = $params['case_data']->entries['month_km_total'];
                    $total += $tot_km * $return_data['case_data'][$i]->case_km_charge;
                }

                // Invoice number generation
                $return_data['case_data'][$i]->invoice_number = InvoiceNumberFreelancer::generate_invoice_number($month, $year, $return_data['case_data'][$i]->freelancer_id, $return_data['case_data'][$i]->freelancer_first_name.' '.$return_data['case_data'][$i]->freelancer_last_name, ((isset($return_data['case_data'][$i])) ? $return_data['case_data'][$i]->case_name : ''), $return_data['case_data'][$i]->case_id, $total, $return_data['case_data'][$i]->hourly_rate['rate']);

            }

        }

        return $return_data;
    }

    /**
     * This function is written to get entries added in freelancer table.
     * There are also other entries whare fetched from get_invoice_entries function in Invoice Function
     * user_id
     * month_id
     * month
     * year
     */
    public static function get_invoice_entries_freelancers($params)
    {
        $free_month = $params['month'];
        $params['month'] = (int) $params['month'];
        $params['year'] = (int) $params['year'];

        if (! isset($params['user_id'])) {
            return;
        }
        $Query = DB::table('freelancers as e');
        $Query->leftJoin('users as a', 'e.user_id', '=', 'a.id');
        $Query->where('e.user_id', '=', $params['user_id']);
        $Query->where('e.user_id', '>', 0);
        $Query->where('e.month_year', '=', $params['month_id']);
        if ((isset($params['skip_ids'])) && (is_array($params['skip_ids']))) {
            $Query->whereNotIn('e.id', $params['skip_ids']);
        }
        $Query->orderBy('e.date');
        $Query->select('e.id', DB::raw('DATE_FORMAT(e.date, "%d.%m.%Y") as date'), 'e.hours', 'e.km', DB::raw(" concat(a.first_name,' ', a.last_name)  as name"), 'a.id as free_id', 'a.address', 'a.postcode as free_postcode', 'a.town', 'e.name as free_name', 'e.description', 'a.satz_team', 'e.date as entry_date');
        $entries = $Query->get();

        $entry_array = [];
        $return_array = [];
        $month_hours_total = 0;
        $month_km_total = 0;
        $month_satz_total = 0;

        $monthDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $compareWithDate = date('Y-m-d', mktime(0, 0, 0, 01, 01, 2015));

        $monthsSatz = 0;
        if (strtotime($monthDate) >= strtotime($compareWithDate)) {
            $hourly_rate = self::get_hourly_rate(['user_id' => $params['user_id'], 'month' => $params['month'], 'year' => $params['year']]);
            if (! $monthsSatz) {
                $monthsSatz = $hourly_rate['rate'];
            }
        }
        $freelancer_name = '';
        $freelancer_id = '';
        if ((isset($entries)) && is_object($entries) && (count($entries))) {
            $return_array['freelancer_rate'] = (float) str_replace(',', '.', ($monthsSatz > 0) ? $monthsSatz : 0);

            foreach ($entries as $key => $entry_values) {
                $entry_array[$entry_values->id]['date'] = $entry_values->date;
                $entry_array[$entry_values->id]['hours'] = (float) str_replace(',', '.', ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : 0);
                $entry_array[$entry_values->id]['hours'] = number_format((float) $entry_array[$entry_values->id]['hours'], 2);
                if ((isset($params['freelancer_report'])) && ($params['freelancer_report'] == 1)) {
                    // no replace of hours
                } else {
                    $entry_array[$entry_values->id]['hours'] = AdminHelper::replace_hours($entry_array[$entry_values->id]['hours'], '', $entry_values->entry_date);
                }

                // $entry_array[$entry_values->id]['hours'] = str_replace(".15", ".25", $entry_array[$entry_values->id]['hours']);
                // $entry_array[$entry_values->id]['hours'] = str_replace(".30", ".50", $entry_array[$entry_values->id]['hours']);
                // $entry_array[$entry_values->id]['hours'] = str_replace(".45", ".75", $entry_array[$entry_values->id]['hours']);
                $entry_array[$entry_values->id]['km'] = (float) str_replace(',', '.', (($entry_values->km) ? $entry_values->km : 0));
                $entry_array[$entry_values->id]['name'] = $entry_values->name;
                $entry_array[$entry_values->id]['freelancers_address'] = $entry_values->address;
                $entry_array[$entry_values->id]['freelancers_postcode'] = $entry_values->free_postcode;
                $entry_array[$entry_values->id]['freelancers_town'] = $entry_values->town;
                $entry_array[$entry_values->id]['free_name'] = ($entry_values->free_name != 'Sonstiges') ? $entry_values->free_name : $entry_values->description;
                $entry_array[$entry_values->id]['satz'] = (float) str_replace(',', '.', ($monthsSatz > 0) ? $monthsSatz : $entry_values->satz_team);
                $entry_array[$entry_values->id]['satz_total'] = $entry_array[$entry_values->id]['hours'] * $entry_array[$entry_values->id]['satz'];

                $month_hours_total += $entry_array[$entry_values->id]['hours'];
                $month_satz_total += $entry_array[$entry_values->id]['satz_total'];
                $freelancer_name = $entry_values->name;
                $freelancer_id = $entry_values->free_id;
            }
            $return_array['entry_array'] = $entry_array;
            $return_array['month_hours_total'] = $month_hours_total;
            $return_array['month_satz_total'] = $month_satz_total;
            $return_array['month_km_total'] = $month_km_total;
            $return_array['grand_total_with_rate'] = $month_hours_total * $return_array['freelancer_rate'];
            // Invoice number generation
            $return_array['invoice_number'] = InvoiceNumberFreelancer::generate_invoice_number($free_month, $params['year'], $freelancer_id, $freelancer_name, '', 0, $return_array['grand_total_with_rate'], $return_array['freelancer_rate']);
        }

        return $return_array;

    }

    public static function case_data_main_freelancer($params)
    {
        if (! $params['month_id']) {
            return null;
        }
        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
        $userArr = isset($params['userArr']) ? array_map('intval', explode(',', $params['userArr'])) : [];

        $Query = DB::table('freelancers as f');
        $Query->leftJoin('users as a', 'f.user_id', '=', 'a.id');
        $Query->where('a.mod_check', '=', (($integration) ? 1 : 0));

        if ($month_id != '') {
            $Query->where('f.month_year', $month_id);
        }
        $Query->where('a.fester', 1);
        if (count($userArr) > 0) {
            $Query->whereIn('f.user_id', $userArr);
        } elseif ($user_id > 0) {
            $Query->where('f.user_id', $user_id);
        }
        $Query->select('a.first_name as freelancer_first_name', 'a.last_name as freelancer_last_name', DB::raw(" concat(a.first_name,' ', a.last_name)  as freelancer_name"), 'a.address as freelancer_address', 'a.postcode as freelancer_postcode', 'a.town as freelancer_town', 'f.user_id as freelancer_id');
        $Query->orderBy('a.id', 'asc');
        $Query->groupBy('a.id');

        return $Query->get();
    }
}
