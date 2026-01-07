<?php

namespace App\Http\Controllers;

use App\CustomClass\InvoiceFunctions;
use App\Exports\AgendaExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use ZipArchive;

class ExportsController extends Controller
{
    public function generate_export()
    {
        $filename = 'exports/agendaexport.xlsx';
        $excel = Excel::store(new AgendaExport, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function year_drop_list(Request $request)
    {
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        $user_id = (isset($request['user_id']) && $request['user_id'] > 0) ? $request['user_id'] : 0;
        $Query = DB::table('stammdaten as s');
        $Query->select(DB::raw("distinct(DATE_FORMAT(e.date, '%Y')) as year"));
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->where('s.mod_check', '=', "{$integration}");
        $Query->where('e.user_id', '>', '0');
        if ($user_id > 0) {
            $Query->where('e.user_id', '=', $user_id);
        }
        $Query->orderBy('e.date', 'desc');
        $data_array = $Query->get();
        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            if ($data->year > 0) {
                // $dropdown_data[$data->year]	=	$data->year;
                $dropdown_data[] = ['label' => $data->year, 'value' => $data->year];
            }
        }

        return $dropdown_data;
    }

    public function month_drop_list(Request $request)
    {
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        $user_id = (isset($request['user_id']) && $request['user_id'] > 0) ? $request['user_id'] : 0;
        $year = (isset($request['year']) && $request['year'] > 0) ? $request['year'] : 0;
        $Query = DB::table('stammdaten as s');
        $Query->selectRaw("DATE_FORMAT(e.date, '%c') as month, DATE_FORMAT(e.date, '%Y') as year");
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->where('s.mod_check', '=', "{$integration}");
        $Query->where('e.user_id', '>', '0');
        if ($user_id > 0) {
            $Query->where('e.user_id', '=', $user_id);
        }
        if ($year > 0) {
            $Query->whereYear('e.date', '=', $year);
        }
        $Query->orderBy('e.date', 'desc');
        $Query->groupBy('e.date');
        // $Query->havingRaw('(sum_hours_none > 0 or sum_hours > 0)');
        $data_array = $Query->distinct()->get();
        $dropdown_data = [];
        foreach ($data_array as $k => $date) {
            if ($date->month > 0 && $date->year > 0) {
                $label = __('months.format_1.'.Str::padLeft($date->month, 2, '0')).' '.$date->year;
                $tmp[$label] = ['label' => $label, 'value' => Str::padLeft($date->month, 2, '0').'-'.$date->year];
            }
        }
        if (is_array($tmp)) {
            foreach ($tmp as $k => $date) {
                $dropdown_data[] = $date;
            }
        }

        return $dropdown_data;

    }

    public function jug_drop_list(Request $request)
    {
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        $Query = DB::table('stammdaten as s');
        $Query->select(DB::raw('distinct(j.id) as id'), 'j.name', DB::raw("sum(REPLACE (e.hours, ',','.')) as sum_hours"), DB::raw("sum(REPLACE (total_hours_1, ',','.')) as sum_hours_none"));
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->join('jugendamt as j', 'e.entry_judge', '=', 'j.id');
        $Query->where('s.mod_check', '=', "{$integration}");
        $Query->where('e.month_year', '=', $request['month_year']);
        $Query->groupBy('j.id');
        $Query->havingRaw('(sum_hours_none>0 or sum_hours>0)');
        $Query->orderBy('j.name');
        $data_array = $Query->get();
        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data->id] = $data->name;
        }

