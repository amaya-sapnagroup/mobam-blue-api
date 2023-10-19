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
use App\Models\Jugendamt;
use App\Models\Variable;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use App\Models\Stammdaten;
use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;



class MonthlyCheckHoursReport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $tot_rows = 0;
    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::exportList($request);
		$this->tot_rows = count($returnArr);
        return $returnArr;
    }

    static function exportList($request){
		$list_data = json_decode($request['csv_data'], true);
		$MonthlyInvoiceGridTitle_array	=	array('date'=>'Datum', 'case_name'=>'Fall','location'=>'Ort','km'=>'Km','kmBillable'=>'Km Abrechnenbar Stunden', 'kmNotBillable'=>'Km Nicht Abrechenbar', 'startTime'=>'Anfangszeit', 'endTime'=>'Endzeit', 'billableHours'=>'Abrechenbare Stunden', 'billableHours'=>'Abrechenbare Stunden', 'nonBillableHours'=>'Nicht abrechenbare Stunden', 'travelTime'=>'Fahrzeit');
		
		$grid_data									=	array();
		foreach($list_data as $k1=>$data)
		{
			$grid_data[$k1]['Datum']						=	$data['Datum'];
			$grid_data[$k1]['Fall']							=	$data['Fall'];
			$grid_data[$k1]['Ort']							=	$data['Ort'];
			$grid_data[$k1]['Km']							=	number_format((float) str_replace(',', '.', $data['Km']), 2, '.', '.');
			$grid_data[$k1]['Km Abrechnenbar']				=	number_format((float) str_replace(',', '.', $data['Km Abrechnenbar']), 2, '.', '.');
			$grid_data[$k1]['Km Nicht Abrechenbar']			=	number_format((float) str_replace(',', '.', $data['Km Nicht Abrechenbar']), 2, '.', '.');
			$grid_data[$k1]['Anfangszeit']					=	$data['Anfangszeit'];
			$grid_data[$k1]['Endzeit']						=	$data['Endzeit'];
			$grid_data[$k1]['Abrechenbare Stunden']			=	number_format((float) str_replace(',', '.', $data['Abrechenbare Stunden']), 2, '.', '.');
			$grid_data[$k1]['Nicht abrechenbare Stunden']	=	number_format((float) str_replace(',', '.', $data['Nicht abrechenbare Stunden']), 2, '.', '.');
			$grid_data[$k1]['Fahrzeit']						=	number_format((float) str_replace(',', '.', $data['Fahrzeit']), 2, '.', '.');

		}
		$grid['data']			=	$grid_data;
		return $grid;
	}

    public function headings(): array
    {
		$header_arr =  ['Datum', 'Fall', 'Ort', 'Km', 'Km Abrechnenbar', 'Km Nicht Abrechenbar', 'Anfangszeit', 'Endzeit', 'Abrechenbare Stunden', 'Nicht abrechenbare Stunden', 'Fahrzeit'];
		return $header_arr;
    }

	public function registerEvents(): array{
        return [
            AfterSheet::class    => function(AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A1:H1')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');
            },

        ];

    }
}
?>