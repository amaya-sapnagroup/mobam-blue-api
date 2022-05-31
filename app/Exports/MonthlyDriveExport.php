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

class MonthlyDriveExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $MonthDriveGridField_array	=	array('entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');

    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::getMonthlyDrivelist($request);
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

    public function getMonthlyDrivelist($request){
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
		$grid_data									=	array();
		$row_count									=	0;
			if($user_id > 0){
				$Query = Stammdaten::query()->where('stammdaten.status',1);
				$Query->join('entries as e','stammdaten.id','=','e.case_id');
				$Query->where('stammdaten.mod_check', '=', 0);
				if(isset($request['month_year']) && $month > 0 && $year > 0){			
					$Query->where('e.month_year','=',$request['month_year']);
				}
				$Query->whereRaw('((REPLACE (e.hours, \',\',\'.\') > 0) or (REPLACE(e.total_hours_1, \',\',\'.\') > 0) or (REPLACE (e.drive, \',\',\'.\') > 0) or (REPLACE(e.hours_non, \',\',\'.\') > 0))');
				if($user_id > 0){
					$Query->where('e.user_id', '=', $user_id);
				}	
				$Query->orderBy('e.date', 'desc');
				$Query->orderBy('e.hrs_from', 'desc');
				$Query->orderBy('e.hrs_to', 'desc');
				$Query->orderBy('e.mins_from', 'desc');
				$Query->orderBy('e.mins_to', 'desc');
				$Query->selectRaw('stammdaten.id,e.id as entry_id, stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(e.date, "%d.%m.%Y") as entry_date,e.hours, e.total_hours_1, e.hours_non, e.drive, e.drive, e.hrs_from, e.hrs_to, e.mins_from, e.mins_to, e.km, e.km_non, stammdaten.km_entry');

				

				$data_array									=	$Query->get();

				foreach($data_array as $k1=>$data)
				{
					$month_hours = "";
					if($data['hours']){
						$month_hours = (float) $data['hours'];
					}else{
						$total_hours_1 = $data['total_hours_1'];
						$total_hours_1 = (float) str_replace(".15", ".25", $data['total_hours_1']);
						$total_hours_1 = (float) str_replace(".30", ".50", $data['total_hours_1']);
						$total_hours_1 = (float) str_replace(".45", ".75", $data['total_hours_1']);
						$month_hours  = $total_hours_1;
					}
					$data["month_hours"] = $month_hours;
					$hrs_from = "";
					$hrs_to = "";
					$hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].":".$data['mins_from'] : "";
					$hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].":".$data['mins_to'] : "";
					$data["hrs_from"] = $hrs_from;
					$data["hrs_to"] = $hrs_to;

					foreach($this->MonthDriveGridField_array as $grd_field=>$db_field)
					{		
						$grid_data[$row_count][$grd_field]	=	$data[$db_field];
					}	
					
					$row_count++;
				}
		}
		return $grid_data;
	}

	public function registerEvents(): array{

        return [

            AfterSheet::class    => function(AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A4:K4')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');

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