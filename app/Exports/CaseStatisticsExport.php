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
use App\Models\Stammdaten;
use App\Models\Jugendamt;
use App\CustomClass\ExportFunctions;
use App\CustomClass\InvoiceFunctions;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CaseStatisticsExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $tot_rows = 0;
    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::caseStatisticslist(['jugId'=>$request['jugId'],'jud_name'=>$request['jud_name'],'mod_check'=>$request['mod_check'],'year'=>$request['year'],'month_year'=>$request['month_year'],'month_name'=>$request['month_name'],'btn_export'=>$request['btn_export']]);
		$this->tot_rows = count($returnArr);
		return $returnArr;
    }

    static function caseStatisticslist($params){
		$CaseStatisticsGridField_array	=	array('GID'=>'id','month_val'=>'month_val','jud_name'=>'jud_name','case_id_count'=>'case_id_count','grandMonthHours'=>'grandMonthHours','grandMonthHoursNon'=>'grandMonthHoursNon','grandMonthKm'=>'grandMonthKm','grandMonthKmNon'=>'grandMonthKmNon','grandTotalDrive'=>'grandTotalDrive','grandTotal'=>'grandTotal');

	    $CaseStatisticsGridTitle_array	=	array('GID'=>'id','month_val'=>'Monat','jud_name'=>'Jugendamt','case_id_count'=>'Anzahl Fälle','grandMonthHours'=>'Abrechenbare Stunden','grandMonthHoursNon'=>'Nicht abrechenbare Stunden','grandMonthKm'=>'Abgerechnete km','grandMonthKmNon'=>'Nicht abrechenbare km','grandTotalDrive'=>'Fahrzeit','grandTotal'=>'Rechnung Amt');

		if(isset($params['year']) && $params['year'] > 0){
			$CaseStatisticsGridFieldExport_array	=	array('month_val'=>'month_val','jud_name'=>'jud_name','case_id_count'=>'case_id_count','grandMonthHours'=>'grandMonthHours','grandMonthHoursNon'=>'grandMonthHoursNon','grandMonthKm'=>'grandMonthKm','grandMonthKmNon'=>'grandMonthKmNon','grandTotalDrive'=>'grandTotalDrive','grandTotal'=>'grandTotal');
		}else{
			$CaseStatisticsGridFieldExport_array	=	array('month_val'=>'month_val','jud_name'=>'jud_name','grandMonthHours'=>'grandMonthHours','grandMonthHoursNon'=>'grandMonthHoursNon','grandMonthKm'=>'grandMonthKm','grandMonthKmNon'=>'grandMonthKmNon','grandTotalDrive'=>'grandTotalDrive','grandTotal'=>'grandTotal');
		}

		$integration = $params['mod_check'];
		// $month_year = $params['month_year'];
		$jugId = $params['jugId'];
		$jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;
			
		$Query = Jugendamt::query()->where('jugendamt.mod_check',$integration);
		if ($jugId > 0){
			$Query->where('jugendamt.id','=',$jugId);
		}
		$jud_array	=	$Query->get();

		
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		$case_id									=	0;

		$month_arr = [];
        if($params['year'] != ''){
			for ($m=1; $m<=12; $m++) {
				$month_arr[] = date('m', mktime(0,0,0,$m, 1, $params['year'])).'-'.$params['year'];
			}
		}else if($params['month_year'] != ''){
			$month_arr[] = $params['month_year'];
		}

		//return $data_array;
		$grandTotalFinal = 0;
		$grandMonthHoursFinal = 0;
		$grandMonthKmFinal = 0;
		$grandMonthHoursNonFinal = 0;
		$grandMonthKmNonFinal = 0;
		$grandTotalDriveFinal = 0;
		foreach($jud_array as $jug_data){
			$jug_id = $jug_data['id'];
			foreach($month_arr as $month_value){
				if(isset($month_value)){
					$month_split = explode("-",$month_value);
					$month_year =  $month_value;
					$month = $month_split[0];
					$year = $month_split[1];
				}
				$Query = Stammdaten::query()->where('stammdaten.status',1);
				$Query->join('entries as e','stammdaten.id','=','e.case_id');
				$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
				$Query->where('stammdaten.mod_check','=',$integration);				
				$Query->where('e.month_year','=',$month_year);				
				$Query->where('e.entry_judge','=',$jug_id);
				$params['Order']		=	(isset($params['Order']) && $params['Order']=='DESC')?'DESC':'ASC';
				if(isset($params['OrderBy']))
				{
					$Query->orderBy($params['OrderBy'], $params['Order']);
				}
				else
				{
					$Query->orderBy('month', 'asc');
					$Query->orderBy('stammdaten.case_name', 'asc');
				}

				$Query->groupBy('stammdaten.id');
				$Query->groupBy('e.month_year');
				$Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
				if(!isset($params['btn_export'])){
					$page	= (is_numeric($params['Page']))? $params['Page'] : 1;
				}

				$Query->selectRaw("stammdaten.id, stammdaten.case_name,
				sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
				stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge, j.name as jud_name,
				j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name,e.month_year");

				$data_array	= $Query->get();

				$case_id = 0;
				$grandTotal = 0;
				$grandMonthHours = 0;
				$grandMonthKm = 0;
				$grandMonthHoursNon = 0;
				$grandMonthKmNon = 0;
				$grandTotalDrive = 0;
				$grandTotalDrive1 = array();
				foreach($data_array as $k1=>$data){
					$case_id_count = count($data_array);
					$monthVal1 = explode("-",$data['month']);
					$month_val =  __('months.format_1.'.Str::padLeft($monthVal1[1], 2,"0"))." ".$monthVal1[0];
					$month_value = $data['month_year'];
					$jug_name = $data['name'];
					//foreach($month_arr as $month_value){
						
						if(isset($month_value)){
							$month_split = explode("-",$month_value);
							$month_year =  $month_value;
							$month = $month_split[0];
							$year = $month_split[1];
						}
						$case_id = $data['id'];
						$stundensatz = $data['stundensatz'];
						$km_charge = $data['km_charge'];
						$judgeDetails = ExportFunctions::caseJudgement(["month_id" => $month_year, 'integration' => $integration, 'case_id' => $case_id,"month" => $month,"year" => $year]);
						if((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)){
							$actual_judge = $judgeDetails['judgeId'];	
							$j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
							$j_satz = str_replace(",", ".", $j_satz);
							$j_name = $judgeDetails['name'];
							$j_km_judge = $judgeDetails['km_judge'];
						}else{
							$actual_judge = $data['actual_judge'];	
							$j_satz = ((isset($data['satz']) && $data['satz'] > 0)? $data['satz'] : 0);
							$j_satz = str_replace(",", ".", $j_satz);
							$j_name = $data['name'];
							$j_km_judge =  $data['km_judge'];
						}
						$hourly_rate = InvoiceFunctions::get_hourly_rate(['judge_id'=>$actual_judge,'month'=>$month,'year'=>$year,'case_id'=>$case_id,'integration'=>$integration,'case_satz' => $stundensatz ,'jugendamt_satz' => $j_satz]);
						if(isset($hourly_rate['rate'])){
							$j_satz = str_replace(",", ".", $hourly_rate['rate']);
						}

						$km_charge = InvoiceFunctions::get_case_km_charge(['jugendamt_id'=>$actual_judge,'month_id'=>$month_year,'month'=>$month,'year'=>$year,'case_id'=>$case_id,'integration'=>$integration,'jugendamt_km_judge'=>$j_km_judge,'km_charge' => $km_charge]);

						if($actual_judge == '1'){
							$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 0,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id,'mis_report' => 1]);
							$handgeld =  0;
						}else{
							$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_year));
							$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 0,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id,'mis_report' => 1]);
						}
					
						$grandMonthHoursNon += (float) $retArr['month_hours_non_total'];
						if(isset($retArr['month_hours_total'])){
							$betrag = $retArr['month_hours_total'];
						}
						$grandMonthHours += (float) $betrag;
						if($j_satz > 0){
							$betrag = (($betrag)*($j_satz));
						}

						if(isset($retArr['month_km_total'])){
							$total_km = $retArr['month_km_total'];
							$kms_total = $retArr['month_km_total'];
						}
						if($km_charge > 0){
							$total_km = (($total_km)*($km_charge));
						}	
						if($actual_judge == '1'){
							$grandMonthKm += (float) $total_km;
						}else{
							$grandMonthKm += (float) $kms_total;
						}
						$total = (($betrag)+($total_km)+($handgeld));

						$grandTotal += (float) $total;
						$grandMonthKmNon += (float) $retArr['month_km_non_total'];
					    $grandTotalDrive += (float) $retArr['month_drive_total'];
						$grandTotalDrive1[] = $retArr;
				}
				if(count($data_array)  > 0){
					$data['id'] = $case_id;
					$data['month_val'] = $month_val;
					$data['jud_name'] = $jug_name;
					$data['case_id_count'] = $case_id_count;

					$grandTotalFinal += (float) $grandTotal;
					$grandMonthHoursFinal += (float) $grandMonthHours;
					$grandMonthKmFinal += (float) $grandMonthKm;
					$grandMonthHoursNonFinal += (float) $grandMonthHoursNon;
					$grandMonthKmNonFinal += (float) $grandMonthKmNon;
					$grandTotalDriveFinal += (float) $grandTotalDrive;

					$data['grandTotal'] = number_format((float) $grandTotal, 2, ',', '.');
					$data['grandMonthHours'] = number_format((float) $grandMonthHours, 2, ',', '.');
					$data['grandMonthKm'] = number_format((float) $grandMonthKm, 2, ',', '.');
					$data['grandMonthHoursNon'] = number_format((float) $grandMonthHoursNon, 2, ',', '.');
					$data['grandMonthKmNon'] = number_format((float) $grandMonthKmNon, 2, ',', '.');
					$data['grandTotalDrive'] = number_format((float) $grandTotalDrive, 2, ',', '.');
						
					if((isset($params['btn_export']) && $params['btn_export'] == '1')){
						foreach($CaseStatisticsGridFieldExport_array as $grd_field=>$db_field)
						{		
							$grid_data[$row_count][$grd_field]	=	$data[$db_field];
						}
					}else{
						foreach($CaseStatisticsGridField_array as $grd_field=>$db_field)
						{		
							$grid_data[$row_count][$grd_field]	=	$data[$db_field];
						}
					}
					$grid_data[$row_count]['grandTotalDrive1']	=	$grandTotalDrive1;
					$row_count++;
			    }
			}
		}

		if((isset($params['btn_export']) && $params['btn_export'] == '1')){
			$data['id'] = "";
			$data['month_val'] = "";
			$data['jud_name'] = "";
			$data['case_id_count'] = "";
			$data['grandTotal'] = number_format((float) $grandTotalFinal, 2, ',', '.');
			$data['grandMonthHours'] = number_format((float) $grandMonthHoursFinal, 2, ',', '.');
			$data['grandMonthKm'] = number_format((float) $grandMonthKmFinal, 2, ',', '.');
			$data['grandMonthHoursNon'] = number_format((float) $grandMonthHoursNonFinal, 2, ',', '.');
			$data['grandMonthKmNon'] = number_format((float) $grandMonthKmNonFinal, 2, ',', '.');
			$data['grandTotalDrive'] = number_format((float) $grandTotalDriveFinal, 2, ',', '.');
			foreach($CaseStatisticsGridFieldExport_array as $grd_field=>$db_field)
			{		
				$grid_data[$row_count][$grd_field]	=	$data[$db_field];
			}
			$row_count++;
		}

		$grid['title']			=	$CaseStatisticsGridTitle_array;
		$grid['data']			=	$grid_data;
		if(!isset($params['btn_export'])){
			$grid['total_records']	=	count($grid_data);
		}

		if((isset($params['btn_export']) && $params['btn_export'] == '1')){
			return $grid_data;
		}else{
			return $grid;
		}
	}

    public function headings(): array
    {
		$request = request()->all();

		
        //return $header_arr;
        if(isset($request['year']) && $request['year'] > 0){
			$header_arr =  ['Monat','Jugendamt','Anzahl Fälle','Abrechenbare stunden','Nicht abrechenbare stunden','Abgerechnete km','Nicht abrechenbare km','Fahrzeit','Rechnung Amt'];

			return [						
				['Fallstatistik Liste - '.$request['year']],
				['Jugendamt - '.$request['jud_name']],
				[''],
				$header_arr,
			];
		}else{
			$header_arr =  ['Monat','Jugendamt','Abrechenbare stunden','Nicht abrechenbare stunden','Abgerechnete km','Nicht abrechenbare km','Fahrzeit','Rechnung Amt'];

			return [						
				['Fallstatistik pro Monat - '.$request['month_year']],
				['Monat - '.$request['month_name']],
				[''],
				$header_arr,
			];
		}
    }

	public function registerEvents(): array{
		
        return [

            AfterSheet::class    => function(AfterSheet $event) {
				$request = request()->all();
				$colKey='H';
				if(isset($request['year']) && $request['year'] > 0){
					$colKey='I';
				}

                $event->sheet->getDelegate()->getStyle('A4:'.$colKey.'4')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');
                
				$this->tot_rows += 4;
				$event->sheet->getDelegate()->getStyle('A4:'.$colKey.$this->tot_rows)
				->getAlignment()
				->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                
				$event->sheet->getDelegate()->getStyle('A4:'.$colKey.'4')
				->getFont()
				->setBold(true);

				$event->sheet->getDelegate()->getStyle('A1')
				->getFont()
				->setBold(true);

				$event->sheet->getDelegate()->getStyle('A2')
				->getFont()
				->setBold(true);

				$event->sheet->getDelegate()->getStyle('A'.$this->tot_rows.':'.$colKey.$this->tot_rows)
				->getFont()
				->setBold(true);
            },

        ];

    }
}
?>