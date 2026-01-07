<?php

namespace App\Http\Controllers;

// use Illuminate\Http\Request;
use App\CustomClass\InvoiceFunctions;
use App\CustomClass\MISFunctions;
use App\Helpers\AdminHelper;
use App\Models\CaseMonthJudge;
use App\Models\CronMonthyear;
use App\Models\Entrie;
use App\Models\HolidayReq;
use App\Models\HtPassword;
use App\Models\MonthClosed;
use App\Models\MonthClosedIntegration;
use App\Models\MonthlyCaseIgnorekunde;
use App\Models\MonthlyCaseKm;
use App\Models\MonthlyJudgement;
use App\Models\MonthlyKmJudge;
use App\Models\MonthlySallery;
use App\Models\MonthsAltrates;
use App\Models\MonthyJudgeKmselect;
use App\Models\User;
use App\Models\UserBackUpHolidays;
use App\Notifications\CronCheckHtpass;
use App\Notifications\CronHoursNotSetMail;
use App\Notifications\CronMonthlyMissingHoursMail;
use App\Notifications\CronReminderProfAssesMail;
use App\Notifications\CronWeekMissingDataMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Log;

class CronsController extends Controller
{
    /** satz_cron
     * monthly_judgement: inserts satz value from youth office
     * Runs first day of every month.
     * If you run in current month it will insert values for previous month.
     */
    public function satz_cron()
    {
        set_time_limit(0);

        $previous_month_val = date('Y-m', mktime(0, 0, 0, date('m') - 1, 1, date('Y')));
        $date_parts = explode('-', $previous_month_val);
        $month = $date_parts[1];
        $year = $date_parts[0];
        $month_label = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;

        $Query = DB::table('jugendamt as j');
        $data = $Query->select('id', 'satz')->get();

        if (is_object($data)) {
            foreach ($data as $item) {
                $field_array['month'] = $month_label;
                $field_array['judg_id'] = $item->id;
                $field_array['month_id'] = $month.'-'.$year;
                $field_array['satz'] = $item->satz;
                MonthlyJudgement::create($field_array);
            }
        }

        echo 'Cron ran sucecssfully';

    }

    /**
     * month_closed: Inserts a record for current month.
     * Runs first day of every month.
     * This also inserts into another refugee month closed table in old system. But in new one we have not done it yet as the refugee modules are not added.
     */
    public function set_months_cron()
    {
        set_time_limit(0);

        $current_month = __('months.format_1.'.Str::padLeft(date('m'), 2, '0')).' '.date('Y');

        $field_array['month'] = $current_month;
        $field_array['month_id'] = Str::padLeft(date('m'), 2, '0').'-'.date('Y');
        MonthClosed::create($field_array);

        echo 'Cron ran successfully';

    }

    /**
     * month_closed_integration: Inserts a record for current month.
     * Runs first day of every month.
     */
    public function set_months_integration_cron()
    {
        set_time_limit(0);

        $current_month = __('months.format_1.'.Str::padLeft(date('m'), 2, '0')).' '.date('Y');

        $field_array['month'] = $current_month;
        $field_array['month_id'] = Str::padLeft(date('m'), 2, '0').'-'.date('Y');
        MonthClosedIntegration::create($field_array);

        echo 'Cron ran successfully';

    }

    /**
     * monthly_sallery: Inserts a record for previous month by picking values from users table.
     * Runs first day of every month.
     */
    public function sallery_cron()
    {
        set_time_limit(0);

        $previous_month_val = date('Y-m', mktime(0, 0, 0, date('m') - 1, 1, date('Y')));
        $date_parts = explode('-', $previous_month_val);
        $month = $date_parts[1];
        $year = $date_parts[0];
        $month_label = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;

        $Query = DB::table('users as u');
        $data = $Query->select('id', 'sallery', 'satz')->get();

        if (is_object($data)) {
            foreach ($data as $item) {
                $field_array['user_id'] = $item->id;
                $field_array['month'] = $month_label;
                $field_array['sallery'] = ($item->sallery > 0) ? $item->sallery : 0;
                $field_array['satz'] = ($item->satz != '') ? $item->satz : '';
                $field_array['month_id'] = $month.'-'.$year;
                MonthlySallery::create($field_array);
            }
        }
        echo 'Cron ran successfully';
    }

