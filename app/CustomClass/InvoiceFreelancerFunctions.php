<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use App\Models\InvoiceNumber;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Log;

class InvoiceFreelancerFunctions
{
    
	static function show_in_km_entry($params){
		$check_month_km = date("Y-m-t", mktime(0,0,0,(int) $params['month'],1, $params['year']));
		$compare_with = date("Y-m-t", mktime(0,0,0,03,19, 2010));
		if ($check_month_km > $compare_with)
		{
			return 1;
		}
		return 0;
	}

	static function get_case_km_charge($params)
	{
		// the case km charge is used for freelancers.
		if ($params['case_km_charge'] == 1)
		{
			return 0.25;
		}else{
			return 0.35;
		}
		
		
	}

	static function get_handgeld_value($params){
		// Lets first get the km charge saved for a given case + month
		$Query = DB::table('handgeld_meter')->where('case_id',$params['case_id'])->where('month_id',$params['month_id']);
		$Query->select('money');
		$handgeldRes = $Query->first();
		$handgeld = 0;
		if ($handgeldRes && $handgeldRes->money !=''){
			$handgeld = $handgeldRes->money;
		}
		return (float) str_replace(",", ".", $handgeld);
	}

	static function case_data_main($params)
	{
		if (!$params['month_id']){
			return null;
		}
		$month_id = $params['month_id'];
        $integration = $params['integration'];
        $user_id = ((isset($params['user_id'])) && ($params['user_id'] > 0)) ? $params['user_id'] : 0;

		$Query = DB::table('stammdaten as s');
		$Query->leftJoin('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->leftJoin('users as a','e.user_id','=','a.id');
		if ($month_id != ''){
			$Query->where('e.month_year',$month_id);		
		}
		$Query->where('a.fester',1);		
		if ($user_id > 0) $Query->where('e.user_id',$user_id);	
		$Query->select('s.id as case_id', 's.case_name','s.case_ref_id','s.postcode','s.variable_id','s.mab_text','s.start_date','s.invoice_show_start_date','s.km_charge as case_km_charge',DB::raw(" concat(a.first_name,' ', a.last_name)  as freelancer_name"),'a.address as freelancer_address','a.postcode as freelancer_postcode','a.town as freelancer_town','e.user_id as freelancer_id','j.id as judge_id' );	
		$Query->groupBy('s.id');
		$Query->orderBy('s.case_ref_id');

		return $Query->get();
	}

	static function freelancer_invoice_data($params)
	{
		$month_id = $params['month_id'];
        $integration = $params['integration'];
        $user_id = $params['user_id'];
		$month = $params['month'];
		$year = $params['year'];

		$case_data = self::case_data_main($params);
		if (!$case_data) return null;

		$return_data['case_data'] = $case_data;
		if ((isset($case_data)) && (isset($case_data))  && count($case_data) ){
			$total_Cases = count($case_data);
			for ($i=0; $i  < count($case_data); $i++){
				$return_data['case_data'][$i]->variable_name = InvoiceFunctions::get_variable_name( array('case_id' => $case_data[$i]->case_id,'case_variable_id' => $case_data[$i]->variable_id, 'case_mab_text' => $case_data[$i]->mab_text, "month" => $month, "year" => $year) );

				$return_data['case_data'][$i]->entries = InvoiceFunctions::get_invoice_entries(array(
					'case_id' => $case_data[$i]->case_id,
					'month_id' => $month_id,						
					'join_with_tatig' => 1,
					'integration' => $integration,
					'replace_hours' => 1,
					'freelancer_entries' => 1,
					'freelancer_user_id' => $case_data[$i]->freelancer_id
					));

				$return_data['case_data'][$i]->hourly_rate =  InvoiceFunctions::get_hourly_rate(["user_id" => $case_data[$i]->freelancer_id, "month" => $month, "year" => $year , "integration" => $integration, "freelancer_rate" => 1 ] );


				$return_data['case_data'][$i]->show_in_km_entry =  self::show_in_km_entry(array( 'month_id' => $month_id,   "integration" => $integration,"month" => $month, "year" => $year  ));

				$return_data['case_data'][$i]->case_km_charge = self::get_case_km_charge(array( 'case_km_charge' => $case_data[$i]->case_km_charge  ));

				$return_data['case_data'][$i]->handgeld = self::get_handgeld_value(array('case_id' => $case_data[$i]->case_id, 'month_id' => $month_id));

			}

		}
		
		return $return_data;
	}

}

?>