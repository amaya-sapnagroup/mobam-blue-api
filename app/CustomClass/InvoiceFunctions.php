<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use App\Models\InvoiceNumber;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Log;

class InvoiceFunctions
{
    
    /**
	 * Function to return the co_workers
	 * 
	 */
	static function get_co_worker_names($asd=0,$include_ids=[]){

		// get the list of co-workers

		$QueryCoWorkers = DB::table('users as u');
		$QueryCoWorkers->whereIn('u.id',$include_ids);
		$QueryCoWorkers->where('u.id','>',0);
		if ($asd > 0) $QueryCoWorkers->where('u.id','!=',$asd);		
		$QueryCoWorkers->select(DB::raw("concat(u.first_name, ' ', u.last_name) as name"));
		$co_workers = $QueryCoWorkers->get();

		$co_worker_names_arr = [];
		$co_worker_names = "";
		if ((isset($co_workers)) && (is_object($co_workers)) && count($co_workers) ){
			foreach($co_workers as $co_worker){
				if ($co_worker->name != '') $co_worker_names_arr[] = $co_worker->name;
			}
			if (count($co_worker_names_arr)){
				$co_worker_names = implode(", ",$co_worker_names_arr);
				if(strlen($co_worker_names) > 32){
					$co_worker_names = substr($co_worker_names, 0, 37)."..";	
				}
			}
		}
		return $co_worker_names;
	}