    /**
     * If any fields are missing in cases table an email is sent to the social worker asigned or to Lars
     * Mails get sent to Lars and CC to user Susanne Morgenthum susanne.morgenthum@mobam.de
     */
    public function week_missing_cron()
    {
        set_time_limit(0);

        $Query = DB::table('stammdaten as s');
        $data = $Query->whereRaw("case_name !=''  and status!='Eingestellt'")->select('id', 'case_name', 'address', 'social_worker_id', 'plz', 'postcode', 'km_entry', 'variable_id', 'jugendamt_id', 'asd', 'co_worker_id', 'co_worker_hide', 'co_worker_id2', 'co_worker2_hide', 'status', 'sachkosten', 'sachkosten_hide', 'advice1', 'advice1_hide', 'advice3', 'advice3_hide', 'admin_id', 'advice2', 'advice2_hide', 'km_hide')->get();
        if (is_object($data)) {

            foreach ($data as $item) {

                $message = '';

                $mab_data = DB::table('mab_monthly_deta as m')->where('m.user_id', $item->id)->select('id')->orderBy('m.date_from', 'desc')->first();

                $judge_data = DB::table('mab_monthly_deta as m')->where('m.user_id', $item->id)->select('id')->orderBy('m.date_from', 'desc')->first();

                // check if the address is blank
                if ($item->address == '') {
                    $message .= "Adresse\r\n";
                }

                if ($item->plz == '') {
                    $message .= "PLZ\r\n";
                }

                if ($item->postcode == '') {
                    $message .= "Ort\r\n";
                }

                if (($item->km_entry == '') && (! $item->km_entry) && ($item->km_hide != 1)) {
                    $message .= "KM\r\n";
                }

                if ((($item->variable_id == '') || ($item->variable_id == 0)) && (! is_object($mab_data))) {
                    $message .= "Maßnahme\r\n";
                }

                if ((($item->jugendamt_id == '') || ($item->jugendamt_id == 0)) && (! is_object($judge_data))) {
                    $message .= "Jugendamt\r\n";
                }

                if ((($item->asd == '') || ($item->asd == 0)) && (! is_object($judge_data))) {
                    $message .= "ASD\r\n";
                }

                if (($item->social_worker_id == '') || ($item->social_worker_id == 0)) {
                    $message .= "Betreuer\r\n";
                }
                if ((($item->co_worker_id == '') || ($item->co_worker_id == 0)) && (! $item->co_worker_hide)) {
                    $message .= "Co-Betreuer\r\n";
                }
                if ((($item->co_worker_id2 == '') || ($item->co_worker_id2 == 0)) && (! $item->co_worker2_hide)) {
                    $message .= "Co-Betreuer\r\n";
                }
                if ((($item->admin_id == '') || ($item->admin_id == 0))) {
                    $message .= "Fallbegleitung\r\n";
                }
                if ((($item->status == '') || ($item->status == 0))) {
                    $message .= "Status\r\n";
                }
                if ((($item->sachkosten == '') || ($item->sachkosten == 0)) && (! $item->sachkosten_hide)) {
                    $message .= "Sachkosten\r\n";
                }
                if ((($item->advice1 == '0000-00-00') || ($item->advice1 == 0)) && (! $item->advice1_hide)) {
                    $message .= "Fall eingebracht am\r\n";
                }
                if ((($item->advice2 == '0000-00-00') || ($item->advice2 == 0)) && (! $item->advice2_hide)) {
                    $message .= "Fallbegleitungsgespräch geführt am\r\n";
                }
                if ((($item->advice3 == '0000-00-00') || ($item->advice3 == 0)) && (! $item->advice3_hide)) {
                    $message .= "Supervision: Fall eingebracht am\r\n";
                }
                if ($message != '') {
                    // greeting line
                    /*if ($item->social_worker_id > 0){
                        $user = User::where('id', $item->social_worker_id)->select("first_name", "last_name", "email")->first();
                        if ((is_object($user)) && ($user->first_name != '')){
                            $greeting_line = "Hello ".$user->first_name.",";
                        }else{
                            $user = User::where('id', 63)->first();
                            $greeting_line = "Hello Lars,";
                        }
                    }else{
                        $user = User::where('id', 63)->first();
                        $greeting_line = "Hallo Lars,";
                    }*/
                    $user = User::where('id', 63)->first();
                    $greeting_line = 'Hallo Lars,';

                    if ($user) {

                        // $ccUser = User::where('id', 56)->select("email")->first();
                        // $cc_user = (is_object($ccUser)) ? $ccUser->email : "";
                        $cc_user = '';

                        // lets send email.
                        $user->notify(
                            new CronWeekMissingDataMail($item->case_name, $greeting_line, $message, $cc_user)
                        );

                    }

                }

            }
        }
        echo 'Cron ran successfully';
    }

