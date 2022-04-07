<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\CustomClass\ExportFunctions;
use App\Models\InvoiceNumber;
use App\CustomClass\InvoiceFunctions;
use App\Exports\AgendaExport;
use Maatwebsite\Excel\Facades\Excel;


class ExportsController extends Controller
{
	public function generate_export() 
    {
		$filename = 'exports/agendaexport.xls';
        $excel =  Excel::store(new AgendaExport, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
    }
	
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
		$integration = (isset($request['integration'])) ? $request['integration'] : 0;
		$fester = (isset($request['fester'])) ? $request['fester'] : 0;
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(a.id) as id"),DB::raw("concat(a.first_name, ' ',a.last_name) as name"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->join('users as a', function($join)
        {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
			$join->orOn('a.id', '=', 'e.user_id');
        });
		$Query->where('a.fester','=',$fester);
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
			$field_array=$this->getSageInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration,'jugId'=>$request['jugId'],'month'=>$request['month'],'year'=>$request['year']]);
			//return response()->json($field_array);
		}else{
			//for user
			$field_array=$this->getSageUserInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration,'user_id'=>$request['user_id'],'month'=>$request['month'],'year'=>$request['year']]);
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

	public function freelancerlist(Request $request)
	{
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
		list($curMnt, $curYre) = explode("-", $request['month_year']);
		$field_array = AgendaExport::getSageUserInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration,'user_id'=>$request['user_id'],'month'=>$curMnt,'year'=>$curYre,'fester'=>1]);
		$user_field_array = [];
		$total_amt= 0;
		foreach($field_array as $f=>$value){
			
			$total_amt += ((float) str_replace(",",".",$value['invoice_months_hrs_sum']) + (float) str_replace(",",".",$value['invoice_km_dist_sum']));

			$user_field_array[$value['u_free_id']] = array(
				"user_name"=>$value['u_firstname']." ".$value['u_lastname'],
				"user_total"=>InvoiceFunctions::format_number($total_amt),
			);
		}
		return response()->json($user_field_array);
	}

}   