    /**
	 * This function will be used for getting the hourly rate for calculation
	 * params case_id -> case ID
	 * month - MM
	 * year - YYYY
	 * integration = 1, else 0 for normal
	 * case_satz - this is default rate from case table
	 */
	static function get_hourly_rate($params){
		// this section is for old invoices
		// date check needs to be done to see if its before a certain date

		$edDate = date("Y-m-d", mktime(0, 0, 0, $params['month'], date("t", mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));

		// Get the hourly rate for user
		$Query = DB::table("hour_rate_monthly_deta as h");
		$Query->where("h.user_id",$params['case_id']);
		$Query->where("h.date_from","<=",$edDate);
		$Query->orderBy("h.date_from","DESC");
		$Query->select("h.user_name", "h.hourly_rate");
		$hourly_rate =  $Query->first();
		if ((is_object($hourly_rate)) && ($hourly_rate->user_name) && ($hourly_rate->hourly_rate != '')){
			return array("user_name" => $hourly_rate->user_name, "rate" => $hourly_rate->hourly_rate);
		}else{
			// check in the case cached table if any rate is saved
			$Query = DB::table("monthly_case_satz as h");
			$Query->where("h.case_id",$params['case_id']);
			$Query->where("h.month",$params['month']."-".$params['year']);
			$Query->select("h.stundensatz");
			$hourly_rate =  $Query->first();
			if ((is_object($hourly_rate)) && ($hourly_rate->stundensatz != '')){
				return array("user_name" => "", "rate" => $hourly_rate->stundensatz);
			}else if (isset($params['case_satz'])){
				return array("user_name" => "", "rate" => $params['case_satz']);
			}
		}

		// for new invoices we need to query salary table thats pending
		// .......

		return null;
	}


    /**
	 * case_id - case id
	 * month_id - MM-YYYY
	 * tatig - entry type
	 * two_tasks - not sure
	 * actual_judge - JUdg ID
	 */

	static function get_invoice_entries($params){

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

				
				$entry_array[$entry_values->id]['km'] =  ($entry_values->km) ? $entry_values->km : 0; 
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
		$return_array['month_hours_total'] 	= $month_hours_total;
		$return_array['month_km_total'] 	= $month_km_total;
		return $return_array;
	}


    static function case_data_main($params){

        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $case_id = $params['case_id'];
        $the_judge_id = $params['the_judge_id'];
        $sort_by = $params['sort_by'];
        $join_invoice_number = (isset($params['join_invoice_number'])) ? $params['join_invoice_number'] : 0;

        $Query = DB::table('stammdaten as s');
		$Query->select('s.id as case_id', 's.case_name','s.postcode as case_location', 's.km_entry','s.stundensatz','s.co_worker_id','s.co_worker_id2','s.co_worker_id3','j.id as jugendamt_id','j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town',DB::raw("SUM(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("SUM(REPLACE (total_hours_1, ',','.')) as sum_hours_none") , DB::raw("concat(a.first_name,' ', a.last_name) as betreuer") );
		//  DB::raw("if(s.user_id_text != '',s.user_id_text,concat(a.first_name,' ', a.last_name)) as betreuer
		$Query->leftJoin('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('users as a','s.social_worker_id','=','a.id');
        if ($join_invoice_number == 1) {
            $Query->leftJoin('invoice_number as ins','s.id','=','ins.case_id');
            $Query->where('ins.month_year_num', '=',  $month_id)->where('ins.invoice_amount', '>',0);
        }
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
        if ($join_invoice_number){
            if ($sort_by == 2){ // invoice_amount asc

            }else if ($sort_by == 3){ // invoice_amount desc
    
            }else if ($sort_by == 4){ // invoice asc
                
            }else{
                $Query->orderBy('s.case_name');	// default case name
            }
        }else{
            $Query->orderBy('s.case_name'); 
        }        
		/*if ($join_invoice_number == 1)
        {
            Log::info("-----fall_drop_list----");
		    Log::info($Query->toSql());
        }*/
		return $Query->get();
         
    }

    /**
     * This function will generate required data for invoice_number table. This is needed to be done first
     * since they have ordering based on invoice numbers and amount when many cases are to be included in the invoice
     */
    static function generate_and_save_invoice_number_db_entry($params){

        $month_id = $params['month_id'];
        $integration = $params['integration'];
        $case_id = $params['case_id'];
        $the_judge_id = $params['the_judge_id'];
        $month = $params["month"];
        $year = $params["year"];        

        // here we do not send any sorting since its done again at invoice generation
        $case_data = self::case_data_main(["month_id" => $month_id, 'integration' => $integration, 'case_id' => $case_id, 'the_judge_id' => $the_judge_id, "sort_by" => "" ]);

        if (!$case_data){
			return null;
		}

        $return_data = null;

        // lets loop through the cases one by one and 
        if ((isset($case_data)) && (is_object($case_data)) && count($case_data) ){

            $total_Cases = count($case_data);
            for ($i=0; $i  < count($case_data); $i++){
                
                // get Judgement for case from cached table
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
				

                // get hourly rate for cases. Cached tables are also checked here
				$hourly_rate = InvoiceFunctions::get_hourly_rate(["case_id" => $case_id, "month" => $month, "year" => $year , "integration" => $integration, "case_satz" => $case_data[$i]->stundensatz]);
                
                
				$edDate = date("Y-m-d", mktime(0, 0, 0,$month, date("t", mktime(0, 0, 0, $month, 1, $year)), $year));
				$QueryJudMonth = DB::table('judge_monthly_deta as m');	
				$QueryJudMonth->leftJoin('ansprechpartner as a','m.judgeAsd','=','a.id');
				if ($case_data[$i]->jugendamt_id > 0)	$QueryJudMonth->where('m.judge',$case_data[$i]->jugendamt_id);
				if ($case_data[$i]->case_id > 0 )	$QueryJudMonth->where('m.user_id',$case_data[$i]->case_id);
				$QueryJudMonth->where('m.date_from','<=',$edDate);				
				$QueryJudMonth->orderBy('m.date_from','DESC');
				$QueryJudMonth->select('m.id',DB::raw("concat(a.first_name, ' ', a.surname) as asdName"),"m.judge","m.judgeAsd");
				$judge_monthly_data_arr = $QueryJudMonth->get();
				$judge_monthly_data = [];
				if ((isset($judge_monthly_data_arr)) && (is_object($judge_monthly_data_arr)) && count($judge_monthly_data_arr) ){
					for ($j=0; $j  < count($judge_monthly_data_arr); $j++){
						if (!isset($judge_monthly_data[$judge_monthly_data_arr[$j]->judge]))
							$judge_monthly_data[$judge_monthly_data_arr[$j]->judge] = $judge_monthly_data_arr[$j];
					}
				}

                if ((isset($judge_monthly_data)) && (is_array($judge_monthly_data)) && count($judge_monthly_data) ){
 
					foreach ($judge_monthly_data as $j=>$judge_monthly_data_values){

                        $return_data[$case_data[$i]->case_id][$j]['entries'] = InvoiceFunctions::get_invoice_entries(array(
                            'case_id' => $case_data[$i]->case_id,
                            'month_id' => $month_id,
                            'judge_id' => $judge_monthly_data_values->judge));

                        $return_data[$case_data[$i]->case_id][$j]['asd_name'] = $judge_monthly_data_values->asdName;
                        $return_data[$case_data[$i]->case_id][$j]['co_worker_names'] = InvoiceFunctions::get_co_worker_names($judge_monthly_data_values->judgeAsd, array($case_data[$i]->co_worker_id , $case_data[$i]->co_worker_id2 , $case_data[$i]->co_worker_id3));


                        $return_data[$case_data[$i]->case_id][$j]['hourly_rate'] = $hourly_rate;

                        if (($return_data[$case_data[$i]->case_id][$j]['entries']['month_hours_total'] != '') && ($hourly_rate['rate'] > 0)){
                            $return_data[$case_data[$i]->case_id][$j]['invoice_amount_row'] = ($return_data[$case_data[$i]->case_id][$j]['entries']['month_hours_total'] * $hourly_rate['rate']);
                        }else{
                            $return_data[$case_data[$i]->case_id][$j]['invoice_amount_row'] = 0;
                        }

                        // Grand total
                        $return_data[$case_data[$i]->case_id][$j]['invoice_amount_grand_total'] = $return_data[$case_data[$i]->case_id][$j]['invoice_amount_row'];

                        // Invoice number generation
                        $return_data[$case_data[$i]->case_id][$j]['invoice_number'] = InvoiceNumber::generate_invoice_number($params['month'],$params['year'],((isset($case_data[$i]))? $case_data[$i]->case_name : "" ),$case_data[$i]->case_id,1,$judge_monthly_data_values->judge,$return_data[$case_data[$i]->case_id][$j]['invoice_amount_row'] );
                        
                    }
                }
            }
        }

        return $return_data;

    }

	/**
	 * Function to set if a invoice is opened else make an entry
	 * This is copied from old system.
	 */
	/*static function set_invoice_as_opened($params){
		if (!$params['month_id']) return;
		$Query = DB::table('invoice_copy')->where('month_id',$params['month_id']);
		$Query->where('case_id',$params['case_id']);
		$Query->where('type',$params['type']);
		$Query->select('id');
		$data = $Query->first();
		if ($data && ($data->id)){
			return 1;
		}

	}*/

}

?>