    /**
     * This cron will send a mail to Lars and CC Susane.
     */
    public function monthly_missing_hours()
    {
        set_time_limit(0);

        $Query = DB::table('stammdaten as s');
        $data = $Query->whereRaw("case_name !=''  and old_status='1' ")->select('id', 'case_name', 'social_worker_id', 'co_worker_id', 'co_worker_id2')->get();

        $month_year = date('m-Y', mktime(0, 0, 0, date('n') - 1, 1, date('Y')));
        $month = date('n', mktime(0, 0, 0, date('n') - 1, 1, date('Y')));
        $year = date('Y', mktime(0, 0, 0, date('n') - 1, 1, date('Y')));

        if (is_object($data)) {
            foreach ($data as $item) {

                // send email to Betreuer
                if ($item->social_worker_id) {

                    $entry_hours = Entrie::where('month_year', $month_year)->where('case_id', $item->id)->where('user_id', $item->social_worker_id)->select('id')->first();
                    if (! is_object($entry_hours)) {
                        $message = 'Für den Fall "'.$item->case_name.'" wurden für '.$month_year.' keine Stunden eingetragen. Bitte Überprüfen und gegebenenfalls Stunden noch eintragen.';

                        // lets send the email
                        $user = User::where('id', $item->social_worker_id)->select('first_name', 'last_name', 'email')->first();
                        if ((is_object($user)) && ($user->first_name != '')) {
                            $greeting_line = 'Hello '.$user->first_name.',';
                            $ccUser1 = User::where('id', 63)->select('email')->first();
                            $ccUser2 = User::where('id', 56)->select('email')->first();
                            if (is_object($ccUser1)) {
                                $cc_user[] = $ccUser1->email;
                            }
                            if (is_object($ccUser2)) {
                                $cc_user[] = $ccUser2->email;
                            }

                            // lets send email.
                            $user->notify(
                                new CronMonthlyMissingHoursMail($item->case_name, $greeting_line, $message, $cc_user, $month_year)
                            );
                        }
                    }

                }

                // send email to Co-Betreuer
                if ($item->co_worker_id) {
                    $entry_hours = Entrie::where('month_year', $month_year)->where('case_id', $item->id)->where('user_id', $item->co_worker_id)->select('id')->first();
                    if (! is_object($entry_hours)) {
                        $message = 'Für den Fall "'.$item->case_name.'" wurden für '.$month_year.' keine Stunden eingetragen. Bitte Überprüfen und gegebenenfalls Stunden noch eintragen.';

                        // lets send the email
                        $user = User::where('id', $item->co_worker_id)->select('first_name', 'last_name', 'email')->first();
                        if ((is_object($user)) && ($user->first_name != '')) {
                            $greeting_line = 'Hello '.$user->first_name.',';
                            $ccUser1 = User::where('id', 63)->select('email')->first();
                            $ccUser2 = User::where('id', 56)->select('email')->first();
                            if (is_object($ccUser1)) {
                                $cc_user[] = $ccUser1->email;
                            }
                            if (is_object($ccUser2)) {
                                $cc_user[] = $ccUser2->email;
                            }

                            // lets send email.
                            $user->notify(
                                new CronMonthlyMissingHoursMail($item->case_name, $greeting_line, $message, $cc_user, $month_year)
                            );
                        }

                    }
                }

                if ($item->co_worker_id2) {
                    $entry_hours = Entrie::where('month_year', $month_year)->where('case_id', $item->id)->where('user_id', $item->co_worker_id2)->select('id')->first();
                    if (! is_object($entry_hours)) {

                        $message = 'Für den Fall "'.$item->case_name.'" wurden für '.$month_year.' keine Stunden eingetragen. Bitte Überprüfen und gegebenenfalls Stunden noch eintragen.';

                        // lets send the email
                        $user = User::where('id', $item->co_worker_id2)->select('first_name', 'last_name', 'email')->first();
                        if ((is_object($user)) && ($user->first_name != '')) {
                            $greeting_line = 'Hello '.$user->first_name.',';
                            $ccUser1 = User::where('id', 63)->select('email')->first();
                            $ccUser2 = User::where('id', 56)->select('email')->first();
                            if (is_object($ccUser1)) {
                                $cc_user[] = $ccUser1->email;
                            }
                            if (is_object($ccUser2)) {
                                $cc_user[] = $ccUser2->email;
                            }

                            // lets send email.
                            $user->notify(
                                new CronMonthlyMissingHoursMail($item->case_name, $greeting_line, $message, $cc_user, $month_year)
                            );
                        }

                    }

                }

            }
        }
        echo 'Cron ran successfully.';
    }

    /**
     * Inserts into case_month_judge
     * Stores the latest jug assigned to a case in previous month.
     * Earlier the cron used to run for several months. But dont think that's needed.
     * Also earlier cron had a bug where the judgment name was matched and hence a case could get linked to two offices with same name (integration+normal). This was
     * fixed in new cron
     */
    public function case_month_judge()
    {
        set_time_limit(0);

        $month = date('n', mktime(0, 0, 0, date('n') - 1, 1, date('Y')));
        $year = date('Y', mktime(0, 0, 0, date('n') - 1, 1, date('Y')));
        $edDate = date('Y-m-d', mktime(0, 0, 0, $month, date('t', mktime(0, 0, 0, $month, 1, $year)), $year));

        $rec_inserted = 0;

        // for each case we need to fins the youth office latest assigned in that month
        $data = DB::table('stammdaten as s')->select('id')->get();
        if (is_object($data)) {

            foreach ($data as $item) {
                $QueryJudMonth = DB::table('judge_monthly_deta as m');
                $QueryJudMonth->leftJoin('jugendamt as j', 'm.judge', '=', 'j.id');
                $QueryJudMonth->where('m.user_id', $item->id);
                $QueryJudMonth->where('m.date_from', '<=', $edDate);
                $QueryJudMonth->orderBy('m.date_from', 'DESC');
                $QueryJudMonth->select('user_id as case_id', 'j.name as jugendamt_name', 'm.judge');
                $judge_monthly_data = $QueryJudMonth->first();

                if ((isset($judge_monthly_data)) && (is_object($judge_monthly_data))) {

                    $field_array['case_id'] = $judge_monthly_data->case_id;
                    $field_array['month'] = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;
                    $field_array['judgement'] = $judge_monthly_data->jugendamt_name;
                    $field_array['judgement_id'] = $judge_monthly_data->judge;
                    $field_array['month_id'] = Str::padLeft((int) $month, 2, '0').'-'.$year;
                    CaseMonthJudge::create($field_array);
                    $rec_inserted++;
                }

            }
        }

        echo '<br/>Total recs inserted: '.$rec_inserted;

    }

    /**
     * Inserts into monthly_km_judge
     * Store the km values for previous month for all youth offices
     */
    public function monthly_km_judge()
    {
        set_time_limit(0);

        $Query = DB::table('jugendamt as j');
        $data = $Query->select('id', 'km_judge')->get();

        $previous_month_val = date('Y-m', mktime(0, 0, 0, date('m') - 1, 1, date('Y')));
        $date_parts = explode('-', $previous_month_val);
        $month = $date_parts[1];
        $year = $date_parts[0];
        $month_label = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;

        $rec_inserted = 0;

        if (is_object($data)) {
            foreach ($data as $item) {
                $field_array['month'] = $month_label;
                $field_array['judg_id'] = $item->id;
                $field_array['month_id'] = $month.'-'.$year;
                $field_array['km'] = (float) str_replace(',', '.', $item->km_judge);
                MonthlyKmJudge::create($field_array);
                $rec_inserted++;
            }
        }
        echo '<br/>Recs inserted: '.$rec_inserted;

    }

