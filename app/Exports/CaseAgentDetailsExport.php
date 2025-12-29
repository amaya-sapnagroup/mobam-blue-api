<?php

namespace App\Exports;

use App\Models\Stammdaten;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class CaseAgentDetailsExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::caseAgentDetailslist(['jugId' => $request['jugId'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function caseAgentDetailslist($params)
    {
        $CaseAgentDetailsGridField_array = ['GID' => 'id', 'case_name' => 'case_name', 'date_from' => 'date_from', 'asd_name' => 'asd_name', 'show_invoice' => 'show_invoice'];

        $CaseAgentDetailsGridTitle_array = ['GID' => 'id', 'case_name' => 'Fallname', 'date_from' => 'Gültig von', 'asd_name' => 'Wirtschaftlicher Bearbeiter', 'show_invoice' => 'Auf Rechnung zeigen'];

        $CaseAgentDetailsGridFieldExport_array = ['case_name' => 'case_name', 'date_from' => 'date_from', 'asd_name' => 'asd_name', 'show_invoice' => 'show_invoice'];

        $jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;
        $Query = Stammdaten::query();
        $Query->join('entries as e', 'stammdaten.id', '=', 'e.case_id');
        $Query->join('agent_monthly_deta as amd', 'stammdaten.id', '=', 'amd.user_id');
        $Query->leftJoin('ansprechpartner as a', function ($join) {
            $join->on('a.id', '=', 'amd.agentAsd')->where('a.category', 'WJH');
        });
        if ($jugId > 0) {
            $Query->where('e.entry_judge', '=', $jugId);
        }
        $Query->where('stammdaten.active', 1)->where('stammdaten.old_status', 1);
        $Query->where('stammdaten.mod_check', '=', "{$params['mod_check']}");

        /*if(!isset($params['btn_export'])){
            $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
        }*/

        $Query->groupBy('stammdaten.id');
        $params['Order'] = (isset($params['Order']) && $params['Order'] == 'DESC') ? 'DESC' : 'ASC';
        $params['OrderBy'] = 'stammdaten.case_name';
        if (isset($params['OrderBy'])) {
            $Query->orderBy($params['OrderBy'], $params['Order']);
        } else {
            $Query->orderBy('stammdaten.case_name', 'asc');
        }

        if (! isset($params['btn_export'])) {
            $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
        }
        $Query->selectRaw('stammdaten.id,stammdaten.case_name, SUBSTRING_INDEX(GROUP_CONCAT(CAST(CONCAT(a.first_name, " ", a.surname) AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ) as asd_name, DATE_FORMAT(SUBSTRING_INDEX(GROUP_CONCAT(CAST(amd.date_from AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ), "%d.%m.%Y") as date_from, SUBSTRING_INDEX(GROUP_CONCAT(CAST(amd.date_from AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ) AS order_from_date, IF(SUBSTRING_INDEX(GROUP_CONCAT(CAST(amd.show_invoice AS CHAR) ORDER BY amd.date_from DESC), ",", 1 ) = "1", "Ja", "Nein") as show_invoice');
        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                foreach ($CaseAgentDetailsGridFieldExport_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            } else {
                foreach ($CaseAgentDetailsGridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            }
            $row_count++;
        }

        $grid['title'] = $CaseAgentDetailsGridTitle_array;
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

    public function headings(): array
    {
        $request = request()->all();

        $header_arr = ['Fallname', 'Gültig von', 'Wirtschaftlicher Bearbeiter', 'Auf Rechnung zeigen'];
        // return $header_arr;

        return [
            $header_arr,
        ];
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A1:D1')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');
                // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $this->tot_rows += 1;
                $event->sheet->getDelegate()->getStyle('A1:D'.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A1:D1')
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A1:D1')
                    ->getFont()
                    ->setBold(true);
            },

        ];

    }
}
