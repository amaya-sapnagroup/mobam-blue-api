<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\CustomClass\ExportFunctions;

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
		}else{

		}
		$columns = array('First Name', 'Email Address');
		$data = array(
				'First Name' => 'amaya',  
				'Email Address' => '123',    
			);

		fputcsv($fd, $columns);
		fputcsv($fd, $data);

		fclose($fd);
		$filename = "exports/exports_".time().'.csv';
		//Storage::disk('local')->put($filename, $csvPath);
		$s3->putFileAs('', $csvPath, $filename);
		return response(['message' => 'SUCCESS', 'path' => $filename ], 200);
	}

	public function getSageIntegrationInvoiceData($params)
	{
		$integration = $params['integration'];
        $month_id = $params['month_id'];`
		$jugId = $params['jugId'];
		$month = $params['month'];
		$year = $params['year'];
		
		$Query = DB::table('stammdaten as s');
		$Query->select(DB::raw("distinct(s.id) as id"),'s.case_name,s.asd,s.postcode, s.km_entry, s.co_worker_id, s.co_worker_id2,s.case_ref_id',DB::raw("SUBSTRING_INDEX(s.case_name, ' ', -1) as case_lname"),'j.id as actual_judge,j.name, j.address, j.postcode, j.town, j.id, j.customer_account,j.satz,v.name,v.booking_acc_ar,v.booking_acc_er, a.last_name, a.first_name',DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"),DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"),DB::raw("concat(a.first_name, ' ', a.surname) as asdName"));
		$Query->join('entries as e','s.id','=','e.case_id');
		$Query->join('users as a','a.id', '=', 's.social_worker_id');
		$Query->leftJoin('mab_monthly_deta as md','s.id', '=', 'md.user_id');
		$Query->leftJoin('variables as v','v.id', '=', 'md.mab');
		$Query->leftJoin('judge_monthly_deta as jd','s.id', '=', 'jd.user_id');
		$Query->leftJoin('ansprechpartner as ap','jd.judgeAsd','=','ap.id');
		$Query->leftJoin('jugendamt as j','jd.judge','=','j.id');
		$Query->where('s.mod_check','=',$integration);				
		$Query->where('e.month_year','=',$month_id);	
		$Query->groupBy('s.id');
		$Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');		
		$Query->orderBy('s.case_name');
		$case_data	= $Query->get();

		if ((isset($case_data)) && (is_object($case_data)) && count($case_data) ){

            $total_Cases = count($case_data);
            for ($i=0; $i  < count($case_data); $i++){
                
                // get Judgement for case from cached table
                $QueryJudMonth = DB::table('case_month_judge as cm');
				$QueryJudMonth->join('jugendamt as j','cm.judgement_id','=','j.id');
				$QueryJudMonth->select('j.id as jugendamt_id','j.name as jugendamt_name', 'j.address as jugendamt_address', 'j.postcode as jugendamt_postcode', 'j.town as jugendamt_town');
				if ($case_data[$i]->jugendamt_id > 0)	$QueryJudMonth->where('cm.judgement_id',$case_data[$i]->jugendamt_id);
				if ($case_data[$i]->case_id > 0 )	$QueryJudMonth->where('cm.case_id',$case_data[$i]->case_id);
				if ($month_id != '' ) $QueryJudMonth->where('cm.month_id',$month_id);
				$jud_data = $QueryJudMonth->first();
				if ((is_object($jud_data)) && ($jud_data->jugendamt_id > 0)) {
					//satz not fetched yet					
					$case_data[$i]->actual_judge 		= $jud_data->jugendamt_id;
					$case_data[$i]->jugendamt_name 		= $jud_data->jugendamt_name;
					$case_data[$i]->jugendamt_address 	= $jud_data->jugendamt_address;
					$case_data[$i]->jugendamt_postcode 	= $jud_data->jugendamt_postcode;
					$case_data[$i]->jugendamt_town 		= $jud_data->jugendamt_town;
				}
				
				$judgeDetails = ExportFunctions::caseJudgement(["month_id" => $month_id, 'integration' => $integration, 'case_id' => $case_data[$i]->case_id],"month" => $month,"year" => $year);
				$km_selecttick  =  $judgeDetails['km_selecttick'];

				if($judgeDetails['judgeId']>0){
					$customer_account = $judgeDetails['customer_account'];
					$actual_judge = $judgeDetails['judgeId'];	
					$satz = $judgeDetails['satz'];
					$satz = str_replace(",", ".", $satz);
					unset($mabhnArr);
					$mabhnArr = ExportFunctions::caseMabnahmeSageXML(['case_id'=>$case_data[$i]->case_id,'month_id'=>$month_id]);
					if($mabhnArr['mabnahme']){
						$variable 		= $mabhnArr['mabnahme'];
						$booking_acc_ar = $mabhnArr['booking_acc_ar'];
						$booking_acc_er = $mabhnArr['booking_acc_er'];
					}
					if($actual_judge=="1"){
					}else{

					}
				}else{

				}
			}
		}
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