    /**
     * Inserts into monthy_judge_kmselect
     * stored cache values from judgment table
     */
    public function monthly_judege_kmselect()
    {
        $previous_month_val = date('Y-m', mktime(0, 0, 0, date('m') - 1, 1, date('Y')));
        $date_parts = explode('-', $previous_month_val);
        $month = $date_parts[1];
        $year = $date_parts[0];
        $month_label = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;

        $rec_inserted = 0;

        $Query = DB::table('jugendamt as j');
        $data = $Query->where('mod_check', 0)->select('id', 'km_selecttick')->get();
        if (is_object($data)) {
            foreach ($data as $item) {
                $field_array['judgeId'] = $item->id;
                $field_array['month'] = $month_label;
                $field_array['month_id'] = $month.'-'.$year;
                $field_array['kmselect'] = $item->km_selecttick;
                MonthyJudgeKmselect::create($field_array);
                $rec_inserted++;
            }
        }
        echo '<br/>Recs inserted: '.$rec_inserted;
    }

    /**
     * Inserts into months_altrates and cron_monthyear
     * Stores the value for alt_rate. This determines whether for a case we need to store alt rates
     * Runs for current month
     */
    public function store_alt_rates()
    {
        $currentMonth = date('m');
        $currentYear = date('Y');
        $monthYear = $currentMonth.'-'.$currentYear;

        // check if the cron status for given month is what
        $cron_status_check = CronMonthyear::where('month_year', $monthYear)->select('status')->first();
        if ((! (is_object($cron_status_check))) || ((is_object($cron_status_check)) && ($cron_status_check->status == 0))) {

            $Query = DB::table('stammdaten as s');
            $data = $Query->where('apply_alternate_rates', 1)->select('id')->get();
            if (is_object($data)) {
                foreach ($data as $item) {
                    // check if there is any entry for this case
                    $Query = DB::table('months_altrates as mr');
                    $data_check_altrate = $Query->where('case_id', $item->id)->where('month_year', $monthYear)->select('id')->first();
                    if (! is_object($data_check_altrate)) {
                        $field_array['case_id'] = $item->id;
                        $field_array['month_year'] = $monthYear;
                        MonthsAltrates::create($field_array);
                    }
                }
            }

            // lets update the cron status
            CronMonthyear::create(['month_year' => $monthYear, 'status' => 1]);
            echo 'Done!';
        } else {
            echo 'Cron did not run!';
        }

    }

    /**
     * Inserts into monthly_case_ignorekunde
     *  There is a field "Kunde nicht auf Rechnung anzeigen" in case module. A cron then runs to store the value in this table
     *  Runs for previous month
     */
    public function monthly_case_ignorekunde()
    {
        $previous_month_val = date('Y-m', mktime(0, 0, 0, date('m') - 1, 1, date('Y')));
        $date_parts = explode('-', $previous_month_val);
        $month = $date_parts[1];
        $year = $date_parts[0];
        $month_label = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;

        $Query = DB::table('stammdaten as s');
        $data = $Query->where('mod_check', 1)->select('id', 'ignore_kunde')->get();
        $rec_inserted = 0;
        if (is_object($data)) {
            foreach ($data as $item) {
                $field_array['case_id'] = $item->id;
                $field_array['month'] = $month_label;
                $field_array['month_id'] = $month.'-'.$year;
                $field_array['ignore_kunde'] = $item->ignore_kunde;
                MonthlyCaseIgnorekunde::create($field_array);
                $rec_inserted++;
            }
        }
        echo '<br/>Recs inserted: '.$rec_inserted;
    }

    /**
     * Cached table: monthly_case_km: charge per km
     * Also whether to show km a flag is stored
     */
    public function monthly_case_km()
    {
        $previous_month_val = date('Y-m', mktime(0, 0, 0, date('m') - 1, 1, date('Y')));
        $date_parts = explode('-', $previous_month_val);
        $month = $date_parts[1];
        $year = $date_parts[0];
        $month_label = __('months.format_1.'.Str::padLeft($month, 2, '0')).' '.$year;

        $km[0] = 0.35;
        $km[1] = 0.25;
        $km[2] = 0.30;

        $Query = DB::table('stammdaten as s');
        $data = $Query->where('mod_check', 1)->select('id', 'km_entry', 'show_in_km_entry', 'km_charge')->get();
        $rec_inserted = 0;

        if (is_object($data)) {
            foreach ($data as $item) {
                $field_array['case_id'] = $item->id;
                $field_array['month'] = $month_label;
                $field_array['month_id'] = $month.'-'.$year;
                $field_array['km_entry'] = $item->km_entry;
                $field_array['show_in_km_entry'] = $item->show_in_km_entry;
                $field_array['km_charge'] = $km[$item->km_charge];
                MonthlyCaseKm::create($field_array);
                $rec_inserted++;
            }
        }
        echo '<br/>Recs inserted: '.$rec_inserted;
    }

