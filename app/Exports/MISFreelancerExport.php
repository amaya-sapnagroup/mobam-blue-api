<?php

namespace App\Exports;

// use App\Models\User;
// use Illuminate\Http\Request;
use App\CustomClass\InvoiceFunctions;
// use Illuminate\Support\Facades\DB;
// use App\CustomClass\ExportFunctions;
use App\CustomClass\MISFunctions;
use Illuminate\Support\Str;
use Log;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class MISFreelancerExport implements FromArray, ShouldAutoSize, WithEvents
{
    private $cell_with_bold = [];

    private $cell_merge = [];

    private $cell_with_grey_fill = [];

    private $cell_with_center_align = [];

    private $tot_rows = 0;

    public function __construct(array $params)
    {
        /*$this->raw_month = (($params['month'] != '') && ($params['month'] != '0')) ?  $params['month'] : 0;
        $this->month = (($params['month'] != '') && ($params['month'] != '0')) ?  Str::padLeft( (int) $params['month'] , 2,"0") : 0;
        $this->year = (int) $params['year'];*/
        $this->user_id = (int) ((isset($params['user_id'])) ? $params['user_id'] : 0);
        $this->jud_id = (int) (isset($params['jud_id'])) ? $params['jud_id'] : 0;
        $this->month_years = $params['month_years'];
        $this->correction_number = (isset($params['correction_number'])) ? $params['correction_number'] : '';
        $this->pdf_generate = (isset($params['pdf_generate'])) ? $params['pdf_generate'] : 0;
        $this->integration = (int) (isset($params['integration'])) ? $params['integration'] : 0;
        $this->request_user_type = (int) (isset($params['request_user_type'])) ? $params['request_user_type'] : 0;
        $this->request_user_right = (int) (isset($params['request_user_right'])) ? $params['request_user_right'] : 0;
    }

    public function get_excel_rows_data($params)
    {

        /*echo "<pre>";
        print_r($user_data);
        exit;*/

        $returnArr = [];
        $start_row = $params['start_row'];
        $next_row = $start_row;

        $final_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0, 'H' => 0];

        foreach ($this->month_years as $month_year) {

            if ($month_year == 'Alle') {
                continue;
            }

            [$month, $year] = explode('-', $month_year);
            if (($month != '') && ($year != '')) {

                // for freelancer report we realised there was no replace of hrs done 045 to 0,75 etc. in MIS. so we passed freelancer_report=1 to determine whether to replace or no
                [$user_data, $month_data, $user_limited_admin_rights] = MISFunctions::user_data(['month' => $month, 'year' => $year, 'user_id' => $this->user_id, 'jud_id' => $this->jud_id, 'fester' => 1, 'integration' => $this->integration, 'freelancer_report' => 1, 'request_user_type' => $this->request_user_type, 'request_user_right' => $this->request_user_right, 'mis_freelance_report_xls' => 1]);
                // Log::info(print_r($user_data,1));
                if ((is_array($user_data)) && count($user_data)) {
                    $returnArr[] = ['MIS für Freie Mitarbeiter '.(($month != 0) ? __('months.format_1.'.Str::padLeft($month, 2, '0')).' ' : '').$year];
                    $this->cell_with_bold[] = ['A'.$next_row];
                    $this->cell_merge[] = ['A'.$next_row.':H'.$next_row];
                    $next_row++;

                    $returnArr[] = [''];
                    $this->cell_merge[] = ['A'.$next_row.':H'.$next_row];
                    $next_row++;

                    $returnArr[] = ['Arbeitstage', str_replace('.', ',', $month_data['working_days'])];
                    $this->cell_merge[] = ['B'.$next_row.':H'.$next_row];
                    $this->cell_with_bold[] = ['A'.$next_row.':B'.$next_row];
                    $next_row++;

                    $returnArr[] = ['Betreuer', 'Fall', 'Gesamtstd.', 'km in Re. gestellt', 'nicht anrechenbaren Kilometer', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'Rechnung an JA'), 'Rechnung an MOBAM', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'DB')];
                    $this->cell_with_bold[] = ['A'.$next_row.':H'.$next_row];
                    $this->cell_with_grey_fill[] = ['A'.$next_row.':H'.$next_row];
                    $this->cell_with_center_align[] = ['A'.$next_row.':H'.$next_row];
                    $next_row++;

                    $returnArr[] = ['', '', '(H).', '', '', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : '€'), '€', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : '€')];
                    $this->cell_with_bold[] = ['A'.$next_row.':H'.$next_row];
                    $this->cell_with_grey_fill[] = ['A'.$next_row.':H'.$next_row];
                    $this->cell_with_center_align[] = ['A'.$next_row.':H'.$next_row];
                    $next_row++;

                    $c = 1;
                    foreach ($user_data as $user_id => $user_details) {
                        $col_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0, 'H' => 0];

                        $d = $next_row;

                        // team hours
                        $team_hours = (isset($user_details['user_freelancer_entries']['month_hours_total'])) ? $user_details['user_freelancer_entries']['month_hours_total'] : 0;
                        $freelancer_rate = (isset($user_details['user_freelancer_entries']['freelancer_rate'])) ? $user_details['user_freelancer_entries']['freelancer_rate'] : 0;
                        $team_hours_total = $team_hours * $freelancer_rate;

                        $returnArr[] = [$user_details['user_name'], 'Team-Std.', number_format((float) str_replace(',', '.', $team_hours), 2, '.', ''), '', '', '', (number_format((float) str_replace(',', '.', $team_hours_total), 2, '.', '')), ''];

                        $col_totals['C'] += $team_hours;
                        $col_totals['G'] += $team_hours_total;

                        $next_row++;

                        foreach ($user_details['case_details'] as $case_id => $case_details) {

                            // km charge for freelancers is taken for cases and not from youth offces
                            // $case_km_charge = InvoiceFunctions::get_case_km_charge(array('integration' => $this->integration, 'month' => $month, 'year' => $year, 'case_id' => $case_details['id'],'month_id' => $month."-".$year ,'freelancer' => 1, 'jugendamt_id' => 0, 'km_charge' => ''));

                            // $y = 0;
                            // if ((isset($case_details['multi_judge_id'])) && (is_array($case_details['multi_judge_id']))) {
                            // foreach ($case_details['multi_judge_id'] as $youth_office_id){

                            if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)) {

                                $monthly_total_hrs = (isset($case_details['other_details']['monthly_total_hrs'])) ? $case_details['other_details']['monthly_total_hrs'] : 0;

                                // Col F
                                // $str = "";
                                // $row_hours_total1 = ($case_details['other_details']['monthly_billable_hrs'] * $freelancer_rate)  ;
                                $row_hours_total1 = ($case_details['other_details']['monthly_billable_hrs'] * $case_details['other_details']['hourly_rate_for_case']);
                                // $str .= $case_details['other_details']['monthly_billable_hrs'] ."*". $case_details['other_details']['hourly_rate_for_case'];
                                /*if (($case_details['other_details']['km_charge_for_office_normal'] != '') && ($case_details['other_details']['show_in_km_entry'] == 1)){
                                    $row_hours_total1 += ($case_details['other_details']['entry_case_array_billable_kms'] * $case_details['other_details']['km_charge_for_office_normal']);
                                }*/
                                /*if (($case_details['other_details']['kms_with_charge_total_per_case'] > 0) && ($case_details['other_details']['show_in_km_entry'] == 1)){
                                    $row_hours_total1 += $case_details['other_details']['kms_with_charge_total_per_case'];
                                }*/

                                // this is copied from old logic... there is also no check for show_in_km_entry in old logic
                                // if (($case_details['other_details']['kms_with_charge_total_per_case'] > 0) && ($case_details['other_details']['show_in_km_entry'] == 1)){
                                if ($case_details['other_details']['km_selecttick'] == 1) {
                                    $row_hours_total1 += $case_details['other_details']['entry_case_array_billable_kms'] * $case_details['other_details']['km_charge_for_office_normal'];
                                }
                                // $str .= " + ". $case_details['other_details']['entry_case_array_billable_kms'] ."*". $case_details['other_details']['km_charge_for_office_normal'] ;
                                // }

                                // From  01.08.2023 onwards let
                                $report_dt = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));
                                $cut_off_dt = date('Y-m-d', mktime(0, 0, 0, 8, 1, 2023));

                                if (strtotime($report_dt) >= strtotime($cut_off_dt)) {

                                    /*$row_hours_total2 =  ($monthly_total_hrs * $freelancer_rate) ;

                                    $row_hours_total2 +=  ($case_details['other_details']['entry_case_array_nonbillable_kms'] * $case_details['other_details']['km_charge_for_office_normal']) ;

                                    $row_hours_total2 +=  ($case_details['other_details']['entry_case_array_billable_kms'] * $case_details['other_details']['km_charge_for_office_freelancer']);*/

                                    // Update: 13/10/23 - col G of freelancer has to match invoice total
                                    $row_hours_total2 = $case_details['other_details']['case_total_mis_report']; // includes billable hrs + non billable hrs + km total

                                } else {
                                    // this is copied from old logic... for some records we were getting rate as 0.30, so that also needs to be as 0.35
                                    $row_hours_total2 = ($monthly_total_hrs * $freelancer_rate);

                                    if ($case_details['other_details']['km_charge_for_office_normal'] == 1) {
                                        $row_hours_total2 += ($case_details['other_details']['entry_case_array_nonbillable_kms'] * 0.25);
                                    } else {
                                        $row_hours_total2 += ($case_details['other_details']['entry_case_array_nonbillable_kms'] * 0.35);
                                    }

                                    $row_hours_total2 += ($case_details['other_details']['entry_case_array_billable_kms'] * $case_details['other_details']['km_charge_for_office_freelancer']);
                                }

                                $db_field_value = ($row_hours_total1 - $row_hours_total2);
                                $returnArr[] = ['', $case_details['name'], number_format((float) str_replace(',', '.', $monthly_total_hrs), 2, '.', ''), (isset($case_details['other_details']['entry_case_array_billable_kms']) ? number_format((float) str_replace(',', '.', $case_details['other_details']['entry_case_array_billable_kms']), 2, '.', '') : 0), (isset($case_details['other_details']['entry_case_array_nonbillable_kms'])) ? number_format((float) str_replace(',', '.', $case_details['other_details']['entry_case_array_nonbillable_kms']), 2, '.', '') : 0,    (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $row_hours_total1), 2, '.', '')),  (number_format((float) str_replace(',', '.', $row_hours_total2), 2, '.', '')),  (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $db_field_value), 2, '.', ''))];

                                $col_totals['C'] += $monthly_total_hrs;
                                $col_totals['D'] += (isset($case_details['other_details']['entry_case_array_billable_kms'])) ? $case_details['other_details']['entry_case_array_billable_kms'] : 0;
                                $col_totals['E'] += (isset($case_details['other_details']['entry_case_array_nonbillable_kms'])) ? $case_details['other_details']['entry_case_array_nonbillable_kms'] : 0;
                                $col_totals['F'] += $row_hours_total1;

                                $col_totals['G'] += $row_hours_total2; // $case_details['other_details']['case_total'];
                                $col_totals['H'] += ($row_hours_total1 - $row_hours_total2); // ($row_hours_total1-$case_details['other_details']['case_total']);

                                $next_row++;
                                $c++;
                            }

                            // $y++;
                            // }
                            // }

                        }

                        $this->cell_with_bold[] = ['A'.$d.':B'.($next_row - 1)];

                        $final_totals['C'] += $col_totals['C'];
                        $final_totals['D'] += $col_totals['D'];
                        $final_totals['E'] += $col_totals['E'];
                        $final_totals['F'] += $col_totals['F'];
                        $final_totals['G'] += $col_totals['G'];
                        $final_totals['H'] += $col_totals['H'];

                        $returnArr[] = ['Summe', '', number_format((float) str_replace(',', '.', $col_totals['C']), 2, '.', ''), number_format((float) str_replace(',', '.', $col_totals['D']), 2, '.', ''), number_format((float) str_replace(',', '.', $col_totals['E']), 2, '.', ''), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $col_totals['F']), 2, '.', '')), (number_format((float) str_replace(',', '.', $col_totals['G']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $col_totals['H']), 2, '.', ''))];
                        $this->cell_with_grey_fill[] = ['A'.$next_row.':H'.$next_row];
                        $this->cell_with_bold[] = ['A'.$next_row.':H'.$next_row];
                        $next_row++;

                        $returnArr[] = [''];
                        $this->cell_merge[] = ['B'.$next_row.':H'.$next_row];
                        $next_row++;

                    }

                }

            }
        }

        $returnArr[] = [''];
        $this->cell_merge[] = ['B'.$next_row.':H'.$next_row];
        $next_row++;

        $returnArr[] = ['Gesamt', '', number_format((float) str_replace(',', '.', $final_totals['C']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['D']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['E']), 2, '.', ''), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['F']), 2, '.', '')), (number_format((float) str_replace(',', '.', $final_totals['G']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['H']), 2, '.', ''))];
        $this->cell_with_grey_fill[] = ['A'.$next_row.':H'.$next_row];
        $this->cell_with_bold[] = ['A'.$next_row.':H'.$next_row];
        $next_row++;

        if ((isset($this->correction_number)) && ($this->correction_number != '')) {
            $returnArr[] = ['', '', '', '', '', '', 'Korrekturzahl', $this->correction_number];
            $this->cell_with_bold[] = ['A'.$next_row.':H'.$next_row];
            $next_row++;
        }

        $this->tot_rows = $next_row;

        return [$returnArr, $final_totals];
    }

    public function array(): array
    {

        // for yearly report when month is not selected and only year is passed.

        $start_row = 1;

        [$returnArr, $final_totals] = $this->get_excel_rows_data(['start_row' => $start_row]);

        /*echo "<pre>";
        print_r($returnArr);
        exit;*/

        /* $returnArr[] = ["MIS für Feste Mitarbeiter"]; */
        if ($this->pdf_generate == 1) {
            return [$returnArr, $final_totals];
        } else {
            return $returnArr;
        }

    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                // DEFAULT FOR ALL CELLS
                $event->sheet->setShowGridlines(true);
                $event->sheet->getStyle('A1:B'.$this->tot_rows)->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $event->sheet->getStyle('C1:H'.$this->tot_rows)->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                $event->sheet->freezePane('A6');
                $event->sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(40);
                $event->sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(40);
                $event->sheet->getColumnDimension('H')->setAutoSize(false)->setWidth(10);

                // SELECTED STYLES TO OVERRIDE DEFAULT
                foreach ($this->cell_with_bold as $cell_range_arr) {
                    if (is_array($cell_range_arr)) {
                        foreach ($cell_range_arr as $cell_range) {
                            $event->sheet->getStyle($cell_range)->applyFromArray([
                                'font' => [
                                    'bold' => true,
                                ],
                            ]);
                        }
                    }

                }

                foreach ($this->cell_with_grey_fill as $cell_range_arr) {
                    if (is_array($cell_range_arr)) {
                        foreach ($cell_range_arr as $cell_range) {
                            $event->sheet->getStyle($cell_range)->applyFromArray([
                                'fill' => [
                                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,

                                    'color' => [
                                        'argb' => '00C0C0C0',
                                    ],

                                ],
                            ]);
                        }
                    }
                }

                foreach ($this->cell_with_center_align as $cell_range_arr) {
                    if (is_array($cell_range_arr)) {
                        foreach ($cell_range_arr as $cell_range) {
                            $event->sheet->getStyle($cell_range)->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        }
                    }
                }

                foreach ($this->cell_merge as $cell_range_arr) {
                    if (is_array($cell_range_arr)) {
                        foreach ($cell_range_arr as $cell_range) {
                            $event->sheet->getDelegate()->mergeCells($cell_range);
                        }
                    }
                }

            },
        ];
    }
}
