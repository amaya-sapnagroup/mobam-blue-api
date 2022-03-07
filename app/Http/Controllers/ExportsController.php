<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\CustomClass\ExportFunctions;
use App\Models\InvoiceNumber;
use App\CustomClass\InvoiceFunctions;

class ExportsController extends Controller
{
    public function year_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(DATE_FORMAT(e.date, '%Y')) as year"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.user_id','>','0');				
		$Query->orderBy('e.date','desc');
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->year]	=	$data->year;	
		}
		
		return $dropdown_data;
    }

    public function jug_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(j.id) as id"),'j.name',DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"),DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->join('jugendamt as j','e.entry_judge','=','j.id');
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.month_year','=',$request['month_year']);	
		$Query->groupBy('j.id');
		$Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');		
		$Query->orderBy('j.name');
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->id]	=	$data->name;	
		}
		
		return $dropdown_data;
    }

	public function users_drop_list(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : false;
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(a.id) as id"),DB::raw("concat(a.first_name, ' ',a.last_name) as name"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->join('users as a', function($join)
        {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
			$join->orOn('a.id', '=', 'e.user_id');
        });
		$Query->where('a.fester','=',1);
		$Query->where('e.user_id','>',0);
		$Query->where('s.mod_check','=',(($integration) ? 1 : 0));				
		$Query->where('e.month_year','=',$request['month_year']);
		$Query->groupBy('a.id');	
		$Query->orderBy(DB::raw("concat(a.first_name, ' ',a.last_name)"));
		$data_array	= $Query->get();
        $dropdown_data	=	array();
		foreach($data_array as $k1=>$data)
		{
			$dropdown_data[$data->id]	=	$data->name;	
		}
		
		return $dropdown_data;
    }

	public function generate_csv(Request $request)
	{
		$integration = (isset($request['integration'])) ? $request['integration'] : 0;
		$s3 = Storage::disk('local');
		$csvFile = tmpfile();
		$csvPath = stream_get_meta_data($csvFile)['uri'];

		$fd = fopen($csvPath, 'w');
        if($request->bill_type == 1){
			$field_array=$this->getSageIntegrationInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration,'jugId'=>$request['jugId'],'month'=>$request['month'],'year'=>$request['year']]);
			//return response()->json($field_array);
		}else{
			//for user
			//$field_array=$this->getSageIntegrationUserInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration,'user_id'=>$request['user_id'],'month'=>$request['month'],'year'=>$request['year']]);
			$field_array=[];
			
		}
		$month = $request['month'];
		$year = $request['year'];

		//$columns = array('UMSATZ IN DM', 'STEUERSCHL','GEGENKONTO','BELEG1','BELEG2','DATUM','KONTO','KOST1','KOST2','SKONTO IN DM','BUCHUNGSTEXT','UMSATZSTEUER-ID','PROZ','UMSATZ IN EURO','SKONTO IN EURO','FREMDBELEGNR','ZUSATZART','ZUSATZINHALT','SKONTO MANUELL IN EURO','SKONTO MANUELL IN DM','SKONTO MANUELL IN FW','DIGITALER BELEG','DIGITALER BELEG ART','GESELLSCHAFTERNAME','BETEILIGTENNUMMER','IDENTIFIKATIONSNUMMER');

		$columns = array('Umsatz in Euro', utf8_decode('Steuerschlüssel'),'Gegenkonto','Beleg1','Beleg2','Datum','Konto','Kost1','Kost2','Skonto in Euro','Buchungstext','Umsatzsteuer-ID','Zusatzart','Zusatzinformation');

        fputcsv($fd, $columns);
		foreach($field_array as $f=>$value){
			if($request->bill_type == 0){
				$h_konto = $value['booking_acc_er'];
				$h_gkonto = $value['customer_account'];
				$km_konto = '4031';
				$km_gkonto = $value['customer_account'];
			}else{
				$h_konto = $value['customer_account'];
				$h_gkonto = $value['booking_acc_ar'];
				$km_konto = $value['customer_account'];
				$km_gkonto = '8031';
			}
			$freelancer_entry = (isset($value['freelancer_entry']))?$value['freelancer_entry']:0;
			$ap_year = substr($year, 2,2);
			$initials = '';
			if(isset($value['u_firstname'])){
				$u_firstname 	= trim(utf8_decode($value['u_firstname']));
				$u_lastname		= trim(utf8_decode($value['u_lastname']));
				
				$initials = strtoupper(Str::substr($u_firstname, 0, 1)).strtoupper(Str::substr($u_lastname, 0, 1));
			}
			if($freelancer_entry == 1){
				$value['invoice_months_hrs_sum'] = $value['freelancer_total'];
				$buchtext = $initials." Team ".$month.$ap_year;
				//$h_gkonto = '4010';
				$h_konto = '4010';
				$h_gkonto = $value['customer_account'];
			}else{
				if($request->bill_type == 0){
					$buchtext = $initials." ".$value['case_ref_id']." ".$month.$ap_year;
				}else{
					if(trim($initials) != ''){
						$buchtext = utf8_decode($value['invoice_last_name'])." ".$month.$ap_year." ".$initials;
					}else{
						$buchtext = utf8_decode($value['invoice_last_name'])." ".$month.$ap_year." ".$value['invoice_no'];
					}
				}
			}
			$inv_amt = explode(",",$value['invoice_months_hrs_sum']);
			//fputcsv($fd, array(0,0,$h_gkonto,$value['invoice_no'],0,$value['invoice_date'],$h_konto,0,0,0,$buchtext,0,0,$inv_amt[0],$inv_amt[1],0,0,0,0,0,0,0,0,0,0,0));

			fputcsv($fd, array($value['invoice_months_hrs_sum'],0,$h_gkonto,$value['invoice_no'],0,$value['invoice_date'],$h_konto,0,0,0,$buchtext,0,0,0));
			
			if($freelancer_entry != 1){
				$inv_amt_dist = explode(",",$value['invoice_km_dist_sum']);
				//fputcsv($fd, array(0,0,$km_gkonto,$value['invoice_no'],0,$value['invoice_date'],$km_konto,0,0,0,$buchtext,0,0,$inv_amt_dist[0],$inv_amt_dist[1],0,0,0,0,0,0,0,0,0,0,0));
				fputcsv($fd, array($value['invoice_km_dist_sum'],0,$km_gkonto,$value['invoice_no'],0,$value['invoice_date'],$km_konto,0,0,0,$buchtext,0,0,0));
			}
		}
		fclose($fd);
		$filename = "exports/exports_".time().'.csv';
		//Storage::disk('local')->put($filename, $csvPath);
		$s3->putFileAs('', $csvPath, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
	}

	public function getSageIntegrationInvoiceData($params)
	{
		$integration = $params['integration'];
        $month_id = $params['month_id'];
		$jugId = $params['jugId'];
		$month = $params['month'];
		$year = $params['year'];
		
		$Query = DB::table('stammdaten as s');
		$Query->select('s.id as case_id','s.case_name','s.asd','s.postcode', 's.km_entry', 's.co_worker_id', 's.co_worker_id2','s.case_ref_id',DB::raw("SUBSTRING_INDEX(s.case_name, ' ', -1) as case_lname"),'j.id as actual_judge','j.name', 'j.address', 'j.postcode', 'j.town', 'j.id', 'j.customer_account','j.satz', 'a.last_name', 'a.first_name',DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"),DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"),DB::raw("sum(if(REPLACE(e.hours, ',','.') > 0,e.hours,REPLACE(e.total_hours_1, ',','.'))) as month_hours"),DB::raw("sum(REPLACE(e.km, ',','.')) as month_km"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('users as a','a.id', '=', 's.social_worker_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->where('s.mod_check','=',$integration);				
		$Query->where('e.month_year','=',$month_id);	
		if ($jugId > 0){
			$Query->where('e.entry_judge','=',$jugId);
		}
		$Query->groupBy('s.id');
		$Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');		
		$Query->orderBy('s.case_name');
		$case_data	= $Query->get();
		$returnArr = null;
		if ((isset($case_data)) && (is_object($case_data)) && count($case_data) ){
            $total_Cases = count($case_data);
            for ($i=0; $i  < count($case_data); $i++){
				$case_id = $case_data[$i]->case_id;
				$case_name = $case_data[$i]->case_name;
				$betreuer = $case_data[$i]->last_name;
				$u_firstname = $case_data[$i]->first_name;
				$case_ref_id = $case_data[$i]->case_ref_id;
				$u_lastname = $betreuer;
				$month_hours = $case_data[$i]->month_hours;
				$month_km = $case_data[$i]->month_km;

				$judgeDetails = ExportFunctions::caseJudgement(["month_id" => $month_id, 'integration' => $integration, 'case_id' => $case_id,"month" => $month,"year" => $year]);
				//$km_selecttick  =  $judgeDetails['km_selecttick'];
				$mabnahme = "";
				$booking_acc_er = "";	
				$booking_acc_ar = "";
				$mabhnArr = ExportFunctions::caseMabnahmeSageXML(['case_id'=>$case_id,'month_id'=>$month_id]);
				if(isset($mabhnArr['mabnahme'])){
					$mabnahme = $mabhnArr['mabnahme'];
					$booking_acc_er = $mabhnArr['booking_acc_er'];	
					$booking_acc_ar = $mabhnArr['booking_acc_ar'];
				}
				if((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)){
					$customer_account = $judgeDetails['customer_account'];
					$actual_judge = $judgeDetails['judgeId'];	
					$j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
					$j_satz = str_replace(",", ".", $j_satz);
					$j_name = $judgeDetails['name'];
					$j_address = $judgeDetails['address'];
					$j_postcode = $judgeDetails['postcode'];
					$j_town = $judgeDetails['town'];	
				}else{
					$customer_account = $case_data[$i]->customer_account;
					$actual_judge = $case_data[$i]->actual_judge;	
					$j_satz = ((isset($case_data[$i]->satz) && $case_data[$i]->satz > 0)? $case_data[$i]->satz : 0);
					$j_satz = str_replace(",", ".", $j_satz);
					$j_name = $case_data[$i]->name;
					$j_address = $case_data[$i]->address;
					$j_postcode = $case_data[$i]->postcode;
					$j_town = $case_data[$i]->town;	
				}
				$monthly_satz = ExportFunctions::get_judge_satz(['judge_id'=>$actual_judge,'month_id'=>$month_id,'case_id'=>$case_id]);
				if(isset($monthly_satz)){
                    $j_satz = str_replace(",", ".", $monthly_satz);
                }
				$km = ExportFunctions::get_judge_km(['judge_id'=>$actual_judge,'month_id'=>$month_id,'case_id'=>$case_id]);
				if($actual_judge == '1'){
					//fetching of month hours and km based on tatig
					$special_tatig_array = ['Bï¿½rotermin', 'Hausbesuch mit Schwerpunkt Erziehungsberatung', 
					'Hausbesuch mit Schwerpunkt Grundversorgung', 
					'Hausbesuch - Sonstiges', 
					'Begleitung bei ï¿½mtergï¿½ngen/Institutionen', 
					'Begleitung bei - Sonstiges', 
					'Ressourcenerschlieï¿½ung innerhalb/auï¿½erhalb der Familie', 
					'Ressourcenerschlieï¿½ung - Soziale Integration', 
					'Ressourcenerschlieï¿½ung - Sonstiges', 
					'Freizeitangebote', 
					'Hilfeplan / Helferkonferenz', 
					'Ressourcenrschlieï¿½ung - soziale Integration',
					'Geplatzter Termin'];
					$Query = DB::table('entries as e');
					$Query->select(DB::raw("sum(REPLACE(e.total_hours_1, ',','.')) as month_hours"),DB::raw("sum(REPLACE(e.km, ',','.')) as month_km"));
					$Query->leftJoin('tatig as t','e.entry_type','=','t.id');		
					$Query->where('e.month_year','=',$month_id);	
					$Query->where('e.case_id','=',$case_id);	
					$Query->where('e.entry_judge','=',$actual_judge);
					$Query->whereRaw("( BINARY t.name in ('".implode("','",$special_tatig_array)."') or e.entry_type='-1') ");	
					$ent_data =  $Query->first();
					$month_hours = 0;	
					$month_km = 0;
					if((is_object($ent_data))){
						$month_hours = $ent_data->month_hours;	
						$month_km = $ent_data->month_km;
					}
					$handgeld =  0;
				}else{
					$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_id));
				}

				if($j_satz > 0){
					$betrag = (($month_hours)*($j_satz));
				}else{
					$betrag = $month_hours;
				}
                if($km > 0){
					$total_km =(($month_km)*($km));
				}else{
					$total_km = $km;
				}

                $retArr = InvoiceFunctions::get_invoice_entries(['integration'=>$integration,'replace_hours'=>1,'judge_id'=>$actual_judge,'month_id'=>$month_id,'case_id'=>$case_id]);
		
                if(isset($retArr['month_hours_total'])){
					$betrag = $retArr['month_hours_total'];
				}
				if(isset($retArr['month_km_total'])){
					$total_km = $retArr['month_km_total'];
				}
				if($j_satz > 0){
					$betrag = (($betrag)*($j_satz));
				}
				
				$total = (($betrag)+($total_km)+($handgeld));

				$invoice_number = InvoiceNumber::generate_invoice_number($params['month'],$params['year'],((isset($case_data[$i]))? $case_name : "" ),$case_id,1,$actual_judge,$total);

				$current_date = date("t.m.Y",strtotime ('01-'.$params['month'].'-'.$params['year']));	
				$returnArr[$case_id]['invoice_months_hrs_sum'] = number_format($betrag, 2, ',', '');
				$returnArr[$case_id]['invoice_km_dist_sum'] = number_format($total_km, 2, ',', '');
				$returnArr[$case_id]['invoice_date'] = $current_date;
				$returnArr[$case_id]['invoice_no'] = $invoice_number;
				$returnArr[$case_id]['invoice_last_name'] = $case_name;
				$returnArr[$case_id]['booking_acc_ar'] = $booking_acc_ar;
				$returnArr[$case_id]['u_firstname'] = $u_firstname;
				$returnArr[$case_id]['u_lastname'] = $u_lastname;
				$returnArr[$case_id]['booking_acc_er'] = $booking_acc_er;
				$returnArr[$case_id]['customer_account'] = $customer_account;
				$returnArr[$case_id]['case_ref_id'] = $case_ref_id;
				$returnArr[$case_id]['case_judge_id'] = $actual_judge;
			}
		}
		return $returnArr;
	}

	public function getSageIntegrationUserInvoiceData($params)
	{
		$integration = $params['integration'];
        $month_id = $params['month_id'];
		$user_id = $params['user_id'];
		$month = $params['month'];
		$year = $params['year'];
		
		$Query = DB::table('stammdaten as s');
		$Query->select('s.id as case_id','s.case_name','s.asd','s.postcode', 's.km_entry', 's.co_worker_id', 's.co_worker_id2','s.case_ref_id',DB::raw("SUBSTRING_INDEX(s.case_name, ' ', -1) as case_lname"),'j.id as actual_judge','j.name', 'j.address', 'j.postcode', 'j.town', 'j.id', 'j.customer_account','j.satz', 'a.last_name', 'a.first_name',DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"),DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"),DB::raw("sum(if(REPLACE(e.hours, ',','.') > 0,e.hours,REPLACE(e.total_hours_1, ',','.'))) as month_hours"),DB::raw("sum(REPLACE(e.km, ',','.')) as month_km"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->leftJoin('users as a','a.id', '=', 's.social_worker_id');
		$Query->leftJoin('jugendamt as j','e.entry_judge','=','j.id');
		$Query->where('s.mod_check','=',$integration);				
		$Query->where('e.month_year','=',$month_id);	
		if ($user_id > 0){
			$Query->where('e.user_id','=',$user_id);
		}
		$Query->groupBy('s.id');
		$Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');		
		$Query->orderBy('s.case_name');
		$case_data	= $Query->get();
		if ((isset($case_data)) && (is_object($case_data)) && count($case_data) ){
            $total_Cases = count($case_data);
            for ($i=0; $i  < count($case_data); $i++){
				$case_id = $case_data[$i]->case_id;
				$case_name = $case_data[$i]->case_name;
				$betreuer = $case_data[$i]->last_name;
				$u_firstname = $case_data[$i]->first_name;
				$case_ref_id = $case_data[$i]->case_ref_id;
				$u_lastname = $betreuer;
				$month_hours = $case_data[$i]->month_hours;
				$month_km = $case_data[$i]->month_km;

				$judgeDetails = ExportFunctions::caseJudgement(["month_id" => $month_id, 'integration' => $integration, 'case_id' => $case_id,"month" => $month,"year" => $year]);
				//$km_selecttick  =  $judgeDetails['km_selecttick'];
				$mabnahme = "";
				$booking_acc_er = "";	
				$booking_acc_ar = "";
				$mabhnArr = ExportFunctions::caseMabnahmeSageXML(['case_id'=>$case_id,'month_id'=>$month_id]);
				if(isset($mabhnArr['mabnahme'])){
					$mabnahme = $mabhnArr['mabnahme'];
					$booking_acc_er = $mabhnArr['booking_acc_er'];	
					$booking_acc_ar = $mabhnArr['booking_acc_ar'];
				}
				if((isset($judgeDetails['judgeId'])) && ($judgeDetails['judgeId'] > 0)){
					$customer_account = $judgeDetails['customer_account'];
					$actual_judge = $judgeDetails['judgeId'];	
					$j_satz = ((isset($judgeDetails['satz']) && $judgeDetails['satz'] > 0) ? $judgeDetails['satz'] : 0);
					$j_satz = str_replace(",", ".", $j_satz);
					$j_name = $judgeDetails['name'];
					$j_address = $judgeDetails['address'];
					$j_postcode = $judgeDetails['postcode'];
					$j_town = $judgeDetails['town'];	
				}else{
					$customer_account = $case_data[$i]->customer_account;
					$actual_judge = $case_data[$i]->actual_judge;	
					$j_satz = ((isset($case_data[$i]->satz) && $case_data[$i]->satz > 0)? $case_data[$i]->satz : 0);
					$j_satz = str_replace(",", ".", $j_satz);
					$j_name = $case_data[$i]->name;
					$j_address = $case_data[$i]->address;
					$j_postcode = $case_data[$i]->postcode;
					$j_town = $case_data[$i]->town;	
				}
				$monthly_satz = ExportFunctions::get_judge_satz(['judge_id'=>$actual_judge,'month_id'=>$month_id,'case_id'=>$case_id]);
				if(isset($monthly_satz)){
                    $j_satz = str_replace(",", ".", $monthly_satz);
                }
				$km = ExportFunctions::get_judge_km(['judge_id'=>$actual_judge,'month_id'=>$month_id,'case_id'=>$case_id]);
				if($actual_judge == '1'){
					//fetching of month hours and km based on tatig
					$special_tatig_array = ['Bï¿½rotermin', 'Hausbesuch mit Schwerpunkt Erziehungsberatung', 
					'Hausbesuch mit Schwerpunkt Grundversorgung', 
					'Hausbesuch - Sonstiges', 
					'Begleitung bei ï¿½mtergï¿½ngen/Institutionen', 
					'Begleitung bei - Sonstiges', 
					'Ressourcenerschlieï¿½ung innerhalb/auï¿½erhalb der Familie', 
					'Ressourcenerschlieï¿½ung - Soziale Integration', 
					'Ressourcenerschlieï¿½ung - Sonstiges', 
					'Freizeitangebote', 
					'Hilfeplan / Helferkonferenz', 
					'Ressourcenrschlieï¿½ung - soziale Integration',
					'Geplatzter Termin'];
					$Query = DB::table('entries as e');
					$Query->select(DB::raw("sum(REPLACE(e.total_hours_1, ',','.')) as month_hours"),DB::raw("sum(REPLACE(e.km, ',','.')) as month_km"));
					$Query->leftJoin('tatig as t','e.entry_type','=','t.id');		
					$Query->where('e.month_year','=',$month_id);	
					$Query->where('e.case_id','=',$case_id);	
					$Query->where('e.entry_judge','=',$actual_judge);
					$Query->whereRaw("( BINARY t.name in ('".implode("','",$special_tatig_array)."') or e.entry_type='-1') ");	
					$ent_data =  $Query->first();
					$month_hours = 0;	
					$month_km = 0;
					if((is_object($ent_data))){
						$month_hours = $ent_data->month_hours;	
						$month_km = $ent_data->month_km;
					}
					$handgeld =  0;
				}else{
					$handgeld = InvoiceFunctions::get_handgeld_value(array('case_id' => $case_id, 'month_id' => $month_id));
				}

				if($j_satz > 0){
					$betrag = (($month_hours)*($j_satz));
				}else{
					$betrag = $month_hours;
				}
                if($km > 0){
					$total_km =(($month_km)*($km));
				}else{
					$total_km = $km;
				}

				$total = (($betrag)+($total_km)+($handgeld));

				$invoice_number = InvoiceNumber::generate_invoice_number($params['month'],$params['year'],((isset($case_data[$i]))? $case_name : "" ),$case_id,1,$actual_judge,$total);

				$current_date = date("t.m.Y",strtotime ('01-'.$params['month'].'-'.$params['year']));	
				$returnArr[$case_id]['invoice_months_hrs_sum'] = number_format($betrag, 2, ',', '');
				$returnArr[$case_id]['invoice_km_dist_sum'] = number_format($total_km, 2, ',', '');
				$returnArr[$case_id]['invoice_date'] = $current_date;
				$returnArr[$case_id]['invoice_no'] = $invoice_number;
				$returnArr[$case_id]['invoice_last_name'] = $case_name;
				$returnArr[$case_id]['booking_acc_ar'] = $booking_acc_ar;
				$returnArr[$case_id]['u_firstname'] = $u_firstname;
				$returnArr[$case_id]['u_lastname'] = $u_lastname;
				$returnArr[$case_id]['booking_acc_er'] = $booking_acc_er;
				$returnArr[$case_id]['customer_account'] = $customer_account;
				$returnArr[$case_id]['case_ref_id'] = $case_ref_id;
				$returnArr[$case_id]['case_judge_id'] = $actual_judge;
			}
		}
		return $returnArr;
	}

	public function download_csv(Request $request)
	{
		if (!$request->file) return null;

		if(Storage::disk('local')->exists($request->file)){
			$filepath = storage_path().'/app/';
			return response()->download($filepath.$request->file)->deleteFileAfterSend(true);
		}else{
			return null;
		}
		//return Storage::download($request->file, 'csv-downloaded-'.time().'.csv')->delete($request->file);
	}

}   