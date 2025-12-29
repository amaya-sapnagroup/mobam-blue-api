<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class MonthlyContractReport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::exportList($request);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function exportList($request)
    {
        $list_data = json_decode($request['csv_data'], true);
        $MonthlyInvoiceGridTitle_array = ['case_name' => 'Fall', 'supervisor' => 'Betreuer', 'billableHours' => 'Bewilligte Stunden', 'Form' => 'Form', 'hoursBilled' => 'Abgerechnete Stunden', 'quote' => 'Quote'];

        $grid_data = [];
        foreach ($list_data as $k1 => $data) {
            $grid_data[$k1]['Fall'] = $data['Fall'];
            $grid_data[$k1]['Betreuer'] = $data['Betreuer'];
            $grid_data[$k1]['Bewilligte Stunden'] = number_format((float) str_replace(',', '.', $data['Bewilligte Stunden']), 2, '.', '.');
            $grid_data[$k1]['Form'] = $data['Form'];
            $grid_data[$k1]['Abgerechnete Stunden'] = number_format((float) str_replace(',', '.', $data['Abgerechnete Stunden']), 2, '.', '.');
            $grid_data[$k1]['Quote'] = $data['Quote'];

        }
        $grid['data'] = $grid_data;

        return $grid;
    }

    public function headings(): array
    {
        $header_arr = ['Fall', 'Betreuer', 'Bewilligte Stunden', 'Form', 'Abgerechnete Stunden', 'Quote'];

        return $header_arr;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A1:H1')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');
            },

        ];

    }
}
