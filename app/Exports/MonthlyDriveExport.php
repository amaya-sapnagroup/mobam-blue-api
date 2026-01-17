<?php

namespace App\Exports;

use App\Helpers\AdminHelper;
use App\Models\Stammdaten;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class MonthlyDriveExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::monthlyDrivelist(['month_year' => $request['month_year'], 'user_id' => $request['user_id'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function monthlyDrivelist($params)
    {
        $MonthDriveGridField_array = ['GID' => 'id', 'entry_date' => 'entry_date', 'case_name' => 'case_name', 'postcode' => 'postcode', 'km_entry' => 'km_entry', 'km' => 'km', 'km_non' => 'km_non', 'hrs_from' => 'hrs_from', 'hrs_to' => 'hrs_to', 'month_hours' => 'month_hours', 'hours_non' => 'hours_non', 'drive' => 'drive'];

        $MonthDriveGridTitle_array = ['GID' => 'id', 'entry_date' => 'Datum', 'case_name' => 'Fall', 'postcode' => 'Ort', 'km_entry' => 'Km', 'km' => 'Km Abrechnenbar', 'km_non' => 'Km Nicht Abrechenbar', 'hrs_from' => 'Anfangszeit', 'hrs_to' => 'Endzeit', 'month_hours' => 'Abrechenbare Stunden', 'hours_non' => 'Nicht abrechenbare Stunden', 'drive' => 'Fahrzeit'];

        $MonthDriveGridFieldExport_array = ['entry_date' => 'entry_date', 'case_name' => 'case_name', 'postcode' => 'postcode', 'km_entry' => 'km_entry', 'km' => 'km', 'km_non' => 'km_non', 'hrs_from' => 'hrs_from', 'hrs_to' => 'hrs_to', 'month_hours' => 'month_hours', 'hours_non' => 'hours_non', 'drive' => 'drive'];

        if (isset($params['month_year'])) {
            $month_split = explode('-', $params['month_year']);
            $month_year = $params['month_year'];
            $month = $month_split[0];
            $year = $month_split[1];
        }
        $user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
        $grid_data = [];
        $grid = [];
        $row_count = 0;
        if ($user_id > 0) {
            $Query = Stammdaten::query()->where('stammdaten.active', 1);

            $Query->join('entries as e', 'stammdaten.id', '=', 'e.case_id');
            $Query->where('stammdaten.mod_check', '=', $params['mod_check']);
            if (isset($params['month_year']) && $month > 0 && $year > 0) {
                $Query->where('e.month_year', '=', $params['month_year']);
            }
            $Query->whereRaw('((REPLACE (e.hours, \',\',\'.\') > 0) or (REPLACE(e.total_hours_1, \',\',\'.\') > 0) or (REPLACE (e.drive, \',\',\'.\') > 0) or (REPLACE(e.hours_non, \',\',\'.\') > 0))');
            if ($user_id > 0) {
                $Query->where('e.user_id', '=', $user_id);
            }

            /*if(!isset($params['btn_export'])){
                $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
            }*/

            $params['Order'] = (isset($params['Order']) && $params['Order'] == 'DESC') ? 'DESC' : 'ASC';
            if (isset($params['OrderBy'])) {
                $Query->orderBy($params['OrderBy'], $params['Order']);
            } else {
                $Query->orderBy('stammdaten.case_name', 'asc');
            }
            $Query->orderBy('e.hrs_from', 'desc');
            $Query->orderBy('e.hrs_to', 'desc');
            $Query->orderBy('e.mins_from', 'desc');
            $Query->orderBy('e.mins_to', 'desc');
            if (! isset($params['btn_export'])) {
                $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
            }
            $Query->selectRaw('stammdaten.id,e.id as entry_id, stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(e.date, "%d.%m.%Y") as entry_date,REPLACE(e.hours, \',\',\'.\') as hours, REPLACE(e.total_hours_1, \',\',\'.\') as total_hours_1, e.hours_non, e.drive, e.drive, e.hrs_from, e.hrs_to, e.mins_from, e.mins_to, e.km, e.km_non, stammdaten.km_entry, e.date as db_entry_dt');

            $data_array = $Query->get();

            foreach ($data_array as $k1 => $data) {
                $month_hours = '';
                if ($data['hours']) {
                    $month_hours = (float) $data['hours'];
                } else {
                    $total_hours_1 = (float) $data['total_hours_1'];
                    $total_hours_1 = AdminHelper::replace_hours($total_hours_1, '', $data['db_entry_dt']);
                    // $total_hours_1 = (float) str_replace(".15", ".25", $data['total_hours_1']);
                    // $total_hours_1 = (float) str_replace(".30", ".50", $data['total_hours_1']);
                    // $total_hours_1 = (float) str_replace(".45", ".75", $data['total_hours_1']);
                    $month_hours = $total_hours_1;
                }
                $data['month_hours'] = number_format((float) $month_hours, 2, ',', '.');
                $hrs_from = '';
                $hrs_to = '';
                $hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].':'.$data['mins_from'] : '';
                $hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].':'.$data['mins_to'] : '';
                $data['hrs_from'] = $hrs_from;
                $data['hrs_to'] = $hrs_to;

                if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                    foreach ($MonthDriveGridFieldExport_array as $grd_field => $db_field) {
                        if (in_array($grd_field, ['km_entry', 'km', 'km_non', 'month_hours'])) {
                            $grid_data[$row_count][$grd_field] = number_format((float) str_replace(',', '.', $data[$db_field]), 2, '.', '.');
                        } else {
                            $grid_data[$row_count][$grd_field] = $data[$db_field];
                        }

                    }
                } else {
                    foreach ($MonthDriveGridField_array as $grd_field => $db_field) {
                        if (in_array($grd_field, ['km_entry', 'km', 'km_non', 'month_hours'])) {
                            $grid_data[$row_count][$grd_field] = number_format((float) str_replace(',', '.', $data[$db_field]), 2, '.', '.');
                        } else {
                            $grid_data[$row_count][$grd_field] = $data[$db_field];
                        }
                    }
                }

                $row_count++;
            }

            $grid['title'] = $MonthDriveGridTitle_array;
            $grid['data'] = $grid_data;
            /*if(!isset($params['btn_export'])){
                $grid['total_records']	=	$total_data[0]['count_records'];
            }*/
        } else {
            $grid['title'] = '';
            $grid['data'] = $grid_data;
            $grid['total_records'] = 0;
        }
        if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
            return $grid_data;
        } else {
            return $grid;
        }
    }

    public function headings(): array
    {
        $request = request()->all();
        $header_arr = ['Datum', 'Fall', 'Ort', 'Km', 'Km Abrechnenbar', 'Km Nicht Abrechenbar', 'Anfangszeit', 'Endzeit', 'Abrechenbare Stunden', 'Nicht abrechenbare Stunden', 'Fahrzeit'];
        // return $header_arr;

        return [
            ['Stunden per Mitarbeiter -'.$request['month_name'].' '.$request['year']],
            ['Betreuer -'.$request['user_name']],
            [''],
            $header_arr,
        ];
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A4:K4')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');
                // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                // $lastrow = $event->sheet->getActiveSheet()->getHighestRow();
                $this->tot_rows += 4;
                $event->sheet->getDelegate()->getStyle('A4:K'.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A4:K4')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A1')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A2')
                    ->getFont()
                    ->setBold(true);
            },

        ];

    }
}
