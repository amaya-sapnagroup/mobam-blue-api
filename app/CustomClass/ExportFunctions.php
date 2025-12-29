<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use Illuminate\Support\Facades\DB;

class ExportFunctions
{
    public static function caseJudgement($params)
    {

        $edDate = date('Y-m-d', mktime(0, 0, 0, $params['month'], date('t', mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $case_id = $params['case_id'];
        $month_id = $params['month_id'];
        $judgeDetails = null;

        // if ($params['integration'] == 1){

        $Query = DB::table('jugendamt as j');
        $Query->join('judge_monthly_deta as m', 'm.judge', '=', 'j.id');
        $Query->leftJoin('ansprechpartner as a', 'm.judgeAsd', '=', 'a.id');
        $Query->select('j.id as judgeId', 'j.name', 'j.address', 'j.postcode', 'j.town',
            'j.tel_office', 'j.fax', 'j.satz', 'j.km_judge', 'j.name1', 'j.customer_account', 'j.km_selecttick', 'm.judgeAsd', 'j.apply_setting', 'j.percent_judge', 'j.apply_from', 'j.apply_till', DB::raw('concat(a.first_name,\' \', a.surname) as asdName'), DB::raw('DATE_FORMAT(m.date_from, "%d.%m.%Y") as from_date_1'));
        $Query->where('m.user_id', $case_id);
        if (isset($params['judge_id']) && $params['judge_id'] > 0) {
            $Query->where('m.judge', $params['judge_id']);
        }
        $Query->where('m.date_from', '<=', $edDate);
        $Query->orderBy('m.date_from', 'DESC');
        $judge_data = $Query->first();
        if ((is_object($judge_data))) {
            $judgeDetails['judgeId'] = $judge_data->judgeId;
            $judgeDetails['name'] = $judge_data->name;
            $judgeDetails['address'] = $judge_data->address;
            $judgeDetails['postcode'] = $judge_data->postcode;
            $judgeDetails['town'] = $judge_data->town;
            $judgeDetails['tel_office'] = $judge_data->tel_office;
            $judgeDetails['fax'] = $judge_data->fax;
            $judgeDetails['satz'] = $judge_data->satz;
            $judgeDetails['km_judge'] = $judge_data->km_judge;
            $judgeDetails['name1'] = $judge_data->name1;
            $judgeDetails['asdName'] = $judge_data->asdName;
            $judgeDetails['judgeAsd'] = $judge_data->judgeAsd;
            $judgeDetails['from_date_1'] = $judge_data->from_date_1;
            $judgeDetails['customer_account'] = $judge_data->customer_account;
            $judgeDetails['apply_setting'] = $judge_data->apply_setting;
            $judgeDetails['percent_judge'] = $judge_data->percent_judge;
            $judgeDetails['apply_from'] = $judge_data->apply_from;
            $judgeDetails['apply_till'] = $judge_data->apply_till;
        }

        return $judgeDetails;
    }

    public static function get_judge_km_select($params)
    {
        $Query = DB::table('monthy_judge_kmselect')->where('judgeId', $params['judgeId'])->where('month_id', $params['month_id']);
        $Query->select('kmselect');
        $monthly_judge_km = $Query->first();

        return $monthly_judge_km;
    }

    public static function get_judge_satz($params)
    {

        [$curMnt, $curYre] = explode('-', $params['month_id']);
        $edDate = date('Y-m-d', mktime(0, 0, 0, $curMnt, date('t', mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $applyRaates = 0;
        $fetch_alt_rate = 0;
        $sallery = null;
        $Query = Db::table('months_altrates');
        $Query->where('case_id', $params['case_id']);
        $Query->where('month_year', $params['month_id']);
        $Query->select('id');
        $hourly_rate_check = $Query->first();
        if ((is_object($hourly_rate_check)) && ($hourly_rate_check->id != '')) {
            $fetch_alt_rate = 1;
        }

        $Query = Db::table('rates');
        $Query->where('main_id', $params['judge_id']);
        $Query->where('rate_for', 1); // 1 - Jugement
        $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
        $Query->orderBy('valid_from', 'DESC');
        $Query->select((($fetch_alt_rate == 1) ? 'rate_val_alt as rate_val' : 'rate_val'));
        $hourly_rate = $Query->first();

        if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '')) {
            $sallery = $hourly_rate->rate_val;
        } else {
            // now lets check rate for the jug
            $Query = Db::table('monthly_judgement');
            $Query->where('judg_id', $params['judge_id']);
            $Query->where('month_id', $curMnt.'-'.$curYre);
            $Query->select('satz');
            $hourly_rate = $Query->first();
            if ((is_object($hourly_rate)) && ($hourly_rate->satz != '')) {
                $sallery = $hourly_rate->satz;
            }
        }

        return $sallery;

    }

    public static function caseMabnahmeSageXML($params)
    {
        [$curMnt, $curYre] = explode('-', $params['month_id']);

        $edDate = date('Y-m-d', mktime(0, 0, 0, $curMnt, date('t', mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $Query = DB::table('mab_monthly_deta as m');
        $Query->join('variables as v', 'm.mab', '=', 'v.id');
        $Query->where('m.user_id', $params['case_id']);
        $Query->where('m.date_from', '<=', $edDate);
        $Query->orderBy('m.date_from', 'DESC');
        $Query->select('v.name', 'v.booking_acc_er', 'v.booking_acc_ar');
        $variableData = $Query->first();
        $returnArr = null;
        if ($variableData && ($variableData->name)) {
            $returnArr['mabnahme'] = $variableData->name;
            $returnArr['booking_acc_er'] = $variableData->booking_acc_er;
            $returnArr['booking_acc_ar'] = $variableData->booking_acc_ar;
        }

        return $returnArr;
    }

    public static function get_judge_km($params)
    {
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;
        [$curMnt, $curYre] = explode('-', $params['month_id']);
        $edDate = date('Y-m-d', mktime(0, 0, 0, $curMnt, date('t', mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $km_charge = 0;
        if ($integration == 1) {
            $Query = Db::table('rates_km');
            $Query->where('main_id', $params['judge_id']);
            $Query->where('rate_for', 1); // 1 - Jugement
            $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
            $Query->orderBy('valid_from', 'DESC');
            $Query->select('rate_val');
            $km_rate = $Query->first();

            if ((is_object($km_rate)) && ($km_rate->rate_val != '')) {
                $km_charge = $km_rate->rate_val;
            } else {
                // now lets check rate for the jug in cached table
                $Query = Db::table('monthly_km_judge');
                $Query->where('judg_id', $params['judge_id']);
                $Query->where('month_id', $params['month_id']);
                $Query->select('km');
                $km_rate = $Query->first();
                if ((is_object($km_rate)) && ($km_rate->km != '')) {
                    $km_charge = $km_rate->km;
                } else {
                    $Query1 = Db::table('jugendamt');
                    $Query1->where('id', $params['judge_id']);
                    $Query1->select('km_judge');
                    $judge_km_data = $Query1->first();
                    if ((is_object($judge_km_data)) && ($judge_km_data->km_judge != '')) {
                        $km_charge = $judge_km_data->km_judge;
                    }
                }
            }

        }

        return (float) str_replace(',', '.', $km_charge);
    }

    public static function get_user_satz($params)
    {
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;
        [$curMnt, $curYre] = explode('-', $params['month_id']);
        $edDate = date('Y-m-d', mktime(0, 0, 0, $curMnt, date('t', mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));

        if ($integration == 1) {
            //
            $hourly_rate_value = 0;
            $user_name = '';
            $Query = Db::table('rates');
            $Query->where('main_id', $params['user_id']);
            $Query->where('rate_for', 2); // 1 - Jugement
            $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
            $Query->orderBy('valid_from', 'DESC');
            $Query->select('rate_val');
            $hourly_rate = $Query->first();

            if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '') && ((float) $hourly_rate->rate_val > 0)) {
                $hourly_rate_value = $hourly_rate->rate_val;
            } else {
                // now lets check rate for the jug
                $Query = Db::table('monthly_sallery');
                $Query->where('user_id', $params['user_id']);
                $Query->where('month_id', $params['month_id']);
                $Query->select('satz');
                $hourly_rate = $Query->first();
                if ((is_object($hourly_rate)) && ($hourly_rate->satz != '') && ((float) $hourly_rate->satz > 0)) {
                    $hourly_rate_value = $hourly_rate->satz;
                } elseif (isset($params['user_satz'])) {
                    $hourly_rate_value = $params['user_satz'];
                }
            }

            return ['user_name' => '', 'rate' => (float) str_replace(',', '.', $hourly_rate_value)];
        } else {
            $hourly_rate_value = 0;

            $Query = Db::table('rates');
            $Query->where('main_id', $params['user_id']);
            $Query->where('rate_for', 2); // 1 - Jugement
            $Query->whereRaw(' (valid_from <= ?)', [$edDate]);
            $Query->orderBy('valid_from', 'DESC');
            $Query->select('rate_val');
            $hourly_rate = $Query->first();

            if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '') && ((float) $hourly_rate->rate_val > 0)) {
                $hourly_rate_value = $hourly_rate->rate_val;
            } else {
                // now lets check rate for the jug
                $Query = Db::table('monthly_sallery');
                $Query->where('user_id', $params['user_id']);
                $Query->where('month_id', $params['month_id']);
                $Query->select('satz');
                $hourly_rate = $Query->first();
                if ((is_object($hourly_rate)) && ($hourly_rate->satz != '') && ((float) $hourly_rate->satz > 0)) {
                    $hourly_rate_value = $hourly_rate->satz;
                } elseif (isset($params['user_satz'])) {
                    $hourly_rate_value = $params['user_satz'];
                }
            }

            return ['user_name' => '', 'rate' => (float) str_replace(',', '.', $hourly_rate_value)];

        }

        // for new invoices we need to query salary table thats pending
        // .......

        return null;
    }

    public static function get_freelancer_invoice_entries($params)
    {

        $params['replace_hours'] = ((isset($params['replace_hours'])) && ($params['replace_hours'] == 1)) ? $params['replace_hours'] : 0;

        $integration = $params['integration'];
        $Query = DB::table('freelancers as e');
        $Query->where('e.user_id', $params['user_id']);
        if (isset($params['month_id'])) {
            $Query->where('e.month_year', '=', $params['month_id']);
        }
        $Query->whereRaw("(REPLACE (e.hours, ',','.')>0)");
        $Query->select('e.id', DB::raw('DATE_FORMAT(e.date, "%d.%m.%Y") as date'), 'e.hours', 'e.km', 'e.name as free_name', 'e.description', 'e.user_id', DB::raw('e.date as entry_date'));
        $Query->orderBy('e.date');
        $entries = $Query->get();

        $entry_array = [];
        $return_array = [];
        $month_hours_total = 0;
        $month_km_total = 0;
        $user_ids = null;
        if ((isset($entries)) && is_object($entries) && (count($entries))) {

            foreach ($entries as $key => $entry_values) {
                $entry_array[$entry_values->id]['date'] = $entry_values->date;
                $entry_array[$entry_values->id]['hours'] = (float) str_replace(',', '.', ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : 0);
                $entry_array[$entry_values->id]['hours'] = number_format((float) $entry_array[$entry_values->id]['hours'], 2);

                // special case foe jug=1 where some hours are replaced
                // this code can be improved if we have a new field in tagig table with a flag
                if (((isset($params['judge_id'])) && ($params['judge_id'] == 1) && (isset($entry_values->tatig_id)) && (in_array($entry_values->tatig_id, $special_tatig_array))) || ($params['replace_hours'] == 1)) {
                    $entry_array[$entry_values->id]['hours'] = AdminHelper::replace_hours($entry_array[$entry_values->id]['hours'], '', $entry_values->entry_date);
                    // $entry_array[$entry_values->id]['hours'] = str_replace(".15", ".25", $entry_array[$entry_values->id]['hours']);
                    // $entry_array[$entry_values->id]['hours'] = str_replace(".30", ".50", $entry_array[$entry_values->id]['hours']);
                    // $entry_array[$entry_values->id]['hours'] = str_replace(".45", ".75", $entry_array[$entry_values->id]['hours']);
                }

                $entry_array[$entry_values->id]['km'] = (float) str_replace(',', '.', (($entry_values->km) ? $entry_values->km : 0));

                $month_hours_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['hours']);
                $month_km_total += (float) str_replace(',', '.', $entry_array[$entry_values->id]['km']);

            }
        }
        $return_array['entry_array'] = $entry_array;
        $return_array['month_hours_total'] = $month_hours_total;
        $return_array['month_km_total'] = $month_km_total;
        $return_array['month_addi_percent'] = 0;
        /*if ( (isset($params['apply_setting'])) && (isset($params['current_date_judge'])) && (isset($params['apply_from']))){
            if($params['apply_setting'] == 1 && $params['current_date_judge'] >= $params['apply_from']){
                $return_array['month_addi_percent'] = bcdiv( $return_array['month_hours_total'] / 10,1,2);
                $return_array['month_hours_total'] 	= $return_array['month_hours_total'] + $return_array['month_addi_percent'];
            }
        }*/
        $return_array['month_addi_percent_total'] = ($return_array['month_addi_percent'] > 0) ? $month_hours_total + $return_array['month_addi_percent'] : 0;

        return $return_array;
    }
}
