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



class MonthlyContractReport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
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
		$MonthlyInvoiceGridTitle_array	=	array('case_name'=>'Fall', 'supervisor'=>'Betreuer','billableHours'=>'Bewilligte Stunden','Form'=>'Form','hoursBilled'=>'Abgerechnete Stunden', 'quote'=>'Quote');
		
		$grid_data									=	array();
		foreach($list_data as $k1=>$data)
		{
			$grid_data[$k1]['Fall']							=	$data['Fall'];
			$grid_data[$k1]['Betreuer']						=	$data['Betreuer'];
			$grid_data[$k1]['Bewilligte Stunden']			=	number_format((float) str_replace(',', '.', $data['Bewilligte Stunden']), 2, '.', '.');;
			$grid_data[$k1]['Form']							=	$data['Form'];
			$grid_data[$k1]['Abgerechnete Stunden']			=	number_format((float) str_replace(',', '.', $data['Abgerechnete Stunden']), 2, '.', '.');
			$grid_data[$k1]['Quote']						=	$data['Quote'];

		}
		$grid['data']			=	$grid_data;
		return $grid;
	}

    public function headings(): array
    {
		$header_arr =  ['Fall', 'Betreuer', 'Bewilligte Stunden', 'Form', 'Abgerechnete Stunden', 'Quote'];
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