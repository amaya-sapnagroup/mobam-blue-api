<?php

namespace App\CustomClass;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\AdminHelper;
use Illuminate\Support\Str;
use App\CustomClass\GeneratePdf;

class GenerateMISPdfFreelancer extends GeneratePdf
{
    
    public function __construct($orientation='P',$unit='mm', $page_type="A4") 
    {
        parent::__construct($orientation, $unit, $page_type);
    }

    function top_header_type1($params)
    {
        $this->setStyle("black", "white", '', 9, 'BI');
        if ($this->show_logo) {
            $image_name = AdminHelper::public_path()."/images/mobam_logo.jpg";               
            $this->Image($image_name, $this->x+123, $this->y, 35, 44, 'jpg', '');
        }
        
        // Set company address
        $this->setStyle("black", "white", '', 7);
        $this->printSmallBoxes(__('company_address.address_1.line_1'), $this->x+123, $this->GetY()+45, 50, "L", 0);
        $this->printSmallBoxes(utf8_decode(__('company_address.address_1.line_2')), $this->x+123, $this->GetY()+2, 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.line_3'), $this->x+123, $this->GetY(), 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.line_4'), $this->x+123, $this->GetY()+3, 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.line_5'), $this->x+123, $this->GetY(), 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.tel'), $this->x+123, $this->GetY()+3, 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.fax'), $this->x+123, $this->GetY(), 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.email'), $this->x+123, $this->GetY(), 50, "L", 0,false,3);	


    }

   function printData($params)
   {
       
        $this->top_header_type1($params);

        $this->SetXY($this->x, $this->y+20);
        $this->setStyle("black", "white", '', 11,'');
        $this->printSmallBoxes(utf8_decode("Jährliche Meldung der Einkommen für ihr zuständiges Finanzamt"), $this->x, $this->y, 180, "L", 0);
        
        $this->printSmallBoxes(utf8_decode("Sehr ".((isset($params['user_gender_salute'])) ? $params['user_gender_salute'] : '')." ".((isset($params['user_surname'])) ? $params['user_surname'] : '').","), $this->x, $this->y+5, 180, "L", 0);
        $this->printSmallBoxes(utf8_decode("hiermit möchten wir Sie nochmals darauf hinweisen, dass die Einkommen einer Honorarkraft an das jeweils zuständige Finanzamt für das ".$params['freelancer_year']." Jahr selbstständig von ihnen gemeldet werden müssen."), $this->x, $this->y+5, 180, "L", 0);
        $this->printSmallBoxes(utf8_decode("Nachfolgend erhalten Sie die aufgelaufenen Gesamtbeträge Ihres Einkommens bei uns, wir möchten Sie bitten, diese Ihrer Einkommenssteuererklärung ".$params['freelancer_year']." beizufügen."), $this->x, $this->y+5, 180, "L", 0);
        

        $this->SetTableBorder(false);
        $this->SetWidths(array(140,40));
        $this->SetAligns(array('L','R'));      
        $this->SetXY(  $this->GetX() , $this->GetY()+10); 
        $this->setStyle("black", "grey", '', 11,'B');
        
        $this->Row(array("Gesamtbetrag der Betreuung",AdminHelper::format_number($params['taxable_taxable_travel_expenses_reimbursed_blue'])." ".$this->euro_sign()." "),null, true,10);
        
        $this->SetXY(  $this->GetX() , $this->GetY()+10); 
        
        $this->Row(array(" Gesamtbetrag der steuerfreien Fahrkostenerstattung",AdminHelper::format_number($params['taxable_taxable_travel_expenses_reimbursed_pink'])." ".$this->euro_sign()." "),null, true,10);
        
        $this->SetXY(  $this->GetX() , $this->GetY()+10); 
        
        $this->Row(array(" Gesamtbetrag der zu versteuernden Fahrkostenerstattung",AdminHelper::format_number($params['taxable_taxable_travel_expenses_reimbursed_red'])." ".$this->euro_sign()." "),null, true,10);
        

        $this->setStyle("black", "white", '', 11,'');
        $this->SetXY(  $this->GetX() , $this->GetY()+15);
        $this->printSmallBoxes(utf8_decode("Falls Unklarheiten bestehen, erbitten wir umgehende Rückmeldung."), $this->x, $this->y, 180, "L", 0);
        $this->printSmallBoxes(utf8_decode("Mit freundlichen Grüßen"), $this->x, $this->y+5, 180, "L", 0);

        
        $this->SetTableBorder(false);
        $this->SetWidths(array(50,80,50));
        $this->SetAligns(array('C','C','C'));      
        $this->SetXY(  $this->GetX() , $this->GetY()+30); 
        $this->Row(array("Datum","","MOBAM"),array('T','','T'));
        

   }
    

}

?>