    /**
     * If the lock is applied on a user, and 24 hrs are passed we remove the lock
     */
    public function unlock_user()
    {
        // get all users whose account is locked
        $Query = DB::table('users as u');
        $data = $Query->where('locked', 'Y')->select('id', 'locked_datetime')->get();
        if (is_object($data)) {
            foreach ($data as $item) {
                $hour = abs(strtotime($item->locked_datetime) - strtotime(date('Y-m-d h:i:s'))) / (60 * 60);
                if ($hour > 24) {
                    // update the users table
                    DB::table('users as u')->where('id', $item->id)->update(['locked' => 'N', 'login_attempts' => 0, 'locked_datetime' => null]);

                }

            }
        }
        echo 'Cron ran successfully.';
    }

    /**
     * This cron will store the previous holiday_left in table user_back_up_holidays
     * For refugees its not done yet.
     * This cron runs on 1st Jan every year
     */
    public function user_old_holidays($params = '')
    {
        $year = date('Y') - 1;
        $mntTime = mktime(0, 0, 0, 12, 1, $year);
        $last_month = date('m-Y', $mntTime);
        $last_month_date = date('Y-m-t', $mntTime);
        [$lastMnt, $lastYre] = explode('-', $last_month);

        $Query = DB::table('users as a');
        $Query->where('fester', 2);
        if (isset($params['user_id'])) {
            $Query->where('id', $params['user_id']);
        }
        $data = $Query->select('id')->get();

        if (is_object($data)) {
            foreach ($data as $item) {
                // we will need to update the holiday_left in user_back_up_holidays

                // we delete old entries. If an entry exists for the same dt for which are inserting we delete the entry.
                $userHolidayEntryF = UserBackUpHolidays::where('user_id', $item->id)->where('date', $last_month_date)->first();
                $old_value = $userHolidayEntryF->holiday_left;
                $userHolidayEntry = UserBackUpHolidays::where('user_id', $item->id)->where('date', $last_month_date);
                $userHolidayEntry->delete();
                // exit;

                // this is for previous year for this user
                $total_leaves = 0;
                for ($im = 1; $im <= 12; $im++) {
                    $month_data = [];
                    [$month_data['working_days'], $month_data['holidays']] = MISFunctions::working_days_of_month(['month' => $im, 'year' => $year]);
                    [$leaves_requested, $o] = MISFunctions::total_leaves_of_user(['month' => $im, 'year' => $year, 'user_id' => $item->id, 'monthly_holidays' => $month_data['holidays']]);
                    $total_leaves += (float) $leaves_requested;
                }

                // yearly holidays of previous year
                $yearly_holidays = MISFunctions::user_yearly_holidays_available(['user_id' => $item->id, 'month' => 12, 'year' => $year, 'cron' => 1]);

                // holidays left
                $holidays_left = 0;
                if ((isset($yearly_holidays)) && (isset($total_leaves))) {
                    $holidays_left = $yearly_holidays - $total_leaves;
                }

                // now lets add the overtime if any for entire previous year
                $overtime_for_entire_year = DB::table('holiday_req as h')->where('user_id', $item->id)->where('status', 1)->whereRaw(" DATE_FORMAT( from_date, '%Y' ) = ? ", [$year])->selectRaw('SUM(over_days) as over_days')->first();
                if ((is_object($overtime_for_entire_year)) && ($overtime_for_entire_year->over_days)) {
                    $holidays_left += $overtime_for_entire_year->over_days;
                }

                // lets insert new entry
                $field_array['user_id'] = $item->id;
                $field_array['holiday_left'] = $holidays_left;
                $field_array['date'] = $last_month_date;
                UserBackUpHolidays::create($field_array);

                if (isset($params['user_id'])) {
                    //
                } else {
                    echo '<Br/>User: '.$item->id.' == '.$holidays_left;
                }

                if ($old_value != $holidays_left) {
                    if (isset($params['user_id'])) {
                        //
                    } else {
                        echo '----------> old value ('.$old_value.') was updated';
                    }
                }

            }
        }
        if (isset($params['user_id'])) {
            return 1;
        } else {
            echo '<br/>Cron ran for all fester=2 users';
        }

    }

    public function hours_not_set()
    {
        $data = Entrie::where('hours', '')->where('total_hours_1', '')->where('total_hours', '!=', '')->where('id', '>', 209815)->select('id', 'case_id')->get();
        $mail_body = '';
        if (is_object($data)) {
            foreach ($data as $item) {
                echo 'caseid : '.$item->case_id;
                $mail_body .= "\r\nCase-id: ".$item->case_id.'  Entry-id: '.$item->id;
            }
        }

        if ($mail_body != '') {
            // lets send the email
            $user = User::where('id', DEVELOPER_ID)->select('first_name', 'last_name', 'email')->first();
            if ((is_object($user)) && ($user->first_name != '')) {
                $greeting_line = 'Hello '.$user->first_name.',';

                // lets send email.
                $user->notify(
                    new CronHoursNotSetMail($greeting_line, $mail_body)
                );
            }
        }

        echo '<br/>Cron ran and mail is sent.';
    }

