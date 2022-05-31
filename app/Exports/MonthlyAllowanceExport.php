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

class MonthlyAllowanceExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $MonthAllowanceGridField_array	=	array('entry_date'=>'entry_date','start_time'=>'start_time','end_time'=>'end_time','diff_start_end_time'=>'diff_start_end_time','tot_hours_plus_drive'=>'tot_hours_plus_drive');

    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::getMonthlyAllowancelist($request);
        return $returnArr;
    }

    public function headings(): array
    {
		$request = request()->all();
		$header_arr =  ['Datum','Start','Ende','Zeitspanne','Stunden gesamt'];
        //return $header_arr;

		return [
			['Monat -'.$request['month_name'].' '.$request['year']],
			['Betreuer -'.$request['user_name']],
			[''],
			$header_arr,
		  ];
    }

    public function getMonthlyAllowancelist($request){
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
			$Query = Entrie::query();
			$Query->join('stammdaten as s','s.id','=','entries.case_id');
			$Query->where('s.mod_check', '=', 0);
			if(isset($request['month_year']) && $month > 0 && $year > 0){			
				$Query->where('entries.month_year','=',$request['month_year']);
			}
			$Query->whereRaw('(REPLACE (entries.hours, \',\',\'.\') > 0 or REPLACE (entries.total_hours_1, \',\',\'.\') > 0 or REPLACE (entries.drive, \',\',\'.\') > 0 or REPLACE (entries.hours_non, \',\',\'.\') > 0)');
			if($user_id > 0){
				$Query->where('entries.user_id', '=', $user_id);
			}	
			
			$Query->orderBy('entries.date', 'asc');
			$Query->groupBy('entries.date');
	
			$Query->selectRaw('s.id,entries.id as entry_id, s.case_name, s.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.drive,min(concat(entries.hrs_from,":",entries.mins_from)) as start_time, max(concat(entries.hrs_to,":",entries.mins_to)) as end_time,
			TIME_FORMAT(TIMEDIFF(max(concat(entries.hrs_to,":",entries.mins_to)),min(concat(entries.hrs_from,":",entries.mins_from))),"%H:%i") as diff_start_end_time,
			SUM(REPLACE(entries.hours,",",".")) as tot_hours,SUM(REPLACE(entries.total_hours_1,",",".")) as sum_total_hours,SUM(REPLACE(entries.drive,",",".")) as total_drive');
	
			$data_array									=	$Query->get();
			$grid_data									=	array();
			

			foreach($data_array as $k1=>$data)
			{
				$tot_hours_plus_drive = '';
				if($data['tot_hours'] > 0){
					$tot_hours_plus_drive = (float) $data['tot_hours'] + (float) $data['total_drive'];
				}else{
					$tot_hours_plus_drive = (float) $data['sum_total_hours'] + (float) $data['total_drive'];
				}
				$data['tot_hours_plus_drive'] = number_format((float) $tot_hours_plus_drive, 2, ',', '.');

				foreach($this->MonthAllowanceGridField_array as $grd_field=>$db_field)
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
                $event->sheet->getDelegate()->getStyle('A4:E4')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');

				$event->sheet->getDelegate()->getStyle('A4:E4')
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