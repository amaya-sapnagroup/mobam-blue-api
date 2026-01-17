<?php

namespace App\Exports;

use App\Models\Stammdaten;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class CaseDetailsExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::caseDetailslist(['status_arr' => $request['status_arr'], 'jugId' => $request['jugId'], 'jud_name' => $request['jud_name'], 'mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'Order' => $request['Order'], 'OrderBy' => $request['OrderBy']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function caseDetailslist($params)
    {
        $CaseDetailsGridField_array = ['GID' => 'id', 'case_name' => 'case_name', 'fallbegleitung' => 'fallbegleitung', 'betreuer' => 'betreuer'];

        $CaseDetailsGridTitle_array = ['GID' => 'id', 'case_name' => 'Fallname', 'fallbegleitung' => 'fallbegleitung', 'betreuer' => 'Betreuer'];

        $CaseDetailsGridFieldExport_array = ['case_name' => 'case_name', 'fallbegleitung' => 'fallbegleitung', 'betreuer' => 'betreuer'];

        $statusArr = (isset($params['status_arr']) && ! empty($params['status_arr'])) ? array_map('intval', explode(',', $params['status_arr'])) : [];
        $jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;
        $mod_check = $params['mod_check'];
        $Query = Stammdaten::query();
        $Query->join('entries as e', 'stammdaten.id', '=', 'e.case_id');
        $Query->leftJoin('users as ad', function ($join) use ($mod_check) {
            $join->on('stammdaten.admin_id', '=', 'ad.id')
                ->where('ad.mod_check', $mod_check)->whereRaw('(ad.case_accompany="1" or ad.id in (37, 31, 20, 18, 21))');
        });
        $Query->leftJoin('users as ad1', function ($join) use ($mod_check) {
            $join->on('stammdaten.social_worker_id', '=', 'ad1.id')
                ->where('ad1.mod_check', $mod_check)->whereRaw("(ad1.user_type ='1' or ad1.user_type ='3' or ad1.user_type ='2')");
        });
        if ($jugId > 0) {
            $Query->where('e.entry_judge', '=', $jugId);
        }
        $Query->where('stammdaten.active', 1);
        $Query->where('stammdaten.mod_check', $mod_check);
        if (count($statusArr) > 0) {
            $Query->whereIn('stammdaten.old_status', $statusArr);
        }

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

        $Query->selectRaw('stammdaten.*,concat(ad.first_name, \' \',ad.last_name) as fallbegleitung,concat(ad1.first_name, \' \',ad1.last_name) as betreuer');
        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                foreach ($CaseDetailsGridFieldExport_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            } else {
                foreach ($CaseDetailsGridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            }
            $row_count++;
        }

        $grid['title'] = $CaseDetailsGridTitle_array;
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

        $header_arr = ['Fall', 'Fallbegleitung', 'Betreuer'];
        // return $header_arr;

        return [
            $header_arr,
        ];
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A1:C1')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');
                // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $this->tot_rows += 1;
                $event->sheet->getDelegate()->getStyle('A1:C'.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A1:C1')
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A1:C1')
                    ->getFont()
                    ->setBold(true);
            },

        ];

    }
}
