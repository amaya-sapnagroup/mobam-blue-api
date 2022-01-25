<?php

namespace App\Http\Controllers;

use Log;
use Illuminate\Http\Request;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\CustomClass\generate_invoice_pdf;

class InvoiceController extends Controller
{
	

	private $fpdf;	
	private $log_sqls = false;
	private $apply_new_invoice_layout_to = array(19);  # When its "Landratsamt Haßberge Jugendamt"
	private $show_second_page_only_to = array(19); # When its "Landratsamt Haßberge Jugendamt" show only second page.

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
		if ($this->log_sqls) DB::enableQueryLog();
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
		
		//Log::info("-----fall_drop_list----");
		//Log::info($Query->toSql());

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
		
		//Log::info("-----month_drop_list----");
		//Log::info($Query->toSql());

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

	// Month list for second option Freie Mitarbeiter Rechnungen
	public function month_drop_list_2(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		
		$Query = DB::table('stammdaten  as s');
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('users as a', function($join)
        {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
			$join->orOn('a.id', '=', 'e.user_id');
        });
		$Query->where('a.fester','=',1);
		$Query->where('e.user_id','>',0);
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));
		/*if ((isset($request['month_2_raw_label'])) && ($request['month_2_raw_label'] != '')){
			$Query->where('e.month_year','=',$request['month_2_raw_label']);
		}*/
		$Query->selectRaw("DATE_FORMAT(e.date, '%c') as month, DATE_FORMAT(e.date, '%Y') as year");
		$Query->groupBy('e.date');
		$Query->orderBy('e.date','DESC');
		$dates = $Query->distinct()->get();

		//Log::info("-----month_drop_list_2----");
		//Log::info($Query->toSql());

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

		
		//Log::info("-----jugen_drop_list----");
		//Log::info($Query->toSql());
		
		
		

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

	public function users_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		$Query = DB::table('stammdaten  as s');
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('users as a', function($join)
        {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
			$join->orOn('a.id', '=', 'e.user_id');
        });
		$Query->where('a.fester','=',1);
		$Query->where('e.user_id','>',0);
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));
		if ((isset($request['month_2_raw_label'])) && ($request['month_2_raw_label'] != '')){
			$Query->where('e.month_year','=',$request['month_2_raw_label']);
		}
		$Query->selectRaw("DISTINCT a.id, concat(a.first_name, ' ',a.last_name) as name");
		//Log::info("-----users_drop_list----");
		//Log::info($Query->toSql());

		$users = $Query->distinct()->get();

		$return_data = null;
		if ($users && (count($users) >0) ){
			foreach ($users as $k=>$user_data){
				$return_data[] = ['label' => $user_data->name, 'value' => $user_data->id ];
			}
		}else{
			$return_data[] = ['label' => "", 'value' => "" ];
		}
		return $return_data;
	}

	public function load_users(Request $request)
	{
		$return_data['userDrpOptions'] = $this->users_drop_list($request);
		return $return_data;
	}

	public function invoice_init(Request $request)
	{
		//Log::info("dropdwn updates: ".$request['dropdown_updates']);
		$initial_load = ((isset($request['dropdown_updates'])) && ($request['dropdown_updates'] == 1))? false : true;
		//Log::info("initial_load: ".$initial_load);
		if ($initial_load){
			// this is the default
			$return_data['sortByOptionsDefaultIndex'] = 0;
			$return_data['sortByOptions'] = self::$sortByOptions;
			$return_data['caseDrpOptions'] = $this->fall_drop_list($request['integration']);
			$return_data['monthDrp2Options'] = $this->month_drop_list_2($request);
			$return_data['userDrpOptions'] = $this->users_drop_list($request);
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
		
		//if ($this->log_sqls) Log::info((DB::getQueryLog()));
		return $return_data;
	}




	/**
	 * Function to generate the pdf using FPDF library
	 * request should take params
	 * month_id
	 * case_id
	 * the_judge_id
	 * sortBy
	 * printInvoice
	 * show_only_second_page 
	 */
	public function pdf_generate(Request $request)
	{
		$year = $month = 0;
		$integration = (isset($request->integration)) ? $request->integration : false;
		if (isset($request->month_id)){
			$month_split = explode("-",$request->month_id);
			$month_id =  $request->month_id;
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$month_id =  $request->month_id;
	 	$case_id = $request->case_id;
	 	$the_judge_id = $request->the_judge_id;
	 	$sort_by = $request->sort_by;
	 	//$print_invoice = 1; // to be checked
	 	//$show_only_second_page = 0; // to be checked again for 19.. one more button needs to 

		// get all data needed for the pdf
		//SELECT j.name, j.address, j.postcode, j.town, e.month_year from entries as e inner join stammdaten as s on (s.id = e.case_id) left join jugendamt as j on s.jugendamt_id=j.name1 where e.month_year='11-2020' and s.mod_check = 0 and e.case_id=2420
		

		/*$Query = DB::table('stammdaten as s');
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
		$jugen = $Query->get();*/
		
		// office details
		$Query = DB::table('jugendamt as j');
		$Query->select('j.name', 'j.address', 'j.postcode', 'j.town','j.km_selecttick');
		$Query->where('j.id',$the_judge_id);
		$Query->where('j.active',1);
		$jugen_data = $Query->first();

		if (!$jugen_data){
			return response(['message' => 'FAILURE','reason' =>'Empty jugen data'  ], 201);
		}

		// case details
		if ($case_id > 0){
			$Query = DB::table('stammdaten as s');
			$Query->select('s.case_name', 's.postcode','s.km_entry');
			$Query->where('s.id',$case_id);
			$case_data = $Query->first();
		}else{
			return response(['message' => 'FAILURE','reason' =>'Empty case data'  ], 201);
		}
		
		// total calculated -PENDING
		$current_date_judge = date("Y-m-d",mktime (0,0,0,$month  ,1,$year));	
		$date_aug_2020 = date("Y-m-d",mktime (0,0,0,07,31,2020));	
		//$date_dec_2020 = date("Y-m-d",mktime (0,0,0,12,31,2020));	
		//$date_nov_2021 = date("Y-m-d",mktime (0,0,0,10,30,2021));
		//if($the_judge_id == 16 && $current_date_judge < $date_aug_2020){
			//$total = (($satz_value*$month_hours)+($km_value*$total_km)+($handgeld_value));
		//}

		
		//Log::info($Query->toSql());
		//if ($this->log_sqls) Log::info((DB::getQueryLog()));

		
		if ((isset($jugen_data)) && (is_object($jugen_data))){

			if (Storage::disk('local')->has('invoices')){
				Storage::deleteDirectory('invoices');			
			}
			
			//$this->fpdf = new Fpdf;
			$this->fpdf = new generate_invoice_pdf("P","mm","A4");
			$this->fpdf->setShowHeaderRow(true); // to be used
			$this->fpdf->setShowLogo(true); // to be used
			$this->fpdf->SetLeftMargin(33);
			$this->fpdf->SetTopMargin(15);
			$this->fpdf->setApplyNewInvoiceLayoutTo($this->apply_new_invoice_layout_to);
			$this->fpdf->setShowSecondPageOnlyTo($this->show_second_page_only_to);
			$this->fpdf->AddPage("P", 'A4');
	
			$params['invoice_type'] = 2; // clarissa to check
			$params['actual_judge'] = $the_judge_id;// // clarissa to check for 19;
			$params['case_id'] = $case_id;
			$params['month'] = $month;
			$params['year'] = $year;
			$params['jugen_data'] = $jugen_data;
			$params['case_data'] = $case_data;
			$this->fpdf->printData($params);
	
			//$this->fpdf->SetFont('Courier', 'B', 18);
			//$this->fpdf->Cell(50, 25, 'Hello World test 123!');
			//$this->fpdf->Output('D');
			//$this->fpdf->Output(storage_path('app/invoice/invoice.pdf'),'F');
			$generated_file = $this->fpdf->Output('S');
			$filename = "invoices/invoice_".time().'.pdf';
			Storage::disk('local')->put($filename, $generated_file);
			//Storage::putFileAs('invs', $generated_file ,"invoice_".time().'.pdf');
		   	return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
			
		}else{
			return response(['message' => 'FAILURE'  ], 201);
		}
		
		

			/*$Query = DB::table('entries as e');
			$Query->join('stammdaten as s','s.id','=','e.case_id');
			$Query->join('jugendamt as j','e.entry_judge','=','j.id');
			if ($case_id > 0){
				$Query->where('e.case_id','=',$case_id);
			}
			if (isset($month_id)){
				$Query->where('e.month_year','=',$month_id);
			}
			$Query->where('s.mod_check','=',(($integration) ? 1 : 0));
			$Query->select('j.name', 'j.address', 'j.postcode', 'j.town', 'e.month_year');
			

			$data = $Query->get();*/

			
		


	}

	public function download_invoice(Request $request)
	{
		if (!$request->file) return null;
		return Storage::download($request->file, 'invoice-downloaded-'.time().'.pdf');
	}
	
	
}