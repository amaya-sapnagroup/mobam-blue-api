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

class InvoiceUnpaidExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $InvoiceUnpaidGridField_array	=	array('case_name'=>'case_name','jud_name'=>'jud_name','invoice'=>'invoice','month_val'=>'month_val','grandMonthHours'=>'grandMonthHours','grandTotal'=>'grandTotal','paid_amount'=>'paid_amount');

    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::invoiceUnpaidlist($request);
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

    public function invoiceUnpaidlist($request){
		if(isset($request['month_year'])){
			$month_split = explode("-",$request['month_year']);
			$month_year =  $request['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$integration = $request['mod_check'];
        $month_year = $request['month_year'];
		$jugId = $request['jugId'];
		$jugId = ((isset($request['jugId'])) && ($request['jugId'] > 0)) ? $request['jugId'] : 0;
		
		$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('invoice_number as inv',function($join) use($month_year){
			$join->on('inv.case_id', '=', 'e.case_id')->where('inv.month_year_num',$month_year);
		});
		$Query->where('stammdaten.mod_check','=',$integration);				
		$Query->where('e.month_year','=',$month_year);	
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
			
		$request['Order']		=	(isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';

		if(isset($request['OrderBy']))
		{
			$Query->orderBy($request['OrderBy'], $request['Order']);
		}
		else
		{
			$Query->orderBy('stammdaten.case_name', 'asc');
		}

		$Query->groupBy('stammdaten.id');
		$Query->selectRaw("stammdaten.id, stammdaten.case_name,
		sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
		stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge,  
		j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,inv.id as inv_id,inv.invoice, inv.paid_amount,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name");

		$data_array									=	$Query->get();
		$grid_data									=	array();
		$row_count									=	0;
		foreach($data_array as $k1=>$data){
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
				$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 1,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
				$handgeld =  0;
			}else{
				$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_year));
				$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 0,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
			}
		
			if(isset($retArr['month_hours_total'])){
				$betrag = $retArr['month_hours_total'];
			}
			$data['grandMonthHours'] = number_format((float) $betrag, 2, ',', '.');
			if($j_satz > 0){
				$betrag = (($betrag)*($j_satz));
			}

			if(isset($retArr['month_km_total'])){
				$total_km = $retArr['month_km_total'];
			}
			if($km_charge > 0){
				$total_km = (($total_km)*($km_charge));
			}	
			$total = (($betrag)+($total_km)+($handgeld));

			$cell_color ='green';
			if($total > $data['paid_amount']){
				$cell_color = 'red';
			}
			$data['grandTotal'] = number_format((float) $total, 2, ',', '.');
			$data['paid_amount'] = number_format((float) $data['paid_amount'], 2, ',', '.');
			$data['amount_cell_color'] = $cell_color;
            
			$data['month_val'] =  __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;
            
			foreach($this->InvoiceUnpaidGridField_array as $grd_field=>$db_field)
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
                $event->sheet->getDelegate()->getStyle('A3:G3')
                        ->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setARGB('c0c0c0');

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