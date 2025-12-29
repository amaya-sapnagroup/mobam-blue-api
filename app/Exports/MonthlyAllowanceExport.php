<?php

namespace App\Exports;

use App\Models\Entrie;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class MonthlyAllowanceExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::monthlyAllowancelist(['month_year' => $request['month_year'], 'user_id' => $request['user_id'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function monthlyAllowancelist($params)
    {
        $MonthAllowanceGridField_array = ['GID' => 'id', 'entry_date' => 'entry_date', 'start_time' => 'start_time', 'end_time' => 'end_time', 'diff_start_end_time' => 'diff_start_end_time', 'tot_hours_plus_drive' => 'tot_hours_plus_drive'];

        $MonthAllowanceGridTitle_array = ['GID' => 'id', 'entry_date' => 'Datum', 'start_time' => 'Start', 'end_time' => 'Ende', 'diff_start_end_time' => 'Zeitspanne', 'tot_hours_plus_drive' => 'Stunden gesamt'];

        $MonthAllowanceGridFieldExport_array = ['entry_date' => 'entry_date', 'start_time' => 'start_time', 'end_time' => 'end_time', 'diff_start_end_time' => 'diff_start_end_time', 'tot_hours_plus_drive' => 'tot_hours_plus_drive'];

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
            $Query = Entrie::query();
            $Query->join('stammdaten as s', 's.id', '=', 'entries.case_id');
            $Query->where('s.mod_check', '=', $params['mod_check']);
            if (isset($params['month_year']) && $month > 0 && $year > 0) {
                $Query->where('entries.month_year', '=', $params['month_year']);
            }
            $Query->whereRaw('(REPLACE (entries.hours, \',\',\'.\') > 0 or REPLACE (entries.total_hours_1, \',\',\'.\') > 0 or REPLACE (entries.drive, \',\',\'.\') > 0 or REPLACE (entries.hours_non, \',\',\'.\') > 0)');
            if ($user_id > 0) {
                $Query->where('entries.user_id', '=', $user_id);
            }
            /*if(!isset($params['btn_export'])){
                $total_data				=	$Query->get(DB::raw('count(entries.id) as count_records'));
            }*/

            $params['Order'] = (isset($params['Order']) && $params['Order'] == 'DESC') ? 'DESC' : 'ASC';

            if (isset($params['OrderBy'])) {
                $Query->orderBy($params['OrderBy'], $params['Order']);
            } else {
                $Query->orderBy('entries.date', 'asc');
            }

            $Query->groupBy('entries.date');
            if (! isset($params['btn_export'])) {
                $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
            }
            $Query->selectRaw('s.id,entries.id as entry_id, s.case_name, s.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.drive,min(concat(entries.hrs_from,":",entries.mins_from)) as start_time, max(concat(entries.hrs_to,":",entries.mins_to)) as end_time,
			TIME_FORMAT(TIMEDIFF(max(concat(entries.hrs_to,":",entries.mins_to)),min(concat(entries.hrs_from,":",entries.mins_from))),"%H:%i") as diff_start_end_time,
			SUM(REPLACE(entries.hours,",",".")) as tot_hours,SUM(REPLACE(entries.total_hours_1,",",".")) as sum_total_hours,SUM(REPLACE(entries.drive,",",".")) as total_drive');

            $data_array = $Query->get();
            $grid_data = [];
            $grid = [];
            $row_count = 0;

            foreach ($data_array as $k1 => $data) {
                $tot_hours_plus_drive = '';
                if ($data['tot_hours'] > 0) {
                    $tot_hours_plus_drive = (float) $data['tot_hours'] + (float) $data['total_drive'];
                } else {
                    $tot_hours_plus_drive = (float) $data['sum_total_hours'] + (float) $data['total_drive'];
                }
                $data['tot_hours_plus_drive'] = number_format((float) $tot_hours_plus_drive, 2, ',', '.');
                if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                    foreach ($MonthAllowanceGridFieldExport_array as $grd_field => $db_field) {
                        if ($grd_field == 'tot_hours_plus_drive') {
                            $grid_data[$row_count][$grd_field] = number_format((float) $data[$db_field], 2, '.', '');
                        } else {
                            $grid_data[$row_count][$grd_field] = $data[$db_field];
                        }
                    }
                } else {
                    foreach ($MonthAllowanceGridField_array as $grd_field => $db_field) {
                        $grid_data[$row_count][$grd_field] = $data[$db_field];
                    }
                }
                $row_count++;
            }

            $grid['title'] = $MonthAllowanceGridTitle_array;
            $grid['data'] = $grid_data;
            /*if(!isset($params['btn_export'])){
                $grid['total_records']	=	$total_data[0]['count_records'];
            }*/
        } else {
            $grid['title'] = $MonthAllowanceGridTitle_array;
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
        $header_arr = ['Datum', 'Start', 'Ende', 'Zeitspanne', 'Stunden gesamt'];
        // return $header_arr;

        return [
            ['Monat -'.$request['month_name'].' '.$request['year']],
            ['Betreuer -'.$request['user_name']],
            [''],
            $header_arr,
        ];
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A4:E4')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');

                $this->tot_rows += 4;
                $event->sheet->getDelegate()->getStyle('A4:E'.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A4:E4')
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
