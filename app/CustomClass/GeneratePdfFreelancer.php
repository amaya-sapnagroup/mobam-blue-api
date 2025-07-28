<?php

namespace App\CustomClass;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use App\CustomClass\InvoiceFunctions;
use App\CustomClass\GeneratePdf;
use Illuminate\Support\Facades\Log;

class GeneratePdfFreelancer extends GeneratePdf
{
    
    public function __construct($orientation='P',$unit='mm', $page_type="A4") 
    {
        parent::__construct($orientation, $unit, $page_type);
    }

   function printData($params)
   {
        $check_month = date("Y-m-t", mktime(0,0,0,9,30, 2009));
        $check_month_with = date("Y-m-t", mktime(0,0,0,$params['month'],1, $params['year']));

        $this->SetXY($this->x, $this->y +1);
        $this->setStyle("black", "white", '', 9,'');
        $this->printSmallBoxes(utf8_decode($params['case_data']->freelancer_name), $this->x+120, $this->y, 70, "L", 0);
        $this->printSmallBoxes(utf8_decode($params['case_data']->freelancer_address), $this->x+120, $this->y, 70, "L", 0);
        $this->printSmallBoxes(utf8_decode($params['case_data']->freelancer_postcode.(($params['case_data']->freelancer_town != '') ? " ".$params['case_data']->freelancer_town : '')), $this->x+120, $this->y, 70, "L", 0);

        $this->printSmallBoxes(utf8_decode(__('company_address.address_4.line_1')."\n".__('company_address.address_4.line_2')."\n".__('company_address.address_4.line_3')), $this->x, $this->y+1, 150, "L", 0);
        
        // print invoice number
        if ($params['year'] >= 2025){
            $this->setStyle("black", "white", '', 9);                    
            $this->printSmallBoxes("Rechnungsnummer: ".$params['case_data']->invoice_number, $this->x, $this->y + 20, 80, "L", 0);

            $this->setStyle("black", "white", '', 9,'B');
            $this->printSmallBoxes(utf8_decode("Abrechnung ".$params['case_data']->variable_name), $this->x, $this->y, 180, "L", 0);
        }else{
            $this->setStyle("black", "white", '', 9,'B');
            $this->printSmallBoxes(utf8_decode("Abrechnung ".$params['case_data']->variable_name), $this->x, $this->y+20, 180, "L", 0);
        }

       

        $this->setStyle("black", "white", '', 9,'');
        $this->SetTableBorder(false);
        $this->SetWidths(array( 120,5,55));
        $this->SetAligns(array('R','C','L'));   
        $this->setStyle("black", "white", '', 9,'');
        $this->SetXY($this->x, $this->y+10);
        $this->Row(array("Betreuter:"," ",$params['case_data']->case_ref_id));
        $this->SetXY($this->x, $this->y);
        $this->Row(array("Wohnort:"," ",utf8_decode($params['case_data']->postcode)));          
        $this->SetXY($this->x, $this->y);
        $this->Row(array("Abrechnungszeitraum:"," ",utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0"))." ".$params['year'])));          
        if ( (isset($params['case_data']->invoice_show_start_date)) && ($params['case_data']->invoice_show_start_date == 1)){
            $this->SetXY($this->x, $this->y);
            $this->Row(array("Beginn:"," ", date('d.m.Y', strtotime($params['case_data']->start_date)) ));          
        }

        $this->SetTableBorder(false);
        $this->SetWidths(array( 40,45,75,20));
        $this->SetAligns(array('C','C','C','R'));   
        $this->setStyle("black", "white", '', 9,'B');
        $this->SetXY($this->x, $this->y+10);
        $this->Row(array("Betreuungszeit","Fachleistungsstundensatz","Gegenstand der Betreuung","Betrag"), array('T','T','T',"T"));
        $this->setStyle("black", "white", '', 9,'');
        
        // In the case of freelancers, the non-billable hours also get added to invoice as this Mobam pays to the freelancer.
        // When the youth office invoice is created the non-billable hours and kms are not included in the invoice.
        $month_hours_total = $params['case_data']->entries['month_hours_total'] + $params['case_data']->entries['month_hours_non_total'];
        $live_dt =  env("APP_GO_LIVE_MONTH");
        $total = 0;
        
        if (  ($live_dt != '') && (  strtotime(date("Y-m-d")) >= strtotime($live_dt) ) && (is_array($params['case_data']->entries['invoice_table_1_hours'])) && (count($params['case_data']->entries['invoice_table_1_hours']) > 0) ) {
            // in new invoices there could be multiple rates in given month
            $month_addi_percent = isset($params['case_data']->entries['month_addi_percent']) ? $params['case_data']->entries['month_addi_percent'] : 0;
                foreach ($params['case_data']->entries['invoice_table_1_hours'] as $k=>$v){
                    $v = (($v) + ($month_addi_percent));

                     // lets add hrs + nonhrs                     
                     if ((isset($params['case_data']->entries['invoice_table_1_hours_non'][$k])) && ($params['case_data']->entries['invoice_table_1_hours_non'][$k] > 0)) {
                         $v += $params['case_data']->entries['invoice_table_1_hours_non'][$k];
                     }

                    // if both hour value and rate value are 0 then we skip showing in table
                    if (( (float) $v == 0 ) && ( (float) $k == 0 )){
                        continue;
                    }
                    $invoice_amount_row = 0;
                    $invoice_amount_row = ((($v) *   (float) str_replace("'","",$k)) + ($month_addi_percent));
                    $this->Row(array($this->format_number($v), $this->format_number( (float) str_replace("'","",$k))." ".$this->euro_sign(),utf8_decode("Honararstunden innerhalb und außerhalb"), $this->format_number($invoice_amount_row)." ".$this->euro_sign()    ));
                    //Log::info($invoice_amount_row);
                    $total += $invoice_amount_row;
                    //Log::info($total);
                    
                }
                
        }else{
            $total = $month_hours_total * $params['case_data']->hourly_rate['rate'];
            $this->Row(array($this->format_number($month_hours_total), $this->format_number($params['case_data']->hourly_rate['rate'])." ".$this->euro_sign() ,utf8_decode("Honararstunden innerhalb und außerhalb"), $this->format_number( $total)." ".$this->euro_sign() ) , array('TL','T','T',"TR"));
        }

        if (($live_dt != '') && (  strtotime(date("Y-m-d")) >= strtotime($live_dt) ) && (is_array($params['case_data']->entries['invoice_table_1_kms'])) && (count($params['case_data']->entries['invoice_table_1_kms']) > 0) && ($params['case_data']->show_in_km_entry == 1) ) {
            // in new invoices there could be multiple rates in given month
            $tot_km = $params['case_data']->entries['month_km_total'] + $params['case_data']->entries['month_km_non_total'];
            //$tot_km = $params['case_data']->entries['month_km_total'];
            foreach ($params['case_data']->entries['invoice_table_1_kms'] as $k=>$v){

                // if both hour value and rate value are 0 then we skip showing in table
                if (( (float) $v == 0 ) && ( (float) $k == 0 )){
                    continue;
                }
                $invoice_amount_row_km = 0;
                $invoice_amount_row_km = $v *   (float) str_replace("'","",$k);
                $this->Row(array($this->format_number($v),$this->format_number( (float) str_replace("'","",$k))." ".$this->euro_sign(),"Kilometergeld", ((isset($invoice_amount_row_km)) ?  $this->format_number($invoice_amount_row_km)  : "0")." ".$this->euro_sign() ) );
                $total += $invoice_amount_row_km;
            }
            
        }else if ($params['case_data']->show_in_km_entry == 1)  {
            $tot_km = $params['case_data']->entries['month_km_total'] + $params['case_data']->entries['month_km_non_total'];
            //$tot_km = $params['case_data']->entries['month_km_total'];
            $this->Row(array($this->format_number($tot_km ), $this->format_number($params['case_data']->case_km_charge)." ".$this->euro_sign() ,"Kilometergeld", $this->format_number($tot_km * $params['case_data']->case_km_charge)." ".$this->euro_sign() ) , array('L','','',"R"));
            $total += $tot_km * $params['case_data']->case_km_charge;
        }
        
        if ($params['case_data']->handgeld)  {
            $this->Row(array("", "" ,"Handgeld", $this->format_number($params['case_data']->handgeld)." ".$this->euro_sign() ) , array('L','','',"R"));
            $total += $params['case_data']->handgeld;
        }

        $this->Row(array("","","",""), array('T','T','T',"T"));

        $this->SetXY($this->x, $this->y+10);
        $this->SetTableBorder(false);
        $this->SetWidths(array( (40+45),75,20));
        $this->SetAligns(array('L','C','R'));   
        $this->Row(array("Gesamtbetreuungsaufwand","",$this->format_number($total)." ".$this->euro_sign()), array('TB','TB',"TB"));
        
        // Page 2
        $this->AddPage();
       // $this->fpdf->SetTopMargin(5);
        $this->setStyle("black", "white", '', 9,'B');
        $this->printSmallBoxes(utf8_decode("Anlage zur Abrechnung Betreuung SPFH / EB"), $this->x, $this->y, 180, "L", 0);
        $this->setStyle("black", "white", '', 9,'');
        $this->printSmallBoxes(utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0"))." ".$params['year'])." ".$params['case_data']->case_ref_id, $this->x, $this->y, 180, "L", 0);

        $this->setStyle("black", "white", '', 9,'B');
        $this->printSmallBoxes(utf8_decode("Abrechenbare/Nicht abrechenbare Arbeitseinsätze innerhalb und außerhalb der Familie"), $this->x, $this->y+5, 180, "L", 0);


        $this->SetTableBorder(true);
        $this->SetWidths(array( 25,80,30,45));
        $this->SetAligns(array('L','L','C','C'));   
        $this->setStyle("black", "white", '', 9,'B');
        $this->SetXY($this->x, $this->y+5);
        $this->Row(array("Datum", utf8_decode("Tätigkeit"), "Stundenzahl (h)" , "gefahrene Kilometer (km)"));
        if ((isset($params['case_data']->entries))  && (count($params['case_data']->entries['entry_array']))){
            $this->setStyle("black", "white", '', 9,'');
            foreach ($params['case_data']->entries['entry_array'] as $key=>$entry_values){
                //$this->Row(array($entry_values['date'], utf8_decode($entry_values['entry_name']), $this->format_number(($entry_values['hours'] + $entry_values['hours_non']))." @ " .$this->format_number($entry_values['entry_hourly_rate'])." ".$this->euro_sign() , $this->format_number($entry_values['km'] + $entry_values['km_non'])." @ " .$this->format_number($entry_values['entry_km_charge'])." ".$this->euro_sign()));

                $this->Row(array($entry_values['date'], utf8_decode($entry_values['entry_name']), $this->format_number(($entry_values['hours'] + $entry_values['hours_non'])) , $this->format_number($entry_values['km'] + $entry_values['km_non'])));
            }
            $this->SetTableBorder(false);
            $this->SetWidths(array( 25,80,30,45));
            $this->SetAligns(array('L','L','C','C'));   
            $this->setStyle("black", "white", '', 9,'B');
            $this->Row(array("Summe", "", $this->format_number($month_hours_total) , (($params['case_data']->show_in_km_entry == 1) ? $this->format_number($tot_km) : 0)), array('LB','B','LB','LBR') );
        }
        
        $this->SetTableBorder(false);
        $this->SetXY($this->x, $this->y+10);
        $this->SetWidths(array( (25+80),30,45));
        $this->SetAligns(array('C','L','C'));   
        $this->setStyle("black", "white", '', 9,'B');
        if($check_month_with < $check_month){
            $this->Row(array("Honorarstunden Gesamt","",$this->format_number($month_hours_total) ),array('T','T','T'));
            $this->Row(array("gefahrene Kilometer Gesamt","",$this->format_number($tot_km)),array('T','T','T'));
            
        }else{
            $this->Row(array("Abrechenbare Stunden","",$this->format_number($params['case_data']->entries['month_hours_total'])) ,array('T','T','T'));
            $this->Row(array("Nicht abrechenbare Stunden","",$this->format_number($params['case_data']->entries['month_hours_non_total'])),array('T','T','T'));
            $this->Row(array("Gesamtstunden","",$this->format_number($month_hours_total)),array('T','T','T'));
            $this->Row(array("gefahrene Kilometer Gesamt","",$this->format_number($tot_km)),array('TB','TB','TB'));
            
        }
        

   }

   function printEntries($params)
   {
        if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){

            $this->SetXY($this->x, $this->y +1);
            $this->setStyle("black", "white", '', 9,'');
            $this->printSmallBoxes(utf8_decode($params['case_data']->freelancer_name), $this->x+120, $this->y, 70, "L", 0);
            $this->printSmallBoxes(utf8_decode($params['case_data']->freelancer_address), $this->x+120, $this->y, 70, "L", 0);
            $this->printSmallBoxes(utf8_decode($params['case_data']->freelancer_postcode.(($params['case_data']->freelancer_town != '') ? " ".$params['case_data']->freelancer_town : '')), $this->x+120, $this->y, 70, "L", 0);

            $this->printSmallBoxes(utf8_decode(__('company_address.address_4.line_1')."\n".__('company_address.address_4.line_2')."\n".__('company_address.address_4.line_3')), $this->x, $this->y+1, 150, "L", 0);
            
            if($params['entries']['invoice_number'] !== ''){
                $this->setStyle("black", "white", '', 9);                    
                $this->printSmallBoxes("Rechnungsnummer: ".$params['entries']['invoice_number'], $this->x, $this->y+10, 80, "L", 0);
                $this->setStyle("black", "white", '', 9,'B');
                $this->printSmallBoxes(utf8_decode("Abrechung Teamsitzung/en ".__('months.format_1.'.Str::padLeft($params['month'], 2,"0"))." ".$params['year']), $this->x, $this->y, 150, "L", 0);
            }else{
                $this->setStyle("black", "white", '', 9,'B');
                $this->printSmallBoxes(utf8_decode("Abrechung Teamsitzung/en ".__('months.format_1.'.Str::padLeft($params['month'], 2,"0"))." ".$params['year']), $this->x, $this->y+15, 150, "L", 0);
            }
           


            $this->SetTableBorder(true);
            $this->SetWidths(array( 25,80,20,30,25));
            $this->SetAligns(array('L','L','C','C','C'));   
            $this->setStyle("black", "white", '', 9,'B');
            $this->SetXY($this->x, $this->y+5);
            $this->Row(array("Datum", utf8_decode("Art der Teamsitzung"), "Stunden" , "Stundensatz" , "Gesamt"));
            
            $this->setStyle("black", "white", '', 9,'');
            $total = 0;

            if (isset($params['entries']['entry_array'])){
                foreach ($params['entries']['entry_array'] as $key=>$entry_values){
                
                    $this->Row(array($entry_values['date'], utf8_decode($entry_values['free_name']), $this->format_number($entry_values['hours']) , $this->format_number($entry_values['satz']) ." ".$this->euro_sign(), $this->format_number($entry_values['hours'] * $entry_values['satz'])." ".$this->euro_sign() ));
                    $total += $entry_values['hours'] * $entry_values['satz'];
                }
                $this->SetTableBorder(true);
                $this->setStyle("black", "white", '', 9,'B');
                $this->SetAligns(array('L','C','C','C'));   
                $this->SetWidths(array( (25+80),20,30,25));
                $this->Row(array("Summe", $this->format_number($params['entries']['month_hours_total']) , "" , $this->format_number($total)." ".$this->euro_sign()));
                
            }
            

        }
   }

    

}

?>