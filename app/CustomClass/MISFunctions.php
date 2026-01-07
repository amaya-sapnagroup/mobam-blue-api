<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use App\Models\CachedBaseHours;
use App\Models\CachedBaseHoursV1;
use App\Models\CachedBaseHoursV2;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Log;

// Question:
// Week hours of users doesn't seem to have changed. We dont need the cron.blaueshaus/index/admin_months_cron.php
// In users module (outside Integration), "Nicht in MIS zeigen" (no_mis) this checkbox is missing
// In get_statistics_hours - why is hr replace done again?
// Jan 2022, Andreas Goeke (user: 113) Arbeitstage: 14 (new) and 15 in (old). because 6th Jan which is public holiday is not considered.
// shouldn't berstunden gesamt base hrs when no judgment is selected be for all judgents and not just jud=0

// ------
// Not matching working_days_of_user 07-2020, July, for user id=184
// because working days on month also does not match, old 23n new =21

class MISFunctions
{
    /**
     * base hours for a given month-year of a user + judge
     * month
     * year
     * judge_id
     * user_id
     * week_days
     * week_hours
     * integration -> case mod_check
     */
    public static function base_hours($params)
    {
        // echo "<br/>Inside base hours call ".$params['month']." ".$params['year'];
        $curMY = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $unter = 0;
        $month = $params['month'];
        $year = $params['year'];
        $month_id = $month.'-'.$year;
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? 1 : 0;

        // lets find out the default hours user was supposed to work for
        $month_data = [];
        [$month_data['working_days'], $month_data['holidays'], $month_data['all_month_days']] = self::working_days_of_month(['month' => $month, 'year' => $year]);

        $week_hours = self::user_week_hours(['month' => $month, 'year' => $year, 'user_id' => $params['user_id'], 'week_hours' => $params['week_hours']]);
        $weekdays = ($params['week_days'] == 0) ? 5 : 6;

        [$working_days_of_user, $date_ranges_mod] = self::working_days_of_user(['month' => $month, 'year' => $year, 'user_id' => $params['user_id'], 'month_working_days' => $month_data['working_days'], 'monthly_holidays' => $month_data['holidays'], 'include_sick_leaves' => 1, 'all_month_days' => $month_data['all_month_days'], 'return_date_ranges_mod' => 1]);

        // echo "<pre>";
        // print_r($date_ranges_mod);

        // total weekhours
        $monatsstd = 0;
        if ((is_array($date_ranges_mod)) && (count($date_ranges_mod) > 0)) {
            $week_hours_v = '';
            foreach ($date_ranges_mod as $key => $date_range) {
                $td = (isset($date_range['tot_days'])) ? $date_range['tot_days'] : 0;
                $monatsstd += ((float) $date_range['hrs'] / $weekdays) * (float) $td;
            }
        } else {
            // In a week if he has to work for total 30 hours per week, and in a week he works for 5 days a week. then we calculate per day how much he works 30hrs/5 = 6hrs.
            // Per day hours is them multiplied by number of working days in the month (this excludes his leaves, weekends, overdays are added)
            $monatsstd = ((float) $week_hours / $weekdays) * $working_days_of_user;
        }

        // $monatsstd is hours he is supposed to work for in a month. So lets add minus sign.
        $monatsstd = -$monatsstd;
        echo '<br/>monatsstd: '.$monatsstd;

        // entry hours
        $entry_case_array = [];
        $grand_total = 0;
        $case_entries = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'month_id' => $month_id, 'permanent_employee_entries' => 1, 'employee_user_id' => $params['user_id'], 'join_with_tatig' => 0, 'replace_hours' => 1, 'judge_id' => $params['judge_id']]);
        // sum up all the billable hrs (hours or total_hours_1) + drive for each entry
        $entry_case_array = $case_entries['entry_case_array'];

        if ((is_array($entry_case_array)) && (isset($entry_case_array['total_hrs']))) {
            foreach ($entry_case_array['total_hrs'] as $case_id => $total_hrs) {
                $grand_total += $total_hrs + $entry_case_array['drive'][$case_id];
                echo '<br/>***: '.$grand_total.'=='.$params['judge_id'].'=='.$integration;

            }
        }

        // also find the freelancer hours
        $user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers(['user_id' => $params['user_id'], 'month_id' => $month_id, 'month' => $month, 'year' => $year]);
        $grand_total += ((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);
        echo '<br/>****: '.$grand_total;

        // find the KUG hours
        $grand_total += self::freelancers_kug_hours(['month_id' => $month_id, 'user_id' => $params['user_id']]);
        echo '<br/>*****: '.$grand_total;

        // $grand_total are all the hours he actually worked for
        // so monatsstd + grand_total will give you the monthly undertime or overtime value (laufender Monat)

        echo '<br/>laufender Monat	: '.($monatsstd + $grand_total);

        return $monatsstd + $grand_total;

    }

    /**
     * The data is for permanent employess (fester=2) of Mobam (mod_check=0).
     */
    public static function user_data($params)
    {
        // dd($params)
        // if no month/year is selected then we need to check which month to consider
        $month = $params['month'];
        $year = $params['year'];
        $month_id = ($month > 0) ? $month.'-'.$year : '';
        $user_id = (int) ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
        $jud_id = (int) ((isset($params['jud_id'])) && ($params['jud_id'] > 0)) ? $params['jud_id'] : 0;
        $fester = (int) ((isset($params['fester'])) && ($params['fester'] > 0)) ? $params['fester'] : 2;
        $cached = (int) ((isset($params['cached'])) && ($params['cached'] > 0)) ? $params['cached'] : 0;
        $integration = (int) ((isset($params['integration'])) && ($params['integration'] == 1)) ? 1 : 0;
        $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $date_2010 = date('Y-m-d', mktime(0, 0, 0, 12, 31, 2010));
        $date_nov_2021 = date('Y-m-d', mktime(0, 0, 0, 10, 30, 2021));
        $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));
        $prev_mt = date('m', mktime(0, 0, 0, $month - 1, 1, $year));
        $prev_yr = date('Y', mktime(0, 0, 0, $month - 1, 1, $year));
        $freelancer_report = (int) ((isset($params['freelancer_report'])) && ($params['freelancer_report'] > 0)) ? $params['freelancer_report'] : 0;

        $request_user_type = (int) ((isset($params['request_user_type'])) && ($params['request_user_type'] > 0)) ? $params['request_user_type'] : 1;
        $request_cuid = (int) ((isset($params['request_cuid'])) && ($params['request_cuid'] > 0)) ? $params['request_cuid'] : 0;
        $request_user_right = (int) ((isset($params['request_user_right'])) && ($params['request_user_right'] == 1)) ? $params['request_user_right'] : 0;

        $request_user_id = '';
        if ($request_cuid != 0) {
            try {
                $request_user_id = Crypt::decrypt($request_cuid);
            } catch (DecryptException $e) {
                exit;
            }
        }

        $user_limited_admin_rights = $request_user_right;
        if ($request_user_id > 0) {
            $userObj = User::find($request_user_id);
            if (is_object($userObj)) {
                $user_limited_admin_rights = $userObj->limited_admin_rights;
                $request_user_type = $userObj->user_type;
            }
        }

        // Log::info("MIs function ".$request_user_id);

        // get all the users
        $Query = DB::table('users as a');
        $Query->select('a.id', DB::raw("concat(a.first_name, ' ', a.last_name) as user_name"), 'a.week_hours', 'a.week_days', 'a.sallery', 'a.no_mis');
        $Query->where('a.fester', $fester);
        $Query->where('a.mod_check', $integration);
        if ($user_id > 0) {
            $Query->where('a.id', $user_id);
        }

        // this case it will come to only if "Alle" users selected
        if (($user_id == 0) && ($request_user_type == 2)) {
            // if admin rights =0, only show his user
            if ($user_limited_admin_rights == 0) {
                $Query->where('a.id', $request_user_id);
            }
        }

        $Query->orderBy('a.first_name');
        $users = $Query->get();
        $total_users = count($users);

        $month_data = [];
        [$month_data['working_days'], $month_data['holidays'], $month_data['all_month_days']] = self::working_days_of_month(['month' => $month, 'year' => $year]);

        $month_data_all = [];
        [$month_data_all['working_days'], $month_data_all['holidays'], $month_data_all['all_month_days']] = self::working_days_of_month(['month' => 0, 'year' => $year]);
        // Log::info($month_data_all);

        $user_data = [];
        $user_count = 0;

        if ((isset($users)) && (is_object($users)) && ($total_users > 0)) {
            for ($i = 0; $i < $total_users; $i++) {

                // check if this user has entries for that year else skip

                $Query = DB::table('entries as e');
                $Query->where('e.user_id', $users[$i]->id);
                $Query->where('e.date', '!=', '0000-00-00');
                if ((isset($year)) && ($year != '') && ($year != 'Alle') && ($year > 0)) {
                    $Query->whereRaw("DATE_FORMAT(e.date,'%Y') = ?", [$year]);
                }
                $Query->select('e.user_id');

                $Query2 = DB::table('freelancers as f');
                $Query2->where('f.user_id', $users[$i]->id);
                $Query2->where('f.date', '!=', '0000-00-00');
                if ((isset($year)) && ($year != '') && ($year != 'Alle') && ($year > 0)) {
                    $Query2->whereRaw("DATE_FORMAT(f.date,'%Y') = ?", [$year]);
                }
                $Query2->select('f.user_id');
                $userCheck = $Query->union($Query2)->first();

                if ((is_object($userCheck)) && ($userCheck->user_id > 0)) {
                    // go ahead and process
                } else {
                    continue;
                }

                // this is a fix added to match old reports
                if (strtotime($current_date_judge) < (strtotime(date('Y-m-d', mktime(0, 0, 0, CUTOFF_MONTH, CUTOFF_DAY, CUTOFF_YEAR))))) {
                    // only those which have entries logged will be exported
                    $case_entries = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'month_id' => $month_id, 'permanent_employee_entries' => 1, 'employee_user_id' => $users[$i]->id, 'join_with_tatig' => 0, 'replace_hours' => 1, 'judge_id' => $jud_id, 'fetch_year' => $year, 'mis_report' => 1]);
                } else {
                    // only those which have entries logged will be exported
                    $case_entries = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'month_id' => $month_id, 'permanent_employee_entries' => 1, 'employee_user_id' => $users[$i]->id, 'join_with_tatig' => 0, 'replace_hours' => 1, 'judge_id' => $jud_id, 'fetch_year' => $year, 'mis_report' => 0]);
                }

                $user_entries = $case_entries['entry_case_array'];

                $show_user = 0;

                if ((isset($user_entries['billable_hrs'])) && (is_array($user_entries['billable_hrs'])) && (count($user_entries['billable_hrs']) > 0)) {
                    // check if the case exists
                    $Query = DB::table('stammdaten as s');
                    $Query->whereIn('s.id', array_keys($user_entries['billable_hrs']));
                    $Query->where('s.mod_check', $integration);
                    $Query->orderBy('s.case_name');
                    $Query->select('s.id', 's.case_name', 's.stundensatz', 's.km_charge', 's.show_in_km_entry', 's.apply_alternate_rates');
                    $case_details = $Query->get();

                    // if user has hours added we show the user irrespective of no_mis checkbox
                    $show_user = 1;

                } else {
                    $case_details = null;

                    if ($users[$i]->no_mis == 1) {
                        $show_user = 0;
                    } else {
                        $show_user = 1;
                    }
                }

                // Log::info("************************************************");
                // Log::info("User: ".$users[$i]->id);
                // Log::info(print_r($case_entries,1));

                if ($show_user == 1) {

                    $user_count++;

                    $week_hours = self::user_week_hours(['month' => $month, 'year' => $year, 'user_id' => $users[$i]->id, 'week_hours' => $users[$i]->week_hours]);

                    $base_hours = 0;
                    $use_old_base_hrs = 0;
                    if ($fester == 2) {
                        /*if ($cached == 1){
                            // fetching of cached value of previous month

                            $previous_month_dt = date("Y-m-d",mktime (0,0,0,$month-1  ,1,$year)) ;
                            $previous_month = date('m',strtotime($previous_month_dt));
                            $previous_year = date('Y',strtotime($previous_month_dt));


                            $valPresent = CachedBaseHoursV2::where('user_id',$users[$i]->id)->where('month_year',$previous_month."-".$previous_year)->where('judge_id',$jud_id)->where('mod_check',$integration)->select('id','base_hours')->first();
                            if ((is_object($valPresent)) && ($valPresent->id > 0)){
                                $base_hours = $valPresent->base_hours;
                            }*/
                        /*if ((is_object($valPresent)) && ($valPresent->id > 0)){
                            $base_hours = $valPresent->base_hours;
                        }else{
                            $valPresent = CachedBaseHoursV1::where('user_id',$users[$i]->id)->where('month_year',$previous_month."-".$previous_year)->where('judge_id',$jud_id)->select('id','base_hours')->first();
                            if ((is_object($valPresent)) && ($valPresent->id > 0)){
                                $base_hours = $valPresent->base_hours;
                            }
                        }*/
                        // }else{
                        // fetching active live values
                        // $base_hours =  self::base_hours(array('user_id' => $users[$i]->id,'month' => $month, 'year' => $year, 'week_days' => $users[$i]->week_days, 'week_hours' => $week_hours , 'judge_id' => $jud_id));

                        // for now let us fetch the cached value of previous month and then add the current value below
                        $previous_month_dt = date('Y-m-d', mktime(0, 0, 0, $month - 1, 1, $year));
                        $previous_month = date('m', strtotime($previous_month_dt));
                        $previous_year = date('Y', strtotime($previous_month_dt));

                        // anything before Nov-1-22 we use old formula. But we first check if we have base hrs in v1 table
                        if (strtotime($current_date_judge) < strtotime(date('Y-m-d', mktime(0, 0, 0, 11, 1, 2022)))) {

                            $valPresent = CachedBaseHoursV1::where('user_id', $users[$i]->id)->where('month_year', $month.'-'.$year)->where('judge_id', $jud_id)->select('id', 'base_hours')->first();
                            if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                $base_hours = $valPresent->base_hours;
                                $use_old_base_hrs = 2;
                                // Log::info("comes here 2 -- ".$month."/".$year." ".$base_hours);
                            } else {
                                $valPresent = CachedBaseHours::where('user_id', $users[$i]->id)->where('month_year', $month.'-'.$year)->where('judge_id', $jud_id)->select('id', 'base_hours')->first();
                                if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                    $base_hours = $valPresent->base_hours;
                                }
                                $use_old_base_hrs = 1;
                            }

                        } elseif ((strtotime($current_date_judge) >= strtotime(date('Y-m-d', mktime(0, 0, 0, 11, 1, 2022)))) && (strtotime($current_date_judge) < strtotime(date('Y-m-d', mktime(0, 0, 0, CUTOFF_MONTH, CUTOFF_DAY, CUTOFF_YEAR))))) {

                            // from Nov-22 till end Feb-2023 it will query v1 table and use the base hrs value as it is

                            $valPresent = CachedBaseHoursV1::where('user_id', $users[$i]->id)->where('month_year', $month.'-'.$year)->where('judge_id', $jud_id)->select('id', 'base_hours')->first();
                            if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                $base_hours = $valPresent->base_hours;
                                // Log::info("comes here 2 -- ".$month."/".$year." ".$base_hours);
                            }
                            $use_old_base_hrs = 2;

                            /*$valPresent = CachedBaseHoursV1::where('user_id',$users[$i]->id)->where('month_year',$previous_month."-".$previous_year)->where('judge_id',$jud_id)->select('id','base_hours')->first();
                            if ((is_object($valPresent)) && ($valPresent->id > 0)){
                                $base_hours = $valPresent->base_hours;
                            }


                            $use_old_base_hrs = 1;*/

                        } else {

                            $valPresent = CachedBaseHoursV2::where('user_id', $users[$i]->id)->where('month_year', $previous_month.'-'.$previous_year)->where('judge_id', $jud_id)->where('mod_check', $integration)->select('id', 'base_hours')->first();
                            if ((is_object($valPresent)) && ($valPresent->id > 0)) {
                                $base_hours = $valPresent->base_hours;
                            }
                        }

                        /* } */

                        // if the base hours are 0 check if the previous month is saved
                        /*if (($base_hours == 0) && (isset($params['previous_month_total'])) && (isset($params['previous_month_total'][$prev_mt][$prev_yr][$users[$i]->id])) ){
                            $base_hours = $params['previous_month_total'][$prev_mt][$prev_yr][$users[$i]->id];
                        }*/
                    }

                    $user_freelancer_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers(['user_id' => $users[$i]->id, 'month_id' => $month_id, 'month' => $month, 'year' => $year, 'freelancer_report' => $freelancer_report]);
                    $user_freelancer_entriehrs = ((isset($user_freelancer_entries['month_hours_total'])) ? $user_freelancer_entries['month_hours_total'] : 0);

                    // these are all the days of a given month. Also they consider "Wochenstd" date ranges added in users module.
                    // e.g. Gültig von: 08.07.2022, Wochenstd:25,
                    // then working days: 16 days (excluding sundays and sats in July 2022)
                    // Log::info("working days start");
                    [$working_days_of_user, $date_ranges_mod] = self::working_days_of_user(['month' => $month, 'year' => $year, 'user_id' => $users[$i]->id, 'month_working_days' => $month_data['working_days'], 'monthly_holidays' => $month_data['holidays'], 'include_sick_leaves' => 1, 'all_month_days' => $month_data['all_month_days'], 'return_date_ranges_mod' => 1]);

                    // Log::info($working_days_of_user);
                    // In new system currently the weeekdays are set to 5. But we allow that flecibility to have 6 as well.
                    $weekdays = ($users[$i]->week_days == 0) ? 5 : 6;

                    // total weekhours
                    $week_hours_v = AdminHelper::format_number($week_hours); // this is the default same as month incase the dates are not set in users module for Wochenstd
                    $monatsstd = 0;
                    if ((is_array($date_ranges_mod)) && (count($date_ranges_mod) > 0)) {
                        $week_hours_v = '';
                        foreach ($date_ranges_mod as $key => $date_range) {
                            $td = (isset($date_range['tot_days'])) ? $date_range['tot_days'] : 0;
                            $week_hours_v .= "\r\n".date('d.m.Y', strtotime($date_range['start'])).' - '.date('d.m.Y', strtotime($date_range['end'])).': '.AdminHelper::format_number($date_range['hrs']);
                            $monatsstd += ((float) $date_range['hrs'] / $weekdays) * (float) $td;
                        }
                    } else {
                        // e.g. Wochenstd (25) / Weekdays (5) * working days of user (16) = 5 * 16 = 80
                        $monatsstd = ((float) $week_hours / $weekdays) * (float) $working_days_of_user;
                    }

                    $user_data[$i + 1]['user_id'] = $users[$i]->id;
                    $user_data[$i + 1]['user_name'] = ((isset($users[$i]->user_name)) ? $users[$i]->user_name : '');
                    $user_data[$i + 1]['working_days_of_user'] = $working_days_of_user; // calculated based on "Wochenstd: Gültig von (date_till) for a given month"
                    $user_data[$i + 1]['week_hours_of_user'] = $week_hours_v; // Wochenstd hours entered in users module. Can be multiple
                    $user_data[$i + 1]['monatsstd'] = $monatsstd;			// calculated
                    $user_data[$i + 1]['kug_hrs'] = self::freelancers_kug_hours(['month_id' => $month_id, 'user_id' => $users[$i]->id]);
                    $user_data[$i + 1]['user_freelancer_entries'] = $user_freelancer_entries;

                    $monatsstd = -$monatsstd; // this is done to calculate correctly the undertime

                    $laufender_monat = 0;
                    $laufender_monat_str = '';

                    // add the team hours
                    if ($user_freelancer_entriehrs != 0) {
                        $laufender_monat += $user_freelancer_entriehrs;
                    }
                    if ($user_freelancer_entriehrs != 0) {
                        $laufender_monat_str .= 'user_freelancer_entriehrs: '.$user_freelancer_entriehrs.' ; ';
                    }

                    // add the KUG hours
                    if ($user_data[$i + 1]['kug_hrs'] > 0) {
                        $laufender_monat += $user_data[$i + 1]['kug_hrs'];
                    }
                    if ($user_data[$i + 1]['kug_hrs'] > 0) {
                        $laufender_monat_str .= 'kug hrs: '.$user_data[$i + 1]['kug_hrs'];
                    }

                    // Log::info(print_r($case_details,1));
                    if ((isset($case_details)) && (is_object($case_details)) && (count($case_details) > 0)) {
                        for ($j = 0; $j < count($case_details); $j++) {

                            if (is_array($user_entries['case_details'][$case_details[$j]->id]['multi_judge_id'])) {

                                $y = 0;
                                foreach ($user_entries['case_details'][$case_details[$j]->id]['multi_judge_id'] as $youth_off_id) {

                                    // get the youth office details
                                    $Query = DB::table('jugendamt as j');
                                    $Query->where('j.id', $youth_off_id);
                                    $Query->select('j.name as youth_office_name', 'j.satz as jugendamt_satz', 'j.km_judge as jugendamt_km_judge', 'j.km_selecttick as km_selecttick');
                                    $office_details = $Query->first();

                                    // decide whether to include kms in invoice total
                                    $show_in_km_entry = InvoiceFunctions::show_in_km_entry(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'show_in_km_entry' => $case_details[$j]->show_in_km_entry, 'integration' => $integration, 'jugendamt_id' => $youth_off_id, 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);

                                    // get hourly rate for cases. Cached tables are also checked here
                                    $case_total = 0;
                                    $case_total_v = '';

                                    if ($fester == 1) {

                                        // ////////// hours start ///////////////
                                        $show_in_km_entry = InvoiceFreelancerFunctions::show_in_km_entry(['month_id' => $month_id,   'integration' => $integration, 'month' => $month, 'year' => $year]);

                                        // for freelancer
                                        $hourly_rate = InvoiceFreelancerFunctions::get_hourly_rate(['month' => $month, 'year' => $year, 'user_id' => $users[$i]->id]);

                                        // this rate is used for Col F in report for freelancers.
                                        $hourly_rate_for_case = InvoiceFunctions::get_hourly_rate(['case_id' => $case_details[$j]->id, 'judge_id' => $youth_off_id, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_details[$j]->stundensatz, 'jugendamt_satz' => (isset($office_details->jugendamt_satz) ? $office_details->jugendamt_satz : 0)]);
                                        // ////////// hours end ///////////////

                                        $hourly_rate_daily = InvoiceFreelancerFunctions::get_hourly_rate_daily(['user_id' => $users[$i]->id, 'month' => $month, 'year' => $year]);

                                        $km_charge_daily = InvoiceFunctions::get_case_km_charge_daily(['km_charge' => $case_details[$j]->km_charge, 'case_km_charge' => $case_details[$j]->km_charge, 'integration' => $integration, 'month' => $month, 'year' => $year, 'freelancer' => 1,  'jugendamt_id' => $youth_off_id, 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0), 'case_id' => $case_details[$j]->id, 'month_id' => $month_id]);

                                        $invoice_entries = InvoiceFunctions::get_invoice_entries([
                                            'case_id' => $case_details[$j]->id,
                                            'month_id' => $month_id,
                                            'join_with_tatig' => 1,
                                            'integration' => $integration,
                                            'replace_hours' => 1,
                                            'freelancer_entries' => 1,
                                            'freelancer_user_id' => $users[$i]->id,
                                            'hourly_rate_daily' => $hourly_rate_daily,
                                            'km_charge_daily' => $km_charge_daily,
                                            'mis_report' => (strtotime($current_date_judge) < (strtotime(date('Y-m-d', mktime(0, 0, 0, CUTOFF_MONTH, CUTOFF_DAY, CUTOFF_YEAR))))) ? 1 : 0,
                                        ]);

                                        // add all billable hours
                                        if (is_array($invoice_entries['invoice_table_1_hours'])) {
                                            $month_addi_percent = isset($invoice_entries['month_addi_percent']) ? $invoice_entries['month_addi_percent'] : 0;
                                            foreach ($invoice_entries['invoice_table_1_hours'] as $k => $v) {
                                                $v = (($v) + ($month_addi_percent));
                                                $case_total += $v * (float) str_replace("'", '', $k);
                                                $case_total_v .= $v.'*'.(float) str_replace("'", '', $k).' + ';
                                            }

                                        }

                                        if ((isset($params['mis_freelance_report_xls'])) && ($params['mis_freelance_report_xls'] == 1) && (is_array($invoice_entries['invoice_table_1_hours_non']))) {
                                            foreach ($invoice_entries['invoice_table_1_hours_non'] as $k => $v) {
                                                $case_total += $v * (float) str_replace("'", '', $k);
                                                $case_total_v .= 'NH: '.$v.'*'.(float) str_replace("'", '', $k).' + ';
                                            }
                                        }

                                        if ((isset($params['mis_freelance_report_xls'])) && ($params['mis_freelance_report_xls'] == 1) && ($show_in_km_entry == 1)) {
                                            if (is_array($invoice_entries['invoice_table_1_kms'])) {
                                                foreach ($invoice_entries['invoice_table_1_kms'] as $k => $v) {
                                                    $case_total += $v * (float) str_replace("'", '', $k);
                                                    $case_total_v .= 'KM: '.$v.'*'.(float) str_replace("'", '', $k).' + ';
                                                }
                                            }
                                        }

                                        // add all billable kms
                                        /*if ($show_in_km_entry == 1){
                                            if (is_array($invoice_entries['invoice_table_1_kms'])){
                                                foreach ($invoice_entries['invoice_table_1_kms'] as $k=>$v){
                                                    $case_total += $v *   (float) str_replace("'","",$k);
                                                }
                                            }
                                        }*/
                                        // ////////// kms start ///////////////
                                        $km_charge = InvoiceFreelancerFunctions::get_case_km_charge(['case_km_charge' => $case_details[$j]->km_charge, 'case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge, 'integration' => $integration, 'jugendamt_id' => $youth_off_id, 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0), 'month' => $month, 'year' => $year, 'freelancer' => 1]);

                                        $km_charge_for_office = $km_charge;

                                        // youth office freelancer
                                        $km_charge_for_office_freelancer = InvoiceFreelancerFunctions::get_youthoffice_km_charge(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge, 'integration' => $integration, 'jugendamt_id' => $youth_off_id, 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0), 'month' => $month, 'year' => $year, 'freelancer' => 1]);

                                        $km_charge_for_office_normal = InvoiceFreelancerFunctions::get_youthoffice_km_charge(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge, 'integration' => $integration, 'jugendamt_id' => $youth_off_id, 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0), 'month' => $month, 'year' => $year]);
                                        // ////////// kms end ///////////////

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['hourly_rate'] = $hourly_rate['rate'];
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['hourly_rate_for_case'] = $hourly_rate_for_case['rate'];
                                        $user_data[$i + 1]['case_details'][$j + 1]['id'] = $case_details[$j]->id;
                                        $user_data[$i + 1]['case_details'][$j + 1]['name'] = $case_details[$j]->case_name;

                                        $user_data[$i + 1]['case_details'][$j + 1]['id'] = $case_details[$j]->id;
                                        $user_data[$i + 1]['case_details'][$j + 1]['name'] = $case_details[$j]->case_name;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['monthly_total_hrs'] = (isset($user_entries['total_hrs'][$case_details[$j]->id])) ? $user_entries['total_hrs'][$case_details[$j]->id] : 0;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['monthly_billable_hrs'] = ((isset($user_entries['billable_hrs'][$case_details[$j]->id])) ? $user_entries['billable_hrs'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['monthly_non_billable_hrs'] = ((isset($user_entries['nonbillable_hrs'][$case_details[$j]->id])) ? $user_entries['nonbillable_hrs'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_drive'] = (isset($user_entries['drive'][$case_details[$j]->id])) ? $user_entries['drive'][$case_details[$j]->id] : 0;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_billable_kms'] = ((isset($user_entries['billable_kms'][$case_details[$j]->id])) ? $user_entries['billable_kms'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_nonbillable_kms'] = ((isset($user_entries['nonbillable_kms'][$case_details[$j]->id])) ? $user_entries['nonbillable_kms'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['grand_monthly_total_hrs'] = ($user_data[$i + 1]['case_details'][$j + 1]['other_details']['monthly_total_hrs'] + $user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_drive']);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['freelancer_team_hrs'] = $user_freelancer_entriehrs;

                                        // total monthly hrs

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['judge_id'] = $user_entries['case_details'][$case_details[$j]->id]['judge_id'];

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total_kms'] = ($user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_billable_kms'] * $km_charge);

                                        // total shown in col K in the export. Here we need a split of hours + daily rate
                                        if ($fester == 1) {
                                            // $user_data[$i+1]['case_details'][$j+1]['other_details']['case_total'] = $case_total;
                                            // 14-3-23, we are also adding the kms total for each case. to match old reports
                                            if ($office_details->km_selecttick == 1) {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total'] = $case_total + $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total_kms'];
                                            } else {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total'] = $case_total;
                                            }

                                        } else {
                                            // for others we will calculate the and use the daily rate
                                            if ($office_details->km_selecttick == 1) {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total'] = $case_total + $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total_kms'];
                                            } else {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total'] = $case_total;
                                            }

                                        }
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total_mis_report'] = $case_total;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['case_total_v'] = $case_total_v;

                                        // Log::info($month);
                                        // Log::info($year);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['user_sallery'] = self::user_sallery(['user_id' => $users[$i]->id, 'month_id' => $month_id, 'month' => $month, 'year' => $year, 'user_sallery' => $users[$i]->sallery]);

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['km_charge'] = $km_charge;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['km_charge_for_office'] = $km_charge_for_office;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['km_charge_for_office_freelancer'] = $km_charge_for_office_freelancer;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['km_charge_for_office_normal'] = $km_charge_for_office_normal;

                                        // Find out if kms need to be shown.
                                        $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                                        $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['show_in_km_entry'] = InvoiceFunctions::show_in_km_entry(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'show_in_km_entry' => $case_details[$j]->show_in_km_entry, 'integration' => $integration, 'jugendamt_id' => $user_entries['case_details'][$case_details[$j]->id]['judge_id'], 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);

                                        $laufender_monat += $user_data[$i + 1]['case_details'][$j + 1]['other_details']['monthly_total_hrs'] + $user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_drive'];
                                        $laufender_monat_str .= ' ; '.$user_data[$i + 1]['case_details'][$j + 1]['other_details']['monthly_total_hrs'].' + '.$user_data[$i + 1]['case_details'][$j + 1]['other_details']['entry_case_array_drive'];

                                        // for freelancers we need kms charge total based on each day
                                        $case_total_km_freelancer = 0;
                                        if (is_array($invoice_entries['invoice_table_1_kms'])) {
                                            foreach ($invoice_entries['invoice_table_1_kms'] as $k => $v) {
                                                $case_total_km_freelancer += $v * (float) str_replace("'", '', $k);
                                            }
                                        }
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['kms_with_charge_total_per_case'] = $case_total_km_freelancer;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details']['km_selecttick'] = $office_details->km_selecttick;

                                        // we noticed KUG hrs are not added to $laufender_monat. but when calculating base hours its added

                                    } else {

                                        $hourly_rate_was_zero = false;

                                        // ////////// hours start ///////////////
                                        $hourly_rate = InvoiceFunctions::get_hourly_rate(['case_id' => $case_details[$j]->id, 'judge_id' => $youth_off_id, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_details[$j]->stundensatz, 'jugendamt_satz' => (isset($office_details->jugendamt_satz) ? $office_details->jugendamt_satz : 0)]);

                                        // In old reports we noticed that the hourly rate if 0 it used to pick previous case rate.
                                        // fix added only for old reports. If the current rate is 0, it picks the previous value of rate
                                        if (strtotime($current_date_judge) < strtotime(date('Y-m-d', mktime(0, 0, 0, CUTOFF_MONTH, CUTOFF_DAY, CUTOFF_YEAR)))) {
                                            if ($hourly_rate['rate'] > 0) {
                                                // do nothing
                                            } else {
                                                $hourly_rate_was_zero = true;
                                                if (isset($previous_hourly_rate)) {
                                                    $hourly_rate = $previous_hourly_rate;
                                                }
                                            }
                                        }

                                        $previous_hourly_rate = $hourly_rate;

                                        $hourly_rate_for_case = $hourly_rate;

                                        $hourly_rate_daily = InvoiceFunctions::get_hourly_rate_daily(['case_id' => $case_details[$j]->id, 'judge_id' => $youth_off_id, 'month' => $month, 'year' => $year, 'integration' => $integration, 'case_satz' => $case_details[$j]->stundensatz, 'jugendamt_satz' => (isset($office_details->jugendamt_satz) ? $office_details->jugendamt_satz : 0), 'case_apply_alternate_rates' => $case_details[$j]->apply_alternate_rates]);

                                        // fix for old reports
                                        if ((strtotime($current_date_judge) < strtotime(date('Y-m-d', mktime(0, 0, 0, CUTOFF_MONTH, CUTOFF_DAY, CUTOFF_YEAR)))) && ($hourly_rate_was_zero)) {
                                            if (isset($previous_hourly_rate_daily)) {
                                                $hourly_rate_daily = $previous_hourly_rate_daily;
                                            }
                                        }

                                        $previous_hourly_rate_daily = $hourly_rate_daily;
                                        // ////////// hours end ///////////////

                                        // ////////// kms start ///////////////
                                        // Find out the charge per km
                                        $km_charge = InvoiceFunctions::get_case_km_charge(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge, 'integration' => $integration, 'jugendamt_id' => $youth_off_id, 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0), 'month' => $month, 'year' => $year]);

                                        $km_charge_for_office_freelancer = $km_charge_for_office_normal = $km_charge_for_office = $km_charge;

                                        $km_charge_daily = InvoiceFunctions::get_case_km_charge_daily(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'km_charge' => $case_details[$j]->km_charge, 'integration' => $integration, 'jugendamt_id' => $youth_off_id, 'jugendamt_km_judge' => (isset($office_details->jugendamt_km_judge) ? $office_details->jugendamt_km_judge : 0), 'month' => $month, 'year' => $year]);
                                        // ////////// kms end ///////////////

                                        // for this one more time we fetch the entries. This is to get the table same as that sued to generate invoice.
                                        $invoice_entries = InvoiceFunctions::get_invoice_entries([
                                            'case_id' => $case_details[$j]->id,
                                            'month_id' => $month_id,
                                            'judge_id' => $youth_off_id,
                                            'join_with_tatig' => 1,
                                            'integration' => $integration,
                                            'replace_hours' => 1,
                                            'invoice_layout_type' => InvoiceFunctions::invoice_layout_type(['jud_id' => $user_entries['case_details'][$case_details[$j]->id]['judge_id'], 'current_date_judge' => $current_date_judge, 'date_2010' => $date_2010]),
                                            'current_date_judge' => $current_date_judge,
                                            'date_nov_2021' => $date_nov_2021,
                                            'hourly_rate_daily' => $hourly_rate_daily,
                                            'km_charge_daily' => $km_charge_daily,
                                            'employee_user_id' => $users[$i]->id,
                                            'permanent_employee_entries' => 1,
                                            'mis_report' => (strtotime($current_date_judge) < (strtotime(date('Y-m-d', mktime(0, 0, 0, CUTOFF_MONTH, CUTOFF_DAY, CUTOFF_YEAR))))) ? 1 : 0,
                                        ]);

                                        // Log::info(print_r($invoice_entries['invoice_table_1_hours'], 1));
                                        // Log::info(print_r($invoice_entries['invoice_table_1_kms'], 1));
                                        // add all billable hours
                                        if (is_array($invoice_entries['invoice_table_1_hours'])) {
                                            $month_addi_percent = isset($invoice_entries['month_addi_percent']) ? $invoice_entries['month_addi_percent'] : 0;
                                            foreach ($invoice_entries['invoice_table_1_hours'] as $k => $v) {
                                                $v = (($v) + ($month_addi_percent));
                                                $case_total += $v * (float) str_replace("'", '', $k);
                                                $case_total_v .= $v.'**'.(float) str_replace("'", '', $k).' + ';
                                            }

                                        }
                                        // add all billable kms
                                        /*if ($show_in_km_entry == 1){
                                            if (is_array($invoice_entries['invoice_table_1_kms'])){
                                                foreach ($invoice_entries['invoice_table_1_kms'] as $k=>$v){
                                                    $case_total += $v *   (float) str_replace("'","",$k);
                                                }
                                            }
                                        }*/
                                        //	return array($case_total,1);

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['hourly_rate'] = $hourly_rate['rate'];
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['hourly_rate_for_case'] = $hourly_rate_for_case['rate'];
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['youth_office_name'] = (isset($office_details->youth_office_name)) ? $office_details->youth_office_name : '';
                                        $user_data[$i + 1]['case_details'][$j + 1]['id'] = $case_details[$j]->id;
                                        $user_data[$i + 1]['case_details'][$j + 1]['name'] = $case_details[$j]->case_name;
                                        $user_data[$i + 1]['case_details'][$j + 1]['multi_judge_id'] = $user_entries['case_details'][$case_details[$j]->id]['multi_judge_id'];

                                        // Log::info("youth : ".$youth_off_id);
                                        // Log::info("youth : ".$user_data[$i+1]['case_details'][$j+1]['name']);
                                        // Log::info($user_entries['total_hrs_each_youth_off']);

                                        // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['monthly_total_hrs'] = (isset($user_entries['total_hrs'][$case_details[$j]->id])) ? $user_entries['total_hrs'][$case_details[$j]->id] : 0;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['monthly_total_hrs'] = (isset($user_entries['total_hrs_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"])) ? $user_entries['total_hrs_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"] : 0;
                                        // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['monthly_billable_hrs'] = ((isset($user_entries['billable_hrs'][$case_details[$j]->id])) ? $user_entries['billable_hrs'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['monthly_billable_hrs'] = ((isset($user_entries['billable_hrs_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"])) ? $user_entries['billable_hrs_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"] : 0);
                                        // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['monthly_non_billable_hrs'] = ((isset($user_entries['nonbillable_hrs'][$case_details[$j]->id])) ? $user_entries['nonbillable_hrs'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['monthly_non_billable_hrs'] = ((isset($user_entries['nonbillable_hrs_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"])) ? $user_entries['nonbillable_hrs_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"] : 0);
                                        // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['entry_case_array_drive'] = (isset($user_entries['drive'][$case_details[$j]->id])) ? $user_entries['drive'][$case_details[$j]->id] : 0;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_drive'] = (isset($user_entries['drive_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"])) ? $user_entries['drive_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"] : 0;
                                        // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['entry_case_array_billable_kms'] = ((isset($user_entries['billable_kms'][$case_details[$j]->id])) ? $user_entries['billable_kms'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_billable_kms'] = ((isset($user_entries['billable_kms_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"])) ? $user_entries['billable_kms_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"] : 0);
                                        // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['entry_case_array_nonbillable_kms'] =((isset($user_entries['nonbillable_kms'][$case_details[$j]->id])) ? $user_entries['nonbillable_kms'][$case_details[$j]->id] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_nonbillable_kms'] = ((isset($user_entries['nonbillable_kms_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"])) ? $user_entries['nonbillable_kms_each_youth_off']["'".$youth_off_id.'-'.$case_details[$j]->id."'"] : 0);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['grand_monthly_total_hrs'] = ($user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['monthly_total_hrs'] + $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_drive']);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['freelancer_team_hrs'] = $user_freelancer_entriehrs;

                                        // total monthly hrs
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['judge_id'] = $user_entries['case_details'][$case_details[$j]->id]['judge_id'];

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total_kms'] = ($user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_billable_kms'] * $km_charge);

                                        // total shown in col K in the export. Here we need a split of hours + daily rate
                                        if ($fester == 1) {
                                            // $user_data[$i+1]['case_details'][$j+1]['other_details'][$y]['case_total'] = $case_total;

                                            // 14-3-23, we are also adding the kms total for each case. to match old reports
                                            if ($office_details->km_selecttick == 1) {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total'] = $case_total + $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total_kms'];
                                            } else {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total'] = $case_total;
                                            }
                                        } else {
                                            // for others we will calculate the and use the daily rate
                                            if ($office_details->km_selecttick == 1) {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total'] = $case_total + $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total_kms'];
                                            } else {
                                                $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total'] = $case_total;
                                            }
                                        }
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['case_total_v'] = $case_total_v;

                                        // Log::info($month);
                                        // Log::info($year);
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['user_sallery'] = self::user_sallery(['user_id' => $users[$i]->id, 'month_id' => $month_id, 'month' => $month, 'year' => $year, 'user_sallery' => $users[$i]->sallery]);

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['km_charge'] = $km_charge;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['km_charge_for_office'] = $km_charge_for_office;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['km_charge_for_office_freelancer'] = $km_charge_for_office_freelancer;
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['km_charge_for_office_normal'] = $km_charge_for_office_normal;

                                        // Find out if kms need to be shown.
                                        $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                                        $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));
                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['show_in_km_entry'] = InvoiceFunctions::show_in_km_entry(['case_id' => $case_details[$j]->id, 'month_id' => $month_id, 'show_in_km_entry' => $case_details[$j]->show_in_km_entry, 'integration' => $integration, 'jugendamt_id' => $user_entries['case_details'][$case_details[$j]->id]['judge_id'], 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);

                                        $laufender_monat += $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['monthly_total_hrs'] + $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_drive'];
                                        $laufender_monat_str .= ' ; '.$user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['monthly_total_hrs'].' + '.$user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['entry_case_array_drive'];

                                        // we noticed KUG hrs are not added to $laufender_monat. but when calculating base hours its added

                                        $user_data[$i + 1]['case_details'][$j + 1]['other_details'][$y]['km_selecttick'] = $office_details->km_selecttick;

                                    }

                                    $y++;
                                }
                            }

                        }
                    } else {
                        // Log::info($month);
                        // Log::info($year);
                        $user_data[$i + 1]['case_details'][1]['name'] = '';
                        $user_data[$i + 1]['case_details'][1]['other_details'] = null;
                        $user_data[$i + 1]['case_details'][1]['other_noncase_details']['freelancer_team_hrs'] = $user_freelancer_entriehrs;
                        $user_data[$i + 1]['case_details'][1]['multi_judge_id'][] = 0;
                    }

                    // monatsstd: means hours the user was supposed to work for - laufender_monat means hours he actually worked.
                    $monthly_total_hrs = $monatsstd + $laufender_monat;

                    $user_data[$i + 1]['actual_laufender_monat'] = $laufender_monat;
                    $user_data[$i + 1]['laufender_monat'] = $monthly_total_hrs;
                    $user_data[$i + 1]['laufender_monat_str'] = $laufender_monat_str;
                    // Unterstunden = undertime, Überstunden = overtime. check wiki for documentation
                    $user_data[$i + 1]['laufender_monat_label'] = (($monthly_total_hrs > 0) ? 'Überstunden laufender Monat' : 'Unterstunden laufender Monat');
                    $user_data[$i + 1]['base_hours'] = $base_hours; // base hours

                    if ($use_old_base_hrs == 1) {
                        // if we have used old db base hrs, lets check if base hrs for that month are present
                        if ($base_hours == 0) {
                            $user_data[$i + 1]['base_hours_minus_diff'] = $base_hours; // so if the current month=0 in db, it will be 0 here
                        } else {
                            /*if ((isset($params['previous_month_total'])) && (isset($params['previous_month_total'][$prev_mt][$prev_yr][$users[$i]->id])) ){
                                $user_data[$i+1]['base_hours_minus_diff'] =  $params['previous_month_total'][$prev_mt][$prev_yr][$users[$i]->id] + $monthly_total_hrs;
                            }else{
                                // this cond is not tested
                                $user_data[$i+1]['base_hours_minus_diff'] =  $base_hours + $monthly_total_hrs; //(($fester == 2) && ($cached == 1)) ? $base_hours : ($base_hours + $monthly_total_hrs);
                            }*/
                            $user_data[$i + 1]['base_hours_minus_diff'] = $base_hours + $monthly_total_hrs;

                        }
                    } elseif ($use_old_base_hrs == 2) {
                        $user_data[$i + 1]['base_hours_minus_diff'] = $base_hours; // use base hrs as it is
                    } else {
                        if ((isset($params['previous_month_total'])) && (isset($params['previous_month_total'][$prev_mt][$prev_yr][$users[$i]->id]))) {
                            $base_hours = $params['previous_month_total'][$prev_mt][$prev_yr][$users[$i]->id];
                        }
                        $user_data[$i + 1]['base_hours_minus_diff'] = $base_hours + $monthly_total_hrs;
                    }

                    $user_data[$i + 1]['base_hours_minus_diff_label'] = (($user_data[$i + 1]['base_hours_minus_diff'] > 0) ? 'Überstunden gesamt' : 'Unterstunden gesamt');

                    // Alana user: year holidays 37.5 (28 (current) + 7 (prev) + 2.50 (prev)) - used leaves of this year 11
                    [$leaves_requested, $o] = self::total_leaves_of_user(['month' => 0, 'year' => $year, 'user_id' => $users[$i]->id, 'monthly_holidays' => $month_data_all['holidays']]);
                    // Log::info($month_data_all['holidays']);
                    // Log::info("leaves_requested".$leaves_requested);
                    $leaves_overdays = self::total_overdays_of_user(['month' => 0, 'year' => $year, 'user_id' => $users[$i]->id]);

                    // Log::info("leaves_overdays".$leaves_overdays);
                    $user_yearly_holidays_available = self::user_yearly_holidays_available(['user_id' => $users[$i]->id, 'month' => 0, 'year' => $year]);
                    // Log::info("user_yearly_holidays_available".$user_yearly_holidays_available);
                    $user_data[$i + 1]['holidays_left'] = self::user_yearly_holidays_available(['user_id' => $users[$i]->id, 'month' => 0, 'year' => $year]) - ($leaves_requested - $leaves_overdays);

                }

            }
        }

        return [$user_data, $month_data, $user_limited_admin_rights];
    }

    public static function total_overdays_of_user($params)
    {
        $Query = DB::table('holiday_req')->join('users', 'users.id', '=', 'holiday_req.user_id')->where([['holiday_req.status', '=', 1], ['holiday_req.type', '=', 0]]);
        $year = trim($params['year']);
        if ($year > 0) {
            $Query->where(function ($query) use ($year) {
                $query->where(DB::raw('YEAR(from_date)'), '=', $year)->orWhere(DB::raw('YEAR(to_date)'), '=', $year);
            });
            // $Query->where( DB::raw('YEAR(from_date)'),'=',$request['year']);
        }
        $user_id = trim($params['user_id']);
        if ($user_id > 0) {
            $Query->where('holiday_req.user_id', '=', $user_id);
        }
        $Query->selectRaw('holiday_req.*');
        $holiday_data = $Query->get();
        $total_overdays = 0;
        foreach ($holiday_data as $k1 => $data) {
            if ($data->over_days > 0) {
                $total_overdays += $data->over_days;
            }
        }

        return $total_overdays;
    }

    /**
     * Function to calulate the working days of month
     */
    public static function calc_working_days_of_month($params)
    {
        $total_days = date('t', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $curMY = date('Y-m', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $all_month_days = [];

        // lets remove the weekends
        $count_sat_sun = 0;
        for ($i = 1; $i <= $total_days; $i++) {
            if (date('w', mktime(0, 0, 0, $params['month'], $i, $params['year'])) == 0 || date('w', mktime(0, 0, 0, $params['month'], $i, $params['year'])) == 6) {
                $count_sat_sun++;
            } else {
                // in the array we only push the dates except sat and sundays
                $all_month_days[date('Y-m-d', mktime(0, 0, 0, $params['month'], $i, $params['year']))] = date('Y-m-d', mktime(0, 0, 0, $params['month'], $i, $params['year']));
            }
        }
        $total_days = $total_days - $count_sat_sun;

        // lets remove the holidays
        $holidays = 0;
        $Query = DB::table('bank_holiday as h');
        $Query->select('id', 'half_day', 'holiday', DB::raw("DATE_FORMAT(holiday, '".$curMY."-%d') as hday"));
        $Query->whereRaw(" (((DATE_FORMAT(holiday, '%m')=?) and yearly='1') or (DATE_FORMAT(holiday, '%m-%Y')=?)) and DATE_FORMAT(DATE_FORMAT(holiday, '".$params['year'].'-'.$params['month']."-%d'), '%w') not in(0,6)  and h.status=1 ", [$params['month'], $params['month'].'-'.$params['year']]);
        $holiday_data = $Query->get();
        $monthly_holidays = [];

        if ((isset($holiday_data)) && (is_object($holiday_data)) && (count($holiday_data) > 0)) {
            for ($i = 0; $i < count($holiday_data); $i++) {

                $half_day_calc = 0;
                if ($holiday_data[$i]->half_day != 1) {
                    $half_day_calc = 1;
                } else {
                    $half_day_calc = 0.5;
                }
                $monthly_holidays[$holiday_data[$i]->hday] = $half_day_calc;

                // we remove the bank hoplidays from the array of all dates for a given month
                if (isset($all_month_days[$holiday_data[$i]->hday])) {
                    unset($all_month_days[$holiday_data[$i]->hday]);
                }
                $holidays += $half_day_calc;
            }
        }

        $monthly_holidays_cnt = collect($monthly_holidays)->sum();
        $total_days = $total_days - $monthly_holidays_cnt;

        // return back total number of working days
        return [$total_days, $monthly_holidays, $all_month_days];
    }

    /**
     * Function to get the number of working days for a given month
     */
    public static function working_days_of_month($params)
    {

        $params['year'] = (! $params['year']) ? date('Y') : $params['year'];
        $total_days = 0;
        $monthly_holidays = [];
        $all_month_days = [];

        // if the month is not selected and only year is passed we need to fetch for entire year
        if ($params['month'] == 0) {
            // lets get total for all months in the year
            for ($i = 1; $i <= 12; $i++) {
                $params['month'] = Str::padLeft((int) $i, 2, '0');
                [$tmp_total_days, $tmp_monthly_holidays] = self::calc_working_days_of_month($params);
                $total_days += $tmp_total_days;
                $monthly_holidays = array_merge($monthly_holidays, $tmp_monthly_holidays);

            }
        } else {
            $params['month'] = (! $params['month']) ? 1 : $params['month'];
            $params['month'] = Str::padLeft((int) $params['month'], 2, '0');
            [$total_days, $monthly_holidays, $all_month_days] = self::calc_working_days_of_month($params);
        }

        return [$total_days, $monthly_holidays, $all_month_days];

    }

    /**
     * Function to calculate the working days of user for specific month
     * There is also an option here to ignore sickleaves. This is used in MIS when calculating holidays left of the user
     * find_leaves_dt_range - 0, 1- this is when we are calculating for dt ranges. specially when different hrs are added in users module
     * start_date, if find_leaves_dt_range = 1, then this is passed YYYY-MM-DD
     * end_date, if find_leaves_dt_range = 1, then this is passed YYYY-MM-DD
     */
    public static function calc_leaves_of_user($params)
    {
        $curMnt = $params['month'];
        $curYre = $params['year'];

        $include_sick_leaves = ((isset($params['include_sick_leaves'])) && ($params['include_sick_leaves'] == 1)) ? 1 : 0;

        /*if ((isset($params['find_leaves_dt_range'])) && ($params['find_leaves_dt_range'] == 1) && ($params['start_date']) && ($params['end_date'])){

            //$holiday_request = DB::table('holiday_req as h')->where('user_id',$params['user_id'])->where('approved',1)->where('status',1)->whereRaw("  from_date >= ? and to_date <= ? ",[$params['start_date'],$params['end_date']])->selectRaw("`from_date` as frmDate,`first_half` as fHalf, `last_half` as lHalf,`to_date` as toDate,`over_days`, 'hi' as test");
            $holiday_request = DB::table('holiday_req as h')->where('user_id',$params['user_id'])->where('approved',1)->where('status',1)->whereRaw("( (from_date between (cast(? as DATE)) and (cast(? as DATE))) or (to_date between (cast(? as DATE)) and (cast(? as DATE))) )", [$params['start_date'], $params['end_date'],$params['start_date'], $params['end_date']])->selectRaw("`from_date` as frmDate,`first_half` as fHalf, `last_half` as lHalf,`to_date` as toDate,`over_days`");


            if ($include_sick_leaves == 1){
                $sickday_req = DB::table('sickday_req as h')->where('user_id',$params['user_id'])->where('approved',1)->where('status',1)->whereRaw("( (from_date between (cast(? as DATE)) and (cast(? as DATE))) or (to_date between (cast(? as DATE)) and (cast(? as DATE))) )", [$params['start_date'], $params['end_date'],$params['start_date'], $params['end_date']])->selectRaw("`from_date` as frmDate,`first_half` as fHalf, `last_half` as lHalf,`to_date` as toDate,'0' as over_days");

                $leaves_requested = $holiday_request->union($sickday_req)->get();
            }else{
                $leaves_requested = $holiday_request->get();
            }

        }else{*/

        $curMY = date('Y-m', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $stDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
        $edDate = date('Y-m-t', mktime(0, 0, 0, $params['month'], 1, $params['year']));

        $holiday_request = DB::table('holiday_req as h')->where('user_id', $params['user_id'])->whereRaw(" ( (DATE_FORMAT( from_date, '%Y-%m' ) = ?) OR (DATE_FORMAT( to_date, '%Y-%m' ) = ?) OR (cast(? as DATE) between from_date and to_date) OR (cast(? as DATE) between from_date and to_date) )  ", [$curMY, $curMY, $stDate, $edDate])->where('approved', 1)->where('status', 1)->selectRaw("if (date_format(from_date,'%c')=?, from_date, ?) as frmDate, if(date_format(from_date,'%c')=?, first_half, 0) as fHalf, if(date_format(to_date,'%c')=?, last_half, 0) as lHalf, if (date_format(to_date,'%c')=?, to_date, ?) as toDate, over_days", [$curMnt, $stDate, $curMnt, $curMnt, $curMnt, $edDate]);

        if ($include_sick_leaves == 1) {
            $sickday_req = DB::table('sickday_req as h')->where('user_id', $params['user_id'])->whereRaw(" ( (DATE_FORMAT( from_date, '%Y-%m' ) = ?) OR (DATE_FORMAT( to_date, '%Y-%m' ) = ?) OR (cast(? as DATE) between from_date and to_date) OR (cast(? as DATE) between from_date and to_date) ) ", [$curMY, $curMY, $stDate, $edDate])->where('approved', 1)->where('status', 1)->selectRaw(" if (date_format(from_date,'%c')=?, from_date, ?) as frmDate, if(date_format(from_date,'%c')= ?, first_half, 0) as fHalf, if(date_format(to_date,'%c')=? , last_half, 0) as lHalf, if (date_format(to_date,'%c')=?, to_date, ?) as toDate, '0' as over_days", [$curMnt, $stDate, $curMnt, $curMnt, $curMnt, $edDate]);

            $leaves_requested = $holiday_request->union($sickday_req)->get();
        } else {
            $leaves_requested = $holiday_request->get();
        }
        /* } */

        $Query = DB::table('user_monthly_deta as u');
        $Query->where('user_id', $params['user_id']);
        $Query->where('for_task', 1);
        $Query->select('date_till', 'week_hours_user');
        $Query->orderBy('date_till', 'ASC');
        $user_contract_start_dt_rec = $Query->first();
        $user_contract_start_dt = '';
        if ((is_object($user_contract_start_dt_rec)) && (isset($user_contract_start_dt_rec->date_till))) {
            $user_contract_start_dt = $user_contract_start_dt_rec->date_till;
        }

        $days_count = $total_overdays = $total_leaves = 0;
        $leaveDays = null;
        $overDays = null;

        if ((is_object($leaves_requested)) && (count($leaves_requested))) {
            foreach ($leaves_requested as $leave) {
                $xy = strtotime($leave->toDate);
                $xi = strtotime($leave->frmDate);
                $fHalf = $leave->fHalf;
                $lHalf = $leave->lHalf;
                while ($xi <= $xy) {
                    $leaveDate = date('Y-m-d', $xi);
                    // Log::info("leave dt considered : ".$leaveDate);
                    if ((isset($params['find_leaves_dt_range'])) && ($params['find_leaves_dt_range'] == 1) && ($params['start_date']) && ($params['end_date'])) {
                        if ((strtotime($leaveDate) >= strtotime($params['start_date'])) && (strtotime($leaveDate) <= strtotime($params['end_date']))) {
                            // we need to consider this date
                        } else {
                            $xi = strtotime('+1 day', $xi);

                            continue;
                        }
                    }

                    // here we also need to check if the leave date we got is less than the contract start date
                    // Log::info("contrct start dt : ".$user_contract_start_dt ." == ".$leaveDate);
                    if ($user_contract_start_dt != '') {
                        if (strtotime($leaveDate) < strtotime($user_contract_start_dt)) {
                            // we ignore this leave as its befoe the contract started
                            $xi = strtotime('+1 day', $xi);

                            continue;
                        }
                    }

                    if ((is_array($params['monthly_holidays'])) && (isset($params['monthly_holidays'][$leaveDate]))) {
                        if ($params['monthly_holidays'][$leaveDate] == 1) {
                            // we leave out the public holidays
                        } elseif ($params['monthly_holidays'][$leaveDate] == 0.5) {
                            $leaveDays[$leaveDate] = 0.5;
                        }

                    } elseif (in_array(date('w', strtotime($leaveDate)), [0, 6])) {
                        // we leave out sat and sun
                    } else {
                        if ($fHalf == 1 && $lHalf == 0) {
                            $leaveDays[$leaveDate] = 0.5;
                        } elseif ($lHalf == 1 && $fHalf == 0) {
                            $leaveDays[$leaveDate] = 0.5;
                        } else {
                            $leaveDays[$leaveDate] = 1;
                        }
                    }
                    // If there is any over time added those days also add up for extra leaves.
                    if (($leave->over_days > 0) && (! in_array(date('w', strtotime($leaveDate)), [0, 6]))) {
                        // we remove sat suns as well

                        if ((is_array($params['monthly_holidays'])) && (isset($params['monthly_holidays'][$leaveDate]))) {
                            if ($params['monthly_holidays'][$leaveDate] == 1) {
                                // we leave out the public holidays
                            } elseif ($params['monthly_holidays'][$leaveDate] == 0.5) {
                                $overDays[$leaveDate] = 0.5;
                            } else {
                                $overDays[$leaveDate] = 1;
                            }
                        } else {
                            $overDays[$leaveDate] = 1;
                        }
                    }
                    $fHalf = 0;
                    $lHalf = 0;

                    $xi = strtotime('+1 day', $xi);
                }
            }
        }

        // we remove the overdays (overtime)
        if (is_array($overDays)) {
            foreach ($overDays as $dt => $v) {
                if (isset($params['monthly_holidays'][$dt])) {
                    $overDays[$dt] -= $params['monthly_holidays'][$dt];
                }
            }
        }

        if (is_array($leaveDays)) {
            // Log::info($leaveDays);
            foreach ($leaveDays as $leave_cnt) {
                $total_leaves += $leave_cnt;
            }
        }

        if (is_array($overDays)) {
            $total_overdays = count($overDays);
        }

        return [$total_leaves, $total_overdays];

    }

    /**
     * Function to get the number of working days for a user in a given month / year
     */
    public static function working_days_of_user($params)
    {
        $params['month'] = (int) $params['month'];
        $params['year'] = (int) $params['year'];
        $return_date_ranges_mod = ((isset($params['return_date_ranges_mod'])) && ($params['return_date_ranges_mod'] == 1)) ? 1 : 0;

        // Log::info("FUNC: return_date_ranges_mod: ".$params['return_date_ranges_mod']."==".$return_date_ranges_mod);

        $days_count = 0;
        [$total_leaves, $total_overdays] = self::total_leaves_of_user($params);

        $consider_only_days_from_user_start_dt = 0;

        $all_month_days_mod = [];
        $date_ranges_mod = [];

        if ((isset($params['all_month_days'])) && (is_array($params['all_month_days']))) {
            // lets check and log the days here
            // Log::info("FUNC: working_days_of_user: ".print_r($params['all_month_days'],1));

            $monthStartDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));
            $monthEndDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

            $Query = DB::table('user_monthly_deta as u');
            $Query->where('user_id', $params['user_id']);
            $Query->where('for_task', 1);
            $Query->select('date_till', 'week_hours_user');
            $Query->orderBy('date_till', 'ASC');
            $Query->where('u.date_till', '>=', $monthStartDate); // we only consider dates which fall in that month
            $Query->where('u.date_till', '<=', $monthEndDate);
            $user = $Query->get();

            // find the last date of the month

            // Log::info("Month start: ".$monthStartDate);
            // Log::info("Month end: ".$monthEndDate);
            // Log::info("no_days".print_r($user,1));

            // if there exists anotehr record within same month we need to calculate days for each range
            $date_ranges = [];
            $date_ranges_hrs = [];

            if (is_object($user)) {
                foreach ($user as $user_data) {
                    if ($user_data->date_till != '') {

                        if ($user_data->date_till != $monthStartDate && ! in_array($monthStartDate, $date_ranges)) {
                            $Query = DB::table('user_monthly_deta as u');
                            $Query->where('user_id', $params['user_id']);
                            $Query->where('for_task', 1);
                            $Query->select('date_till', 'week_hours_user');
                            $Query->where('u.date_till', '<=', $monthStartDate);
                            $Query->orderBy('date_till', 'DESC');
                            $user_desc = $Query->first();
                            if (is_object($user)) {
                                $date_ranges[] = $monthStartDate;
                                $date_ranges_hrs[] = $user_desc->week_hours_user;
                            }
                        }

                        $date_ranges[] = $user_data->date_till;
                        $date_ranges_hrs[] = $user_data->week_hours_user;
                    }
                }

                if ((is_array($date_ranges)) && (count($date_ranges) > 0)) {

                    $counter = 0;
                    // since we enter only single date, we need to build date ranges. e.g. we have two dates 8.7.22 and 25.7.22
                    // date ranges will be 8.7.22 - 24.7.22 and 25.7.22 to 31.7.22
                    if ((is_array($date_ranges)) && (count($date_ranges) > 0)) {
                        foreach ($date_ranges as $k => $date_range) {
                            if ($counter > 0) {
                                $previous_day = date('Y-m-d', strtotime('-1 day', strtotime($date_range)));
                                $date_ranges_mod[$counter - 1]['end'] = $previous_day;
                                // Log::info("previous_day".$previous_day);
                            }
                            $date_ranges_mod[$counter]['start'] = $date_range;
                            $date_ranges_mod[$counter]['hrs'] = $date_ranges_hrs[$k]; // we also need to store these hours to show it in report for each date range
                            $counter++;
                        }
                        $date_ranges_mod[$counter - 1]['end'] = $monthEndDate;
                        // Log::info("date_ranges_mod".print_r($date_ranges_mod,1));
                    }

                    // for each date range that we created, we need to check if the month dates falls in that range
                    // else not consider
                    $each_dt_range_count_days = 0;
                    $final_total_leaves_dt_range = 0;
                    $final_total_overdays_dt_range = 0;

                    if ((is_array($date_ranges_mod)) && (count($date_ranges_mod) > 0)) {
                        foreach ($date_ranges_mod as $key => $date_range) {

                            $params['find_leaves_dt_range'] = 1;
                            $params['start_date'] = $date_range['start'];
                            $params['end_date'] = $date_range['end'];

                            [$total_leaves_dt_range, $total_overdays_dt_range] = self::total_leaves_of_user($params);

                            $each_dt_range_count_days = 0;
                            // loop through each month date (excludes weekdays and holidays already)
                            foreach ($params['all_month_days'] as $dt) {
                                if ((strtotime($dt) >= strtotime($date_range['start'])) && (strtotime($dt) <= strtotime($date_range['end']))) {
                                    $all_month_days[$dt] = $dt;
                                    $consider_only_days_from_user_start_dt++;
                                    $each_dt_range_count_days++;
                                }
                            }

                            $date_ranges_mod[$key]['tot_days'] = $each_dt_range_count_days - ($total_leaves_dt_range ? $total_leaves_dt_range : 0) + $total_overdays_dt_range;
                            $final_total_leaves_dt_range += $total_leaves_dt_range;
                            $final_total_overdays_dt_range += $total_overdays;

                            // $d = round((strtotime($date_range['end']) - strtotime($date_range['start'])) / (60 * 60 * 24));
                            // $consider_only_days_from_user_start_dt += $d;
                            // Log::info("strtotime 1".$date_range['end']."==".$date_range['start']."==d: ".$d);
                        }
                    }
                    // Log::info($consider_only_days_from_user_start_dt ."-". $final_total_leaves_dt_range ."+". $final_total_overdays_dt_range);
                    $days_count = $consider_only_days_from_user_start_dt - $final_total_leaves_dt_range + $final_total_overdays_dt_range;
                    // $days_count = $consider_only_days_from_user_start_dt - $total_leaves + $total_overdays;
                } else {
                    $days_count = $params['month_working_days'] - $total_leaves + $total_overdays;
                    // Log::info("Pass 1a: ".$days_count."=".$params['month_working_days']."-".$total_leaves."+".$total_overdays);
                    // Log::info("date_ranges: ".print_r($date_ranges,1));
                }

            } else {
                $days_count = $params['month_working_days'] - $total_leaves + $total_overdays;
                // Log::info("Pass 2: ".$days_count);
            }

            // Log::info("consider_only_days_from_user_start_dt: ".$consider_only_days_from_user_start_dt."==".$total_leaves."==".$total_overdays);

            // Log::info("days_count".$days_count);
        } else {
            $days_count = $params['month_working_days'] - $total_leaves + $total_overdays;
            // Log::info("Pass 3: ".$days_count);
        }

        if ($return_date_ranges_mod == 1) {
            return [$days_count, $date_ranges_mod];
        } else {
            return $days_count;
        }

    }

    /**
     * Function to get the number of working days for a user in a given month / year
     * user_id
     * month
     * year
     * monthly_holidays
     * find_leaves_dt_range - 0, 1- this is when we are calculating for dt ranges. specially when different hrs are added in users module
     * start_date, if find_leaves_dt_range = 1, then this is passed YYYY-MM-DD
     * end_date, if find_leaves_dt_range = 1, then this is passed YYYY-MM-DD
     */
    public static function total_leaves_of_user($params)
    {
        $params['month'] = (int) $params['month'];
        $params['year'] = (int) $params['year'];

        // if the month is passed as 0

        $total_leaves = 0;
        $total_overdays = 0;

        if ($params['month'] == 0) {
            for ($i = 1; $i <= 12; $i++) {
                $params['month'] = $i;
                [$tmp_total_leaves, $tmp_total_overdays] = self::calc_leaves_of_user($params);
                $total_leaves += $tmp_total_leaves;
                $total_overdays += $tmp_total_overdays;
            }

        } else {

            [$total_leaves, $total_overdays] = self::calc_leaves_of_user($params);

        }

        return [$total_leaves, $total_overdays];
    }

    /**
     * Function to return the yearly available holidays. Including the previous years unused holidays
     * user_id
     * year
     * month for which report is generated
     * cron flag -> if this is set as 1 we will not add the previous balance of holidays.
     */
    public static function user_yearly_holidays_available($params)
    {
        if ($params['month'] == 0) {
            $params['month'] = 12;
        }
        $curMY = date('Y-m-t', mktime(0, 0, 0, $params['month'], 1, $params['year']));

        $yearly_holidays_1 = DB::table('user_monthly_deta')->where('user_id', $params['user_id'])->where('for_task', 2)->whereRaw("DATE_FORMAT(date_till,'%Y') <= ? and date_till <= ?", [$params['year'], $curMY])->select('year_holiday_user AS tothol', 'date_till AS dt');

        $yearly_holidays_2 = DB::table('users')->where('id', $params['user_id'])->whereRaw("DATE_FORMAT(user_start_date_show,'%Y') <= ? and user_start_date_show <= ?", [$params['year'], $curMY])->select('user_start_holiday AS tothol', 'user_start_date_show AS dt');

        $yearly_holidays = $yearly_holidays_1->union($yearly_holidays_2)->orderBy('dt', 'DESC')->first();

        $tot_yearly_holidays = 0;
        // these are assigned holidays in admin module
        if ((is_object($yearly_holidays)) && (isset($yearly_holidays->tothol))) {
            $tot_yearly_holidays += (float) $yearly_holidays->tothol;
        }

        // Now lets find out any unused holidays from previous year
        if ((isset($params['cron'])) && ($params['cron'] == 1)) {
            // we will not add the backup holidays
        } else {
            $prev_year_holidays = DB::table('user_back_up_holidays')->where('user_id', $params['user_id'])->whereRaw("DATE_FORMAT(date,'%Y') < ? and date <= ?", [$params['year'], $curMY])->selectRaw('SUM(holiday_left) as holiday_left')->orderBy('date', 'DESC')->first();
            if ((is_object($prev_year_holidays)) && (isset($prev_year_holidays->holiday_left))) {
                $tot_yearly_holidays += (float) $prev_year_holidays->holiday_left;
            }
        }

        return $tot_yearly_holidays;
    }

    /**
     * Function to get the sallery of the user
     * user id
     * month
     */
    public static function user_sallery($params)
    {
        // get historic data
        // Log::info($params);
        $Query = DB::table('monthly_sallery as m');
        $Query->where('user_id', $params['user_id']);
        $Query->where('month_id', $params['month_id']);
        $Query->select('sallery');
        $user_sallery = $Query->first();
        if ((is_object($user_sallery)) && ($user_sallery->sallery) && (! empty($user_sallery->sallery))) {
            // Log::info(1);
            return str_replace(',', '.', $user_sallery->sallery);
        } elseif (! empty($params['user_sallery']) != '') {
            // Log::info(2);
            return str_replace(',', '.', $params['user_sallery']);
        } else {
            $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
            // Log::info($edDate);
            $Query = Db::table('rates');
            $Query->where('main_id', $params['user_id']);
            $Query->where('rate_for', 2); // 2 - User
            $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
            $Query->orderBy('valid_from', 'DESC');
            $Query->select('rate_val');
            $user_rates = $Query->first();
            if ((is_object($user_rates)) && ($user_rates->rate_val != '') && ((float) $user_rates->rate_val > 0)) {
                // Log::info(4);
                return $user_sallery = $user_rates->rate_val;
            } else {
                // Log::info(5);
                return 0;
            }
        }

        return 0;
    }

    /**
     * User weke hours
     */
    public static function user_week_hours($params)
    {
        $params['month'] = (int) $params['month'];
        $params['year'] = (int) $params['year'];
        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $Query = DB::table('user_monthly_deta as u');
        $Query->where('user_id', $params['user_id']);
        $Query->where('for_task', 1);
        $Query->where('u.date_till', '<=', $edDate);
        $Query->select('week_hours_user');
        $Query->orderBy('date_till', 'DESC');
        $user = $Query->first();
        if ((is_object($user)) && ($user->week_hours_user) && ($user->week_hours_user > 0)) {
            return str_replace(',', '.', $user->week_hours_user);
        }

        return 0;
    }

    /***
     * Freelancer KUG hours
     */

    public static function freelancers_kug_hours($params)
    {
        if (($params['user_id'] > 0) && ($params['month_id'] != '')) {
            $Query = DB::table('kug as k');
            $Query->where('k.user_id', $params['user_id']);
            $Query->where('k.month_year', $params['month_id']);
            $Query->select('k.hours');
            $user_hours = $Query->get();
            $total = 0;
            if ((is_object($user_hours)) && (count($user_hours))) {
                foreach ($user_hours as $user_hour) {
                    $total += (float) str_replace(',', '.', $user_hour->hours);
                }
            }

            return $total;
        }

        return 0;
    }
}
