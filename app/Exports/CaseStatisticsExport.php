<?php

namespace App\Exports;

use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;
use App\Models\Jugendamt;
use App\Models\Stammdaten;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class CaseStatisticsExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::caseStatisticslist(['jugId' => $request['jugId'], 'jud_name' => $request['jud_name'], 'mod_check' => $request['mod_check'], 'year' => $request['year'], 'month_year' => $request['month_year'], 'month_name' => $request['month_name'], 'btn_export' => $request['btn_export']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function caseStatisticslist($params)
    {
        $CaseStatisticsGridField_array = ['GID' => 'id', 'month_val' => 'month_val', 'jud_name' => 'jud_name', 'case_id_count' => 'case_id_count', 'grandMonthHours' => 'grandMonthHours', 'grandMonthHoursNon' => 'grandMonthHoursNon', 'grandMonthKm' => 'grandMonthKm', 'grandMonthKmNon' => 'grandMonthKmNon', 'grandTotalDrive' => 'grandTotalDrive', 'grandTotal' => 'grandTotal'];

        $CaseStatisticsGridTitle_array = ['GID' => 'id', 'month_val' => 'Monat', 'jud_name' => 'Jugendamt', 'case_id_count' => 'Anzahl Fälle', 'grandMonthHours' => 'Abrechenbare Stunden', 'grandMonthHoursNon' => 'Nicht abrechenbare Stunden', 'grandMonthKm' => 'Abgerechnete km', 'grandMonthKmNon' => 'Nicht abrechenbare km', 'grandTotalDrive' => 'Fahrzeit', 'grandTotal' => 'Rechnung Amt'];

        if (isset($params['year']) && $params['year'] > 0) {
            $CaseStatisticsGridFieldExport_array = ['month_val' => 'month_val', 'jud_name' => 'jud_name', 'case_id_count' => 'case_id_count', 'grandMonthHours' => 'grandMonthHours', 'grandMonthHoursNon' => 'grandMonthHoursNon', 'grandMonthKm' => 'grandMonthKm', 'grandMonthKmNon' => 'grandMonthKmNon', 'grandTotalDrive' => 'grandTotalDrive', 'grandTotal' => 'grandTotal'];
        } else {
            $CaseStatisticsGridFieldExport_array = ['month_val' => 'month_val', 'jud_name' => 'jud_name', 'grandMonthHours' => 'grandMonthHours', 'grandMonthHoursNon' => 'grandMonthHoursNon', 'grandMonthKm' => 'grandMonthKm', 'grandMonthKmNon' => 'grandMonthKmNon', 'grandTotalDrive' => 'grandTotalDrive', 'grandTotal' => 'grandTotal'];
        }

        $integration = $params['mod_check'];
        // $month_year = $params['month_year'];
        $jugId = $params['jugId'];
        $jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;

        $jud_arr_param = [];
        $Query = Jugendamt::query()->where('jugendamt.mod_check', $integration);
        if ($jugId > 0) {
            $Query->where('jugendamt.id', '=', $jugId);
        }
        $jud_array = $Query->get();
        foreach ($jud_array as $jug_data) {
            $jug_id = $jug_data['id'];
            $jud_arr_param[] = $jug_id;
        }

        $grid_data = [];
        $grid = [];
        $row_count = 0;
        $case_id = 0;

        $month_arr = [];
        if ($params['year'] != '') {
            for ($m = 1; $m <= 12; $m++) {
                $month_arr[] = date('m', mktime(0, 0, 0, $m, 1, $params['year'])).'-'.$params['year'];
            }
        } elseif ($params['month_year'] != '') {
            $month_arr[] = $params['month_year'];
        }

        // return $data_array;
        $grandTotalFinal = 0;
        $grandMonthHoursFinal = 0;
        $grandMonthKmFinal = 0;
        $grandMonthHoursNonFinal = 0;
        $grandMonthKmNonFinal = 0;
        $grandTotalDriveFinal = 0;
        $Query = Stammdaten::query()->where('stammdaten.active', 1);
        $Query->join('entries as e', 'stammdaten.id', '=', 'e.case_id');
        $Query->leftJoin('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->where('stammdaten.mod_check', '=', $integration);
        $Query->whereIn('e.month_year', $month_arr);
        $Query->whereIn('e.entry_judge', $jud_arr_param);
        $params['Order'] = (isset($params['Order']) && $params['Order'] == 'DESC') ? 'DESC' : 'ASC';
        if (isset($params['OrderBy'])) {
            $Query->orderBy($params['OrderBy'], $params['Order']);
        } else {
            $Query->orderBy('e.month_year', 'asc');
            $Query->orderBy('j.id', 'asc');
        }

        $Query->groupBy('stammdaten.id');
        $Query->groupBy('e.month_year');
        // $Query->groupBy('j.id');
        $Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
        if (! isset($params['btn_export'])) {
            $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
        }

        $Query->selectRaw("stammdaten.id, stammdaten.case_name,
		sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
		stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge, j.name as jud_name,
		j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name,e.month_year,j.apply_setting,j.percent_judge,j.apply_from,j.apply_till,stammdaten.apply_alternate_rates,stammdaten.show_in_km_entry");

        $data_array = $Query->get();

        $case_id = 0;
        $grandTotal = 0;
        $grandMonthHours = 0;
        $grandMonthKm = 0;
        $grandMonthHoursNon = 0;
        $grandMonthKmNon = 0;
        $grandTotalDrive = 0;
        $case_id_count = 0;
        $grandTotalDrive1 = [];
        $final_arr = [];
        $final_check_arr = [];
        foreach ($data_array as $k1 => $data) {
            $monthVal1 = explode('-', $data['month']);
            $month_val = __('months.format_1.'.Str::padLeft($monthVal1[1], 2, '0')).' '.$monthVal1[0];
            $month_value = $data['month_year'];
            $jug_name = $data['name'];

            // foreach($month_arr as $month_value){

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
            $actual_judge_main = $data['actual_judge'];

            $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
            $date_aug_2020 = date('Y-m-d', mktime(0, 0, 0, 07, 31, 2020));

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
            if (! array_key_exists($month_year.'#'.$actual_judge, $final_check_arr)) {
                $final_check_arr[$month_year.'#'.$actual_judge] = $month_year.'#'.$actual_judge;
                $grandTotal = 0;
                $grandMonthHours = 0;
                $grandMonthKm = 0;
                $grandMonthHoursNon = 0;
                $grandMonthKmNon = 0;
                $grandTotalDrive = 0;
                $case_id_count = 0;
                $grandTotalDrive1 = [];
            }
            $case_id_count += 1;
            $final_arr[$month_year][$actual_judge]['id'] = $case_id;
            $final_arr[$month_year][$actual_judge]['jud_name'] = $jug_name;
            $final_arr[$month_year][$actual_judge]['month_val'] = $month_val;
            $final_arr[$month_year][$actual_judge]['case_id_count'] = $case_id_count;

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
                if ($actual_judge == '1') {
                    $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 0, 'agenda_export' => 1, 'month_id' => $month_year, 'case_id' => $case_id, 'mis_report' => 1, 'apply_setting' => $apply_setting, 'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                    $handgeld = 0;
                } else {
                    $handgeld = InvoiceFunctions::get_handgeld_value(['case_id' => $case_id, 'month_id' => $month_year]);
                    $retArr = InvoiceFunctions::get_invoice_entries(['integration' => $integration, 'replace_hours' => 1, 'judge_id' => $actual_judge, 'join_with_tatig' => 0, 'agenda_export' => 1, 'month_id' => $month_year, 'case_id' => $case_id, 'mis_report' => 1, 'apply_setting' => $apply_setting, 'percent_judge' => $percent_judge, 'apply_from' => $apply_from, 'apply_till' => $apply_till, 'current_date_judge' => $current_date_judge, 'date_nov_2021' => $date_nov_2021, 'hourly_rate_daily' => $date_ranges, 'km_charge_daily' => $km_charge_daily, 'show_in_invoice' => 1]);
                }

                $grandMonthHoursNon += (float) $retArr['month_hours_non_total'];
                $final_arr[$month_year][$actual_judge]['grandMonthHoursNon'] = $grandMonthHoursNon;

                $live_dt = env('APP_GO_LIVE_MONTH');
                $betrag = 0;
                $total_km = 0;
                if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_hours'])) && (count($retArr['invoice_table_1_hours']) > 0)) {
                    $month_addi_percent = isset($retArr['month_addi_percent']) ? $retArr['month_addi_percent'] : 0;
                    foreach ($retArr['invoice_table_1_hours'] as $k => $v) {
                        $v = (($v) + ($month_addi_percent));
                        $grandMonthHours += (float) $v;
                        $final_arr[$month_year][$actual_judge]['grandMonthHours'] = $grandMonthHours;
                        $tot_betrag = $v * (float) str_replace("'", '', $k);
                        $betrag += $tot_betrag;
                    }
                } else {
                    if (isset($retArr['month_hours_total'])) {
                        $betrag = $retArr['month_hours_total'];
                    }
                    $grandMonthHours += (float) $betrag;
                    $final_arr[$month_year][$actual_judge]['grandMonthHours'] = $grandMonthHours;
                    if ($j_satz > 0) {
                        $betrag = (($betrag) * ($j_satz));
                    }
                }

                $total_km = 0;
                $kms_total = 0;
                $final_arr[$month_year][$actual_judge]['grandMonthKm'] = 0;
                if (($live_dt != '') && (strtotime(date('Y-m-d')) >= strtotime($live_dt)) && (is_array($retArr['invoice_table_1_kms'])) && (count($retArr['invoice_table_1_kms']) > 0) && ($show_in_km_entry == 1)) {
                    foreach ($retArr['invoice_table_1_kms'] as $k => $v) {
                        $tot_km = $v * (float) str_replace("'", '', $k);
                        $total_km += $tot_km;
                        if ($actual_judge == '1') {
                            $grandMonthKm += (float) $total_km;
                            $final_arr[$month_year][$actual_judge]['grandMonthKm'] = $grandMonthKm;
                        } else {
                            $grandMonthKm += (float) $v;
                            $final_arr[$month_year][$actual_judge]['grandMonthKm'] = $grandMonthKm;
                        }
                    }
                } elseif ($show_in_km_entry == 1) {
                    if (isset($retArr['month_km_total'])) {
                        $total_km = $retArr['month_km_total'];
                        $kms_total = $retArr['month_km_total'];
                    }
                    if ($km_charge > 0) {
                        $total_km = (($total_km) * ($km_charge));
                    }
                    if ($actual_judge == '1') {
                        $grandMonthKm += (float) $total_km;
                        $final_arr[$month_year][$actual_judge]['grandMonthKm'] = $grandMonthKm;
                    } else {
                        $grandMonthKm += (float) $kms_total;
                        $final_arr[$month_year][$actual_judge]['grandMonthKm'] = $grandMonthKm;
                    }
                }

                $total = (($betrag) + ($total_km) + ($handgeld));

                $grandTotal += (float) $total;
                $final_arr[$month_year][$actual_judge]['grandTotal'] = $grandTotal;
                $grandMonthKmNon += (float) $retArr['month_km_non_total'];
                $final_arr[$month_year][$actual_judge]['grandMonthKmNon'] = $grandMonthKmNon;
                $grandTotalDrive += (float) $retArr['month_drive_total'];
                $final_arr[$month_year][$actual_judge]['grandTotalDrive'] = $grandTotalDrive;
                $grandTotalDrive1[] = $final_arr;
            }
        }
        // return $final_arr;
        if (count($final_arr) > 0) {
            foreach ($final_arr as $key => $vFinal) {
                foreach ($vFinal as $val) {
                    $data['id'] = $val['id'];
                    $data['month_val'] = $val['month_val'];
                    $data['jud_name'] = $val['jud_name'];
                    $data['case_id_count'] = $val['case_id_count'];

                    $grandTotalFinal += (float) $val['grandTotal'];
                    $grandMonthHoursFinal += (float) $val['grandMonthHours'];
                    $grandMonthKmFinal += (float) $val['grandMonthKm'];
                    $grandMonthHoursNonFinal += (float) $val['grandMonthHoursNon'];
                    $grandMonthKmNonFinal += (float) $val['grandMonthKmNon'];
                    $grandTotalDriveFinal += (float) $val['grandTotalDrive'];

                    if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                        $data['grandTotal'] = number_format((float) $val['grandTotal'], 2, '.', '');
                        $data['grandMonthHours'] = number_format((float) $val['grandMonthHours'], 2, '.', '');
                        $data['grandMonthKm'] = number_format((float) $val['grandMonthKm'], 2, '.', '');
                        $data['grandMonthHoursNon'] = number_format((float) $val['grandMonthHoursNon'], 2, '.', '');
                        $data['grandMonthKmNon'] = number_format((float) $val['grandMonthKmNon'], 2, '.', '');
                        $data['grandTotalDrive'] = number_format((float) $val['grandTotalDrive'], 2, '.', '');
                        foreach ($CaseStatisticsGridFieldExport_array as $grd_field => $db_field) {
                            $grid_data[$row_count][$grd_field] = $data[$db_field];
                        }
                    } else {
                        $data['grandTotal'] = number_format((float) $val['grandTotal'], 2, ',', '.');
                        $data['grandMonthHours'] = number_format((float) $val['grandMonthHours'], 2, ',', '.');
                        $data['grandMonthKm'] = number_format((float) $val['grandMonthKm'], 2, ',', '.');
                        $data['grandMonthHoursNon'] = number_format((float) $val['grandMonthHoursNon'], 2, ',', '.');
                        $data['grandMonthKmNon'] = number_format((float) $val['grandMonthKmNon'], 2, ',', '.');
                        $data['grandTotalDrive'] = number_format((float) $val['grandTotalDrive'], 2, ',', '.');
                        foreach ($CaseStatisticsGridField_array as $grd_field => $db_field) {
                            $grid_data[$row_count][$grd_field] = $data[$db_field];
                        }
                    }
                    $row_count++;
                }
            }
        }

        if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
            $data['id'] = '';
            $data['month_val'] = '';
            $data['jud_name'] = '';
            $data['case_id_count'] = '';
            $data['grandTotal'] = number_format((float) $grandTotalFinal, 2, '.', '');
            $data['grandMonthHours'] = number_format((float) $grandMonthHoursFinal, 2, '.', '');
            $data['grandMonthKm'] = number_format((float) $grandMonthKmFinal, 2, '.', '');
            $data['grandMonthHoursNon'] = number_format((float) $grandMonthHoursNonFinal, 2, '.', '');
            $data['grandMonthKmNon'] = number_format((float) $grandMonthKmNonFinal, 2, '.', '');
            $data['grandTotalDrive'] = number_format((float) $grandTotalDriveFinal, 2, '.', '');
            foreach ($CaseStatisticsGridFieldExport_array as $grd_field => $db_field) {
                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }

        $grid['title'] = $CaseStatisticsGridTitle_array;
        $grid['data'] = $grid_data;
        /*if(!isset($params['btn_export'])){
            $grid['total_records']	=	count($grid_data);
        }*/
        // mail('case', 'case', print_r($grid_data, 1));
        if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
            return $grid_data;
        } else {
            return $grid;
        }
    }

    public function headings(): array
    {
        $request = request()->all();

        // return $header_arr;
        if (isset($request['year']) && $request['year'] > 0) {
            $header_arr = ['Monat', 'Jugendamt', 'Anzahl Fälle', 'Abrechenbare stunden', 'Nicht abrechenbare stunden', 'Abgerechnete km', 'Nicht abrechenbare km', 'Fahrzeit', 'Rechnung Amt'];

            return [
                ['Fallstatistik Liste - '.$request['year']],
                ['Jugendamt - '.$request['jud_name']],
                [''],
                $header_arr,
            ];
        } else {
            $header_arr = ['Monat', 'Jugendamt', 'Abrechenbare stunden', 'Nicht abrechenbare stunden', 'Abgerechnete km', 'Nicht abrechenbare km', 'Fahrzeit', 'Rechnung Amt'];

            return [
                ['Fallstatistik pro Monat - '.$request['month_year']],
                ['Monat - '.$request['month_name']],
                [''],
                $header_arr,
            ];
        }
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $request = request()->all();
                $colKey = 'H';
                if (isset($request['year']) && $request['year'] > 0) {
                    $colKey = 'I';
                }

                $event->sheet->getDelegate()->getStyle('A4:'.$colKey.'4')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');

                $this->tot_rows += 4;
                $event->sheet->getDelegate()->getStyle('A4:'.$colKey.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A4:'.$colKey.'4')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A1')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A2')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A'.$this->tot_rows.':'.$colKey.$this->tot_rows)
                    ->getFont()
                    ->setBold(true);
            },

        ];

    }
}
