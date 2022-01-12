<?php

namespace App\Http\Controllers;

use Log;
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
		DB::enableQueryLog();
	}

	// Fall/cases list
	public function fall_drop_list($integration=false)
	{
		$Query = DB::table('stammdaten as s');
		$Query->select('s.id as value', 's.case_name as label',DB::raw("SUM(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none"));
		$Query->leftJoin('entries as e','s.id','=','e.case_id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));		
		$Query->groupBy('s.id');		
		$Query->orderBy('s.case_name');
		$Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
		
		Log::info("-----fall_drop_list----");
		Log::info($Query->toSql());

		return $Query->get();


		
	}

	// Month list
	public function month_drop_list(Request $request)
	{
		// get months for 1st invoice
		$case_id = (isset($request['case_id'])) && ($request['case_id'] !="Alle") && ($request['case_id'] !="" ) ? $request['case_id'] : 0;
		$case_id = ((isset($request['case_id'])) && ($request['case_id'] == 'Alle') ) ? 0 : $case_id;
		$integration = (isset($request['integration'])) ? $request['integration'] : false;

		$Query = DB::table('entries as e');
		$Query->selectRaw("DATE_FORMAT(e.date, '%c') as month, DATE_FORMAT(e.date, '%Y') as year, SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none");
		$Query->where('e.case_id','>',0);
		
		if ($integration){
			$Query->join('stammdaten as s','s.id','=','e.case_id');
			$Query->where('s.mod_check','=',1);
		}		
		$Query->where('e.entry_judge','>',0); // this was added else we do not get judg entries
		if ($case_id > 0){
			$Query->where('e.case_id','=',$case_id);
		}		
		$Query->orderBy('e.date','DESC');
		$Query->groupBy('e.date');
		$Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
		$dates = $Query->distinct()->get();
		
		Log::info("-----month_drop_list----");
		Log::info($Query->toSql());

		$return_data = null;
		$tmp=null;
		if ($dates && (count($dates) >0) ){
			foreach ($dates as $k=>$date){
				$label = __('months.format_1.'.Str::padLeft($date->month, 2,"0"))." ".$date->year;
				$tmp[$label] = ['label' => $label, 'value' => $k,'raw_label' => Str::padLeft($date->month, 2,"0")."-".$date->year  ];
			}
			if (is_array($tmp)){
				foreach ($tmp as $k=>$date){
					$return_data[] = $date;
				}
			}			
		}else{
			$return_data[] = ['label' => "", 'value' => "", 'raw_label' => ""];			
		}
		return $return_data;
	}

	public function jugen_drop_list(Request $request)
	{
		$case_id = (isset($request['case_id'])) && ($request['case_id'] !="Alle") && ($request['case_id'] !="" ) ? $request['case_id'] : 0;
		$case_id = ((isset($request['case_id'])) && ($request['case_id'] == 'Alle') ) ? 0 : $case_id;
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		
		

		// normal invoices
		$Query = DB::table('stammdaten as s');
		$Query->leftJoin('entries as e','s.id','=','e.case_id');
		$Query->join('jugendamt as j','e.entry_judge','=','j.id');
		$Query->where('s.mod_check',(($integration) ? 1 : 0));
		if (isset($request['first_month'])){
			$Query->where('e.month_year','=',$request['first_month']);
		}
		if ($case_id > 0){
			$Query->where('s.id','=',$case_id);
		}
		$Query->groupBy('j.id');
		$Query->havingRaw('entry_count>0 and (sum_hours_none>0 or sum_hours>0)');
		$Query->orderBy('j.name','ASC');
		$Query->selectRaw("distinct(j.id), j.name , COUNT(e.id) as entry_count , SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none,	s.jugendamt_id, e.month_year");
		$jugen = $Query->get();

		
		Log::info("-----jugen_drop_list----");
		Log::info($Query->toSql());
		
		
		

		$return_data = null;
		if ($jugen && (count($jugen) >0) ){
			foreach ($jugen as $k=>$jugen_data){
				$return_data[] = ['label' => $jugen_data->name, 'value' => $jugen_data->id ];
			}
		}else{
			$return_data[] = ['label' => "", 'value' => "" ];
		}
		return $return_data;
	}

	public function invoice_init(Request $request)
	{
		Log::info("dropdwn updates: ".$request['dropdown_updates']);
		$initial_load = ((isset($request['dropdown_updates'])) && ($request['dropdown_updates'] == 1))? false : true;
		Log::info("initial_load: ".$initial_load);
		if ($initial_load){
			// this is the default
			$return_data['sortByOptionsDefaultIndex'] = 0;
			$return_data['sortByOptions'] = self::$sortByOptions;
			$return_data['caseDrpOptions'] = $this->fall_drop_list($request['integration']);
		}else{
			if ((isset($request['month_raw_label'])) && ($request['month_raw_label'] != '')){
				$request['first_month'] = $request['month_raw_label'];
			}else{
				$return_data['monthDrpOptions'] = $this->month_drop_list($request);
				if ((isset($return_data['monthDrpOptions'])) && (count($return_data['monthDrpOptions'])) && ($return_data['monthDrpOptions'][0]['raw_label'] != '') )
				$request['first_month'] = $return_data['monthDrpOptions'][0]['raw_label'];	
			}				
			$return_data['jugenDrpOptions'] = $this->jugen_drop_list($request);
		}	
		
		Log::info((DB::getQueryLog()));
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