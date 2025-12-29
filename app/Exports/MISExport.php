<?php

namespace App\Exports;

// use App\Models\User;
// use Illuminate\Http\Request;
use App\CustomClass\MISFunctions;
// use Illuminate\Support\Facades\DB;
// use App\CustomClass\ExportFunctions;
use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use Log;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MISExport implements FromArray, ShouldAutoSize, WithEvents, WithStyles
{
    private $cell_with_black_border = [];

    private $cell_with_bold = [];

    private $cell_with_black_bottom_border = [];

    private $cell_with_black_right_border = [];

    private $cell_merge = [];

    private $cell_with_grey_fill = [];

    private $cell_with_center_align = [];

    private $prev_month_totals = [];

    private $cell_with_left_align = [];

    public function __construct(array $params)
    {
        $this->raw_month = (($params['month'] != '') && ($params['month'] != '0')) ? $params['month'] : 0;
        $this->month = (($params['month'] != '') && ($params['month'] != '0')) ? Str::padLeft((int) $params['month'], 2, '0') : 0;
        $this->year = (int) $params['year'];
        $this->user_id = (int) ((isset($params['user_id'])) ? $params['user_id'] : 0);
        $this->jud_id = (int) (isset($params['jud_id'])) ? $params['jud_id'] : 0;
        $this->cached = (int) (isset($params['cached'])) ? $params['cached'] : 0;
        $this->pdf_generate = (int) (isset($params['pdf_generate'])) ? $params['pdf_generate'] : 0;
        $this->integration = (int) (isset($params['integration'])) ? $params['integration'] : 0;
        $this->request_user_type = (int) (isset($params['request_user_type'])) ? $params['request_user_type'] : 0;
        $this->request_cuid = (int) (isset($params['request_cuid'])) ? $params['request_cuid'] : 0;
        $this->request_user_right = (int) (isset($params['request_user_right'])) ? $params['request_user_right'] : 0;
    }

    public function get_excel_rows_data($params)
    {

        $current_date_judge = date('Y-m-d', mktime(0, 0, 0, $params['month'], 1, $params['year']));

        [$user_data, $month_data, $user_limited_admin_rights] = MISFunctions::user_data(['month' => $params['month'], 'year' => $params['year'], 'user_id' => $params['user_id'], 'jud_id' => $params['jud_id'], 'cached' => $this->cached, 'integration' => $this->integration, 'previous_month_total' => $this->prev_month_totals, 'request_user_type' => $this->request_user_type,  'request_cuid' => $this->request_cuid, 'request_user_right' => $this->request_user_right]);

        $returnArr = [];
        $start_row = $params['start_row'];
        $next_row = $start_row;

        if ((is_array($user_data)) && count($user_data)) {
            $returnArr[] = ['MIS für Feste Mitarbeiter '.(($params['month'] != 0) ? __('months.format_1.'.Str::padLeft($params['month'], 2, '0')).' ' : '').$params['year']];
            $this->cell_with_bold[] = ['A'.$next_row];
            $this->cell_with_black_bottom_border[] = 'A'.$next_row.':M'.$next_row;
            $this->cell_merge[] = ['A'.$next_row.':M'.$next_row];
            $next_row++;

            $returnArr[] = [' ', ' '];
            $this->cell_with_black_bottom_border[] = 'A'.$next_row.':M'.$next_row;
            $this->cell_merge[] = ['A'.$next_row.':M'.$next_row];
            $next_row++;

            $returnArr[] = ['Gesamt Arbeitstage', number_format((float) str_replace(',', '.', $month_data['working_days']), 2, '.', '')];
            $this->cell_with_black_border[] = ['A'.$next_row.':M'.$next_row];
            $this->cell_merge[] = ['B'.$next_row.':M'.$next_row];
            $this->cell_with_left_align[] = ['B'.$next_row.':M'.$next_row];
            $this->cell_with_bold[] = ['A'.$next_row.':M'.$next_row];
            $next_row++;

            $returnArr[] = ['', '', '', '', '', '', '', '', '', '', '', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'Gesamtausgaben')];
            $this->cell_with_black_border[] = ['A'.$next_row.':M'.$next_row];
            $this->cell_merge[] = ['A'.$next_row.':K'.$next_row, 'L'.$next_row.':M'.$next_row];
            $this->cell_with_bold[] = ['L'.$next_row.':M'.$start_row];
            $this->cell_with_center_align[] = ['A'.$next_row.':M'.$next_row];
            $next_row++;

            $returnArr[] = ['Betreuer', 'Fall', 'Beratung', 'Std. am Klient', 'Std. off Klient', 'Fahrzeit', 'Teamzeit', 'km in Re. gestellt', 'nicht anrechenbaren Kilometer', 'Stundensaldo', ($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'Umsatz', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'Personalkosten'), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'DB')];
            $returnArr[] = ['', '', 'h', 'h', 'h', 'h', 'h', '', '', 'h', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : 'ohne km'), '', ''];
            $this->cell_with_grey_fill[] = ['A'.$next_row.':M'.$next_row];
            $this->cell_with_center_align[] = ['A'.$next_row.':M'.($next_row + 1)];
            $this->cell_with_bold[] = ['A'.$next_row.':M'.$next_row];
            $this->cell_with_black_border[] = ['A'.$next_row.':M'.($next_row + 1)];
            $next_row = $next_row + 2;
        }

        $final_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0, 'M' => 0];

        if ((is_array($user_data)) && count($user_data)) {

            $start_col = 65;

            foreach ($user_data as $user_id => $user_details) {

                $col_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0, 'M' => 0];

                if ((isset($user_details['case_details'])) && (is_array($user_details['case_details']))) {
                    $c = 1;
                    $d = 2;
                    $row = null;
                    $row[$d++] = 'Arbeitstage:    '.number_format((float) str_replace(',', '.', $user_details['working_days_of_user']), 2, '.', '');
                    if (isset($user_details['week_hours_of_user'])) {
                        $row[$d++] = 'Wochenstd:    '.$user_details['week_hours_of_user'];
                    }
                    if (isset($user_details['monatsstd'])) {
                        $row[$d++] = 'Monatsstd:    '.number_format((float) str_replace(',', '.', $user_details['monatsstd']), 2, '.', '');
                    }

                    if ((isset($user_details['kug_hrs'])) && ($user_details['kug_hrs'] > 0)) {
                        $row[$d++] = 'Stunden Kurzarbeit:    '.number_format((float) str_replace(',', '.', $user_details['kug_hrs']), 2, '.', '');
                    }
                    // this is where we show the overtime or undertime in a given month
                    if (isset($user_details['laufender_monat'])) {
                        $row[$d++] = $user_details['laufender_monat_label'].':    '.number_format((float) str_replace(',', '.', $user_details['laufender_monat']), 2, '.', '');
                    }
                    // this is where we add the current month overtime/undertime to the previous overtime/undertime
                    if (isset($user_details['base_hours_minus_diff'])) {
                        $row[$d++] = $user_details['base_hours_minus_diff_label'].':    '.number_format((float) str_replace(',', '.', $user_details['base_hours_minus_diff']), 2, '.', '');
                    }
                    if (isset($user_details['holidays_left'])) {
                        $row[$d++] = 'Urlaubssaldo:    '.number_format((float) str_replace(',', '.', $user_details['holidays_left']), 2, '.', '');
                    }
                    $this->prev_month_totals[$params['month']][$params['year']][$user_details['user_id']] = $user_details['base_hours_minus_diff'];

                    $last_row_displayed = 1;

                    $col_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0];
                    $col_j_extra_team_hrs = 0;

                    // Log::info(print_r($user_details,1));
                    foreach ($user_details['case_details'] as $case_id => $case_details) {

                        $y = 0;

                        if ((isset($case_details['multi_judge_id'])) && (is_array($case_details['multi_judge_id']))) {
                            foreach ($case_details['multi_judge_id'] as $youth_office_id) {
                                // if($youth_office_id > 0){
                                if ($c == 1) {

                                    if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null) && (is_array($case_details['other_details'][$y]))) {

                                        // 14-03-2023 we are removing adding of team hrs in Col J since it has to match old reports.
                                        // The team hrs although are not added in first row, but are added in total of Col J.

                                        // $returnArr[] = [$user_details['user_name'] ,$case_details['name']." (".$case_details['other_details'][$y]['youth_office_name'].")", AdminHelper::format_number($case_details['other_details'][$y]['monthly_total_hrs']), AdminHelper::format_number($case_details['other_details'][$y]['monthly_billable_hrs']) , AdminHelper::format_number($case_details['other_details'][$y]['monthly_non_billable_hrs']) , AdminHelper::format_number($case_details['other_details'][$y]['entry_case_array_drive']), AdminHelper::format_number($case_details['other_details'][$y]['freelancer_team_hrs']), AdminHelper::format_number($case_details['other_details'][$y]['entry_case_array_billable_kms']), AdminHelper::format_number($case_details['other_details'][$y]['entry_case_array_nonbillable_kms']), AdminHelper::format_number($case_details['other_details'][$y]['grand_monthly_total_hrs'] + $case_details['other_details'][$y]['freelancer_team_hrs']) ,  AdminHelper::format_number($case_details['other_details'][$y]['case_total']) , AdminHelper::format_number($case_details['other_details'][$y]['user_sallery']) , ""];
                                        $db_field_value = ($case_details['other_details'][$y]['case_total'] - $case_details['other_details'][$y]['user_sallery']);
                                        $returnArr[] = [$user_details['user_name'], $case_details['name'].(($case_details['other_details'][$y]['youth_office_name'] != '') ? ' ('.$case_details['other_details'][$y]['youth_office_name'].')' : ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_total_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_billable_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_non_billable_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_drive']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['freelancer_team_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_billable_kms']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_nonbillable_kms']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['grand_monthly_total_hrs']), 2, '.', ''),  (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['case_total']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['user_sallery']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $db_field_value), 2, '.', ''))];

                                        $col_totals['L'] = $case_details['other_details'][$y]['user_sallery'];
                                        $col_totals['G'] = $case_details['other_details'][$y]['freelancer_team_hrs'];
                                        // $col_totals['J'] += $case_details['other_details'][$y]['freelancer_team_hrs'];

                                        // for old reports we add team hrs again. This was actually a bug in old system
                                        /*if ( (strtotime($current_date_judge) < strtotime( date("Y-m-d",mktime (0,0,0, CUTOFF_MONTH , CUTOFF_DAY, CUTOFF_YEAR)))) ){
                                            if (($case_details['name'] != '') && ($params['jud_id'] != 0)) {
                                                // fix for old reports
                                                $col_j_extra_team_hrs = $case_details['other_details'][$y]['freelancer_team_hrs'];
                                            }
                                        }*/

                                    } else {
                                        // this  is when there are only freelancer team hours and no case assigned
                                        $returnArr[] = [$user_details['user_name'], $case_details['name'], '', '', '', '', AdminHelper::format_number((isset($case_details['other_noncase_details']['freelancer_team_hrs'])) ? $case_details['other_noncase_details']['freelancer_team_hrs'] : '')];

                                        $col_totals['G'] = $case_details['other_noncase_details']['freelancer_team_hrs'];
                                        // $col_totals['J'] +=  $case_details['other_noncase_details']['freelancer_team_hrs'];
                                    }

                                    $this->cell_with_bold[][] = 'A'.$next_row;
                                    $this->cell_with_black_border[] = ['B'.$next_row.':M'.$next_row];

                                } else {

                                    if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null) && (is_array($case_details['other_details'][$y]))) {
                                        $db_field_value = ($case_details['other_details'][$y]['case_total'] - 0);
                                        $returnArr[] = [(isset($row[$c]) ? $row[$c] : ''), $case_details['name'].(($case_details['other_details'][$y]['youth_office_name'] != '') ? ' ('.$case_details['other_details'][$y]['youth_office_name'].')' : ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_total_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_billable_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_non_billable_hrs']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_drive']), 2, '.', ''), '', number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_billable_kms']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_nonbillable_kms']), 2, '.', ''), number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['grand_monthly_total_hrs']), 2, '.', ''), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['case_total']), 2, '.', '')),  '', (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $db_field_value), 2, '.', ''))];

                                    } else {
                                        $returnArr[] = [(isset($row[$c]) ? $row[$c] : ''), $case_details['name']];
                                    }
                                    $last_row_displayed = $c;

                                    if (isset($row[$c])) {
                                        $this->cell_with_black_border[] = ['A'.$next_row];
                                    }

                                }

                                $this->cell_with_bold[][] = 'B'.$next_row++;
                                $this->cell_with_black_border[] = ['B'.($start_row + 1).':F'.$next_row];
                                $this->cell_with_black_border[] = ['H'.($start_row + 1).':K'.$next_row];
                                $this->cell_with_black_right_border[] = ['L'.($start_row + 1).':L'.$next_row];
                                $this->cell_with_black_right_border[] = ['M'.($start_row + 1).':M'.$next_row];

                                if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)) {
                                    $col_totals['C'] = ((! isset($col_totals['C'])) && (array_key_exists('C', $col_totals))) ? $case_details['other_details'][$y]['monthly_total_hrs'] : ((float) $col_totals['C'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_total_hrs']), 2, '.', ''));
                                    $col_totals['D'] = ((! isset($col_totals['D'])) && (array_key_exists('D', $col_totals))) ? $case_details['other_details'][$y]['monthly_billable_hrs'] : ((float) $col_totals['D'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_billable_hrs']), 2, '.', ''));
                                    $col_totals['E'] = ((! isset($col_totals['E'])) && (array_key_exists('E', $col_totals))) ? $case_details['other_details'][$y]['monthly_non_billable_hrs'] : ((float) $col_totals['E'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['monthly_non_billable_hrs']), 2, '.', ''));
                                    $col_totals['F'] = ((! isset($col_totals['F'])) && (array_key_exists('F', $col_totals))) ? $case_details['other_details'][$y]['entry_case_array_drive'] : ((float) $col_totals['F'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_drive']), 2, '.', ''));
                                    $col_totals['H'] = ((! isset($col_totals['H'])) && (array_key_exists('H', $col_totals))) ? $case_details['other_details'][$y]['entry_case_array_billable_kms'] : ((float) $col_totals['H'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_billable_kms']), 2, '.', ''));
                                    $col_totals['I'] = ((! isset($col_totals['I'])) && (array_key_exists('I', $col_totals))) ? $case_details['other_details'][$y]['entry_case_array_nonbillable_kms'] : ((float) $col_totals['I'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['entry_case_array_nonbillable_kms']), 2, '.', ''));
                                    $col_totals['J'] = ((! isset($col_totals['J'])) && (array_key_exists('J', $col_totals))) ? $case_details['other_details'][$y]['grand_monthly_total_hrs'] : ((float) $col_totals['J'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['grand_monthly_total_hrs']), 2, '.', ''));
                                    // 14-03-2023 - we removed ading f team hrs in first row so adding it here now
                                    // $col_totals['J'] += ($c == 1)? $case_details['other_details'][$y]['freelancer_team_hrs'] : 0;
                                    // $col_totals['J'] +=  $case_details['other_details'][$y]['freelancer_team_hrs'];

                                    $col_totals['J'] += (($c == 1) && (isset($user_details['kug_hrs'])) && ($user_details['kug_hrs'] > 0)) ? number_format((float) str_replace(',', '.', $user_details['kug_hrs']), 2, '.', '') : 0;
                                    $col_totals['K'] = ((! isset($col_totals['K'])) && (array_key_exists('K', $col_totals))) ? $case_details['other_details'][$y]['case_total'] : ((float) $col_totals['K'] + number_format((float) str_replace(',', '.', $case_details['other_details'][$y]['case_total']), 2, '.', ''));

                                }

                                $y++;
                                // }
                            } // end of youth office
                        }

                        $c++;
                    }

                    // if any details are not displayedof the user it will get displayed here
                    if ($last_row_displayed < count($row) + 1) {
                        for ($i = $last_row_displayed + 1; $i <= count($row) + 1; $i++) {
                            $returnArr[] = [$row[$i]];
                            $this->cell_with_black_border[] = ['A'.$next_row++];
                        }
                    }

                }

                $col_totals['M'] = $col_totals['K'] - $col_totals['L'];

                $col_totals['J'] = $col_totals['J'] + $col_totals['G'] + $col_j_extra_team_hrs; // added to match old report

                $final_totals['C'] += $col_totals['C'];
                $final_totals['D'] += $col_totals['D'];
                $final_totals['E'] += $col_totals['E'];
                $final_totals['F'] += $col_totals['F'];
                $final_totals['G'] += $col_totals['G'];
                $final_totals['H'] += $col_totals['H'];
                $final_totals['I'] += $col_totals['I'];
                $final_totals['J'] += $col_totals['J'];
                $final_totals['K'] += $col_totals['K'];
                $final_totals['L'] += $col_totals['L'];
                $final_totals['M'] += $col_totals['M'];

                // sum of all columns
                $returnArr[] = ['Summe', '', number_format((float) str_replace(',', '.', $col_totals['C']), 2, '.', ''), number_format((float) str_replace(',', '.', $col_totals['D']), 2, '.', ''),  number_format((float) str_replace(',', '.', $col_totals['E']), 2, '.', ''),  number_format((float) str_replace(',', '.', $col_totals['F']), 2, '.', ''),  number_format((float) str_replace(',', '.', $col_totals['G']), 2, '.', ''),  number_format((float) str_replace(',', '.', $col_totals['H']), 2, '.', ''),  number_format((float) str_replace(',', '.', $col_totals['I']), 2, '.', ''), number_format((float) str_replace(',', '.', $col_totals['J']), 2, '.', ''),  (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $col_totals['K']), 2, '.', '')),  (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $col_totals['L']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $col_totals['M']), 2, '.', ''))];
                $this->cell_with_grey_fill[] = ['A'.$next_row.':M'.$next_row];
                $this->cell_with_bold[] = ['A'.$next_row.':M'.$next_row];
                $next_row++;

                // one line gap
                $returnArr[] = [' '];
                $this->cell_merge[] = ['A'.$next_row.':M'.$next_row];
                $this->cell_with_black_border[] = ['A'.$next_row.':M'.$next_row];
                $next_row++;

            }

            $returnArr[] = [''];
            $this->cell_merge[] = ['A'.$next_row.':M'.$next_row];
            $next_row++;

            $returnArr[] = [''];
            $this->cell_merge[] = ['A'.$next_row.':M'.$next_row];
            $next_row++;

        }

        return [$returnArr, $next_row, $final_totals, $user_limited_admin_rights];
    }

    public function array(): array
    {

        // for yearly report when month is not selected and only year is passed.
        $final_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0, 'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0, 'M' => 0];
        $start_row = 1;

        if ($this->raw_month == 0) {
            $returnArr = [];

            for ($i = 1; $i <= 12; $i++) {
                [$tmp, $next_row, $tmp_final_totals, $user_limited_admin_rights] = $this->get_excel_rows_data(['month' => Str::padLeft((int) $i, 2, '0'), 'year' => $this->year, 'user_id' => $this->user_id, 'jud_id' => $this->jud_id, 'start_row' => $start_row]);
                $start_row = $next_row;
                $returnArr = array_merge($returnArr, $tmp);

                if (is_array($tmp_final_totals)) {
                    foreach ($tmp_final_totals as $k => $v) {
                        $final_totals[$k] += $v;
                    }
                }
            }

            $returnArr[] = ['Gesamt', '', number_format((float) str_replace(',', '.', $final_totals['C']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['D']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['E']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['F']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['G']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['H']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['I']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['J']), 2, '.', ''), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['K']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['L']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['M']), 2, '.', ''))];
            $this->cell_with_bold[] = ['A'.$next_row.':M'.$next_row];
            $this->cell_with_grey_fill[] = ['A'.$next_row.':M'.$next_row];

        } else {
            [$returnArr, $next_row, $final_totals] = $this->get_excel_rows_data(['month' => $this->month, 'year' => $this->year, 'user_id' => $this->user_id, 'jud_id' => $this->jud_id, 'start_row' => $start_row]);

            $returnArr[] = ['Gesamt', '', number_format((float) str_replace(',', '.', $final_totals['C']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['D']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['E']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['F']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['G']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['H']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['I']), 2, '.', ''), number_format((float) str_replace(',', '.', $final_totals['J']), 2, '.', ''), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['K']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['L']), 2, '.', '')), (($this->request_user_type == 2 && $user_limited_admin_rights == 0) ? '' : number_format((float) str_replace(',', '.', $final_totals['M']), 2, '.', ''))];
            $this->cell_with_bold[] = ['A'.$next_row.':M'.$next_row];
            $this->cell_with_grey_fill[] = ['A'.$next_row.':M'.$next_row];

        }

        return $returnArr;

    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                // DEFAULT FOR ALL CELLS
                $event->sheet->setShowGridlines(true);
                $event->sheet->getStyle('A1:M100')->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                // $event->sheet->freezePane('A7');
                $event->sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(40);
                $event->sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(40);
                $event->sheet->getColumnDimension('M')->setAutoSize(false)->setWidth(10);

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
                /*
                foreach ($this->cell_with_black_border as $cell_range_arr){
                    if (is_array($cell_range_arr)){
                        foreach ($cell_range_arr as $cell_range){
                            $event->sheet->getStyle($cell_range)->applyFromArray([
                                'borders' => [
                                    'allBorders' => [
                                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                        'color' => ['argb' => '000000'],
                                    ],
                                ],
                            ]);
                        }
                    }
                }
                foreach ($this->cell_with_black_bottom_border as $cell_range){
                    $event->sheet->getStyle($cell_range)->applyFromArray([
                        'borders' => [
                            'outline' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => '000000'],
                            ],
                        ],
                    ]);
                }*/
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

                /*
                foreach ($this->cell_with_black_right_border as $cell_range_arr){
                    if (is_array($cell_range_arr)){
                        foreach ($cell_range_arr as $cell_range){
                            $event->sheet->getStyle($cell_range)->applyFromArray([
                                'borders' => [
                                    'right' => [
                                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                        'color' => ['argb' => '000000'],
                                    ],
                                ],
                            ]);
                        }
                    }
                }*/

                foreach ($this->cell_with_center_align as $cell_range_arr) {
                    if (is_array($cell_range_arr)) {
                        foreach ($cell_range_arr as $cell_range) {
                            $event->sheet->getStyle($cell_range)->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        }
                    }
                }

                foreach ($this->cell_with_left_align as $cell_range_arr) {
                    if (is_array($cell_range_arr)) {
                        foreach ($cell_range_arr as $cell_range) {
                            $event->sheet->getStyle($cell_range)->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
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

    public function styles(Worksheet $sheet)
    {

        // $sheet->getStyle('B')->getFont()->setBold(true);
    }
}
