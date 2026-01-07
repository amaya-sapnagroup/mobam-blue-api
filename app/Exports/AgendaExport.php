<?php

namespace App\Exports;

use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFreelancerFunctions;
use App\CustomClass\InvoiceFunctions;
use App\Models\InvoiceNumber;
use App\Models\InvoiceNumberFreelancer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AgendaExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function array(): array
    {
        // return User::all();
        $request = request()->all();
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        if ($request['bill_type'] == 1) {
            $field_array = $this->getSageInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration, 'jugId' => $request['jugId'], 'month' => $request['month'], 'year' => $request['year']]);
            // return response()->json($field_array);
        } else {
            $field_array = self::getSageUserInvoiceData([
                'month_id' => $request['month_year'],
                'integration' => $integration,
                'user_id' => $request['user_id'],
                'month' => $request['month'],
                'year' => $request['year'],
                'fester' => $request['fester'],
                'userArr' => $request['userArr'] ?? null,
            ]);
            // $field_array=[];
            // return $returnArr[] = $field_array;
        }
        $month = $request['month'];
        $year = $request['year'];
        $returnArr = [];

        if (is_array($field_array)) {

            if (($request['fester'] == 1) && ($request['bill_type'] == 0)) {
                // freelancers
                foreach ($field_array as $f => $value1) {
                    // for freelancers
                    if ($request['bill_type'] == 0) {
                        $h_konto = $value1['booking_acc_er'];
                        $h_gkonto = $value1['customer_account'];
                        $km_konto = '4031';
                        $km_gkonto = $value1['customer_account'];
                    } else {
                        $h_konto = $value1['customer_account'];
                        $h_gkonto = $value1['booking_acc_ar'];
                        $km_konto = $value1['customer_account'];
                        $km_gkonto = '8031';
                    }
                    $freelancer_entry = (isset($value1['freelancer_entry'])) ? $value1['freelancer_entry'] : 0;
                    $ap_year = substr($year, 2, 2);
                    $initials = '';
                    if (isset($value1['u_firstname'])) {
                        $u_firstname = trim($value1['u_firstname']);
                        $u_lastname = trim($value1['u_lastname']);

                        $initials = strtoupper(Str::substr($u_firstname, 0, 1)).strtoupper(Str::substr($u_lastname, 0, 1));
                    }
                    if ($freelancer_entry == 1) {
                        $value1['invoice_months_hrs_sum'] = $value1['freelancer_total'];
                        $buchtext = $initials.' Team '.$month.$ap_year;
                        // $h_gkonto = '4010';
                        $h_konto = '4010';
                        $h_gkonto = $value1['customer_account'];
                    } else {
                        if ($request['bill_type'] == 0) {
                            $buchtext = $initials.' '.$value1['case_ref_id'].' '.$month.$ap_year;
                        } else {
                            if (trim($initials) != '') {
                                $buchtext = $value1['invoice_last_name'].' '.$month.$ap_year.' '.$initials;
                            } else {
                                $buchtext = $value1['invoice_last_name'].' '.$month.$ap_year.' '.$value1['invoice_no'];
                            }
                        }
                    }
                    // fputcsv($fd, array(0,0,$h_gkonto,$value['invoice_no'],0,$value['invoice_date'],$h_konto,0,0,0,$buchtext,0,0,$inv_amt[0],$inv_amt[1],0,0,0,0,0,0,0,0,0,0,0));

                    $returnArr[] = [$value1['invoice_months_hrs_sum'], '', $h_gkonto, $value1['invoice_no'], '', $value1['invoice_date'], $h_konto, '', '', '', $buchtext, '', '', ''];

                    if ($freelancer_entry != 1) {
                        // fputcsv($fd, array(0,0,$km_gkonto,$value['invoice_no'],0,$value['invoice_date'],$km_konto,0,0,0,$buchtext,0,0,$inv_amt_dist[0],$inv_amt_dist[1],0,0,0,0,0,0,0,0,0,0,0));
                        $returnArr[] = [$value1['invoice_km_dist_sum'], '', $km_gkonto, $value1['invoice_no'], '', $value1['invoice_date'], $km_konto, '', '', '', $buchtext, '', '', ''];
                    }
                }
            } else {
                foreach ($field_array as $f => $value1) {

                    foreach ($value1 as $f1 => $value) {

                        if (is_array($value)) {
                            if ($request['bill_type'] == 0) {
                                $h_konto = $value['booking_acc_er'];
                                $h_gkonto = $value['customer_account'];
                                $km_konto = '4031';
                                $km_gkonto = $value['customer_account'];
                            } else {
                                $h_konto = $value['customer_account'];
                                $h_gkonto = $value['booking_acc_ar'];
                                $km_konto = $value['customer_account'];
                                $km_gkonto = '8031';
                            }
                            $freelancer_entry = (isset($value['freelancer_entry'])) ? $value['freelancer_entry'] : 0;
                            $ap_year = substr($year, 2, 2);
                            $initials = '';
                            if (isset($value['u_firstname'])) {
                                $u_firstname = trim($value['u_firstname']);
                                $u_lastname = trim($value['u_lastname']);

                                $initials = strtoupper(Str::substr($u_firstname, 0, 1)).strtoupper(Str::substr($u_lastname, 0, 1));
                            }
                            if ($freelancer_entry == 1) {
                                $value['invoice_months_hrs_sum'] = $value['freelancer_total'];
                                $buchtext = $initials.' Team '.$month.$ap_year;
                                // $h_gkonto = '4010';
                                $h_konto = '4010';
                                $h_gkonto = $value['customer_account'];
                            } else {
                                if ($request['bill_type'] == 0) {
                                    $buchtext = $initials.' '.$value['case_ref_id'].' '.$month.$ap_year;
                                } else {
                                    if (trim($initials) != '') {
                                        $buchtext = $value['invoice_last_name'].' '.$month.$ap_year.' '.$initials;
                                    } else {
                                        $buchtext = $value['invoice_last_name'].' '.$month.$ap_year.' '.$value['invoice_no'];
                                    }
                                }
                            }
                            // fputcsv($fd, array(0,0,$h_gkonto,$value['invoice_no'],0,$value['invoice_date'],$h_konto,0,0,0,$buchtext,0,0,$inv_amt[0],$inv_amt[1],0,0,0,0,0,0,0,0,0,0,0));

                            $returnArr[] = [$value['invoice_months_hrs_sum'], '', $h_gkonto, $value['invoice_no'], '', $value['invoice_date'], $h_konto, '', '', '', $buchtext, '', '', ''];
                            $km_tick_changes = env('APP_KM_TICK_CHANGES');
                            if (strtotime(date('Y-m-d')) >= strtotime($km_tick_changes)) {
                                if ($value['km_selecttick'] == 1) {
                                    $returnArr[] = [$value['invoice_km_dist_sum'], '', $km_gkonto, $value['invoice_no'], '', $value['invoice_date'], $km_konto, '', '', '', $buchtext, '', '', ''];
                                }
                            } else {
                                if ($freelancer_entry != 1) {
                                    // fputcsv($fd, array(0,0,$km_gkonto,$value['invoice_no'],0,$value['invoice_date'],$km_konto,0,0,0,$buchtext,0,0,$inv_amt_dist[0],$inv_amt_dist[1],0,0,0,0,0,0,0,0,0,0,0));
                                    $returnArr[] = [$value['invoice_km_dist_sum'], '', $km_gkonto, $value['invoice_no'], '', $value['invoice_date'], $km_konto, '', '', '', $buchtext, '', '', ''];
                                }
                            }
                        }

                    }
                }
            }

        }

        return $returnArr;
        /* return [
             ['Amaya','amaya@sapnagroup.com']
         ];*/
    }

    public function headings(): array
    {
        return [
            'Umsatz in Euro', 'Steuerschlüssel', 'Gegenkonto', 'Beleg1', 'Beleg2', 'Datum', 'Konto', 'Kost1', 'Kost2', 'Skonto in Euro', 'Buchungstext', 'Umsatzsteuer-ID', 'Zusatzart', 'Zusatzinformation',
        ];
    }

    public function getSageInvoiceData($params)
    {
        $integration = $params['integration'];
        $month_id = $params['month_id'];
        $jugId = $params['jugId'];
        $month = $params['month'];
        $year = $params['year'];
        $jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;

        $Query = DB::table('stammdaten as s');
        $Query->select('s.id as case_id', 's.case_name', 's.asd', 's.postcode', 's.km_entry', 's.co_worker_id', 's.co_worker_id2', 's.case_ref_id', 's.stundensatz', 's.km_charge', DB::raw("SUBSTRING_INDEX(s.case_name, ' ', -1) as case_lname"), 'j.id as actual_judge', 'j.name', 'j.address', 'j.postcode', 'j.town', 'j.id', 'j.customer_account', 'j.satz', 'j.km_judge', 'a.last_name', 'a.first_name', DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"), DB::raw("sum(if(REPLACE(e.hours, ',','.') > 0,e.hours,REPLACE(e.total_hours_1, ',','.'))) as month_hours"), DB::raw("sum(REPLACE(e.km, ',','.')) as month_km"), 'j.apply_setting', 'j.percent_judge', 'j.apply_from', 'j.apply_till', 's.apply_alternate_rates', 's.show_in_km_entry', 'j.km_selecttick');
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->leftJoin('users as a', 'a.id', '=', 's.social_worker_id');
        $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->where('s.mod_check', '=', $integration);
        $Query->where('e.month_year', '=', $month_id);
        if ($jugId > 0) {
            $Query->where('e.entry_judge', '=', $jugId);
        }
        $Query->groupBy('s.id');
        $Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');
        $Query->orderBy('s.case_name');
        $case_data = $Query->get();
        $returnArr = null;
        if ((isset($case_data)) && (is_object($case_data)) && count($case_data)) {
            $total_Cases = count($case_data);
            for ($i = 0; $i < count($case_data); $i++) {
                $case_id = $case_data[$i]->case_id;
                $case_name = $case_data[$i]->case_name;
                $betreuer = $case_data[$i]->last_name;
                $u_firstname = $case_data[$i]->first_name;
                $case_ref_id = $case_data[$i]->case_ref_id;
                $u_lastname = $betreuer;
                $month_hours = $case_data[$i]->month_hours;
                $month_km = $case_data[$i]->month_km;
                $stundensatz = $case_data[$i]->stundensatz;
                $km_charge = $case_data[$i]->km_charge;
                $apply_alternate_rates = $case_data[$i]->apply_alternate_rates;
                $show_in_km_entry = $case_data[$i]->show_in_km_entry;
                $km_selecttick = $case_data[$i]->km_selecttick;
                $actual_judge_main = $case_data[$i]->actual_judge;

                $judgeDetails = ExportFunctions::caseJudgement(['month_id' => $month_id, 'integration' => $integration, 'case_id' => $case_id, 'month' => $month, 'year' => $year, 'judge_id' => $actual_judge_main]);
                // $km_selecttick  =  $judgeDetails['km_selecttick'];
                $mabnahme = '';
                $booking_acc_er = '';
                $booking_acc_ar = '';
                $mabhnArr = ExportFunctions::caseMabnahmeSageXML(['case_id' => $case_id, 'month_id' => $month_id]);
                if (isset($mabhnArr['mabnahme'])) {
                    $mabnahme = $mabhnArr['mabnahme'];
                    $booking_acc_er = $mabhnArr['booking_acc_er'];
                    $booking_acc_ar = $mabhnArr['booking_acc_ar'];
                }
                if ((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)) {
                    $customer_account = $judgeDetails['customer_account'];
                    $actual_judge = $judgeDetails['judgeId'];
                    $j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
                    $j_satz = str_replace(',', '.', $j_satz);
                    $j_name = $judgeDetails['name'];
                    $j_address = $judgeDetails['address'];
                    $j_postcode = $judgeDetails['postcode'];
                    $j_town = $judgeDetails['town'];
                    $j_km_judge = $judgeDetails['km_judge'];
                    $apply_setting = $judgeDetails['apply_setting'];
                    $percent_judge = $judgeDetails['percent_judge'];
                    $apply_from = $judgeDetails['apply_from'];
                    $apply_till = $judgeDetails['apply_till'];
                } else {
                    $customer_account = $case_data[$i]->customer_account;
                    $actual_judge = $case_data[$i]->actual_judge;
                    $j_satz = ((isset($case_data[$i]->satz) && $case_data[$i]->satz > 0) ? $case_data[$i]->satz : 0);
                    $j_satz = str_replace(',', '.', $j_satz);
                    $j_name = $case_data[$i]->name;
                    $j_address = $case_data[$i]->address;
                    $j_postcode = $case_data[$i]->postcode;
                    $j_town = $case_data[$i]->town;
                    $j_km_judge = $case_data[$i]->km_judge;
                    $apply_setting = $case_data[$i]->apply_setting;
                    $percent_judge = $case_data[$i]->percent_judge;
                    $apply_from = $case_data[$i]->apply_from;
                    $apply_till = $case_data[$i]->apply_till;
                }

                $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));

                $show_in_km_entry = InvoiceFunctions::show_in_km_entry(['case_id' => $case_id, 'month_id' => $month_id, 'show_in_km_entry' => $show_in_km_entry, 'integration' => $integration, 'jugendamt_id' => $actual_judge, 'current_date_judge' => $current_date_judge, 'date_aug_2020' => $date_aug_2020]);

                $hourly_rate = InvoiceFunctions::get_hourly_rate(['judge_id' => $actual_judge, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'case_satz' => $stundensatz, 'jugendamt_satz' => $j_satz, 'case_apply_alternate_rates' => $apply_alternate_rates]);
                if (isset($hourly_rate['rate'])) {
                    $j_satz = str_replace(',', '.', $hourly_rate['rate']);
                }

                $hourly_rate_daily = InvoiceFunctions::get_hourly_rate_daily(['judge_id' => $actual_judge, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'case_satz' => $stundensatz, 'jugendamt_satz' => $j_satz, 'case_apply_alternate_rates' => $apply_alternate_rates]);

                $km_charge = InvoiceFunctions::get_case_km_charge(['jugendamt_id' => $actual_judge, 'month_id' => $month_id, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'jugendamt_km_judge' => $j_km_judge, 'km_charge' => $km_charge]);

                $km_charge_daily = InvoiceFunctions::get_case_km_charge_daily(['jugendamt_id' => $actual_judge, 'month_id' => $month_id, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'jugendamt_km_judge' => $j_km_judge, 'km_charge' => $km_charge]);

                $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                $date_nov_2021 = date('Y-m-d', mktime(0, 0, 0, 10, 30, 2021));
                foreach ($hourly_rate_daily['date_ranges'] as $jKey => $date_ranges) {
                    if ($actual_judge == '1') {
                        $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 1, 'agenda_export' => 1, 'month_id' => $month_id, 'case_id' => $case_id, 'apply_setting' => $apply_setting,
                            'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                        $handgeld = 0;
                    } else {
                        $handgeld = InvoiceFunctions::get_handgeld_value(['case_id' => $case_id, 'month_id' => $month_id]);
                        $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 0, 'agenda_export' => 1, 'month_id' => $month_id, 'case_id' => $case_id, 'apply_setting' => $apply_setting,
                            'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                    }
                    if (count($retArr['entry_array']) > 0) {
                        $live_dt = env('APP_GO_LIVE_MONTH');
                        $betrag = 0;
                        $total_km = 0;
                        if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_hours'])) && (count($retArr['invoice_table_1_hours']) > 0)) {
                            $month_addi_percent = isset($retArr['month_addi_percent']) ? $retArr['month_addi_percent'] : 0;
                            foreach ($retArr['invoice_table_1_hours'] as $k => $v) {
                                $v = (($v) + ($month_addi_percent));
                                $tot_betrag = $v * (float) str_replace("'", '', $k);
                                $betrag += $tot_betrag;
                            }
                        } else {
                            if (isset($retArr['month_hours_total'])) {
                                $betrag = $retArr['month_hours_total'];
                            }
                            if ($j_satz > 0) {
                                $betrag = (($betrag) * ($j_satz));
                            }
                        }

                        $km_tick_changes = env('APP_KM_TICK_CHANGES');
                        if (strtotime(date('Y-m-d')) >= strtotime($km_tick_changes)) {
                            if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_kms'])) && (count($retArr['invoice_table_1_kms']) > 0) && ($km_selecttick == 1)) {
                                foreach ($retArr['invoice_table_1_kms'] as $k => $v) {
                                    $tot_km = $v * (float) str_replace("'", '', $k);
                                    $total_km += $tot_km;
                                }
                            } elseif ($km_selecttick == 1) {
                                if (isset($retArr['month_km_total'])) {
                                    $total_km = $retArr['month_km_total'];
                                }
                                if ($km_charge > 0) {
                                    $total_km = (($total_km) * ($km_charge));
                                }
                            }
                        } else {
                            if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_kms'])) && (count($retArr['invoice_table_1_kms']) > 0) && ($show_in_km_entry == 1)) {
                                foreach ($retArr['invoice_table_1_kms'] as $k => $v) {
                                    $tot_km = $v * (float) str_replace("'", '', $k);
                                    $total_km += $tot_km;
                                }
                            } elseif ($show_in_km_entry == 1) {
                                if (isset($retArr['month_km_total'])) {
                                    $total_km = $retArr['month_km_total'];
                                }
                                if ($km_charge > 0) {
                                    $total_km = (($total_km) * ($km_charge));
                                }
                            }
                        }

                        $total = (($betrag) + ($total_km) + ($handgeld));

                        $invoice_number = InvoiceNumber::generate_invoice_number($params['month'], $params['year'], ((isset($case_data[$i])) ? $case_name : ''), $case_id, 1, $actual_judge, $total, $date_ranges['hourly_rate']);

                        $current_date = date('t.m.Y', strtotime('01-'.$params['month'].'-'.$params['year']));
                        $returnArr[$case_id][$jKey]['invoice_months_hrs_sum'] = number_format($betrag, 2, ',', '');
                        $returnArr[$case_id][$jKey]['invoice_km_dist_sum'] = number_format($total_km, 2, ',', '');
                        $returnArr[$case_id][$jKey]['invoice_date'] = $current_date;
                        $returnArr[$case_id][$jKey]['invoice_no'] = $invoice_number;
                        $returnArr[$case_id][$jKey]['invoice_last_name'] = $case_name;
                        $returnArr[$case_id][$jKey]['booking_acc_ar'] = $booking_acc_ar;
                        $returnArr[$case_id][$jKey]['u_firstname'] = $u_firstname;
                        $returnArr[$case_id][$jKey]['u_lastname'] = $u_lastname;
                        $returnArr[$case_id][$jKey]['booking_acc_er'] = $booking_acc_er;
                        $returnArr[$case_id][$jKey]['customer_account'] = $customer_account;
                        $returnArr[$case_id][$jKey]['case_ref_id'] = $case_ref_id;
                        $returnArr[$case_id][$jKey]['case_judge_id'] = $actual_judge;
                        $returnArr[$case_id][$jKey]['km_selecttick'] = $case_data[$i]->km_selecttick;
                    }
                }
            }
        }

        return $returnArr;
    }

    public static function getSageUserInvoiceData($params)
    {
        $integration = $params['integration'];
        $month_id = $params['month_id'];
        $user_id = $params['user_id'];
        $month = $params['month'];
        $year = $params['year'];
        $fester = $params['fester'];
        // $userArr = isset($params['userArr']) ? array_map('intval', explode(',', $params['userArr'])) : [];
        $user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
        $returnArr = null;

        $invoice_data = InvoiceFreelancerFunctions::freelancer_invoice_data([
            'user_id' => $user_id,
            'month' => $month,
            'year' => $year,
            'month_id' => $month_id,
            'integration' => $integration,
            'userArr' => $params['userArr'] ?? null,
        ]);

        $f_case_data = InvoiceFreelancerFunctions::case_data_main_freelancer(['user_id' => $user_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id, 'integration' => $integration]);

        $freelancer_ids = [];

        // Log::info($invoice_data);
        if (((isset($invoice_data)) && (isset($invoice_data['case_data'])) && count($invoice_data['case_data'])) || (count($f_case_data) > 0)) {
            $total_Cases = count($invoice_data['case_data']);
            $previous_free_id = 0;
            $arr_cnt = 0;
            if (count($invoice_data['case_data']) > 0) {
                for ($i = 0; $i < count($invoice_data['case_data']); $i++) {
                    $params['case_data'] = $invoice_data['case_data'][$i];
                    $booking_acc_er = '';
                    $booking_acc_ar = '';
                    $mabhnArr = ExportFunctions::caseMabnahmeSageXML(['case_id' => $params['case_data']->case_id, 'month_id' => $month_id]);
                    if (isset($mabhnArr['mabnahme'])) {
                        // $mabnahme = $mabhnArr['mabnahme'];
                        $booking_acc_er = $mabhnArr['booking_acc_er'];
                        $booking_acc_ar = $mabhnArr['booking_acc_ar'];
                    }

                    $month_hours_total = $params['case_data']->entries['month_hours_total'] + $params['case_data']->entries['month_hours_non_total'];
                    $live_dt = env('APP_GO_LIVE_MONTH');
                    $total = 0;
                    $invoice_months_hrs_sum = 0;
                    $invoice_km_dist_sum = 0;
                    if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($params['case_data']->entries['invoice_table_1_hours'])) && (count($params['case_data']->entries['invoice_table_1_hours']) > 0)) {
                        // in new invoices there could be multiple rates in given month
                        $month_addi_percent = isset($params['case_data']->entries['month_addi_percent']) ? $params['case_data']->entries['month_addi_percent'] : 0;
                        foreach ($params['case_data']->entries['invoice_table_1_hours'] as $k => $v) {
                            $v = (($v) + ($month_addi_percent));

                            if ((isset($params['case_data']->entries['invoice_table_1_hours_non'][$k])) && ($params['case_data']->entries['invoice_table_1_hours_non'][$k] > 0)) {
                                $v += $params['case_data']->entries['invoice_table_1_hours_non'][$k];
                            }
                            // if both hour value and rate value are 0 then we skip showing in table
                            if (((float) $v == 0) && ((float) $k == 0)) {
                                continue;
                            }
                            $invoice_amount_row = 0;
                            $invoice_amount_row = ((($v) * (float) str_replace("'", '', $k)) + ($month_addi_percent));
                            // Log::info($invoice_amount_row);
                            $total += $invoice_amount_row;
                            $invoice_months_hrs_sum += $invoice_amount_row;
                            // Log::info($total);

                        }

                    } else {
                        $total = $month_hours_total * $params['case_data']->hourly_rate['rate'];
                        $invoice_months_hrs_sum = $month_hours_total * $params['case_data']->hourly_rate['rate'];
                    }

                    if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($params['case_data']->entries['invoice_table_1_kms'])) && (count($params['case_data']->entries['invoice_table_1_kms']) > 0) && ($params['case_data']->show_in_km_entry == 1)) {
                        // in new invoices there could be multiple rates in given month
                        // $tot_km = $params['case_data']->entries['month_km_total'] + $params['case_data']->entries['month_km_non_total'];
                        $tot_km = $params['case_data']->entries['month_km_total'];
                        foreach ($params['case_data']->entries['invoice_table_1_kms'] as $k => $v) {

                            // if both hour value and rate value are 0 then we skip showing in table
                            if (((float) $v == 0) && ((float) $k == 0)) {
                                continue;
                            }
                            $invoice_amount_row_km = 0;
                            $invoice_amount_row_km = $v * (float) str_replace("'", '', $k);
                            $total += $invoice_amount_row_km;
                            $invoice_km_dist_sum += $invoice_amount_row_km;
                        }

                    } elseif ($params['case_data']->show_in_km_entry == 1) {
                        // $tot_km = $params['case_data']->entries['month_km_total'] + $params['case_data']->entries['month_km_non_total'];
                        $tot_km = $params['case_data']->entries['month_km_total'];
                        $total += $tot_km * $params['case_data']->case_km_charge;
                        $invoice_km_dist_sum += $tot_km * $params['case_data']->case_km_charge;
                    }

                    if ($params['case_data']->handgeld) {
                        $total += $params['case_data']->handgeld;
                    }

                    $invoice_number = InvoiceNumberFreelancer::generate_invoice_number($params['month'], $params['year'], $params['case_data']->freelancer_id, $params['case_data']->freelancer_first_name.' '.$params['case_data']->freelancer_first_name, ((isset($params['case_data']->case_name)) ? $params['case_data']->case_name : ''), $params['case_data']->case_id, $total, $params['case_data']->hourly_rate['rate']);

                    // $invoice_number = 0;
                    $current_date = date('t.m.Y', strtotime('01-'.$params['month'].'-'.$params['year']));
                    $returnArr[$arr_cnt]['invoice_months_hrs_sum'] = number_format($invoice_months_hrs_sum, 2, ',', '');
                    $returnArr[$arr_cnt]['invoice_km_dist_sum'] = number_format($invoice_km_dist_sum, 2, ',', '');
                    $returnArr[$arr_cnt]['invoice_date'] = $current_date;
                    $returnArr[$arr_cnt]['invoice_no'] = $invoice_number;
                    $returnArr[$arr_cnt]['invoice_last_name'] = $params['case_data']->case_name;
                    $returnArr[$arr_cnt]['booking_acc_ar'] = $booking_acc_ar;
                    $returnArr[$arr_cnt]['u_firstname'] = $params['case_data']->freelancer_first_name;
                    $returnArr[$arr_cnt]['u_lastname'] = $params['case_data']->freelancer_last_name;
                    $returnArr[$arr_cnt]['booking_acc_er'] = $booking_acc_er;
                    $returnArr[$arr_cnt]['customer_account'] = $params['case_data']->vendor_account;
                    $returnArr[$arr_cnt]['case_ref_id'] = $params['case_data']->case_ref_id;
                    $returnArr[$arr_cnt]['case_judge_id'] = $params['case_data']->judge_id;
                    $returnArr[$arr_cnt]['u_free_id'] = $params['case_data']->freelancer_id;
                    $returnArr[$arr_cnt]['bic'] = $params['case_data']->bic;
                    $returnArr[$arr_cnt]['iban'] = $params['case_data']->iban;
                    $arr_cnt++;
                    // check if any entry exists in the freelancer table
                    if (($i == ($total_Cases - 1)) || ((isset($invoice_data['case_data'][$i + 1]->freelancer_id)) && ($invoice_data['case_data'][$i]->freelancer_id != $invoice_data['case_data'][$i + 1]->freelancer_id))) {
                        $entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers(['user_id' => $invoice_data['case_data'][$i]->freelancer_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id]);
                        if ((isset($entries)) && is_array($entries) && count($entries) && isset($entries['month_satz_total']) && ($entries['month_satz_total'] > 0)) {
                            if (is_array($entries['entry_array'])) {
                                $freelancer_ids = array_merge($freelancer_ids, array_keys($entries['entry_array']));
                            }

                            $invoice_number_free = InvoiceNumberFreelancer::generate_invoice_number($params['month'], $params['year'], $params['case_data']->freelancer_id, $params['case_data']->freelancer_first_name.' '.$params['case_data']->freelancer_last_name, '', 0, $entries['grand_total_with_rate'], $entries['freelancer_rate']);

                            $returnArr[$arr_cnt]['invoice_months_hrs_sum'] = number_format($entries['month_satz_total'], 2, ',', '');
                            $returnArr[$arr_cnt]['invoice_km_dist_sum'] = number_format($entries['month_km_total'], 2, ',', '');
                            $returnArr[$arr_cnt]['invoice_date'] = $current_date;
                            $returnArr[$arr_cnt]['invoice_no'] = $invoice_number_free;
                            $returnArr[$arr_cnt]['invoice_last_name'] = $params['case_data']->case_name;
                            $returnArr[$arr_cnt]['booking_acc_ar'] = $booking_acc_ar;
                            $returnArr[$arr_cnt]['u_firstname'] = $params['case_data']->freelancer_first_name;
                            $returnArr[$arr_cnt]['u_lastname'] = $params['case_data']->freelancer_last_name;
                            $returnArr[$arr_cnt]['booking_acc_er'] = ($booking_acc_er != '') ? $booking_acc_er : '4010';
                            $returnArr[$arr_cnt]['customer_account'] = $params['case_data']->vendor_account;
                            $returnArr[$arr_cnt]['case_ref_id'] = $params['case_data']->case_ref_id;
                            $returnArr[$arr_cnt]['case_judge_id'] = $params['case_data']->judge_id;
                            $returnArr[$arr_cnt]['u_free_id'] = $params['case_data']->freelancer_id;
                            $returnArr[$arr_cnt]['bic'] = $params['case_data']->bic;
                            $returnArr[$arr_cnt]['iban'] = $params['case_data']->iban;
                            $arr_cnt++;
                        }
                    }
                    $previous_free_id = $invoice_data['case_data'][$i]->freelancer_id;
                }
            }

            if (count($f_case_data) > 0) {
                for ($i = 0; $i < count($f_case_data); $i++) {
                    $params['case_data'] = $f_case_data[$i];

                    $f_case_data_entries = InvoiceFreelancerFunctions::get_invoice_entries_freelancers(['user_id' => $f_case_data[$i]->freelancer_id, 'month' => $month, 'year' => $year, 'month_id' => $month_id, 'integration' => $integration, 'skip_ids' => $freelancer_ids]);

                    if ((isset($f_case_data_entries)) && is_array($f_case_data_entries) && count($f_case_data_entries) && isset($f_case_data_entries['grand_total_with_rate']) && ($f_case_data_entries['grand_total_with_rate'] > 0)) {

                        $invoice_number_free = InvoiceNumberFreelancer::generate_invoice_number($params['month'], $params['year'], $params['case_data']->freelancer_id, $params['case_data']->freelancer_first_name.' '.$params['case_data']->freelancer_last_name, '', 0, $f_case_data_entries['grand_total_with_rate'], $f_case_data_entries['freelancer_rate']);

                        $total = $f_case_data_entries['grand_total_with_rate'];
                        $current_date = date('t.m.Y', strtotime('01-'.$params['month'].'-'.$params['year']));
                        $returnArr[$arr_cnt]['invoice_months_hrs_sum'] = number_format($total, 2, ',', '');
                        $returnArr[$arr_cnt]['invoice_km_dist_sum'] = 0;
                        $returnArr[$arr_cnt]['invoice_date'] = $current_date;
                        $returnArr[$arr_cnt]['invoice_no'] = $invoice_number_free;
                        $returnArr[$arr_cnt]['invoice_last_name'] = '';
                        $returnArr[$arr_cnt]['booking_acc_ar'] = '';
                        $returnArr[$arr_cnt]['u_firstname'] = $f_case_data[$i]->freelancer_first_name;
                        $returnArr[$arr_cnt]['u_lastname'] = $f_case_data[$i]->freelancer_last_name;
                        $returnArr[$arr_cnt]['booking_acc_er'] = '4010';
                        $returnArr[$arr_cnt]['customer_account'] = '';
                        $returnArr[$arr_cnt]['case_ref_id'] = 0;
                        $returnArr[$arr_cnt]['case_judge_id'] = 0;
                        $returnArr[$arr_cnt]['u_free_id'] = $f_case_data[$i]->freelancer_id;
                        $returnArr[$arr_cnt]['bic'] = '';
                        $returnArr[$arr_cnt]['iban'] = '';
                        $returnArr[$arr_cnt]['freelancer_team_entry'] = 1;
                        $arr_cnt++;
                    }

                }
            }

        }

        return $returnArr;
    }
}