        return $dropdown_data;
    }

    public function users_drop_list(Request $request)
    {
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        $fester = (isset($request['fester'])) ? $request['fester'] : 0;
        $Query = DB::table('stammdaten as s');
        $Query->select(DB::raw('distinct(a.id) as id'), DB::raw("concat(a.first_name, ' ',a.last_name,if(a.status='0',' - (Inaktiv)','')) as name"));
        $Query->join('entries as e', 's.id', '=', 'e.case_id');
        $Query->join('users as a', function ($join) {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
            $join->orOn('a.id', '=', 'e.user_id');
            // $join->where('a.mod_check', '=',"{$integration}");
        });
        if (isset($request['fester'])) {
            $Query->where('a.fester', '=', $fester);
        }
        $Query->where('s.mod_check', '=', "{$integration}");
        if (isset($request['month_year'])) {
            $Query->where('e.month_year', '=', $request['month_year']);
        }

        if ((isset($request['fester'])) && ($request['fester'] == 1)) {
            $Query2 = DB::table('freelancers  as f');
            $Query2->leftJoin('users as a', 'a.id', '=', 'f.user_id');
            $Query2->select(DB::raw('distinct(a.id) as id'), DB::raw("concat(a.first_name, ' ',a.last_name,if(a.status='0',' - (Inaktiv)','')) as name"));
            $Query2->where('a.fester', '=', $fester);
            $Query2->where('a.mod_check', '=', (($integration) ? 1 : 0));
            if (isset($request['month_year'])) {
                $Query2->where('f.month_year', '=', $request['month_year']);
            }
            $Query2->select(DB::raw('distinct(a.id) as id'), DB::raw("concat(a.first_name, ' ',a.last_name,if(a.status='0',' - (Inaktiv)','')) as name"));

            $data_array = $Query->union($Query2)->orderBy('name', 'ASC')->distinct()->get();

        } else {
            $data_array = $Query->get();
        }

        $dropdown_data = [];
        if ($data_array && (count($data_array) > 0)) {
            foreach ($data_array as $k => $user_data) {
                $dropdown_data[] = ['label' => $user_data->name, 'value' => $user_data->id];
            }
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
        if ($request->bill_type == 1) {
            $field_array = $this->getSageInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration, 'jugId' => $request['jugId'], 'month' => $request['month'], 'year' => $request['year']]) ?? [];
            // return response()->json($field_array);
        } else {
            // for user
            $field_array = $this->getSageUserInvoiceData([
                'month_id' => $request['month_year'],
                'integration' => $integration,
                'user_id' => $request['user_id'],
                'month' => $request['month'],
                'year' => $request['year'],
                'userArr' => $request['userArr'] ?? null,
            ]);
            $field_array = [];

        }
        $month = $request['month'];
        $year = $request['year'];

        // $columns = array('UMSATZ IN DM', 'STEUERSCHL','GEGENKONTO','BELEG1','BELEG2','DATUM','KONTO','KOST1','KOST2','SKONTO IN DM','BUCHUNGSTEXT','UMSATZSTEUER-ID','PROZ','UMSATZ IN EURO','SKONTO IN EURO','FREMDBELEGNR','ZUSATZART','ZUSATZINHALT','SKONTO MANUELL IN EURO','SKONTO MANUELL IN DM','SKONTO MANUELL IN FW','DIGITALER BELEG','DIGITALER BELEG ART','GESELLSCHAFTERNAME','BETEILIGTENNUMMER','IDENTIFIKATIONSNUMMER');

        $columns = ['Umsatz in Euro', utf8_decode('Steuerschlüssel'), 'Gegenkonto', 'Beleg1', 'Beleg2', 'Datum', 'Konto', 'Kost1', 'Kost2', 'Skonto in Euro', 'Buchungstext', 'Umsatzsteuer-ID', 'Zusatzart', 'Zusatzinformation'];

        fputcsv($fd, $columns);
        foreach ($field_array as $f => $value) {
            if ($request->bill_type == 0) {
                $h_konto = $value['booking_acc_er'];
                $h_gkonto = $value['customer_account'];
                $km_konto = '4031';
                $km_gkonto = $value['customer_account'];
            } else {
                $h_konto = $value['customer_account'];
                $h_gkonto = $value['booking_acc_ar'];
                $km_konto = $value['customer_account'];
                $km_gkonto = '8031';
            }
            $freelancer_entry = (isset($value['freelancer_entry'])) ? $value['freelancer_entry'] : 0;
            $ap_year = substr($year, 2, 2);
            $initials = '';
            if (isset($value['u_firstname'])) {
                $u_firstname = trim(utf8_decode($value['u_firstname']));
                $u_lastname = trim(utf8_decode($value['u_lastname']));

                $initials = strtoupper(Str::substr($u_firstname, 0, 1)).strtoupper(Str::substr($u_lastname, 0, 1));
            }
            if ($freelancer_entry == 1) {
                $value['invoice_months_hrs_sum'] = $value['freelancer_total'];
                $buchtext = $initials.' Team '.$month.$ap_year;
                // $h_gkonto = '4010';
                $h_konto = '4010';
                $h_gkonto = $value['customer_account'];
            } else {
                if ($request->bill_type == 0) {
                    $buchtext = $initials.' '.$value['case_ref_id'].' '.$month.$ap_year;
                } else {
                    if (trim($initials) != '') {
                        $buchtext = utf8_decode($value['invoice_last_name']).' '.$month.$ap_year.' '.$initials;
                    } else {
                        $buchtext = utf8_decode($value['invoice_last_name']).' '.$month.$ap_year.' '.$value['invoice_no'];
                    }
                }
            }
            $inv_amt = explode(',', $value['invoice_months_hrs_sum']);
            // fputcsv($fd, array(0,0,$h_gkonto,$value['invoice_no'],0,$value['invoice_date'],$h_konto,0,0,0,$buchtext,0,0,$inv_amt[0],$inv_amt[1],0,0,0,0,0,0,0,0,0,0,0));

            fputcsv($fd, [$value['invoice_months_hrs_sum'], 0, $h_gkonto, $value['invoice_no'], 0, $value['invoice_date'], $h_konto, 0, 0, 0, $buchtext, 0, 0, 0]);

            if ($freelancer_entry != 1) {
                $inv_amt_dist = explode(',', $value['invoice_km_dist_sum']);
                // fputcsv($fd, array(0,0,$km_gkonto,$value['invoice_no'],0,$value['invoice_date'],$km_konto,0,0,0,$buchtext,0,0,$inv_amt_dist[0],$inv_amt_dist[1],0,0,0,0,0,0,0,0,0,0,0));
                fputcsv($fd, [$value['invoice_km_dist_sum'], 0, $km_gkonto, $value['invoice_no'], 0, $value['invoice_date'], $km_konto, 0, 0, 0, $buchtext, 0, 0, 0]);
            }
        }
        fclose($fd);
        $filename = 'exports/exports_'.time().'.csv';
        // Storage::disk('local')->put($filename, $csvPath);
        $s3->putFileAs('', $csvPath, $filename);

        return response(['message' => 'SUCCESS', 'path' => $filename], 200);
    }

    public function download_file(Request $request)
    {
        if (! $request->file) {
            return null;
        }

        if (Storage::disk('local')->exists($request->file)) {
            $path = Storage::disk('local')->path($request->file);

            return response()->download($path)->deleteFileAfterSend(true);
        }

        // Fallback for legacy files stored directly in storage/app
        $legacyPath = storage_path('app/'.$request->file);
        if (file_exists($legacyPath)) {
            return response()->download($legacyPath)->deleteFileAfterSend(true);
        }

        return null;
    }

    public function freelancerlist(Request $request)
    {
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        [$curMnt, $curYre] = explode('-', $request['month_year']);
        $field_array = AgendaExport::getSageUserInvoiceData([
            'month_id' => $request['month_year'],
            'integration' => $integration,
            'user_id' => $request['user_id'],
            'month' => $curMnt,
            'year' => $curYre,
            'fester' => 1,
            'userArr' => $request['userArr'] ?? null,
        ]) ?? [];
        // Log::info("==total_amt==".print_r($field_array,1));
        /*$user_field_array = [];
        $total_amt= 0;
        foreach($field_array as $f=>$value){

            if (!array_key_exists($value['u_free_id'], $user_field_array)) {
                $total_amt= 0;
            }
            $freelancer_entry = (isset($value['freelancer_entry']))?$value['freelancer_entry']:0;

            if($freelancer_entry == 1){
                $total_amt += ((float) str_replace(",",".",$value['freelancer_total']));
            }else{
                $total_amt += ((float) str_replace(",",".",$value['invoice_months_hrs_sum']) + (float) str_replace(",",".",$value['invoice_km_dist_sum']));

                if($value['u_free_id'] === 115){
                    Log::info(str_replace(",",".",$value['invoice_months_hrs_sum']));
                    Log::info(str_replace(",",".",$value['invoice_km_dist_sum']));
                    Log::info("==total_amt==".$total_amt);
                }
            }

            $user_field_array[$value['u_free_id']] = array(
                "user_name"=>$value['u_firstname']." ".$value['u_lastname'],
                "user_total"=>InvoiceFunctions::format_number($total_amt),
                "user_free_id"=>$value['u_free_id']
            );
        }*/

        $grouped = [];
        foreach ($field_array as $row) {
            $uid = $row['u_free_id'];

            if (! isset($grouped[$uid])) {
                $grouped[$uid] = [
                    'user_name' => $row['u_firstname'].' '.$row['u_lastname'],
                    'user_total' => 0,
                    'user_free_id' => $uid,
                ];
            }

            $freelancer_entry = (isset($row['freelancer_entry'])) ? $row['freelancer_entry'] : 0;

            if ($freelancer_entry == 1) {
                $grouped[$uid]['user_total'] += (float) str_replace(',', '.', $row['freelancer_total']);
            } else {
                $sum = (float) str_replace(',', '.', $row['invoice_months_hrs_sum']) +
                    (float) str_replace(',', '.', $row['invoice_km_dist_sum']);
                $grouped[$uid]['user_total'] += $sum;
            }
        }
        // Optionally format for output:
        foreach ($grouped as &$user) {
            $user['user_total'] = InvoiceFunctions::format_number($user['user_total']);
        }
        $keys = array_column($grouped, 'user_name');
        array_multisort($keys, SORT_ASC, $grouped);

        return response()->json($grouped);
    }

    public function generateXML(Request $request)
    {

        $filename = 'exports/Freie-Mitarbeiter-Ueberweisungen.xml';
        $integration = (isset($request['integration'])) ? $request['integration'] : 0;
        [$curMnt, $curYre] = explode('-', $request['month_year']);
        $field_array = AgendaExport::getSageUserInvoiceData(['month_id' => $request['month_year'], 'integration' => $integration, 'user_id' => $request['user_id'], 'month' => $curMnt, 'year' => $curYre, 'fester' => 1, 'userArr' => $request['userArr']]) ?? [];
        // $keys = array_column($field_array, 'u_firstname');
        // array_multisort($keys, SORT_ASC, $field_array);
        $controlSum = 0;
        $totTransactions = 0;
        foreach ($field_array as $f => $value) {

            $freelancer_entry = (isset($value['freelancer_entry'])) ? $value['freelancer_entry'] : 0;

            if ($freelancer_entry == 1) {
                $controlSum += ((float) str_replace(',', '.', $value['freelancer_total']));
            } else {
                $controlSum += ((float) str_replace(',', '.', $value['invoice_months_hrs_sum']) + (float) str_replace(',', '.', $value['invoice_km_dist_sum']));
            }
            $totTransactions += 1;
        }

        // $amt_formatted = InvoiceFunctions::format_number($controlSum);
        $amt_formatted = $controlSum;

        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml_main = $xml->createElement('Document');
        $xml_main->setAttribute('xmlns', 'urn:iso:std:iso:20022:tech:xsd:pain.001.003.03');
        $xml_main->setAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml_main->setAttribute('xsi:schemaLocation', 'urn:iso:std:iso:20022:tech:xsd:pain.001.003.03 pain.001.003.03.xsd');

        $xml_main1 = $xml->createElement('CstmrCdtTrfInitn');
        $xml_main->appendChild($xml_main1);

        $xml_main2 = $xml->createElement('GrpHdr');
        $xml_main1->appendChild($xml_main2);

        $xml_main3 = $xml->createElement('MsgId');
        $xml_main3->appendChild($xml->createTextNode(time()));
        $xml_main2->appendChild($xml_main3);

        $startDateText = Carbon::now();

        $xml_main4 = $xml->createElement('CreDtTm');
        $xml_main4->appendChild($xml->createTextNode($startDateText->format('Y-m-d\TH:i:s\Z')));
        $xml_main2->appendChild($xml_main4);

        $xml_main5 = $xml->createElement('NbOfTxs');
        $xml_main5->appendChild($xml->createTextNode($totTransactions));
        $xml_main2->appendChild($xml_main5);

        $xml_main6 = $xml->createElement('CtrlSum');
        $xml_main6->appendChild($xml->createTextNode($amt_formatted));
        // $xml_main6->appendChild($xml->createTextNode( $controlSum ));
        $xml_main2->appendChild($xml_main6);

        $xml_main6 = $xml->createElement('InitgPty');
        $xml_main2->appendChild($xml_main6);

        $xml_main7 = $xml->createElement('Nm');
        $xml_main7->appendChild($xml->createTextNode('MOBAM MOBILE BETREU.'));
        $xml_main6->appendChild($xml_main7);

        $xml_main8 = $xml->createElement('PmtInf');
        $xml_main1->appendChild($xml_main8);

        $xml_main9 = $xml->createElement('PmtInfId');
        $xml_main9->appendChild($xml->createTextNode('609180502'));
        $xml_main8->appendChild($xml_main9);

        $xml_main10 = $xml->createElement('PmtMtd');
        $xml_main10->appendChild($xml->createTextNode('TRF'));
        $xml_main8->appendChild($xml_main10);

        // $xml_main11 = $xml->createElement( "PmtMtd" );
        // $xml_main11->appendChild($xml->createTextNode( "TRF" ));
        // $xml_main8->appendChild($xml_main11);

        $xml_main12 = $xml->createElement('BtchBookg');
        $xml_main12->appendChild($xml->createTextNode('true'));
        $xml_main8->appendChild($xml_main12);

        $xml_main13 = $xml->createElement('NbOfTxs');
        $xml_main13->appendChild($xml->createTextNode($totTransactions));
        $xml_main8->appendChild($xml_main13);

        $xml_main14 = $xml->createElement('CtrlSum');
        $xml_main14->appendChild($xml->createTextNode($amt_formatted));
        $xml_main8->appendChild($xml_main14);

        $xml_main15 = $xml->createElement('PmtTpInf');
        $xml_main8->appendChild($xml_main15);

        $xml_main16 = $xml->createElement('InstrPrty');
        $xml_main16->appendChild($xml->createTextNode('NORM'));
        $xml_main15->appendChild($xml_main16);

        $xml_main17 = $xml->createElement('SvcLvl');
        $xml_main15->appendChild($xml_main17);

        $xml_main18 = $xml->createElement('Cd');
        $xml_main18->appendChild($xml->createTextNode('SEPA'));
        $xml_main17->appendChild($xml_main18);

        $xml_main19 = $xml->createElement('ReqdExctnDt');
        $xml_main19->appendChild($xml->createTextNode('1999-01-01'));
        $xml_main8->appendChild($xml_main19);

        $xml_main20 = $xml->createElement('Dbtr');
        $xml_main8->appendChild($xml_main20);

        $xml_main21 = $xml->createElement('Nm');
        $xml_main21->appendChild($xml->createTextNode('MOBAM MOBILE BETREU.'));
        $xml_main20->appendChild($xml_main21);

        $xml_main22 = $xml->createElement('PstlAdr');
        $xml_main20->appendChild($xml_main22);

        $xml_main23 = $xml->createElement('AdrLine');
        $xml_main23->appendChild($xml->createTextNode('BAMBERGER STR 8'));
        $xml_main22->appendChild($xml_main23);

        $xml_main24 = $xml->createElement('AdrLine');
        $xml_main24->appendChild($xml->createTextNode('BAMBERG 96049'));
        $xml_main22->appendChild($xml_main24);

        $xml_main25 = $xml->createElement('DbtrAcct');
        $xml_main8->appendChild($xml_main25);

        $xml_main26 = $xml->createElement('Id');
        $xml_main25->appendChild($xml_main26);

        $xml_main27 = $xml->createElement('IBAN');
        $xml_main27->appendChild($xml->createTextNode('DE92773200720329842150'));
        $xml_main26->appendChild($xml_main27);

        $xml_main28 = $xml->createElement('DbtrAgt');
        $xml_main8->appendChild($xml_main28);

        $xml_main29 = $xml->createElement('FinInstnId');
        $xml_main28->appendChild($xml_main29);

        $xml_main30 = $xml->createElement('BIC');
        $xml_main30->appendChild($xml->createTextNode('HYVEDEMM412'));
        $xml_main29->appendChild($xml_main30);
        $controlSum = 0;
        // Log::info($field_array);
        // 45Log::info(print_r($field_array,1));
        foreach ($field_array as $f => $value) {

            $freelancer_entry = (isset($value['freelancer_entry'])) ? $value['freelancer_entry'] : 0;
            $freelancer_team_entry = (isset($value['freelancer_team_entry'])) ? $value['freelancer_team_entry'] : 0;

            if ($freelancer_entry == 1) {
                $controlSum = (float) str_replace(',', '.', $value['freelancer_total']);
                $case_ref = 'Verwendung: Team '.$curMnt.$curYre.' '.$value['invoice_no'];
            } elseif ($freelancer_team_entry == 1) {
                $controlSum = ((float) str_replace(',', '.', $value['invoice_months_hrs_sum']));
                $case_ref = 'Verwendung: Team '.$curMnt.$curYre.' '.$value['invoice_no'];
            } else {
                $controlSum = ((float) str_replace(',', '.', $value['invoice_months_hrs_sum']) + (float) str_replace(',', '.', $value['invoice_km_dist_sum']));
                $case_ref = 'Verwendung: '.$value['case_ref_id'].' '.$curMnt.$curYre.' '.$value['invoice_no'];
            }

            if ($controlSum != 0) {
                // $amt_f = InvoiceFunctions::format_number($controlSum);
                $amt_f = $controlSum;
                $xml_main31 = $xml->createElement('CdtTrfTxInf');
                $xml_main8->appendChild($xml_main31);

                $xml_main32 = $xml->createElement('PmtId');
                $xml_main31->appendChild($xml_main32);

                $xml_main33 = $xml->createElement('EndToEndId');
                $xml_main33->appendChild($xml->createTextNode('NOTPROVIDED'));
                $xml_main32->appendChild($xml_main33);

                $xml_main34 = $xml->createElement('Amt');
                $xml_main31->appendChild($xml_main34);

                $xml_main35 = $xml->createElement('InstdAmt');
                $xml_main35->setAttribute('Ccy', 'EUR');
                $xml_main35->appendChild($xml->createTextNode($amt_f));
                $xml_main34->appendChild($xml_main35);

                $xml_main36 = $xml->createElement('CdtrAgt');
                $xml_main31->appendChild($xml_main36);

                $xml_main37 = $xml->createElement('FinInstnId');
                $xml_main36->appendChild($xml_main37);

                $xml_main38 = $xml->createElement('BIC');
                $xml_main38->appendChild($xml->createTextNode($value['bic']));
                $xml_main37->appendChild($xml_main38);

                $xml_main39 = $xml->createElement('Cdtr');
                $xml_main31->appendChild($xml_main39);

                $xml_main40 = $xml->createElement('Nm');
                $xml_main40->appendChild($xml->createTextNode($value['u_firstname'].' '.$value['u_lastname']));
                $xml_main39->appendChild($xml_main40);

                $xml_main41 = $xml->createElement('CdtrAcct');
                $xml_main31->appendChild($xml_main41);

                $xml_main42 = $xml->createElement('Id');
                $xml_main41->appendChild($xml_main42);

                $xml_main43 = $xml->createElement('IBAN');
                $xml_main43->appendChild($xml->createTextNode($value['iban']));
                $xml_main42->appendChild($xml_main43);

                $xml_main44 = $xml->createElement('RmtInf');
                $xml_main31->appendChild($xml_main44);

                $xml_main45 = $xml->createElement('Ustrd');
                $xml_main45->appendChild($xml->createTextNode($case_ref));
                $xml_main44->appendChild($xml_main45);
            }
        }
        $xml->appendChild($xml_main);

        $xmlContent = $xml->saveXML();
        Storage::disk('local')->put($filename, $xmlContent);

        $zip = new ZipArchive;
        $zipFileName = 'XML-Export.zip';
        $fullZipPath = Storage::disk('local')->path($zipFileName);
        $fullXmlPath = Storage::disk('local')->path($filename);

        if ($zip->open($fullZipPath, ZipArchive::CREATE) === true) {
            $zip->addFile($fullXmlPath, basename($fullXmlPath));
            $zip->close();
        }

        return response(['message' => 'SUCCESS', 'path' => $zipFileName], 200);
    }
}
