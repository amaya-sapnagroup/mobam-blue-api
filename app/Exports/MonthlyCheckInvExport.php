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
use App\Models\Entrie;
use App\CustomClass\ExportFunctions;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlyCheckInvExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
    public function array():array
    {
        $request = request()->all();
		$returnArr =   ExportFunctions::monthlyCheckInvlist(['month_year'=>$request['month_year'],'user_id'=>$request['user_id'],'mod_check'=>$request['mod_check'],'btn_export'=>$request['btn_export']]);
        return $returnArr;
    }

    public function headings(): array
    {
		$request = request()->all();

		$header_arr =  ['Datum','Fall','Ort','Km','Km Abrechnenbar','Km Nicht Abrechenbar','Anfangszeit','Endzeit','Abrechenbare Stunden','Nicht abrechenbare Stunden','Fahrzeit'];
        //return $header_arr;

		return [
			['Stunden per Mitarbeiter -'.$request['month_name'].' '.$request['year']],
			['Betreuer -'.$request['user_name']],
			[''],
			$header_arr,
		  ];
    }

	public function registerEvents(): array{

        return [

            AfterSheet::class    => function(AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A4:K4')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');
                
                $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                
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
?>