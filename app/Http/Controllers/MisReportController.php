<?php

namespace App\Http\Controllers;

use Log;
use Illuminate\Http\Request;
/*use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\CustomClass\GeneratePdfFreelancer;
use App\CustomClass\GenerateInvoicePdf;
use App\CustomClass\InvoiceFunctions;
use App\CustomClass\InvoiceFreelancerFunctions;
use App\Models\InvoiceNumber;
use App\Models\MonthClosed;
use Illuminate\Http\File;
use ZipArchive;*/


class MisReportController extends Controller
{
	

	
	private $log_sqls = false;
	

	function __construct(){
		// if you wish to use a mix of translations and want to overide the setting in route.php
		//app('translator')->setLocale('de');
		// After you set  app('translator')->getLocale() should give you de;		
		if ($this->log_sqls) DB::enableQueryLog();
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
		
			
		$Query->join('stammdaten as s','s.id','=','e.case_id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));

		$Query->where('e.entry_judge','>',0); // this was added else we do not get judg entries
		if ($case_id > 0){
			$Query->where('e.case_id','=',$case_id);
		}		
		$Query->where('e.date','!=','0000-00-00');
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
		$Query->where('e.date','!=','0000-00-00');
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
				$jugen_data->name = str_replace('\r\n',' ',$jugen_data->name);
				$jugen_data->name = trim($jugen_data->name);
				$return_data[] = ['label' => $jugen_data->name, 'value' => $jugen_data->id ];
			}
		}else{
			$return_data[] = ['label' => "", 'value' => "" ];
		}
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



	
}