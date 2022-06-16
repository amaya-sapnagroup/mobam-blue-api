<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use App\Models\Stammdaten;
use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;


class InvoiceUnpaidExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{

    public function array():array
    {
        $request = request()->all();
		$returnArr = ExportFunctions::invoiceUnpaidlist(['year'=>$request['year'],'month'=>$request['month'],'month_year'=>$request['month_year'],'jugId'=>$request['jugId'],'mod_check'=>$request['mod_check'],'btn_export'=>$request['btn_export']]);
        return $returnArr;
    }

    public function headings(): array
    {
		$request = request()->all();
		$header_arr =  ['Fall','Jugendamt','Rechnungsnr','Abrechnungsmonat','Abrechenbare Stunden','Rechnung Amt','Bezahlt'];
        //return $header_arr;

		return [
			['Offene Posten  -'.$request['month_name'].' '.$request['year']],
			[''],
			$header_arr,
		  ];
    }

	public function registerEvents(): array{

        return [

            AfterSheet::class    => function(AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A3:G3')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');

                $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);  

				$event->sheet->getDelegate()->getStyle('A3:G3')
				->getFont()
				->setBold(true);

				$event->sheet->getDelegate()->getStyle('A1')
				->getFont()
				->setBold(true);

            },

        ];

    }
}
?>