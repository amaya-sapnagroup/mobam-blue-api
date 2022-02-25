<?php

namespace App\CustomClass;

use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Log;

class ExportFunctions
{
    static function caseJudgement($params){

		$edDate = date("Y-m-d", mktime(0, 0, 0, $params['month'], date("t", mktime(0, 0, 0, $params['month'], 1, $params['year'])), $params['year']));
        $case_id = $params['case_id'];
        $month_id = $params['month_id'];
        $judgeDetails = null;

		if ($params['integration'] == 1){
	
            $Query = DB::table('jugendamt as j');
			$Query->join('judge_monthly_deta as m','m.judge','=','j.id');
			$Query->leftJoin('ansprechpartner as a','m.judgeAsd','=','a.id');
			$Query->select('j.id as judgeId, j.name, j.address, j.postcode, j.town,
            j.tel_office, j.fax, satz, j.km_judge, j.name1, j.customer_account, j.km_selecttick, m.judgeAsd, concat(a.first_name, ' ', a.surname) as asdName, DATE_FORMAT(m.date_from, "%d.%m.%Y") as from_date_1');
			$Query->where("m.user_id",$case_id);
			$Query->where("m.date_from","<=",$edDate);
			$Query->orderBy("m.date_from","DESC");
			$judge_data =  $Query->first();
            if ((is_object($judge_data)) && ($judge_data->judgeId > 0)){
                $satzValue = $judge_data->satz;
                $monthly_satz = $this->get_judge_satz(['judge_id'=>$judge_data->judgeId,'month_id'=>$month_id,'case_id'=>$case_id]);
                
                if($monthly_satz){
                    $satzValue = $monthly_satz;
                }
                $judgeMonthArr = $this->get_judge_km_select(["month_id" => $month_id,'judgeId' => $judge_data->judgeId]);
                if(is_object($judgeMonthArr)){
                    $judgeDetails['km_selecttick'] = $judgeMonthArr->kmselect;
                }else{
                    $judgeDetails['km_selecttick'] = $judge_data->km_selecttick;
                }
                $judgeDetails['judgeId'] = $judge_data->judgeId;	
                $judgeDetails['name'] = $judge_data->name;
                $judgeDetails['address'] = $judge_data->address;	
                $judgeDetails['postcode'] = $judge_data->postcode;	
                $judgeDetails['town'] = $judge_data->town;	
                $judgeDetails['tel_office'] = $judge_data->tel_office;	
                $judgeDetails['fax'] = $judge_data->fax;	
                $judgeDetails['satz'] = $satzValue;	
                $judgeDetails['km_judge'] = $judge_data->km_judge;	
                $judgeDetails['name1'] = $judge_data->name1;	
                $judgeDetails['asdName'] = $judge_data->asdName;	
                $judgeDetails['judgeAsd'] = $judge_data->judgeAsd;	
                $judgeDetails['from_date_1'] = $judge_data->from_date_1;	
                $judgeDetails['customer_account'] = $judge_data->customer_account;	
            }
            return $judgeDetails;
		}else{
			
		}
		return null;
	}

    static function get_judge_km_select($params){
		$Query = DB::table('monthy_judge_kmselect')->where('judgeId',$params['judgeId'])->where('month_id',$params['month_id']);
		$Query->select('kmselect');
		$monthly_judge_km = $Query->first();
		return $monthly_judge_km;
	}

    static function get_judge_satz($params){
	
        list($curMnt, $curYre) = explode("-", $month_id);	
        $edDate = date("Y-m-d", mktime(0, 0, 0, $curMnt, date("t", mktime(0, 0, 0, $curMnt, 1, $curYre)), $curYre));
        $applyRaates = 0;
    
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
            $Query->where('month_id',$params['month']."-".$params['year']);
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
        $Query->select('v.name, v.booking_acc_er, v.booking_acc_ar');
        $variableData = $Query->first();
        if ($variableData && ($variableData->name)){
            $returnArr['mabnahme']			=  $variableData->name;
            $returnArr['booking_acc_er']	=  $variableData->booking_acc_er;
            $returnArr['booking_acc_ar']	=  $variableData->booking_acc_ar;
        }
        return $returnArr;
    }
}

?>