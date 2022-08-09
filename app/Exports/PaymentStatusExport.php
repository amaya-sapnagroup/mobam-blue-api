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
use App\Models\InvoiceNumber;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PaymentStatusExport implements FromArray,ShouldAutoSize,WithHeadings,WithEvents
{
	private $tot_rows = 0;
    public function array():array
    {
        $request = request()->all();
		$returnArr =  self::paymentStatuslist(['invoice_number'=>$request['invoice_number'],'mod_check'=>$request['mod_check'],'Order'=>$request['Order'],'OrderBy'=>$request['OrderBy'],'Page'=>$request['Page'],'btn_export'=>$request['btn_export'],'jugId'=>$request['jugId']]);
		$this->tot_rows = count($returnArr);
        return $returnArr;
    }

    static function paymentStatuslist($params){
		$PaymentStatusGridField_array	=	array('GID'=>'id','invoice'=>'invoice','month_val'=>'month_val','jud_name'=>'jud_name','case_name'=>'case_name','invoice_amount'=>'invoice_amount','payment_status'=>'payment_status','payment_det'=>'payment_det');

		$PaymentStatusGridTitle_array	=	array('GID'=>'id','invoice'=>'Rechnungsnummer','month_val'=>'Datum','jud_name'=>'Jugendamt','case_name'=>'Fall','invoice_amount'=>'Betrag','payment_status'=>'Bezahlt','payment_det'=>'Bezahlt');

		$PaymentStatusGridFieldExport_array	=	array('entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');

		$invoice_number = ((isset($params['invoice_number'])) && ($params['invoice_number'] > 0)) ? $params['invoice_number'] : 0;
		$jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		//if($invoice_number > 0 || $jugId > 0){
		$Query = InvoiceNumber::query();
		$Query->join('stammdaten as s','s.id','=','invoice_number.case_id');
		$Query->leftJoin('jugendamt as j','j.id','=','invoice_number.invoice_judge');
		$Query->where('s.mod_check', '=', $params['mod_check']);
		if($invoice_number > 0){
			$Query->where('invoice_number.invoice', '=', $invoice_number);
		}
		if($jugId > 0){
			$Query->where('j.id', '=', $jugId);
		}
		
		if(!isset($params['btn_export'])){
			$total_data				=	$Query->get(DB::raw('count(invoice_number.id) as count_records'));
		}

		$params['Order']		=	(isset($params['Order']) && $params['Order']=='DESC')?'DESC':'ASC';
		if(isset($params['OrderBy']))
		{
			$Query->orderBy($params['OrderBy'], $params['Order']);
		}
		else
		{
			$Query->orderBy('invoice_number.id', 'asc');
			$Query->orderBy('invoice_number.case_name', 'asc');
		}
		$Query->groupBy('invoice_number.id');
		if(!isset($params['btn_export'])){
			$page =	(is_numeric($params['Page']))? $params['Page'] : 1;
		}
		$Query->selectRaw('invoice_number.id,invoice_number.month_year,invoice_number.invoice,invoice_number.month_year,DATE_FORMAT(invoice_number.payment_date, "%d/%m/%Y" ) as payment_date,invoice_number.invoice_amount,invoice_number.case_name,invoice_number.payment_status, if(j.name1!="",j.name1,s.jugendamt_id) as jud_name, if(invoice_number.payment_status=1,CONCAT("Bezahlt am ",DATE_FORMAT(invoice_number.payment_date, "%d.%m.%Y")),"Ausstehend") as payment_det');

		$data_array									=	$Query->get();

		foreach($data_array as $k1=>$data)
		{
			$data["month_val"] =  $data['month_year'];
			$data["invoice_amount"] =  number_format((float) $data['invoice_amount'], 2, ',', '.');
			if((isset($params['btn_export']) && $params['btn_export'] == '1')){
				foreach($PaymentStatusGridFieldExport_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}
			}else{
				foreach($PaymentStatusGridField_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}
			}
			
			$row_count++;
		}

		$grid['title']			=	$PaymentStatusGridTitle_array;
		$grid['data']			=	$grid_data;
		if(!isset($params['btn_export'])){
			$grid['total_records']	=	$total_data[0]['count_records'];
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
               // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
			   //$lastrow = $event->sheet->getActiveSheet()->getHighestRow();
			   $this->tot_rows += 4;
			   $event->sheet->getDelegate()->getStyle('A4:K'.$this->tot_rows)
			   ->getAlignment()
			   ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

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