    public function entries_more_hrs()
    {
        $prev_month = date('Y-m', strtotime('-1 month'));
        $data = DB::table('entries as e')->join('stammdaten as s', 'e.case_id', '=', 's.id')->leftJoin('users as u', 's.social_worker_id', '=', 'u.id')->leftJoin('tatig as t', 'e.entry_type', '=', 't.id')->whereRaw("e.stunden_option!='2' AND date_format( e.date, '%Y-%m' ) LIKE ? AND ((replace( e.hours, ',', '.' ) > 4) OR (replace( e.total_hours, ',', '.' ) > 4))  ", [$prev_month])->select('e.id', 'e.hours', 'e.total_hours', 'e.entry_judge', DB::raw("date_format(e.date, '%d.%m.%Y') AS entry_date"), 's.case_name', DB::raw("CONCAT(u.first_name, ' ', u.last_name) as username"), 'e.entry_type', 't.name as tatig_name', 'e.stunden_option', 'e.sonstiges', DB::raw('e.date AS db_entry_date'))->get();

        $mail_body = '';
        if (is_object($data)) {
            foreach ($data as $item) {
                echo '<br/>*** Id:  '.$item->id.'=='.$item->entry_judge;
                $temp_hours = '';
                if ($item->entry_judge == 1) {
                    if ($item->total_hours == '') {
                        $temp_hours = str_replace(',', '.', $item->hours);
                    } else {
                        $temp_hours = str_replace(',', '.', $item->total_hours);
                    }
                } else {
                    $temp_hours = str_replace(',', '.', $item->total_hours);
                }

                $temp_hours = AdminHelper::replace_hours($temp_hours, '', $item->db_entry_date);

                $tatig = '';
                if ($item->entry_type > 0) {
                    $tatig = $item->tatig_name;
                } else {
                    if ($item->entry_type == 0) {
                        $tatig = ($item->stunden_option != 2) ? 'Nicht abrechenbar' : 'Fachliche Einschätzung';
                    } elseif ($item->entry_type == -1) {
                        $tatig = ($item->sonstiges) ? $item->sonstiges : 'Sonstiges';
                    }
                }

                if ((float) $temp_hours > 4) {
                    // we need to
                    $mail_body .= $item->case_name.', '.$item->username.', '.$item->entry_date.', '.$tatig.', '.$temp_hours."\r\n";
                }
            }

            if ($mail_body != '') {
                // lets send the email to lars
                $user = User::where('id', LARS_USER_ID)->select('first_name', 'last_name', 'email')->first();
                if ((is_object($user)) && ($user->first_name != '')) {
                    $greeting_line = 'Hello '.$user->first_name.',';
                    $user->notify(
                        new CronHoursNotSetMail($greeting_line, $mail_body)
                    );
                }
            }
        } else {
            echo 'No records found';
        }

        echo '<br/>Cron ran';
    }

    public function reminder_prof_asses()
    {
        $prev_month = date('Y-m', strtotime('-1 month'));
        $data1 = DB::table('entries as e')->join('stammdaten as s', 'e.case_id', '=', 's.id')->leftJoin('users as u', 's.social_worker_id', '=', 'u.id')->whereRaw("e.stunden_option ='2' AND date_format( e.date, '%Y-%m' ) LIKE ?  AND ( (motivation = '' OR motivation IS NULL ) OR (prognose = '' OR prognose IS NULL ) )  ", [$prev_month])->select('e.case_id', DB::raw("'1' as existing"), 's.case_name', DB::raw("CONCAT(u.first_name, ' ', u.last_name) as username"), DB::raw(" '' as option_str"))->groupBy('case_id');

        $data2 = DB::table('entries as e')->join('stammdaten as s', 'e.case_id', '=', 's.id')->leftJoin('users as u', 's.social_worker_id', '=', 'u.id')->join('judge_monthly_deta  as m', 'e.case_id', '=', 'm.user_id')->join('jugendamt  as j', 'm.judge', '=', 'j.id')->whereRaw("j.id =1 AND date_format( e.date, '%Y-%m' ) LIKE ? ", [$prev_month])->select('e.case_id', DB::raw("'0' as existing"), 's.case_name', DB::raw("CONCAT(u.first_name, ' ', u.last_name) as username"), DB::raw('group_concat( DISTINCT e.stunden_option ) as option_str'))->groupBy('case_id');

        $data = $data1->union($data2)->get();

        $mail_body = '';
        $case_included = [];

        if (is_object($data)) {

            foreach ($data as $item) {
                if (($item->existing == 1) && (! isset($case_included[$item->case_id]))) {
                    $mail_body .= $item->case_name.', '.$item->username."\r\n";
                    $case_included[$item->case_id] = $item->case_name;
                } else {
                    if ((strstr($item->option_str, 2)) && (! isset($case_included[$item->case_id]))) {
                        $mail_body .= $item->case_name.', '.$item->username."\r\n";
                        $case_included[$item->case_id] = $item->case_name;
                    }
                }
            }

            if ($mail_body != '') {
                // lets send the email to lars
                $user = User::where('id', LARS_USER_ID)->select('first_name', 'last_name', 'email')->first();
                if ((is_object($user)) && ($user->first_name != '')) {
                    $greeting_line = 'Hello '.$user->first_name.',';
                    $user->notify(
                        new CronReminderProfAssesMail($greeting_line, $mail_body)
                    );
                }
                echo 'Mail triggered';
            } else {
                echo 'Cron ran. No mail to send.';
            }

        } else {
            echo 'no entries found';
        }
    }

