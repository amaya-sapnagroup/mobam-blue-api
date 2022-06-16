<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Stammdaten;
use App\Models\Entrie;
use Carbon\Carbon;
use Log;

class ExportFunctions
{

    static function caseJudgement($params){

		$edDate = date("Y-m-d", mktime(0, 0, 0, $params['month'], date("t", mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $case_id = $params['case_id'];
        $month_id = $params['month_id'];
        $judgeDetails = null;

		//if ($params['integration'] == 1){
	
            $Query = DB::table('jugendamt as j');
			$Query->join('judge_monthly_deta as m','m.judge','=','j.id');
			$Query->leftJoin('ansprechpartner as a','m.judgeAsd','=','a.id');
			$Query->select('j.id as judgeId', 'j.name', 'j.address', 'j.postcode', 'j.town',
            'j.tel_office', 'j.fax', 'j.satz', 'j.km_judge', 'j.name1', 'j.customer_account', 'j.km_selecttick', 'm.judgeAsd', DB::raw('concat(a.first_name,\' \', a.surname) as asdName'),DB::raw('DATE_FORMAT(m.date_from, "%d.%m.%Y") as from_date_1'));
			$Query->where("m.user_id",$case_id);
			$Query->where("m.date_from","<=",$edDate);
			$Query->orderBy("m.date_from","DESC");
			$judge_data =  $Query->first();
            if((is_object($judge_data))){
                $judgeDetails['judgeId'] = $judge_data->judgeId;	
                $judgeDetails['name'] = $judge_data->name;
                $judgeDetails['address'] = $judge_data->address;	
                $judgeDetails['postcode'] = $judge_data->postcode;	
                $judgeDetails['town'] = $judge_data->town;	
                $judgeDetails['tel_office'] = $judge_data->tel_office;	
                $judgeDetails['fax'] = $judge_data->fax;	
                $judgeDetails['satz'] = $judge_data->satz;
                $judgeDetails['km_judge'] = $judge_data->km_judge;	
                $judgeDetails['name1'] = $judge_data->name1;	
                $judgeDetails['asdName'] = $judge_data->asdName;	
                $judgeDetails['judgeAsd'] = $judge_data->judgeAsd;	
                $judgeDetails['from_date_1'] = $judge_data->from_date_1;	
                $judgeDetails['customer_account'] = $judge_data->customer_account;	
            }
            return $judgeDetails;
	}

    static function get_judge_km_select($params){
		$Query = DB::table('monthy_judge_kmselect')->where('judgeId',$params['judgeId'])->where('month_id',$params['month_id']);
		$Query->select('kmselect');
		$monthly_judge_km = $Query->first();
		return $monthly_judge_km;
	}

    static function get_judge_satz($params){
	
        list($curMnt, $curYre) = explode("-", $params['month_id']);	
        $edDate = date("Y-m-d", mktime(0, 0, 0, $curMnt, date("t", mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $applyRaates = 0;
        $fetch_alt_rate = 0;
        $sallery = null;
        $Query = Db::table('months_altrates');
        $Query->where('case_id',$params['case_id']);
        $Query->where('month_year',$params['month_id']);
        $Query->select('id');
        $hourly_rate_check = $Query->first();
        if ((is_object($hourly_rate_check)) && ($hourly_rate_check->id != '')){
            $fetch_alt_rate = 1;
        }

        $Query = Db::table('rates');
        $Query->where('main_id',$params['judge_id']);
        $Query->where('rate_for',1); // 1 - Jugement
        $Query->whereRaw(' (valid_from <= ?)',[$edDate]);
        $Query->orderBy('valid_from','DESC');
        $Query->select( (($fetch_alt_rate == 1) ? "rate_val_alt as rate_val" : "rate_val"));
        $hourly_rate = $Query->first();

        if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '')){
            $sallery = $hourly_rate->rate_val;
        }else{
            // now lets check rate for the jug
            $Query = Db::table('monthly_judgement');
            $Query->where('judg_id',$params['judge_id']);
            $Query->where('month_id',$curMnt."-".$curYre);
            $Query->select('satz');
            $hourly_rate = $Query->first();
            if ((is_object($hourly_rate)) && ($hourly_rate->satz != '')){
                $sallery = $hourly_rate->satz;
            }
        }
        
        return $sallery;
        
    }

    static function caseMabnahmeSageXML($params){
        list($curMnt, $curYre) = explode("-", $params['month_id']);
        
        $edDate = date("Y-m-d", mktime(0, 0, 0, $curMnt, date("t", mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $Query = DB::table('mab_monthly_deta as m');
        $Query->join('variables as v','m.mab','=','v.id');
        $Query->where('m.user_id',$params['case_id']);
        $Query->where('m.date_from','<=',$edDate);
        $Query->orderBy('m.date_from','DESC');
        $Query->select('v.name', 'v.booking_acc_er', 'v.booking_acc_ar');
        $variableData = $Query->first();
        $returnArr = null;
        if ($variableData && ($variableData->name)){
            $returnArr['mabnahme']			=  $variableData->name;
            $returnArr['booking_acc_er']	=  $variableData->booking_acc_er;
            $returnArr['booking_acc_ar']	=  $variableData->booking_acc_ar;
        }
        return $returnArr;
    }

    static function get_judge_km($params){
		$integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;
        list($curMnt, $curYre) = explode("-", $params['month_id']);
        $edDate = date("Y-m-d", mktime(0, 0, 0, $curMnt, date("t", mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
		$km_charge = 0;
		if ($integration == 1){
			$Query = Db::table('rates_km');
			$Query->where('main_id',$params['judge_id']);
			$Query->where('rate_for',1); // 1 - Jugement
			$Query->whereRaw(' (valid_from <= ?)',[$edDate]);
			$Query->orderBy('valid_from','DESC');
			$Query->select("rate_val");
			$km_rate = $Query->first();

			if ((is_object($km_rate)) && ($km_rate->rate_val != '')){
				$km_charge = $km_rate->rate_val;
			}else{
				// now lets check rate for the jug in cached table
				$Query = Db::table('monthly_km_judge');
				$Query->where('judg_id',$params['judge_id']);
				$Query->where('month_id',$params['month_id']);
				$Query->select('km');
				$km_rate = $Query->first();
				if ((is_object($km_rate)) && ($km_rate->km != '')){
					$km_charge = $km_rate->km;
				}else{
                    $Query1 = Db::table('jugendamt');
                    $Query1->where('id',$params['judge_id']);
                    $Query1->select("km_judge");
                    $judge_km_data = $Query1->first();
                    if ((is_object($judge_km_data)) && ($judge_km_data->km_judge != '')){
                        $km_charge = $judge_km_data->km_judge;
                    }
				}
			}
			
		}
		return (float) str_replace(",", ".", $km_charge);
	}

    static function get_user_satz($params){
        $integration = ((isset($params['integration'])) && ($params['integration'] == 1)) ? $params['integration'] : 0;
        list($curMnt, $curYre) = explode("-", $params['month_id']);
        $edDate = date("Y-m-d", mktime(0, 0, 0, $curMnt, date("t", mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));

		if ($integration == 1){
			//
			$hourly_rate_value = 0;
			$user_name = "";
			$Query = Db::table('rates');
			$Query->where('main_id',$params['user_id']);
			$Query->where('rate_for',2); // 1 - Jugement
			$Query->whereRaw(' (valid_from <= ?)',[$edDate]);
			$Query->orderBy('valid_from','DESC');
			$Query->select("rate_val");
			$hourly_rate = $Query->first();

			if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '') && ( (float)  $hourly_rate->rate_val > 0) ){
				$hourly_rate_value = $hourly_rate->rate_val;
			}else{
				// now lets check rate for the jug
				$Query = Db::table('monthly_sallery');
				$Query->where('user_id',$params['user_id']);
				$Query->where('month_id',$params['month_id']);
				$Query->select('satz');
				$hourly_rate = $Query->first();
				if ((is_object($hourly_rate)) && ($hourly_rate->satz != '') && ( (float)  $hourly_rate->satz > 0)){
					$hourly_rate_value = $hourly_rate->satz;
				}else if (isset($params['user_satz'])){
					$hourly_rate_value = $params['user_satz'];
				}
			}
				
			return array("user_name" => "", "rate" => (float) str_replace(",",".",$hourly_rate_value));	
		}else{
			$hourly_rate_value = 0;
		
			$Query = Db::table('rates');
			$Query->where('main_id',$params['user_id']);
			$Query->where('rate_for',2); // 1 - Jugement
			$Query->whereRaw(' (valid_from <= ?)',[$edDate]);
			$Query->orderBy('valid_from','DESC');
			$Query->select("rate_val");
			$hourly_rate = $Query->first();

			if ((is_object($hourly_rate)) && ($hourly_rate->rate_val != '') && ( (float)  $hourly_rate->rate_val > 0) ){
				$hourly_rate_value = $hourly_rate->rate_val;
			}else{
				// now lets check rate for the jug
				$Query = Db::table('monthly_sallery');
				$Query->where('user_id',$params['user_id']);
				$Query->where('month_id',$params['month_id']);
				$Query->select('satz');
				$hourly_rate = $Query->first();
				if ((is_object($hourly_rate)) && ($hourly_rate->satz != '') && ( (float)  $hourly_rate->satz > 0)){
					$hourly_rate_value = $hourly_rate->satz;
				}else if (isset($params['user_satz'])){
					$hourly_rate_value = $params['user_satz'];
				}
			}
				
			return array("user_name" => "", "rate" => (float) str_replace(",",".",$hourly_rate_value));	
			
		}
		

		// for new invoices we need to query salary table thats pending
		// .......

		return null;
	}
    static function get_freelancer_invoice_entries($params){

		$params['replace_hours'] = ((isset($params['replace_hours'])) && ($params['replace_hours'] == 1))? $params['replace_hours'] : 0;
		
		
		$integration = $params['integration'];
		$Query = DB::table('freelancers as e');
		$Query->where('e.user_id',$params['user_id']);
		if (isset($params['month_id'])){
			$Query->where('e.month_year','=',$params['month_id']);
		}
		$Query->whereRaw("(REPLACE (e.hours, ',','.')>0)");
		$Query->select('e.id', DB::raw('DATE_FORMAT(e.date, "%d.%m.%Y") as date'),'e.hours','e.km','e.name as free_name','e.description','e.user_id');
		$Query->orderBy('e.date');
		$entries = $Query->get();

		$entry_array = [];
		$return_array = [];
		$month_hours_total = 0;
		$month_km_total = 0;
		$user_ids = null;
		if ((isset($entries)) && is_object($entries) && (count($entries))){
			
			foreach ($entries as $key=>$entry_values){
				$entry_array[$entry_values->id]['date'] = $entry_values->date; 	
				$entry_array[$entry_values->id]['hours'] = (float) str_replace(",",".", ((isset($entry_values->hours)) && ($entry_values->hours != '')) ? $entry_values->hours : 0); 
				$entry_array[$entry_values->id]['hours'] = number_format((float) $entry_array[$entry_values->id]['hours'], 2);
				
				// special case foe jug=1 where some hours are replaced
				// this code can be improved if we have a new field in tagig table with a flag
				if ( ((isset($params['judge_id'])) && ($params['judge_id'] == 1) && (isset($entry_values->tatig_id)) && (in_array($entry_values->tatig_id, $special_tatig_array))) || ($params['replace_hours'] == 1) ) {
					$entry_array[$entry_values->id]['hours'] = str_replace(".15", ".25", $entry_array[$entry_values->id]['hours']);
					$entry_array[$entry_values->id]['hours'] = str_replace(".30", ".50", $entry_array[$entry_values->id]['hours']);					
					$entry_array[$entry_values->id]['hours'] = str_replace(".45", ".75", $entry_array[$entry_values->id]['hours']);
				}
				
				$entry_array[$entry_values->id]['km'] =  (float) str_replace(",",".",( ($entry_values->km) ? $entry_values->km : 0));
				
				$month_hours_total += (float) str_replace(",",".",$entry_array[$entry_values->id]['hours']);
				$month_km_total += (float) str_replace(",",".",$entry_array[$entry_values->id]['km']);

			}
		}
		$return_array['entry_array'] 		= $entry_array;
		$return_array['month_hours_total'] 	= $month_hours_total;
		$return_array['month_km_total'] 	= $month_km_total;
		$return_array['month_addi_percent'] = 0;		
		if ( (isset($params['judge_id'])) && (isset($params['current_date_judge'])) && (isset($params['date_nov_2021']))){
			if($params['judge_id'] == 4 && $params['current_date_judge'] > $params['date_nov_2021']){
				$return_array['month_addi_percent'] = bcdiv( $return_array['month_hours_total'] / 10,1,2);		
				$return_array['month_hours_total'] 	= $return_array['month_hours_total'] + $return_array['month_addi_percent'];
			}
		}
		$return_array['month_addi_percent_total'] = ($return_array['month_addi_percent'] > 0) ?  $month_hours_total + $return_array['month_addi_percent'] : 0;

		return $return_array;
	}

	static function monthlyDrivelist($params){
		$MonthDriveGridField_array	=	array('GID'=>'id','entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');

		$MonthDriveGridTitle_array	=	array('GID'=>'id','entry_date'=>'Datum','case_name'=>'Fall','postcode'=>'Ort','km_entry'=>'Km','km'=>'Km Abrechnenbar','km_non'=>'Km Nicht Abrechenbar','hrs_from'=>'Anfangszeit','hrs_to'=>'Endzeit','month_hours'=>'Abrechenbare Stunden','hours_non'=>'Nicht abrechenbare Stunden','drive'=>'Fahrzeit');

		$MonthDriveGridFieldExport_array	=	array('entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');

		if(isset($params['month_year'])){
			$month_split = explode("-",$params['month_year']);
			$month_year =  $params['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		if($user_id > 0){
			$Query = Stammdaten::query()->where('stammdaten.status',1);
			
			$Query->join('entries as e','stammdaten.id','=','e.case_id');
			$Query->where('stammdaten.mod_check', '=', $params['mod_check']);
			if(isset($params['month_year']) && $month > 0 && $year > 0){			
				$Query->where('e.month_year','=',$params['month_year']);
			}
			$Query->whereRaw('((REPLACE (e.hours, \',\',\'.\') > 0) or (REPLACE(e.total_hours_1, \',\',\'.\') > 0) or (REPLACE (e.drive, \',\',\'.\') > 0) or (REPLACE(e.hours_non, \',\',\'.\') > 0))');
			if($user_id > 0){
				$Query->where('e.user_id', '=', $user_id);
			}	
			
			if(!isset($params['btn_export'])){
				$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
			}

			$params['Order']		=	(isset($params['Order']) && $params['Order']=='DESC')?'DESC':'ASC';
			if(isset($params['OrderBy']))
			{
				$Query->orderBy($params['OrderBy'], $params['Order']);
			}
			else
			{
				$Query->orderBy('stammdaten.case_name', 'asc');
			}
			$Query->orderBy('e.hrs_from', 'desc');
			$Query->orderBy('e.hrs_to', 'desc');
			$Query->orderBy('e.mins_from', 'desc');
			$Query->orderBy('e.mins_to', 'desc');
			if(!isset($params['btn_export'])){
				$page					=	(is_numeric($params['Page']))? $params['Page'] : 1;
			}
			$Query->selectRaw('stammdaten.id,e.id as entry_id, stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(e.date, "%d.%m.%Y") as entry_date,REPLACE(e.hours, \',\',\'.\') as hours, REPLACE(e.total_hours_1, \',\',\'.\') as total_hours_1, e.hours_non, e.drive, e.drive, e.hrs_from, e.hrs_to, e.mins_from, e.mins_to, e.km, e.km_non, stammdaten.km_entry');

			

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
				$data["month_hours"] = number_format((float) $month_hours, 2, ',', '.');
				$hrs_from = "";
				$hrs_to = "";
				$hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].":".$data['mins_from'] : "";
				$hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].":".$data['mins_to'] : "";
				$data["hrs_from"] = $hrs_from;
				$data["hrs_to"] = $hrs_to;

				
				if((isset($params['btn_export']) && $params['btn_export'] == '1')){
					foreach($MonthDriveGridFieldExport_array as $grd_field=>$db_field)
					{		
						$grid_data[$row_count][$grd_field]	=	$data[$db_field];
					}
			    }else{
					foreach($MonthDriveGridField_array as $grd_field=>$db_field)
					{		
						$grid_data[$row_count][$grd_field]	=	$data[$db_field];
					}
				}
				
				$row_count++;
			}

			$grid['title']			=	$MonthDriveGridTitle_array;
			$grid['data']			=	$grid_data;
			if(!isset($params['btn_export'])){
				$grid['total_records']	=	$total_data[0]['count_records'];
			}
		}else{
			$grid['title']			=	'';
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	0;
		}
		if((isset($params['btn_export']) && $params['btn_export'] == '1')){
			return $grid_data;
		}else{
			return $grid;
		}
	}
	static function monthlyAllowancelist($params){
		$MonthAllowanceGridField_array	=	array('GID'=>'id','entry_date'=>'entry_date','start_time'=>'start_time','end_time'=>'end_time','diff_start_end_time'=>'diff_start_end_time','tot_hours_plus_drive'=>'tot_hours_plus_drive');

	    $MonthAllowanceGridTitle_array	=	array('GID'=>'id','entry_date'=>'Datum','start_time'=>'Start','end_time'=>'Ende','diff_start_end_time'=>'Zeitspanne','tot_hours_plus_drive'=>'Stunden gesamt');

		$MonthAllowanceGridFieldExport_array	=	array('entry_date'=>'entry_date','start_time'=>'start_time','end_time'=>'end_time','diff_start_end_time'=>'diff_start_end_time','tot_hours_plus_drive'=>'tot_hours_plus_drive');

		if(isset($params['month_year'])){
			$month_split = explode("-",$params['month_year']);
			$month_year =  $params['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
		}
		$user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		if($user_id > 0){
			$Query = Entrie::query();
			$Query->join('stammdaten as s','s.id','=','entries.case_id');
			$Query->where('s.mod_check', '=', $params['mod_check']);
			if(isset($params['month_year']) && $month > 0 && $year > 0){			
				$Query->where('entries.month_year','=',$params['month_year']);
			}
			$Query->whereRaw('(REPLACE (entries.hours, \',\',\'.\') > 0 or REPLACE (entries.total_hours_1, \',\',\'.\') > 0 or REPLACE (entries.drive, \',\',\'.\') > 0 or REPLACE (entries.hours_non, \',\',\'.\') > 0)');
			if($user_id > 0){
				$Query->where('entries.user_id', '=', $user_id);
			}	
			if(!isset($params['btn_export'])){
				$total_data				=	$Query->get(DB::raw('count(entries.id) as count_records'));
			}
			
			$params['Order']		=	(isset($params['Order']) && $params['Order']=='DESC')?'DESC':'ASC';

			if(isset($params['OrderBy']))
			{
				$Query->orderBy($params['OrderBy'], $params['Order']);
			}
			else
			{
				$Query->orderBy('entries.date', 'asc');
			}
			
			$Query->groupBy('entries.date');
			if(!isset($params['btn_export'])){
				$page					=	(is_numeric($params['Page']))? $params['Page'] : 1;
			}
			$Query->selectRaw('s.id,entries.id as entry_id, s.case_name, s.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,entries.drive,min(concat(entries.hrs_from,":",entries.mins_from)) as start_time, max(concat(entries.hrs_to,":",entries.mins_to)) as end_time,
			TIME_FORMAT(TIMEDIFF(max(concat(entries.hrs_to,":",entries.mins_to)),min(concat(entries.hrs_from,":",entries.mins_from))),"%H:%i") as diff_start_end_time,
			SUM(REPLACE(entries.hours,",",".")) as tot_hours,SUM(REPLACE(entries.total_hours_1,",",".")) as sum_total_hours,SUM(REPLACE(entries.drive,",",".")) as total_drive');
	
			$data_array									=	$Query->get();
			$grid_data									=	array();
			$grid										=	array();
			$row_count									=	0;

			foreach($data_array as $k1=>$data)
			{
				$tot_hours_plus_drive = '';
				if($data['tot_hours'] > 0){
					$tot_hours_plus_drive = (float) $data['tot_hours'] + (float) $data['total_drive'];
				}else{
					$tot_hours_plus_drive = (float) $data['sum_total_hours'] + (float) $data['total_drive'];
				}
				$data['tot_hours_plus_drive'] = number_format((float) $tot_hours_plus_drive, 2, ',', '.');
				if((isset($params['btn_export']) && $params['btn_export'] == '1')){
					foreach($MonthAllowanceGridFieldExport_array as $grd_field=>$db_field)
					{		
						$grid_data[$row_count][$grd_field]	=	$data[$db_field];
					}	
				}else{
					foreach($MonthAllowanceGridField_array as $grd_field=>$db_field)
					{		
						$grid_data[$row_count][$grd_field]	=	$data[$db_field];
					}	
				}
				$row_count++;
			}
			
			$grid['title']			=	$MonthAllowanceGridTitle_array;
			$grid['data']			=	$grid_data;
			if(!isset($params['btn_export'])){
				$grid['total_records']	=	$total_data[0]['count_records'];
			}
		}else{
			$grid['title']			=	$MonthAllowanceGridTitle_array;
			$grid['data']			=	$grid_data;
			$grid['total_records']	=	0;
		}
		if((isset($params['btn_export']) && $params['btn_export'] == '1')){
			return $grid_data;
		}else{
			return $grid;
		}
	}
	static function invoiceUnpaidlist($params){
		$InvoiceUnpaidGridField_array	=	array('GID'=>'id','case_name'=>'case_name','jud_name'=>'jud_name','invoice'=>'invoice','month_val'=>'month_val','grandMonthHours'=>'grandMonthHours','grandTotal'=>'grandTotal','paid_amount'=>'paid_amount','inv_id'=>'inv_id','amount_cell_color'=>'amount_cell_color');

		$InvoiceUnpaidGridTitle_array	=	array('GID'=>'id','case_name'=>'Fall','jud_name'=>'Jugendamt','invoice'=>'Rechnungsnr','month_val'=>'Abrechnungsmonat','grandMonthHours'=>'Abrechenbare Stunden','grandTotal'=>'Rechnung Amt','paid_amount'=>'Bezahlt','inv_id'=>'Invoice Id','amount_cell_color'=>'amount_cell_color');

		$InvoiceUnpaidGridFieldExport_array	=	array('case_name'=>'case_name','jud_name'=>'jud_name','invoice'=>'invoice','month_val'=>'month_val','grandMonthHours'=>'grandMonthHours','grandTotal'=>'grandTotal','paid_amount'=>'paid_amount');


		$month_arr = [];
        if($params['month'] != ''){
			$month_arr[] = $params['month_year'];
		}else{
			for ($m=1; $m<=12; $m++) {
				$month_arr[] = date('m', mktime(0,0,0,$m, 1, $params['year'])).'-'.$params['year'];
			}
		}
		$integration = $params['mod_check'];
        $month_year = $params['month_year'];
		$jugId = $params['jugId'];
		$jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;
		
		$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('entries as e','stammdaten.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('invoice_number as inv',function($join){
			$join->on('inv.case_id', '=', 'e.case_id');
			$join->on('inv.month_year_num','=','e.month_year');
		});
		$Query->where('stammdaten.mod_check','=',$integration);				
		if($params['month'] != ''){			
			$Query->where('e.month_year','=',$params['month_year']);
		}else{
			$Query->whereRaw('DATE_FORMAT(e.date, "%Y") = '.$params['year'].'');
		}
		
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}

		if(!isset($params['btn_export'])){
			$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
		}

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

		if(!isset($params['btn_export'])){
			$page	= (is_numeric($params['Page']))? $params['Page'] : 1;
		}

		$Query->selectRaw("stammdaten.id, stammdaten.case_name,
		sum(REPLACE (e.hours, ',','.')) as sum_hours, sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none,
		stammdaten.jugendamt_id, stammdaten.km_charge, j.id as actual_judge,  
		j.satz, j.id as j_id,j.km_judge,j.name,DATE_FORMAT(e.date, '%Y-%c') as month,inv.id as inv_id,inv.invoice, REPLACE(inv.paid_amount, ',','.') as paid_amount,stammdaten.stundensatz,stammdaten.km_charge,j.name as jud_name,e.month_year");

		$data_array									=	$Query->get();
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;
		//return $data_array;
		foreach($data_array as $k1=>$data){
			$monthVal1 = explode("-",$data['month']);
			$data['month_val'] =  __('months.format_1.'.Str::padLeft($monthVal1[1], 2,"0"))." ".$monthVal1[0];
			$data['invoice'] = (isset($data['invoice']) && $data['invoice'] != '') ? $data['invoice'] : 'Invoice';
			$month_value = $data['month_year'];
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
					$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 1,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
					$handgeld =  0;
				}else{
					$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_year));
					$retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'join_with_tatig' => 0,'agenda_export'=> 1,'month_id'=>$month_year,'case_id'=>$case_id]);
				}
			
				if(isset($retArr['month_hours_total'])){
					$betrag = $retArr['month_hours_total'];
				}
				$data['grandMonthHours'] += (float) $betrag;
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
				$data['grandTotal'] += (float) $total;
				$data['paid_amount'] = $data['paid_amount'];
				$data['amount_cell_color'] = $cell_color;
			//}

			$cell_color ='green';
			if($data['grandTotal'] > $data['paid_amount']){
				$cell_color = 'red';
			}
			$data['amount_cell_color'] = $cell_color;
			$data['grandTotal'] = number_format((float) $data['grandTotal'], 2, ',', '.');
			$data['paid_amount'] = number_format((float) $data['paid_amount'], 2, ',', '.');
			$data['grandMonthHours'] = number_format((float) $data['grandMonthHours'], 2, ',', '.');
            
			if((isset($params['btn_export']) && $params['btn_export'] == '1')){
				foreach($InvoiceUnpaidGridFieldExport_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}
			}else{
				foreach($InvoiceUnpaidGridField_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}
			}
			$row_count++;
		}
		$grid['title']			=	$InvoiceUnpaidGridTitle_array;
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
	static function monthlyCheckInvlist($params){
		$MonthCheckInvGridField_array	=	array('GID'=>'id','entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');

	    $MonthCheckInvGridTitle_array	=	array('GID'=>'id','entry_date'=>'Datum','case_name'=>'Fall','postcode'=>'Ort','km_entry'=>'Km','km'=>'Km Abrechnenbar','km_non'=>'Km Nicht Abrechenbar','hrs_from'=>'Anfangszeit','hrs_to'=>'Endzeit','month_hours'=>'Abrechenbare Stunden','hours_non'=>'Nicht abrechenbare Stunden','drive'=>'Fahrzeit');

		$MonthCheckInvGridFieldExport_array	=	array('entry_date'=>'entry_date','case_name'=>'case_name','postcode'=>'postcode','km_entry'=>'km_entry','km'=>'km','km_non'=>'km_non','hrs_from'=>'hrs_from','hrs_to'=>'hrs_to','month_hours'=>'month_hours','hours_non'=>'hours_non','drive'=>'drive');


		if(isset($params['month_year'])){
			$month_split = explode("-",$params['month_year']);
			$month_year =  $params['month_year'];
			$month = $month_split[0];
			$year = $month_split[1];
			$date = Carbon::create($year, $month)->startOfMonth();
			$lastMonthYear =  $date->copy()->subMonth()->format('m-Y');
			$lastMonthYear1 =  $date->copy()->subMonth(2)->format('m-Y');

		}
		$user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;
		$grid_data									=	array();
		$grid										=	array();
		$row_count									=	0;

		$Query = Entrie::query();
		//$Query = Stammdaten::query()->where('stammdaten.status',1);
		$Query->join('stammdaten','stammdaten.id','=','entries.case_id');
		$Query->leftJoin('invoice_number as inv',function($join) use($month_year){
			$join->on('inv.case_id', '=', 'entries.case_id');
			$join->on('inv.month_year_num', '=', 'entries.month_year');
			//->where('inv.month_year_num',$month_year);
		});
		$Query->where('stammdaten.mod_check', '=', $params['mod_check']);
		$Query->where('stammdaten.status',1);
		if(isset($params['month_year']) && $month > 0 && $year > 0){			
			$Query->whereRaw('entries.month_year in (\''.$params['month_year'].'\', \''.$lastMonthYear.'\', \''.$lastMonthYear1.'\')');
		}
		$Query->whereNull('inv.id');
		$Query->whereRaw('((REPLACE (entries.hours, \',\',\'.\') > 0) or (REPLACE(entries.total_hours_1, \',\',\'.\') > 0) or (REPLACE (entries.drive, \',\',\'.\') > 0) or (REPLACE(entries.hours_non, \',\',\'.\') > 0))');
		if($user_id > 0){
			$Query->where('entries.user_id', '=', $user_id);
		}	
		
		if(!isset($params['btn_export'])){
			$total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
		}

		$params['Order']		=	(isset($params['Order']) && $params['Order']=='DESC')?'DESC':'ASC';
		if(isset($params['OrderBy']))
		{
			$Query->orderBy($params['OrderBy'], $params['Order']);
		}
		else
		{
			$Query->orderBy('stammdaten.case_name', 'asc');
		}
		$Query->orderBy('entries.hrs_from', 'desc');
		$Query->orderBy('entries.hrs_to', 'desc');
		$Query->orderBy('entries.mins_from', 'desc');
		$Query->orderBy('entries.mins_to', 'desc');
		if(!isset($params['btn_export'])){
			$page =	(is_numeric($params['Page']))? $params['Page'] : 1;
		}
		$Query->selectRaw('entries.id,stammdaten.case_name, stammdaten.postcode, DATE_FORMAT(entries.date, "%d.%m.%Y") as entry_date,REPLACE(entries.hours, \',\',\'.\') as hours, REPLACE(entries.total_hours_1, \',\',\'.\') as total_hours_1, entries.hours_non, entries.drive, entries.drive, entries.hrs_from, entries.hrs_to, entries.mins_from, entries.mins_to, entries.km, entries.km_non, stammdaten.km_entry');

		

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
			$data["month_hours"] = number_format((float) $month_hours, 2, ',', '.');
			$hrs_from = "";
			$hrs_to = "";
			$hrs_from = ($data['hrs_from'] || $data['mins_from']) ? $data['hrs_from'].":".$data['mins_from'] : "";
			$hrs_to = ($data['hrs_to'] || $data['mins_to']) ? $data['hrs_to'].":".$data['mins_to'] : "";
			$data["hrs_from"] = $hrs_from;
			$data["hrs_to"] = $hrs_to;

			if((isset($params['btn_export']) && $params['btn_export'] == '1')){
				foreach($MonthCheckInvGridFieldExport_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}	
			}else{
				foreach($MonthCheckInvGridField_array as $grd_field=>$db_field)
				{		
					$grid_data[$row_count][$grd_field]	=	$data[$db_field];
				}	
		    }
			$row_count++;
		}
			
		$grid['title']			=	$MonthCheckInvGridTitle_array;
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
}

?>