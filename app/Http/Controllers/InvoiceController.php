<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
		
	private $fpdf;
	
	public static $sortByOptions = [ 
			[ 'value' => 1, 'label'=>'Fallname'] , 
			[ 'value' => 2, 'label'=>'Rechungsbetrag aufsteigend'] ,
			[ 'value' => 3, 'label'=>'Rechungsbetrag absteigend'] ,
			[ 'value' => 4, 'label'=>'Rechnungsnummer']
		];

	function __construct(){
		// if you wish to use a mix of translations and want to overide the setting in route.php
		//app('translator')->setLocale('de');
		// After you set  app('translator')->getLocale() should give you de;
	}

	// Fall/cases list
	public function fall_drop_list()
	{
		$Query = DB::table('stammdaten as s');
		$Query->select('s.id as value', 's.case_name as label',DB::raw("SUM(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none"));
		$Query->leftJoin('entries as e','s.id','=','e.case_id');
		$Query->where('s.mod_check','=',0);		
		$Query->groupBy('s.id','s.case_name');		
		$Query->orderBy('s.case_name');
		$Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
		return $Query->get();
		
	}

	// Month list
	public function month_drop_list($case_id='')
	{
		// get months for 1st invoice
		// If case ID is selected
		
		//SELECT distinct(DATE_FORMAT(date, '%Y-%c')) as month,case_id,sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none FROM `entries` e WHERE case_id > 0 group by month_year HAVING (sum_hours_none>0 or sum_hours>0)

		// If no case ID select all
		$Query = DB::table('entries as e');
		$Query->selectRaw("DATE_FORMAT(e.date, '%c') as month, DATE_FORMAT(e.date, '%Y') as year, SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none");
		$Query->where('e.case_id','>',0);
		if ($case_id > 0){
			$Query->where('e.case_id','=',$case_id);
		}		
		$Query->orderBy('e.date','DESC');
		$Query->groupBy('e.date');
		$Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
		$dates = $Query->distinct()->get();
		
		$return_data = null;
		$tmp=null;
		if ($dates && (count($dates) >0) ){
			foreach ($dates as $k=>$date){
				$label = __('months.format_1.'.Str::padLeft($date->month, 2,"0"))." ".$date->year;
				$tmp[$label] = ['label' => $label, 'value' => $k ];
			}
			if (is_array($tmp)){
				foreach ($tmp as $k=>$date){
					$return_data[] = $date;
				}
			}
			return $return_data;
		}
	}

	public function invoice_init()
	{
		$return_data['sortByOptionsDefaultIndex'] = 0;
		$return_data['sortByOptions'] = self::$sortByOptions;
		$return_data['caseDrpOptions'] = $this->fall_drop_list();
		$return_data['monthDrpOptions'] = $this->month_drop_list();
		return $return_data;
	}

	/**
	 * Function to generate the pdf using FPDF library
	 */
	public function pdf_generate()
	{

		$this->fpdf = new Fpdf;
		$this->fpdf->AddPage("L", 'A4');
        $this->fpdf->SetFont('Courier', 'B', 18);
		$this->fpdf->Cell(50, 25, 'Hello World test 123!');
		//$this->fpdf->Output('D');
		//$this->fpdf->Output(storage_path('app/invoice/invoice.pdf'),'F');
		$generated_file = $this->fpdf->Output('S');
		$filename = "invoices/invoice_".time().'.pdf';
		Storage::disk('local')->put($filename, $generated_file);
		//Storage::putFileAs('invs', $generated_file ,"invoice_".time().'.pdf');
       	return response(['message' => 'SUCCESS', 'path' => storage_path($filename) ], 422);

	}

	
	
}