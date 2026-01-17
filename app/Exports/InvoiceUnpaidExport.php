<?php

namespace App\Exports;

use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;
use App\Models\InvoiceNumber;
use App\Models\Stammdaten;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Log;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class InvoiceUnpaidExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::invoiceUnpaidlist(['year' => $request['year'], 'month_year' => $request['month_year'], 'jugId' => $request['jugId'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function invoiceUnpaidlist($params)
    {
        $InvoiceUnpaidGridField_array = ['GID' => 'id', 'case_name' => 'case_name', 'jud_name' => 'jud_name', 'invoice' => 'invoice', 'month_val' => 'month_val', 'grandMonthHours' => 'grandMonthHours', 'grandTotal' => 'grandTotal', 'paid_amount' => 'paid_amount', 'inv_id' => 'inv_id', 'amount_cell_color' => 'amount_cell_color', 'retArr' => 'retArr'];

        $InvoiceUnpaidGridTitle_array = ['GID' => 'id', 'case_name' => 'Fall', 'jud_name' => 'Jugendamt', 'invoice' => 'Rechnungsnr', 'month_val' => 'Abrechnungsmonat', 'grandMonthHours' => 'Abrechenbare Stunden', 'grandTotal' => 'Rechnung Amt', 'paid_amount' => 'Bezahlt', 'inv_id' => 'Invoice Id', 'amount_cell_color' => 'amount_cell_color'];

        $InvoiceUnpaidGridFieldExport_array = ['case_name' => 'case_name', 'jud_name' => 'jud_name', 'invoice' => 'invoice', 'month_val' => 'month_val', 'grandMonthHours' => 'grandMonthHours', 'grandTotal' => 'grandTotal', 'paid_amount' => 'paid_amount'];

        $month_arr = [];
        if ($params['month_year'] != '' || $params['year'] != '') {
            if ($params['month_year'] != '') {
                $params['month_year'] = ltrim($params['month_year'], ',');
                $month_arr = (isset($params['month_year']) && ! empty($params['month_year'])) ? array_map(null, explode(',', $params['month_year'])) : [];
            } elseif ($params['year'] != '') {
                for ($m = 1; $m <= 12; $m++) {
                    $month_arr[] = date('m', mktime(0, 0, 0, $m, 1, $params['year'])).'-'.$params['year'];
                }
            }
            $integration = $params['mod_check'];
            // $month_year = $params['month_year'];
            $jugId = $params['jugId'];
            $jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;

            $Query = Stammdaten::query()->where('stammdaten.active', 1);
            $Query->join('entries as e', 'stammdaten.id', '=', 'e.case_id');
            $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
            $Query->leftJoin('invoice_number as inv', function ($join) {
                $join->on('inv.case_id', '=', 'e.case_id');
                $join->on('inv.month_year_num', '=', 'e.month_year');
            });
            $Query->where('stammdaten.mod_check', '=', $integration);
            if ($params['month_year'] != '') {
                $Query->whereIn('e.month_year', $month_arr);
            } elseif ($params['year'] != '') {
                $Query->whereRaw('DATE_FORMAT(e.date, "%Y") = '.$params['year'].'');
            }

            if ($jugId > 0) {
                $Query->where('e.entry_judge', '=', $jugId);
            }

            /*if(!isset($params['btn_export'])){
                $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
            }*/

            $params['Order'] = (isset($params['Order']) && $params['Order'] == 'DESC') ? 'DESC' : 'ASC';

            if (isset($params['OrderBy'])) {
                $Query->orderBy($params['OrderBy'], $params['Order']);
            } else {
                $Query->orderBy('month', 'asc');
                $Query->orderBy('stammdaten.case_name', 'asc');
            }

            $Query->groupBy('stammdaten.id');
            $Query->groupBy('e.month_year');

            if (! isset($params['btn_export'])) {
                $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
            }

            $Query->selectRaw("stammdaten.id, stammdaten.case_name,
			sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
			stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge,  
			j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,inv.id as inv_id,inv.invoice,inv.invoice_rate, REPLACE(inv.paid_amount, ',','.') as paid_amount,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name,e.month_year,j.apply_setting,j.percent_judge,j.apply_from,j.apply_till,stammdaten.apply_alternate_rates,stammdaten.show_in_km_entry");

            $data_array = $Query->get();
            $grid_data = [];
            $grid = [];
            $row_count = 0;
            // return $data_array;
            $invoice_rates_arr = [];
            foreach ($data_array as $k1 => $data) {
                $Query = InvoiceNumber::query()->where('case_id', $data['id']);
                $Query->where('month_year_num', '=', $data['month_year']);
                $Query->orderBy('invoice', 'desc');
                $inv_array = $Query->get();
                if (count($inv_array) > 0) {
                    foreach ($inv_array as $inv_data) {
                        if (isset($inv_data['invoice_rate']) && ! empty($inv_data['invoice_rate'])) {
                            $invoice_rates_arr[$inv_data['case_id']][$inv_data['invoice_rate']] = $inv_data['invoice'];
                        }
                    }
                }
                $monthVal1 = explode('-', $data['month']);
                $data['month_val'] = __('months.format_1.'.Str::padLeft($monthVal1[1], 2, '0')).' '.$monthVal1[0];
                $month_value = $data['month_year'];
                // foreach($month_arr as $month_value){

                if (isset($month_value)) {
                    $month_split = explode('-', $month_value);
                    $month_year = $month_value;
                    $month = $month_split[0];
                    $year = isset($month_split[1]) ? $month_split[1] : '00';
                }
                $case_id = $data['id'];
                $stundensatz = $data['stundensatz'];
                $km_charge = $data['km_charge'];
                $apply_alternate_rates = $data['apply_alternate_rates'];
                $show_in_km_entry = $data['show_in_km_entry'];

                $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));
                $actual_judge_main = $data['actual_judge'];

                $judgeDetails = ExportFunctions::caseJudgement(['month_id' => $month_year, 'integration' => $integration, 'case_id' => $case_id, 'month' => $month, 'year' => $year, 'judge_id' => $actual_judge_main]);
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
                if (isset($hourly_rate['rate'])) {
                    $j_satz = str_replace(',', '.', $hourly_rate['rate']);
                }

                $hourly_rate_daily = InvoiceFunctions::get_hourly_rate_daily(['judge_id' => $actual_judge, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'case_satz' => $stundensatz, 'jugendamt_satz' => $j_satz, 'case_apply_alternate_rates' => $apply_alternate_rates]);

                $km_charge = InvoiceFunctions::get_case_km_charge(['jugendamt_id' => $actual_judge, 'month_id' => $month_year, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'jugendamt_km_judge' => $j_km_judge, 'km_charge' => $km_charge]);

                $km_charge_daily = InvoiceFunctions::get_case_km_charge_daily(['jugendamt_id' => $actual_judge, 'month_id' => $month_year, 'month' => $month, 'year' => $year, 'case_id' => $case_id, 'integration' => $integration, 'jugendamt_km_judge' => $j_km_judge, 'km_charge' => $km_charge]);

                $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                $date_nov_2021 = date('Y-m-d', mktime(0, 0, 0, 10, 30, 2021));
                foreach ($hourly_rate_daily['date_ranges'] as $jKey => $date_ranges) {
                    if (isset($invoice_rates_arr[$case_id][$date_ranges['hourly_rate']]) && ! empty($invoice_rates_arr[$case_id][$date_ranges['hourly_rate']])) {
                        $data['invoice'] = $invoice_rates_arr[$case_id][$date_ranges['hourly_rate']];
                    } else {
                        $data['invoice'] = (isset($data['invoice']) && $data['invoice'] != '') ? $data['invoice'] : '';
                    }

                    if ($actual_judge == '1') {
                        $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 1, 'month_id' => $month_year, 'case_id' => $case_id, 'apply_setting' => $apply_setting, 'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                        $handgeld = 0;
                    } else {
                        $handgeld = InvoiceFunctions::get_handgeld_value(['case_id' => $case_id, 'month_id' => $month_year]);
                        $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 1, 'month_id' => $month_year, 'case_id' => $case_id, 'apply_setting' => $apply_setting, 'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                    }

                    $live_dt = env('APP_GO_LIVE_MONTH');
                    $betrag = 0;
                    $total_km = 0;
                    $data['grandMonthHours'] = 0;
                    $data['grandTotal'] = 0;
                    if (count($retArr['entry_array']) > 0) {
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

                        $total = (($betrag) + ($total_km) + ($handgeld));

                        $cell_color = 'green';
                        if ($total > $data['paid_amount']) {
                            $cell_color = 'red';
                        }
                        $data['grandTotal'] += (float) $total;
                        $data['paid_amount'] = $data['paid_amount'];
                        $data['amount_cell_color'] = $cell_color;
                        // }

                        $cell_color = 'green';
                        if ($data['grandTotal'] > $data['paid_amount']) {
                            $cell_color = 'red';
                        }
                        $data['amount_cell_color'] = $cell_color;
                        $data['retArr'] = $retArr;
                        // Log::info($data);
                        if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                            foreach ($InvoiceUnpaidGridFieldExport_array as $grd_field => $db_field) {
                                $data['grandTotal'] = number_format((float) $data['grandTotal'], 2, '.', '');
                                $data['paid_amount'] = number_format((float) $data['paid_amount'], 2, '.', '');
                                $data['grandMonthHours'] = number_format((float) $data['grandMonthHours'], 2, '.', '');
                                $grid_data[$row_count][$grd_field] = $data[$db_field];
                            }
                        } else {
                            foreach ($InvoiceUnpaidGridField_array as $grd_field => $db_field) {
                                $data['grandTotal'] = number_format((float) $data['grandTotal'], 2, '.', '');
                                $data['paid_amount'] = number_format((float) $data['paid_amount'], 2, '.', '');
                                $data['grandMonthHours'] = number_format((float) $data['grandMonthHours'], 2, '.', '');
                                $grid_data[$row_count][$grd_field] = $data[$db_field];
                            }
                        }
                        $row_count++;
                    }
                }
            }
            $grid['title'] = $InvoiceUnpaidGridTitle_array;
            $grid['data'] = $grid_data;
            /*if(!isset($params['btn_export'])){
                $grid['total_records']	=	$total_data[0]['count_records'];
            }*/

            if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                return $grid_data;
            } else {
                return $grid;
            }
        }
    }

    public function headings(): array
    {
        $request = request()->all();
        $header_arr = ['Fall', 'Jugendamt', 'Rechnungsnr', 'Abrechnungsmonat', 'Abrechenbare Stunden', 'Rechnung Amt', 'Bezahlt'];
        // return $header_arr;
        if ($request['month_name'] != '') {
            $request['month_name'] = ltrim($request['month_name'], ',');
        }

        return [
            ['Offene Posten  -'.$request['month_name'].' '.$request['year']],
            [''],
            $header_arr,
        ];
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A3:G3')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');

                // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $this->tot_rows += 3;
                $event->sheet->getDelegate()->getStyle('A3:G'.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A3:G3')
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A3:G3')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A1')
                    ->getFont()
                    ->setBold(true);

            },

        ];

    }
}
