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
	private $log_sqls = true;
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
		
		/*select distinct(j.id), j.name , COUNT(e.id) as entry_count , SUM(REPLACE (e.hours, ',','.')) as sum_hours, SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none,	s.jugendamt_id, e.month_year
		from stammdaten as s left join entries as e on (s.id=e.case_id)
		where s.mod_check = 1 and e.month_year='11-2021'
		group by j.id
		order by j.name
		having entry_count>0 and (sum_hours_none>0 or sum_hours>0)*/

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
	 * case_id - case id
	 * month_id - MM-YYYY
	 * tatig - entry type
	 * two_tasks - not sure
	 * actual_judge - JUdg ID
	 */

	function get_invoice_entries($params){

		/* 
		select e.id, DATE_FORMAT(e.date, "%d.%m.%Y") as date, e.hours
		from entries as e
		left join tatig as t on (e.entry_type=t.id)
		where e.case_id= and e.month_year= and e.entry_judge
		order by e.date
		*/
		$Query = DB::table('entries as e');
		$Query->leftJoin('tatig as t','e.entry_type','=','t.id');		
		$Query->where('e.case_id',$params['case_id']);
		if (isset($params['month_id'])){
			$Query->where('e.month_year','=',$params['month_id']);
		}
		if (isset($params['judge_id'])){
			$Query->where('e.entry_judge','=',$params['judge_id']);
		}		
		$Query->select('e.id', DB::raw('DATE_FORMAT(e.date, "%d.%m.%Y") as date'),'e.hours','e.total_hours_1','e.km','e.sonstiges','e.entry_type','t.id as tatig_id','t.name as entry_name');
		$Query->orderBy('e.date');
		$entries = $Query->get();

		$entry_array = [];
		$return_array = [];
		$month_hours_total = 0;
		$month_km_total = 0;
		if ((isset($entries)) && is_object($entries) && (count($entries))){
			foreach ($entries as $key=>$entry_values){
				$entry_array[$entry_values->id]['date'] = $entry_values->date; 	
				$entry_array[$entry_values->id]['hours'] = (isset($entry_values->hours)) ? $entry_values->hours : ( ($entry_values->total_hours_1) ? $entry_values->total_hours_1 : ''); 
				
				// special case foe jug=1 where some hours are replaced
				// this code can be improved if we have a new field in tagig table with a flag
				if (($params['judge_id'] == 1) && (in_array($entry_values->tatig_id,['Bürotermin','Hausbesuch mit Schwerpunkt Erziehungsberatung','Hausbesuch mit Schwerpunkt Grundversorgung','Hausbesuch - Sonstiges','Begleitung bei Ämtergängen/Institutionen','Begleitung bei - Sonstiges','Ressourcenerschließung innerhalb/außerhalb der Familie','Ressourcenerschließung - Soziale Integration','Ressourcenrschließung - soziale Integration','Ressourcenerschließung - Sonstiges','Freizeitangebote','Hilfeplan / Helferkonferenz','Geplatzter Termin']))){
					$entry_array[$entry_values->id]['hours'] = str_replace(".15", ".25", $entry_array[$entry_values->id]['hours']);
					$entry_array[$entry_values->id]['hours'] = str_replace(".30", ".50", $entry_array[$entry_values->id]['hours']);
					$entry_array[$entry_values->id]['hours'] = str_replace(".45", ".75", $entry_array[$entry_values->id]['hours']);
				}

				
				$entry_array[$entry_values->id]['km'] = number_format( (($entry_values->km) ? $entry_values->km : 0), 2, ',', '.'); 
				if ((isset($entry_values->sonstiges)) && ($entry_values->sonstiges != '')){
					// for older records entry name is may be saved in sonstiges field
					$entry_array[$entry_values->id]['entry_name'] = $entry_values->sonstiges; 
				}else if (!$entry_values->entry_name) {
					// if the entry name is not found then we will find out from the entry type
					if ($entry_values->entry_type == -1){
						$entry_array[$entry_values->id]['entry_name'] = "Sonstiges";
					}else{
						$entry_array[$entry_values->id]['entry_name'] = "Nicht abrechenbar";
					}
				}else if ($entry_values->entry_name){
					$entry_array[$entry_values->id]['entry_name'] = $entry_values->entry_name;
				}
				$month_hours_total += (float) str_replace(",",".",$entry_array[$entry_values->id]['hours']);
				$month_km_total += (float) str_replace(",",".",$entry_array[$entry_values->id]['km']);

			}
		}
		$return_array['entry_array'] 		= $entry_array;
		$return_array['month_hours_total'] 	= number_format($month_hours_total, 2, ',', '.');
		$return_array['month_km_total'] 	= number_format($month_km_total, 2, ',', '.');
		return $return_array;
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

		
		// get the cases for which entries exist for selected month and the hours > 0

		// OLS sql
		// SELECT distinct(s.id) as id, s.jugendamt_id, j.id as actual_judge, s.case_name, if(s.user_id_text != '',s.user_id_text,concat(a.first_name,' ', a.last_name)) as betreuer, s.asd, v.name, s.postcode, s.km_entry, j.satz, s.co_worker_id, s.co_worker_id2, j.name, j.address, j.postcode, j.town, j.id,s.mab_text as mab_value, COUNT(e.id) as entry_count, sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none FROM stammdaten as s left join entries as e on s.id=e.case_id left join variables as v on s.variable_id=v.id left join admin as a on s.social_worker_id=a.id left join jugendamt as j on s.jugendamt_id=j.name1 where e.month_year='11-2021' and s.mod_check = 1 and s.id='2457' and e.entry_judge='55' GROUP BY s.id HAVING entry_count>0 and (sum_hours>0 or sum_hours_none>0) order by s.case_name

		// new sql 
		// SELECT s.id as id, j.id as actual_judge, s.case_name, s.asd, s.postcode, s.km_entry, j.satz, s.co_worker_id, s.co_worker_id2, j.name, j.address, j.postcode, j.town, j.id, COUNT(e.id) as entry_count, sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none FROM stammdaten as s left join entries as e on s.id=e.case_id left join jugendamt as j on e.entry_judge=j.id where e.month_year='11-2021' and s.mod_check = 1 and s.id='68' and e.entry_judge='22' GROUP BY s.id HAVING (sum_hours>0 or sum_hours_none>0) order by s.case_name

		// Office details and case details are fetched only if there exists entries for the selected month and having total hours > 0
		$Query = DB::table('stammdaten as s');
		$Query->select('s.id as case_id', 's.case_name','s.postcode as case_location', 's.km_entry','j.id as jugendamt_id','j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town',DB::raw("SUM(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none") , DB::raw("concat(a.first_name,' ', a.last_name) as betreuer") );
		//  DB::raw("if(s.user_id_text != '',s.user_id_text,concat(a.first_name,' ', a.last_name)) as betreuer
		$Query->leftJoin('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('users as a','s.social_worker_id','=','a.id');
		if ($month_id != ''){
			$Query->where('e.month_year',$month_id);		
		}
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));		
		if ($case_id > 0){
			$Query->where('s.id',$case_id);		
		}
		if ($the_judge_id > 0){
			$Query->where('e.entry_judge',$the_judge_id);		
		}
		$Query->groupBy('s.id');		
		$Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
		$Query->orderBy('s.case_name');		
		$case_data = $Query->get();

		// sortBy  IS PENDING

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
		/*$Query = DB::table('jugendamt as j');
		$Query->select('j.name', 'j.address', 'j.postcode', 'j.town','j.km_selecttick');
		$Query->where('j.id',$the_judge_id);
		$Query->where('j.active',1);
		$jugen_data = $Query->first();*/

		if (!$case_data){
			return response(['message' => 'FAILURE','reason' =>'Empty jugen data'  ], 201);
		}

		// case details
		/*if ($case_id > 0){
			$Query = DB::table('stammdaten as s');
			$Query->select('s.case_name', 's.postcode','s.km_entry');
			$Query->where('s.id',$case_id);
			$case_data = $Query->first();
		}else{
			return response(['message' => 'FAILURE','reason' =>'Empty case data'  ], 201);
		}*/
		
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

		
		if ((isset($case_data)) && (is_object($case_data)) && count($case_data) ){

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
	
			// loop through each record of the case. if case ID was passed only one  record exists
			$total_Cases = count($case_data);
			for ($i=0; $i  < count($case_data); $i++){
				
				// case_month_judge:
				// check if there is any case+judgement saved for that month
				// this will overwrite what is fetched in the earlier sql
				
				$QueryJudMonth = DB::table('case_month_judge as cm');
				$QueryJudMonth->join('jugendamt as j','cm.judgement_id','=','j.id');
				$QueryJudMonth->select('j.id as jugendamt_id','j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town');
				if ($case_data[$i]->jugendamt_id > 0)	$QueryJudMonth->where('cm.judgement_id',$case_data[$i]->jugendamt_id);
				if ($case_data[$i]->case_id > 0 )	$QueryJudMonth->where('cm.case_id',$case_data[$i]->case_id);
				if ($month_id != '' ) $QueryJudMonth->where('cm.month',$month_id);
				$jud_data = $QueryJudMonth->first();
				if ((is_object($jud_data)) && ($jud_data->jugendamt_id > 0)) {
					//satz not fetched yet					
					$case_data[$i]->actual_judge 		= $jud_data->jugendamt_id;
					$case_data[$i]->jugendamt_name 		= $jud_data->jugendamt_name;
					$case_data[$i]->jugendamt_address 	= $jud_data->jugendamt_address;
					$case_data[$i]->jugendamt_postcode 	= $jud_data->jugendamt_postcode;
					$case_data[$i]->jugendamt_town 		= $jud_data->jugendamt_town;
				}
				

				// monthly_case_km
				// to check if show_in_km_entry =1, only then kms will get displayed - PENDING
				// pending since table does not exist


				// monthly_case_ignorekunde
				// - PENDING - table does not exist


				// judge_monthly_data
				// this tells us from which period which office was assigned
				// getting the judgement details again from month table
				//  Old code: $judgeDetails = caseJudgement($fall_id, $month);
				//select j.id as judgeId, j.name, j.address, j.postcode, j.town, j.tel_office, j.fax, satz, j.km_judge, j.name1, j.customer_account, m.judgeAsd, concat(a.first_name, ' ', a.surname) as asdName, DATE_FORMAT(m.date_from, '%d.%m.%Y') as from_date_1 from jugendamt j, judge_monthly_deta m left join ansprechpartner a on (m.judgeAsd=a.id) where m.judge=j.id and m.user_id='2457' and m.date_from<= '2021-11-30' order by m.date_from desc limit 0, 1
				$edDate = date("Y-m-d", mktime(0, 0, 0,$month, date("t", mktime(0, 0, 0, $month, 1, $year)), $year));
				$QueryJudMonth = DB::table('judge_monthly_data as m');	
				$QueryJudMonth->leftJoin('ansprechpartner as a','m.judgeAsd','=','a.id');
				if ($case_data[$i]->jugendamt_id > 0)	$QueryJudMonth->where('m.judge',$case_data[$i]->jugendamt_id);
				if ($case_data[$i]->case_id > 0 )	$QueryJudMonth->where('m.case_id',$case_data[$i]->case_id);
				$QueryJudMonth->where('m.date_from','<=',$edDate);				
				$QueryJudMonth->orderBy('m.date_from','DESC');
				$QueryJudMonth->select('m.id',DB::raw("concat(a.first_name, ' ', a.surname) as asdName"),"m.judge");
				$judge_monthly_data_arr = $QueryJudMonth->get();
				$judge_monthly_data = [];
				if ((isset($judge_monthly_data_arr)) && (is_object($judge_monthly_data_arr)) && count($judge_monthly_data_arr) ){
					for ($j=0; $j  < count($judge_monthly_data_arr); $j++){
						if (!isset($judge_monthly_data[$judge_monthly_data_arr[$j]->judge]))
							$judge_monthly_data[$judge_monthly_data_arr[$j]->judge] = $judge_monthly_data_arr[$j];
					}
				}
				
				//Log::info($QueryJudMonth->toSql());
				//if ($this->log_sqls) Log::info((DB::getQueryLog()));

				if ((isset($judge_monthly_data)) && (is_array($judge_monthly_data)) && count($judge_monthly_data) ){
 
					foreach ($judge_monthly_data as $j=>$judge_monthly_data_values){
					
						// If there exists entries for each office for given case id and selected month increment counter $jCount

						// for each record again check if there exists entries for given jugendment
							// store the jug address in array

							// // check if there is Ma�nahme set for this month


						// hour_rate_monthly_deta : Get the hourly rate of the social worker/contact person+case+month if saved in cached month table
						// else get from monthly_case_satz for given case + month


						// check the hourly rate for that case + period
						$hourly_data = "present";
						if ($hourly_data){
							$betreuer 	= "hourly_data ['user_name']";
							$satz 	= "hourly_data ['hourly rate of the user']";
						}else{
							// Then we find out the generic rate for a given case in that month
							// OLD: $satz = get_case_satz($german_month, $fall_id, $month);
								// get_data("monthly_case_satz", "case_id='".$fall_id."' and month = '".$month."'","","id,stundensatz");
								// $satz = str_replace(",", ".", $satz);
								// if this data is also absent then fetch from 
								// get_data("stammdaten", "id='".$fall_id."' and mod_check = 1","","stundensatz");
						}

						// get the co_worker_id and co_worker_id2 from cases table + admin 

						// In old system there was a special case for judge=1 but couldnt understand whats different except the hours changes
						// when Jugendamt" = "Stadtjugendamt Bamberg" -- Rechnung Stadt" (invoice), Stundenzettel Stadt" (time sheet)
						//if ($judge_monthly_data_values->judge == 1){
							// Pending
						//}else{
							// PENDING handgeld -> select money from handgeld for a case + month-year
							// PENDING money -> select money from satze

							// monthly_case_km: get the kms charge 
							if ($judge_monthly_data_values->judge == 1){
								$params['invoice_type'] = 1; // clarissa to check
							}else{
								$params['invoice_type'] = 2; // clarissa to check
							}
							
							$params['actual_judge'] = $judge_monthly_data_values->judge;// // clarissa to check for 19;
							$params['case_id'] = $case_data[$i]->case_id;
							$params['month'] = $month;
							$params['year'] = $year;						
							$params['case_data'] = $case_data[$i];
							$params['ignore_kunde'] = 0; // this we need to fetch from monthly_case_ignorekunde
							$params['ansprechpartner_name'] = $judge_monthly_data_values->asdName; // this we need to fetch from monthly_case_ignorekunde
							//$params['betreuer'] =  $betreuer; // need to also get hoursly betreuer

							if ($judge_monthly_data_values->judge == 2){
								// pending
								/*if($variable=="Betreutes Wohnen"){
									$params['other_hours'] = 1;
								}else{
									// call
									$params['other_hours'] = 0;								
								}*/
								$params['other_hours'] = 0;
							}else{
								$params['other_hours'] = 0;
								//$entry_data_values = get_invoice_entries($fall_id, $month, 0, 0, $actual_judge);				
								//$pdf->print_data(        2, 0, $fall_id, $case_name, $betreuer, $asd, $month_id, $variable, $satz, $entry_data_values[1], $get_month_value[$month1[0]], $entry_data_values[0], $co_worker_name, $co_worker_name2, $handgeld, $km, $money, $total_handgeld, $total_km_entry, $postcode, $km_entry, $entry_data_values[2], $j_name, $j_address, $j_postcode, $j_town, $actual_judge, $actual_judge,$show_in_km_entry,$ignore_kunde);	 
							}
							
							$params['entries'] = $this->get_invoice_entries(array(
								'case_id' => $case_data[$i]->case_id,
								'month_id' => $month_id,
								'judge_id' => $judge_monthly_data_values->judge));

							$this->fpdf->printData($params);
						//}


						

					}
					
					
				}else{
					// coding pending
				}

				if ($i < ($total_Cases-1)){
					$this->fpdf->AddPage("P", 'A4');
				}
			}			
			
	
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
		

	}

	

	public function download_invoice(Request $request)
	{
		if (!$request->file) return null;
		return Storage::download($request->file, 'invoice-downloaded-'.time().'.pdf');
	}
	
	
}