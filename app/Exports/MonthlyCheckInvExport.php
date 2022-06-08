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
use Carbon\Carbon;

class MonthlyCheckInvExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $MonthCheckInvGridField_array	=	array('entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');

    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::getMonthlyCheckInvlist($request);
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

    public function getMonthlyCheckInvlist($request){
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
			$date = Carbon::create($year, $month)->startOfMonth();
			$lastMonthYear =  $date->copy()->subMonth()->format('m-Y');
			$lastMonthYear1 =  $date->copy()->subMonth(2)->format('m-Y');

		}
		$user_id = ((isset($request['user_id'])) && ($request['user_id'] > 0)) ? $request['user_id'] : 0;
		$grid_data									=	array();
		$row_count									=	0;

		$Query = Entrie::query();
		$Query->join('stammdaten','stammdaten.id','=','entries.case_id');
		$Query->leftJoin('invoice_number as inv',function($join){
			$join->on('inv.case_id', '=', 'entries.case_id');
			$join->on('inv.month_year_num', '=', 'entries.month_year');
		});
		$Query->where('stammdaten.mod_check', '=', 0);
		if(isset($request['month_year']) && $month > 0 && $year > 0){			
			$Query->whereRaw('entries.month_year in (\''.$request['month_year'].'\', \''.$lastMonthYear.'\', \''.$lastMonthYear1.'\')');
		}
		$Query->whereNull('inv.id');
		$Query->whereRaw('((REPLACE (entries.hours, \',\',\'.\') > 0) or (REPLACE(entries.total_hours_1, \',\',\'.\') > 0) or (REPLACE (entries.drive, \',\',\'.\') > 0) or (REPLACE(entries.hours_non, \',\',\'.\') > 0))');
		if($user_id > 0){
			$Query->where('entries.user_id', '=', $user_id);
		}	
		
		$Query->orderBy('entries.date', 'desc');
		$Query->orderBy('entries.hrs_from', 'desc');
		$Query->orderBy('entries.hrs_to', 'desc');
		$Query->orderBy('entries.mins_from', 'desc');
		$Query->orderBy('entries.mins_to', 'desc');
		$Query->selectRaw('entries.id,stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.hours, entries.total_hours_1, entries.hours_non, entries.drive, entries.drive, entries.hrs_from, entries.hrs_to, entries.mins_from, entries.mins_to, entries.km, entries.km_non, stammdaten.km_entry');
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

			foreach($this->MonthCheckInvGridField_array as $grd_field=>$db_field)
			{		
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}	
			
			$row_count++;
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