<?php

namespace App\Exports;

use App\Models\Jugendamt;
use App\Models\User;
use App\Models\Variable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class ExportList implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    private $col = 'B';

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::exportList(['mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'jugId' => $request['jugId']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function exportList($params)
    {
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        if ($params['jugId'] == 1) {
            $GridField_array = ['GID' => 'id', 'name' => 'name', 'customer_account' => 'customer_account'];

            $GridTitle_array = ['GID' => 'id', 'name' => 'name', 'customer_account' => 'customer_account'];

            $GridFieldExport_array = ['name' => 'name', 'customer_account' => 'customer_account'];

            $Query = Jugendamt::query();
            $Query->where('mod_check', '=', "{$params['mod_check']}");
            $Query->orderBy('name', 'asc');
            if (! isset($params['btn_export'])) {
                $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
            }
            $Query->selectRaw('id, name, customer_account');

        } elseif ($params['jugId'] == 2) {
            $GridField_array = ['GID' => 'id', 'name' => 'name', 'booking_acc_er' => 'booking_acc_er', 'booking_acc_ar' => 'booking_acc_ar'];

            $GridTitle_array = ['GID' => 'id', 'name' => 'name', 'booking_acc_er' => 'booking_acc_er', 'booking_acc_ar' => 'booking_acc_ar'];

            $GridFieldExport_array = ['name' => 'name', 'booking_acc_er' => 'booking_acc_er', 'booking_acc_ar' => 'booking_acc_ar'];

            $Query = Variable::query();
            $Query->where('mod_check', '=', "{$params['mod_check']}");
            $Query->whereRaw('(booking_acc_er != 0 OR booking_acc_ar != 0)');
            $Query->orderBy('name', 'asc');
            if (! isset($params['btn_export'])) {
                $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
            }
            $Query->selectRaw('id, name, booking_acc_er, booking_acc_ar');

        }if ($params['jugId'] == 3) {
            $GridField_array = ['GID' => 'id', 'name' => 'name', 'vendor_account' => 'vendor_account'];

            $GridTitle_array = ['GID' => 'id', 'name' => 'name', 'vendor_account' => 'vendor_account'];

            $GridFieldExport_array = ['name' => 'name', 'vendor_account' => 'vendor_account'];

            $Query = User::query();
            $Query->where('mod_check', '=', "{$params['mod_check']}");
            $Query->where('fester', '=', 1);
            $Query->where('vendor_account', '!=', 0);
            $Query->orderBy('name', 'asc');
            if (! isset($params['btn_export'])) {
                $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
            }
            $Query->selectRaw('id, concat(first_name," ", last_name) as name, vendor_account');
        }

        $data_array = $Query->get();

        foreach ($data_array as $k1 => $data) {
            if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                foreach ($GridFieldExport_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            } else {
                foreach ($GridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            }

            $row_count++;
        }

        $grid['title'] = $GridTitle_array;
        $grid['data'] = $grid_data;
        if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
            return $grid_data;
        } else {
            return $grid;
        }
    }

    public function headings(): array
    {
        $request = request()->all();
        if ($request['jugId'] == 1) {
            $header_arr = ['Jugendamt', 'Debitorenkonto'];
        } elseif ($request['jugId'] == 2) {
            $header_arr = ['Maßnahme', 'Buchungskonten ER', 'Buchungskonten AR'];
        } elseif ($request['jugId'] == 3) {
            $header_arr = ['Honorarkraft', 'Kreditorenkonto'];
        }
        // return $header_arr;

        return $header_arr;
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A1:'.$this->col.'1')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');
                // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                // $lastrow = $event->sheet->getActiveSheet()->getHighestRow();
                $this->tot_rows += 1;
                $event->sheet->getDelegate()->getStyle('A1:'.$this->col.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A1:'.$this->col.'1')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A1')
                    ->getFont()
                    ->setBold(true);
            },

        ];

    }
}
