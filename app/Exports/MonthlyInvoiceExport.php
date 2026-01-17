<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class MonthlyInvoiceExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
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
        $MonthlyInvoiceGridTitle_array = ['case_name' => 'Fall', 'jud_name' => 'Jugendamt', 'grandMonthHours' => 'Abrechenbare Stunden', 'grandMonthHoursNon' => 'Nicht abrechenbare Stunden', 'grandMonthKm' => 'Abgerechnete km', 'grandMonthKmNon' => 'Nicht abrechenbare km', 'grandTotalDrive' => 'Fahrzeit', 'grandTotal' => 'Rechnung Amt'];
        $grid_data = [];
        foreach ($list_data as $k1 => $data) {
            $data['Abrechenbare stunden'] = str_replace('.', '', $data['Abrechenbare stunden']);
            $data['Abrechenbare stunden'] = str_replace(',', '.', $data['Abrechenbare stunden']);

            $data['Nicht abrechenbare stunden'] = str_replace('.', '', $data['Nicht abrechenbare stunden']);
            $data['Nicht abrechenbare stunden'] = str_replace(',', '.', $data['Nicht abrechenbare stunden']);

            $data['Abgerechnete km'] = str_replace('.', '', $data['Abgerechnete km']);
            $data['Abgerechnete km'] = str_replace(',', '.', $data['Abgerechnete km']);

            $data['Nicht abrechenbare km'] = str_replace('.', '', $data['Nicht abrechenbare km']);
            $data['Nicht abrechenbare km'] = str_replace(',', '.', $data['Nicht abrechenbare km']);

            $data['Fahrzeit'] = str_replace('.', '', $data['Fahrzeit']);
            $data['Fahrzeit'] = str_replace(',', '.', $data['Fahrzeit']);

            $data['Rechnung Amt'] = str_replace('.', '', $data['Rechnung Amt']);
            $data['Rechnung Amt'] = str_replace(',', '.', $data['Rechnung Amt']);

            $grid_data[$k1]['Fall'] = $data['Fall'];
            $grid_data[$k1]['Jugendamt'] = $data['Jugendamt'];
            $grid_data[$k1]['Abrechenbare stunden'] = number_format((float) $data['Abrechenbare stunden'], 2, '.', '');
            $grid_data[$k1]['Nicht abrechenbare stunden'] = number_format((float) $data['Nicht abrechenbare stunden'], 2, '.', '');
            $grid_data[$k1]['Abgerechnete km'] = number_format((float) $data['Abgerechnete km'], 2, '.', '');
            $grid_data[$k1]['Nicht abrechenbare km'] = number_format((float) $data['Nicht abrechenbare km'], 2, '.', '');
            $grid_data[$k1]['Fahrzeit'] = number_format((float) $data['Fahrzeit'], 2, '.', '');
            $grid_data[$k1]['Rechnung Amt'] = number_format((float) $data['Rechnung Amt'], 2, '.', '');
        }
        $grid['data'] = $grid_data;

        return $grid;
    }

    public function headings(): array
    {
        $header_arr = ['Fall', 'Jugendamt', 'Abrechenbare Stunden', 'Nicht abrechenbare Stunden', 'Abgerechnete km', 'Nicht abrechenbare km', 'Fahrzeit',	'Rechnung Amt'];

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
