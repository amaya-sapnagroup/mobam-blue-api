<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class MonthlyHoursReport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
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

        $MonthlyInvoiceGridTitle_array = ['jud_name' => 'Jugendamt', 'case_name' => 'Fall', 'billableHours' => 'Bewilligte Stunden', 'fallStuden' => 'Fall Studen', 'hoursBilled' => 'Abgerechnete Stunden', 'billedHoursTotal' => 'Abgerechnete Stunden Gesamt', 'supervisor1' => 'Betreuer 1', 'supervisor2' => 'Betreuer 2', 'supervisor3' => 'Betreuer 3', 'extraHours' => 'Mehrstunden'];

        $grid_data = [];
        foreach ($list_data as $k1 => $data) {
            $grid_data[$k1]['Fall'] = $data['Jugendamt'];
            $grid_data[$k1]['Jugendamt'] = $data['Fall'];
            $grid_data[$k1]['Bewilligte Stunden'] = number_format((float) str_replace(',', '.', $data['Bewilligte Stunden']), 2, '.', '.');
            $grid_data[$k1]['Fall Studen'] = $data['Fall Studen'];
            $grid_data[$k1]['Abgerechnete Stunden'] = number_format((float) str_replace(',', '.', $data['Abgerechnete Stunden']), 2, '.', '.');
            $grid_data[$k1]['Abgerechnete Stunden Gesamt'] = number_format((float) str_replace(',', '.', $data['Abgerechnete Stunden Gesamt']), 2, '.', '.');
            $grid_data[$k1]['Betreuer 1'] = $data['Betreuer 1'];
            $grid_data[$k1]['Betreuer 2'] = $data['Betreuer 2'];
            $grid_data[$k1]['Betreuer 3'] = $data['Betreuer 3'];
            $grid_data[$k1]['Mehrstunden'] = number_format((float) str_replace(',', '.', $data['Mehrstunden']), 2, '.', '.');

        }
        $grid['data'] = $grid_data;

        return $grid;
    }

    public function headings(): array
    {
        $header_arr = ['Jugendamt', 'Fall', 'Bewilligte Stunden', 'Fall Studen', 'Abgerechnete Stunden', 'Abgerechnete Stunden Gesamt', 'Betreuer 1',	'Betreuer 2', 'Betreuer 3', 'Mehrstunden'];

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