    public function monthly_hrs_exceeds_max()
    {
        $prev_month = date('Y-m', strtotime('-6 month'));

        $data = DB::table('entries as e')->join('stammdaten as s', 'e.case_id', '=', 's.id')->whereRaw("date_format( e.date, '%Y-%m' ) = ?", [$prev_month])->select('case_id', DB::raw("date_format(e.date, '%d.%m.%Y') AS entry_date"), 'e.hours', 'e.total_hours', 'e.total_hours_1', DB::raw('e.date AS db_entry_date'))->get();

        $monthHoursArr = [];
        if (is_object($data)) {

            foreach ($data as $item) {

                if ($item->hours != '') {
                    $hours = (strstr($item->hours, ',')) ? str_replace(',', '.', $item->hours) : $item->hours;
                } else {
                    $hours = (strstr($item->total_hours_1, ',')) ? str_replace(',', '.', $item->total_hours_1) : $item->total_hours_1;
                }
                $hours = AdminHelper::replace_hours($hours, '', $item->db_entry_date);

                $monthHoursArr[$item->case_id] = (! isset($monthHoursArr[$item->case_id])) ? (float) $hours : $monthHoursArr[$item->case_id] + (float) $hours;
            }
        }

        // loop through
        // DB::enableQueryLog();
        [$curYre, $curMnt] = explode('-', $prev_month);
        $edDateStart = date('Y-m-d', mktime(0, 0, 0, $curMnt, 1, $curYre));
        $edDate = date('Y-m-d', mktime(0, 0, 0, $curMnt, date('t', mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $data = DB::table('case_monthly_deta as c')->join('stammdaten as s', 'c.user_id', '=', 's.id')->join('users as u', 's.social_worker_id', '=', 'u.id')->whereRaw(" (( ? between date_from and date_till ) or (date_from <= ? and (date_till = '0000-00-00' or date_till IS NULL) )) and s.id=734 ", [$edDateStart, $edDate])->orderBy('c.date_from', 'DESC')->groupBy('s.id')->select('c.month_hours_user as hours', 'c.case_studen', 's.id as case_id', DB::raw("CONCAT(u.first_name, ' ', u.last_name) as username"), 'c.date_from', 'c.date_till', 's.case_name')->get();
        $caseDataArr = [];
        if (is_object($data)) {
            foreach ($data as $item) {
                if (! isset($caseDataArr[$item->case_id]['case_name'])) {
                    $caseDataArr[$item->case_id]['case_name'] = $item->case_name;
                    $caseDataArr[$item->case_id]['username'] = $item->username;
                    $caseDataArr[$item->case_id]['case_studen'] = $item->case_studen;

                    $case_hrs = str_replace('.', '', $item->hours);
                    $case_hrs = str_replace(',', '.', $case_hrs);
                    $case_hrs = (float) ($case_hrs);
                    if ($item->case_studen == 'Wochenstunden') {
                        $case_hrs = (4.3) * ($case_hrs);
                    }
                    $caseDataArr[$item->case_id]['case_hrs'] = $case_hrs;

                    if ($item->date_till == '') {
                        echo '<Br/>'.$item->date_from.'=='.$date_till = date('Y-m-d', mktime(0, 0, 0, date('m'), date('t', mktime(0, 0, 0, date('m'), 1, date('Y'))), date('Y')));
                    } else {
                        echo '<Br/>'.$date_till = $item->date_till;
                    }

                    $entry_hrs = InvoiceFunctions::get_invoice_entries(['case_id' => $item->case_id, 'date_range' => ['date_from' => $item->date_from, 'date_till' => $date_till], 'join_with_tatig' => 0, 'integration' => 0, 'invoice_layout_type' => 0]);

                    // echo "<pre>";
                    // print_r($entry_hrs);

                    if (is_array($entry_hrs['entry_array'])) {
                        foreach ($entry_hrs['entry_array'] as $entry_id => $entry_item) {
                            if ($entry_item['hours'] != '') {
                                $hours = (strstr($entry_item['hours'], ',')) ? str_replace(',', '.', $entry_item['hours']) : $entry_item['hours'];
                            } else {
                                $hours = (strstr($entry_item['total_hours_1'], ',')) ? str_replace(',', '.', $entry_item['total_hours_1']) : $entry_item['total_hours_1'];
                            }

                            $hours = AdminHelper::replace_hours($hours, '', $entry_item['db_date']);

                            if ($item->case_studen == 'Gesamtstunden') {
                                $caseDataArr[$item->case_id]['monthly_hrs'] = (! isset($caseDataArr[$item->case_id]['monthly_hrs'])) ? (float) $hours : $caseDataArr[$item->case_id]['monthly_hrs'] + (float) $hours;
                            }

                        }
                    }

                }
            }
        }
        // Log::info((DB::getQueryLog()));
        // echo "sss<pre>";
        // print_r($caseDataArr);

        $mail_body = '';
        if (is_array($caseDataArr)) {
            foreach ($caseDataArr as $key => $value) {
                if (isset($caseDataArr[$key]['monthly_hrs'])) {
                    $temp_month_hrs = 0;
                    $temp_month_hrs = (float) ($caseDataArr[$key]['monthly_hrs']) - (float) ($caseDataArr[$key]['case_hrs']);

                    if ($temp_month_hrs > 2) {
                        $temp_month_hrs = str_replace('.', ',', $temp_month_hrs);
                        echo '<br/>'.$mail_body .= $value['case_name'].', '.$value['username'].', '.$temp_month_hrs.'<br/>';
                    }
                }
            }
        }

    }

    public function check_htpass_if_empty()
    {

        $fileContentsEmptyCheck = file_get_contents(env('CONFIG_MAIN_HTPASSWD_PATH').'/.htpasswd');

        if (empty($fileContentsEmptyCheck)) {
            echo '<br/>file contents are empty';

            // lets send the email
            $mail_body = 'Mobam blue .htpasswd file is empty';
            $user = User::where('id', LARS_USER_ID)->select('first_name', 'last_name', 'email')->first();
            if ((is_object($user)) && ($user->first_name != '')) {
                $greeting_line = 'Hello '.$user->first_name.',';
                $user->notify(
                    new CronCheckHtpass($greeting_line, $mail_body, 'Error in .htpasswd file')
                );
                echo '<br/>Cron ran and mail is sent.';
            }
        } else {
            echo '<br/>file contents present';
        }
    }

    public function htpass_change_reminder()
    {
        $prev_month = date('Y-m-d', strtotime('-6 month'));

        // $sql = HtPassword::whereRaw("id = 1 and send_reminder=1 and updated_at!='0000-00-00 00:00:00'")->select("id", "updated_at")->first();
        // ***note/// send_reminder in above sql dosent seems to be usefull since it send mail once and then its updated to 0 that means if larz miss the mail he wont get reminder again to change password which is wrong logically so we are removing it from condition and not updating .

        $sql = HtPassword::whereRaw("id=1 and updated_at!='0000-00-00 00:00:00'")->select('id', DB::raw('DATE(updated_at) AS htpass_updatedat'))->first();
        $updated_on = date('Y-m-d', strtotime($sql->htpass_updatedat));

        if (strtotime($prev_month) >= strtotime($updated_on)) {

            $mail_body = 'Kindly update Htaccess password for Mobam Blaueshaus.';

            $user = User::where('id', LARS_USER_ID)->select('first_name', 'last_name', 'email')->first();
            if ((is_object($user)) && ($user->first_name != '')) {
                $greeting_line = 'Hello '.$user->first_name.',';
                $user->notify(
                    new CronCheckHtpass($greeting_line, $mail_body, 'Update Htaccess password')
                );

                // DB::table('htpass')->where('id',1)->update('send_reminder' => 0);

                echo '<br/>Cron ran and mail is sent.';
            }

        } else {
            echo '<br/> mail not sent.';

        }

    }

    /**
     * We will only update total hrs from March 2023. From 29/6/23 onwards we made change to update from Jan 2023
     */
    public function update_holiday_req_total_days()
    {
        $recs_tobe_updated = HolidayReq::where('total_days', 0)->whereRaw('  (`from_date` > ? or to_date >  ?) ', ['2023-01-01', '2023-01-01'])->select('id', 'user_id', 'from_date', 'to_date', 'first_half', 'last_half', 'over_days')->get();

        if ((is_object($recs_tobe_updated)) && (count($recs_tobe_updated))) {
            foreach ($recs_tobe_updated as $item) {

                // check user name
                $user = User::where('id', $item->user_id)->first();

                echo '<br/>'.$item->user_id.' '.$user->last_name.' '.$user->first_name;
                echo '<br/>'.$item->id.' = '.$item->from_date.' : '.$item->to_date;

                $xy = strtotime($item->to_date);
                $xi = strtotime($item->from_date);
                $fHalf = $item->first_half;
                $lHalf = $item->last_half;

                $month_data_holidays = [];
                $leaveDays = [];
                $total_leaves = 0;

                while ($xi <= $xy) {
                    $leaveDate = date('Y-m-d', $xi);
                    $leave_month = date('m', $xi);
                    $leave_year = date('Y', $xi);

                    if (! isset($month_data_holidays[$leave_month.'-'.$leave_year])) {
                        [$xx, $month_data_holidays[$leave_month.'-'.$leave_year]] = MISFunctions::working_days_of_month(['month' => $leave_month, 'year' => $leave_year]);
                    }

                    if (isset($month_data_holidays[$leave_month.'-'.$leave_year][$leaveDate])) {
                        if ($month_data_holidays[$leave_month.'-'.$leave_year][$leaveDate] == 1) {
                            // we leave out the public holidays
                        } elseif ($month_data_holidays[$leave_month.'-'.$leave_year][$leaveDate] == 0.5) {
                            $leaveDays[$leaveDate] = 0.5;
                        }
                    } elseif (in_array(date('w', strtotime($leaveDate)), [0, 6])) {
                        // leave out sat/sun
                    } else {
                        if ($fHalf == 1 && $lHalf == 0) {
                            $leaveDays[$leaveDate] = 0.5;
                        } elseif ($lHalf == 1 && $fHalf == 0) {
                            $leaveDays[$leaveDate] = 0.5;
                        } else {
                            $leaveDays[$leaveDate] = 1;
                        }
                    }
                    $fHalf = 0;
                    $lHalf = 0;

                    $xi = strtotime('+1 day', $xi);

                }

                // echo "<pre>";
                // print_r($leaveDays);
                // check when to remove weekends
                if (is_array($leaveDays)) {
                    foreach ($leaveDays as $leave_cnt) {
                        $total_leaves += $leave_cnt;
                    }
                }
                //	echo "<br/>total leaves: ". $total_leaves;

                $QueryCheck = DB::table('holiday_req')->where('id', $item->id)->first();
                $new_total_days = (float) (($item->over_days > 0) ? ($total_leaves - $item->over_days) : $total_leaves);
                echo "<br/>update holiday_req  set total_days = '".$new_total_days."' where id='".$item->id."' ;";
                if ($QueryCheck && ($QueryCheck->total_days != $new_total_days)) {
                    echo ' ****UPDATE ('.$QueryCheck->total_days.')***** ';
                    $QueryUpdate = DB::table('holiday_req')->where('id', $item->id)->update(['total_days' => $new_total_days]);
                }

                // $QueryUpdate = DB::table('holiday_req')->where("id",$item->id)->update(array('total_days' => (float) (($item->over_days > 0) ? ($total_leaves - $item->over_days) : $total_leaves)));

            }
        } else {
            echo 'No records found';
            exit;
        }
    }
}
