<?php

namespace App\CustomClass;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\AdminHelper;
use App\Models\InvoiceNumber;
use Illuminate\Support\Str;
use App\CustomClass\InvoiceFunctions;

class GenerateInvoicePdf extends Fpdf
{

    protected $config_rgb;
    protected $cur_text_color;
    protected $cur_fontsize;
    protected $cur_fontstyle;
    protected $no_column_print;
    protected $show_header_row;
    protected $pagestart_y;
    protected $show_logo;
    //protected $apply_new_invoice_layout_to = [];
    //protected $show_second_page_only_to = [];
    protected $widths;
    protected $aligns;
    protected $table_border;

    public function __construct($orientation='P',$unit='mm', $page_type="A4") 
    {
        $this->config_rgb["grey"]["R"] = 221;
        $this->config_rgb["grey"]["G"] = 221;
        $this->config_rgb["grey"]["B"] = 221;

        $this->config_rgb["black"]["R"] = 0;
        $this->config_rgb["black"]["G"] = 0;
        $this->config_rgb["black"]["B"] = 0;

        $this->config_rgb["white"]["R"] = 255;
        $this->config_rgb["white"]["G"] = 255;
        $this->config_rgb["white"]["B"] = 255;

        $this->config_rgb["red"]["R"] = 255;
        $this->config_rgb["red"]["G"] = 0;
        $this->config_rgb["red"]["B"] = 0;


        parent::__construct($orientation, $unit, $page_type);
    }

    function setShowHeaderRow($flag=false)
    {
        $this->show_header_row = $flag;
    }

    function setShowLogo($flag=false)
    {
        $this->show_logo = $flag;
    }

    /*function setApplyNewInvoiceLayoutTo($arr=null)
    {
        $this->apply_new_invoice_layout_to = $arr;
    }

    function setShowSecondPageOnlyTo($arr=null)
    {
        $this->show_second_page_only_to = $arr;
    }*/

    // page Header
    function Header() {

		
		// Set the x and y coordiate for header
		$this->x = $this->lMargin;
		$this->y = $this->tMargin;

		// If it is any page other than first page, put the column headers
	
		if($this->page > 1 && !$this->no_column_print && $this->show_header_row) {
			$this->y += 10;
			//$this->print_header_column();
		}
		if(!$this->no_column_print) {
			$this->y += 10;
		}
		$this->pagestart_y = $this->y;
	}


    // Page footer
    function Footer()
    {
        // Position from bottom
        $this->SetY(-$this->bMargin + 8);
       
        // Arial italic 8
        //$this->SetFont('Arial','I',8);
        $this->setStyle("black", "", "", 10, "");
        $this->setStyle($this->cur_text_color, "", "", $this->cur_fontsize, $this->cur_fontstyle);
        
        // Page number
        //$this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');

    }

    // Function to print a box

	function printBox($text, $box_width, $fill=false, $line_spacing='5', $align='L', $border=0) {

		// Store start page no and x and y position

		$page_details["page_start"] = $this->PageNo();
		$page_details["x_start"] = $this->GetX();
		$page_details["y_start"] = $this->GetY();


		$this->MultiCell($box_width, $line_spacing, $text, $border, $align, $fill);

		// Store end page no and x and y position

		$page_details["page_end"] = $this->PageNo();
		$page_details["x_end"] = $this->GetX();
		$page_details["y_end"] = $this->GetY();

		// Return back the start page, ending page, starting x and y position and ending x and y position

		return $page_details;

	}

    // Function to set parameters like color etc

	function setStyle($text_color='', $fill_color='', $border_color='', $font_size='', $font_style='', $font_family='Arial') {
		
		if(!empty($text_color)) {
			
			// Store the cur text color

			$this->cur_text_color = $text_color;
			$this->SetTextColor($this->config_rgb[$text_color]["R"], $this->config_rgb[$text_color]["G"], $this->config_rgb[$text_color]["B"]);	
		}
		if(!empty($fill_color)) {
			$this->SetFillColor($this->config_rgb[$fill_color]["R"], $this->config_rgb[$fill_color]["G"], $this->config_rgb[$fill_color]["B"]);	
		}
		if(!empty($font_size) || !empty($font_style)) {
			if(!empty($font_size)) {
				$this->cur_fontsize = $font_size;
			}
			if(!empty($font_style)) {
				$this->cur_fontstyle = $font_style;
			}

			$this->SetFont($font_family, $font_style, $font_size);
		}
		if(!empty($border_color)) {
			$this->SetDrawColor($this->config_rgb[$border_color]["R"], $this->config_rgb[$border_color]["G"], $this->config_rgb[$border_color]["B"]);
		}
	}

    function printSmallBoxes($text, $x, $y, $width, $align, $border, $fill='false',$line_spacing='5'){
		$this->x = $x;
		$this->y = $y;		
		$cursor_pos = $this->printBox($text,$width, $fill,$line_spacing, $align,$border);
	}

    function SetWidths($w)
    {
        //Set the array of column widths
        $this->widths= $w;
    }
    
    function SetAligns($a)
    {
        //Set the array of column alignments
        $this->aligns= $a;
    }

    function SetTableBorder($flag=false)
    {
        //Set the array of column alignments
        $this->table_border = $flag;
    }

    function Row($data,$border=null,$fill=false)
    {
        //Calculate the height of the row
        $nb=0;
        for($i=0;$i<count($data);$i++)
            $nb=max($nb,$this->NbLines($this->widths[$i],$data[$i]));
        $h=5*$nb;
        //Issue a page break first if needed
        $this->CheckPageBreak($h);
        //Draw the cells of the row
        for($i=0;$i<count($data);$i++)
        {
            $w=$this->widths[$i];
            $a=isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
            //Save the current position
            $x=$this->GetX();
            $y=$this->GetY();

            if ($this->table_border){
                //Draw the border
                $this->Rect($x,$y,$w,$h);
            }
            
            //Print the text
            if ((isset($border)) && (is_array($border)) && (isset($border[$i])) ){
                $this->MultiCell($w,5,$data[$i],$border[$i],$a,$fill);    
            }else{
                $this->MultiCell($w,5,$data[$i],0,$a,$fill);
            }
            
            //Put the position to the right of the cell
            $this->SetXY($x+$w,$y);
        }
        //Go to the next line
        $this->Ln($h);
    }

    function CheckPageBreak($h)
    {
        //If the height h would cause an overflow, add a new page immediately
        if($this->GetY()+$h>$this->PageBreakTrigger)
            $this->AddPage($this->CurOrientation);
    }

    function NbLines($w,$txt)
    {
        //Computes the number of lines a MultiCell of width w will take
        $cw=&$this->CurrentFont['cw'];
        if($w==0)
            $w=$this->w-$this->rMargin-$this->x;
        $wmax=($w-2*$this->cMargin)*1000/$this->FontSize;
        $s=str_replace("\r",'',$txt);
        $nb=strlen($s);
        if($nb>0 and $s[$nb-1]=="\n")
            $nb--;
        $sep=-1;
        $i=0;
        $j=0;
        $l=0;
        $nl=1;
        while($i<$nb)
        {
            $c=$s[$i];
            if($c=="\n")
            {
                $i++;
                $sep=-1;
                $j=$i;
                $l=0;
                $nl++;
                continue;
            }
            if($c==' ')
                $sep=$i;
            $l+=$cw[$c];
            if($l>$wmax)
            {
                if($sep==-1)
                {
                    if($i==$j)
                        $i++;
                }
                else
                    $i=$sep+1;
                $sep=-1;
                $j=$i;
                $l=0;
                $nl++;
            }
            else
                $i++;
        }
        return $nl;
    }

    function format_number($number){
        return InvoiceFunctions::format_number($number);        
    }

    

    function euro_sign(){
        return chr(128);
    }

    /**
     * $params - array consists of below data
     * -- invoice_type: 1 or 2
     * -- actual_judge: judge/office ID
     * -- month: month in format MM
     * -- year: year in format YYYY
     * -- case_data: StdClass object containing case details (stammdaten table): case_name, postcode
     * -- other_hours: 1 or 0, a different table for proof of work is generated with 1-14 columns
     * -- ansprechpartner_name: contact person
     * -- entries
     * -- co_worker_names
     * 
     */
    function printData($params)
    {

        // here we define whats different for Integration and Mobam invoices
        if ($params['integration'] == 1){
            $asd_label = "Ansprechpartner";
            $page_2_first_heading = "Anlage zur Abrechnung";
            $betreuer_name_label = "Schulbegleitung";
            $integration = 1;

        }else{
            // Mobam invoices
            $asd_label = "ASD";
            $page_2_first_heading = "Anlage zur Abrechnung Betreuung SPFH / EB";
            $betreuer_name_label = "Betreuer";
            $integration = 0;
        }

        $current_date_judge = $params['current_date_judge'];
        $date_march_2011 = $params['date_march_2011'];
        $date_march_2014 = $params['date_march_2014'];
        $date_2010 = $params['date_2010'];

        
        // next month from the selected month
        $params['next_month'] = $next_month =  date("d.m.Y",mktime (0,0,0,$params['month']+1  ,1,$params['year']));	
        
        // Set the logo
        $mobam_logo_yAxis = $this->y;
        switch ($params['invoice_type']) {
            case 1:               
            case 2:
            
                list($yout_office_address_yAxis) = $this->top_header_type1($params);

            
                list($studenValue, $flsValue, $flsVal, $caseGesamt, $befristetBisVal, $studen, $studenLabel, $hoursLabel) = InvoiceFunctions::studenValues(array('case_studen' => $params['case_studen'] , 'invoice_type' => $params['invoice_type'], 'current_date_judge' => $current_date_judge , 'date_2010' => $date_2010, 'month' => $params['month'], 'year' => $params['year'] ));

            
                // print invoice number
                if ($params['year'] >= 2008){
                    $this->setStyle("black", "white", '', 9);
                    $this->SetXY($this->x, $this->y + 10);                              
                    $this->printSmallBoxes("Rechnungsnummer: ".$params['invoice_number'], $this->x, $this->y+6, 80, "L", 0);
                }

                // Abrechnung
                $this->SetXY($this->x, $this->y +1);
                $this->setStyle("black", "white", '', 9,'B');
                $this->printSmallBoxes("Abrechnung ".utf8_decode( ((isset($params['variable_name'])) && ($params['variable_name'] != '') ) ? $params['variable_name'] : ''), $this->x, $this->y, 130, "L", 0);

                // Case details table
                if ((isset($params['case_data'])) && (is_object($params['case_data']))) {
                    //$this->SetXY($this->x, $y_after_company_address+4);
                    $this->SetXY($this->x, $this->y+4);
                    $this->setStyle("black", "white", '', 9,'');
                    $this->SetTableBorder(false);
                    $this->SetWidths(array(110,5,50));
                    $this->SetAligns(array('R','L',"L"));
                    $this->Row(array("Betreuter:"," ",utf8_decode($params['case_data']->case_name)));
                    if (isset($params['case_data']->case_location)) $this->Row(array("Wohnort:"," ",utf8_decode($params['case_data']->case_location)));
                    
                    if ((isset($params['ansprechpartner_name'])) && ($params['ansprechpartner_name'] != ''))  $this->Row(array($asd_label.":"," ",utf8_decode($params['ansprechpartner_name'])));
                    
                    // showing of User names
                    //$betreuer = InvoiceFunctions::betreuer_name(array('integration' => $integration , 'betreuer' => $params['case_data']->betreuer , 'betreuer_from_entries' => $params['betreuer_from_entries'] ,'hourly_rate_username' => $params['hourly_rate']['user_name'] ));
                    
                    // social worker name
                    if ($params['betreuer'])  $this->Row(array($betreuer_name_label.":"," ", utf8_decode($params['betreuer']) ) );

                                            
                    // coworker name
                    if ($params['co_worker_names'] != '')  $this->Row(array(" "," ",utf8_decode($params['co_worker_names'])));                       
                        

                    $this->setStyle("black", "white", '', 9,'');
                    $this->Row(array("Abrechnungszeitraum:"," ",utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year']));

                    // some more case details: 
                    $this->print_case_studen_details($params,array('current_date_judge' => $current_date_judge, 'date_2010' => $date_2010, 'studen' => $studen, 'studenLabel' => $studenLabel, 'hoursLabel' => $hoursLabel));

                    // entry table on first page
                    $this->page1_entries_table_type1($params);
                                            
                    // page1_disclaimer
                    $this->page1_disclaimer($params,array('total' => $this->format_number($params['invoice_amount_grand_total'])." ".$this->euro_sign()));

                    // Date and signature row
                    $this->page1_date_sign_row(array('next_month' => $next_month, 'yAxis' => 260));      
                    
                    
                    // second page added with all special cases in one place
                    
                    if ( ($params['invoice_type'] == 2) && (isset($params['other_hours'])) && ($params['other_hours'] == 1)) {
                        // E.g. Dietz Nadine - November 2011
                        $this->AddPage();

                        $this->SetXY($this->x, $this->y+5);
                        $this->setStyle("black", "white", '', 9,'B');  
                        $this->printSmallBoxes(utf8_decode("Arbeitsnachweis für Monat: ".__('months.format_1.'.Str::padLeft($params['month'], 2,"0"))." ".$params['year']), $this->x-20, $this->y-20, 180, "L", 0);
                            
                        if (isset($params['betreuer_from_entries'])){
                            $this->setStyle("black", "white", '', 9,''); 
                            $this->printSmallBoxes("Betreuende Fachkraft: ".utf8_decode($params['betreuer_from_entries']) , $this->x-20, $this->y, 180, "L", 0);
                        }
                            
                        $this->setStyle("black", "white", '', 9,'B'); 
                        $this->printSmallBoxes(utf8_decode("Jugendhilfemaßnahme gem. §§ 27 ff SGB in Form von"), $this->x-20, $this->y+5, 180, "L", 0);

                        
                        $this->SetXY($this->x+5, $this->y+1);

                        // Next table starts
                        $this->SetTableBorder(false);
                        $this->SetWidths(array(5,80));
                        $this->SetAligns(array('R','L'));
                        $this->setStyle("black", "white", '', 9,''); 
                        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Betreutes Wohnen',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),"Betreutem Wohnen"));
                        $this->SetXY($this->x+5, $this->y);
                        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Intensiver Sozialpädagogischer Einzelbetreuung',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),utf8_decode("Intensiver Sozialpädagogischer Einzelbetreuung")));
                        $this->SetXY($this->x+5, $this->y);
                        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Eingliederungshilfe § 35 a',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),utf8_decode("Eingliederungshilfe § 35 a")));
                        $this->SetXY($this->x+5, $this->y);
                        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Nachbetreuung',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),"Nachbetreuung ".utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0"))." ".$params['year'])));

                        $this->setStyle("black", "white", '', 9,'B');      
                        $this->printSmallBoxes(utf8_decode("Name des Leistungsempfängers: ".$params['case_data']->case_name), $this->x-20, $this->y+5, 180, "L", 0);
                        
                        // Next table starts
                        if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){
                            

                            $this->SetTableBorder(false);
                            $this->SetWidths(array(30,13,13,(9 * 14) ));    
                            $this->SetAligns(array('C','C','C','C'));
                            $this->SetXY($this->x-20, $this->y+10);
                            $this->Row(array(" "," "," ","Art des Kontaktes"),array('LT','LT','LT','LTR'));

                            $this->SetWidths(array(30,13,13,9,9,9,9,9,9,9,9,9,9,9,9,9,9));                        
                            $this->SetAligns(array('L','C','C','C','C','C','C','C','C','C','C','C','C','C','C','C','C'));
                            $this->SetXY($this->x-20, $this->y);
                            $this->setStyle("black", "white", '', 9,'B');     
                            $this->Row(array("Datum","h","km","1","2","3","4","5","6","7","8","9","10","11","12","13","14"),array('L','L','L','LT','LT',"LT","LT","LT","LT","LT","LT","LT","LT","LT","LT","LT","LTR"));

                            $cols_total_net = [];

                            foreach ($params['entries']['entry_array'] as $key=>$entry_values){
                                
                                
                                $cols_total = [];
                                if ($entry_values['entry_name'] == 'Wohnungssuche') 
                                    $cols_total[1] = ((isset($cols_total[1]))? $cols_total[1] : 0 ) + 1;
                                else if ($entry_values['entry_name'] == 'Basisversorgung (Einkauf, Essenzubereitung, Wohnungseinrichtung)')         
                                    $cols_total[2] = ((isset($cols_total[2]))? $cols_total[2] : 0 ) + 1;
                                else if ($entry_values['entry_name'] == 'Hausbesuch sonstiges') 
                                    $cols_total[3] = ((isset($cols_total[3]))? $cols_total[3] : 0 ) + 1;
                                else if ($entry_values['entry_name'] == 'Begleitung bei Ämtern und Institutionen') 
                                    $cols_total[4] = ((isset($cols_total[4]))? $cols_total[4] : 0 ) + 1;
                                else if ($entry_values['entry_name'] == 'Begleitung bei Sonstigem') 
                                    $cols_total[5] = ((isset($cols_total[5]))? $cols_total[5] : 0 ) + 1;
                                else if ($entry_values['entry_name'] == 'Gespräch persönliche Entwicklung') 
                                    $cols_total[6] = ((isset($cols_total[6]))? $cols_total[6] : 0 ) + 1;    
                                else if ($entry_values['entry_name'] == 'Krisenintervention') 
                                    $cols_total[7] = ((isset($cols_total[7]))? $cols_total[7] : 0 ) + 1;   
                                else if ($entry_values['entry_name'] == 'Hilfeplangespräch') 
                                    $cols_total[8] = ((isset($cols_total[8]))? $cols_total[8] : 0 ) + 1;   
                                else if ($entry_values['entry_name'] == 'Berufl. u. schulische Begleitung') 
                                    $cols_total[9] = ((isset($cols_total[9]))? $cols_total[9] : 0 ) + 1;   
                                else if ($entry_values['entry_name'] == 'Freizeitpädagogische Maßnahme') 
                                    $cols_total[10] = ((isset($cols_total[10]))? $cols_total[10] : 0 ) + 1;  
                                else if ($entry_values['entry_name'] == 'Elternkontakt') 
                                    $cols_total[12] = ((isset($cols_total[12]))? $cols_total[12] : 0 ) + 1;  
                                else if ($entry_values['entry_name'] == 'Kontakte mit dem sozialen Umfeld des Jugendlichen') 
                                    $cols_total[13] = ((isset($cols_total[13]))? $cols_total[13] : 0 ) + 1;  
                                else if ($entry_values['entry_name'] == 'Krisenintervention') 
                                    $cols_total[14] = ((isset($cols_total[14]))? $cols_total[14] : 0 ) + 1; 
                                else
                                    $cols_total[11] = ((isset($cols_total[11]))? $cols_total[11] : 0 ) + 1; 
                                
                                $this->SetXY($this->x-20, $this->y);
                                $this->setStyle("black", "white", '', 9,'');     
                                $this->Row(array($entry_values['date'],$this->format_number($entry_values['hours']),$this->format_number($entry_values['km']), 
                                    ((isset($cols_total[1]))? $cols_total[1] : '' ),
                                    ((isset($cols_total[2]))? $cols_total[2] : '' ),
                                    ((isset($cols_total[3]))? $cols_total[3] : '' ),
                                    ((isset($cols_total[4]))? $cols_total[4] : '' ),
                                    ((isset($cols_total[5]))? $cols_total[5] : '' ),
                                    ((isset($cols_total[6]))? $cols_total[6] : '' ),
                                    ((isset($cols_total[7]))? $cols_total[7] : '' ),
                                    ((isset($cols_total[8]))? $cols_total[8] : '' ),
                                    ((isset($cols_total[9]))? $cols_total[9] : '' ),
                                    ((isset($cols_total[10]))? $cols_total[10] : '' ),
                                    ((isset($cols_total[11]))? $cols_total[11] : '' ),
                                    ((isset($cols_total[12]))? $cols_total[12] : '' ),
                                    ((isset($cols_total[13]))? $cols_total[13] : '' ),
                                    ((isset($cols_total[14]))? $cols_total[14] : '' )                                       
                                    ),array('LT','LT','LT','LT','LT',"LT","LT","LT","LT","LT","LT","LT","LT","LT","LT","LT","LTR"));

                                for($c=1;$c<=14;$c++){
                                    if ( (isset($cols_total[$c])) && ($cols_total[$c] > 0) ){
                                        if (!isset($cols_total_net[$c]))
                                            $cols_total_net[$c] = 0;
                                        $cols_total_net[$c] += $cols_total[$c];
                                    }
                                    

                                }
                                $cols_total = NULL;

                                
                            }

                            $this->SetXY($this->x-20, $this->y);
                            $this->setStyle("black", "white", '', 9,'B');     
                            $this->Row(array("Summe",$this->format_number($params['entries']['month_hours_total']),$this->format_number($params['entries']['month_km_total']),
                            ((isset($cols_total_net[1]))? $cols_total_net[1] : '0' ),
                            ((isset($cols_total_net[2]))? $cols_total_net[2] : '0' ),
                            ((isset($cols_total_net[3]))? $cols_total_net[3] : '0' ),
                            ((isset($cols_total_net[4]))? $cols_total_net[4] : '0' ),
                            ((isset($cols_total_net[5]))? $cols_total_net[5] : '0' ),
                            ((isset($cols_total_net[6]))? $cols_total_net[6] : '0' ),
                            ((isset($cols_total_net[7]))? $cols_total_net[7] : '0' ),
                            ((isset($cols_total_net[8]))? $cols_total_net[8] : '0' ),
                            ((isset($cols_total_net[9]))? $cols_total_net[9] : '0' ),
                            ((isset($cols_total_net[10]))? $cols_total_net[10] : '0' ),
                            ((isset($cols_total_net[11]))? $cols_total_net[11] : '0' ),
                            ((isset($cols_total_net[12]))? $cols_total_net[12] : '0' ),
                            ((isset($cols_total_net[13]))? $cols_total_net[13] : '0' ),
                            ((isset($cols_total_net[14]))? $cols_total_net[14] : '0' )   
                            ),array('BLT','BLT','BLT','BLT','BLT',"BLT","BLT","BLT","BLT","BLT","BLT","BLT","BLT","BLT","BLT","BLT","BLTR"));

                        }
                        

                        // text below table
                        $this->setStyle("black", "white", '', 9,'');     

                        // index table start
                        $this->SetTableBorder(false);
                        $this->SetWidths(array(7,7,79,7,7,80)); 
                        $this->SetAligns(array('L','L','L','L','L','L'));
                        $this->SetXY($this->x-20, $this->y+10);
                        $this->Row(array("1","=","Wohnungssuche","8","=",utf8_decode("Hilfeplangespräch")));
                        $this->SetXY($this->x-20, $this->y);
                        $this->Row(array("2","=","Basisversorgung (Einkauf, Essenzubereitung, Wohnungseinrichtung)","9","=",utf8_decode("Berufl. u. schulische Begleitung")));
                        $this->SetXY($this->x-20, $this->y);
                        $this->Row(array("3","=",utf8_decode("Hausbesuch sonstiges"),"10","=",utf8_decode("Freizeitpädagogische Maßnahme")));
                        $this->SetXY($this->x-20, $this->y);
                        $this->Row(array("4","=",utf8_decode("Begleitung bei Ämtern und Institutionen"),"11","=",utf8_decode("Sonstiges")));
                        $this->SetXY($this->x-20, $this->y);
                        $this->Row(array("5","=",utf8_decode("Begleitung bei Sonstigem"),"12","=",utf8_decode("Elternkontakt")));
                        $this->SetXY($this->x-20, $this->y);
                        $this->Row(array("6","=",utf8_decode("Gespräch persönliche Entwicklung"),"13","=",utf8_decode("Kontakte mit dem sozialen Umfeld des Jugendlichen")));
                        $this->SetXY($this->x-20, $this->y);
                        $this->Row(array("7","=",utf8_decode("Krisenintervention"),"14","=",utf8_decode("Krisenintervention")));
                        

                    }else if ($params['invoice_type'] == 2) {
                        // E.g. Integration: Ayaz Devin, Februar 2022, Mobam: Seegräber Lena, Dezember 2009
                        $this->AddPage();
                        
                        $this->page2_block1_type1($params);

                        $this->page2_entries_table_type1($params);
                        
                        

                    }else if ( ($params['invoice_type'] == 1) ){
                        
                        $this->AddPage('L','A4');


                        if (strtotime($current_date_judge) <= strtotime($date_march_2011)){
                            // this is simiar to page 2 of Case 3
                            $this->page2_block1_type2($params);
                            $this->page2_block2_type2($params);
        
                            if ($params['entries']['month_hours_total'] > 0 ) $this->page2_entries_table_type4($params);
        
                            // Date and signature row
                            $this->page1_date_sign_row(array('next_month' => $next_month, 'xAxis' => $this->GetX(), 'yAxis' => $this->y+10));  

                        }else{
                            if ($params['actual_judge'] == 1){
                                if(strtotime($current_date_judge) <= strtotime($date_march_2014)){
                                    // E.g. Mobam: Salkova Chiara, August 2011
                                    
                                    
                                    $this->page2_block1_type1($params);
                                    $this->print_case_studen_details($params,array('current_date_judge' => $current_date_judge, 'date_2010' => $date_2010, 'xAxis' => (+82), 'yAxis' => (-15),'studen' => $studen, 'studenLabel' => $studenLabel , 'hoursLabel' => $hoursLabel));
                                    $this->page2_entries_table_type3($params);
                                    
                                }else{
                                    // E.g. Mobam: Salkova Chiara - Januar 2015,  Ak Vincent Ehebmoria - November 2020
                                    $this->setStyle("black", "white", '', 9,'B');
                                    $this->printSmallBoxes(utf8_decode("Vorlage für Kurzbericht des Trägers"), $this->x-20, $this->y, 180, "L", 0);

                                    $this->SetXY($this->x-20, $this->y+5);
                                    $this->SetTableBorder(false);
                                    $this->SetWidths(array(150,110,10));
                                    $this->SetAligns(array('L','L','L'));
                                    $this->setStyle("black", "white", '', 9,'');
                                    $this->Row(array(utf8_decode("Fachkraft im Jugendamt: ".$params['ansprechpartner_name']),"",""),array('TL','T','TR'));
                                    $this->SetXY($this->x-20, $this->y);
                                    $this->Row(array(utf8_decode("Hilfeart: ".$params['variable_name']),"Monat / Jahr: ".$params['month']." / ".$params['year'],""),array('LB','B','RB'));
                                    

                                    
                                    $this->SetTableBorder(false);
                                    $this->SetWidths(array(120,90,60));
                                    $this->SetAligns(array('L','L','L'));
                                    $this->SetXY($this->x-20, $this->y+5);
                                    $this->Row(array(utf8_decode("Fallnummer:"),"",""),array('TL','T','TR'));
                                    $this->SetXY($this->x-20, $this->y);
                                    $this->Row(array(utf8_decode("Hillfeempfänger: ".$params['case_data']->case_name),"",""),array('L','','R'));
                                    $this->SetXY($this->x-20, $this->y);
                                    $fachkraft_trager = ((isset($params['betreuer']))? $params['betreuer'] : '').( ($params['co_worker_names'] != '') ? (( ( isset($params['betreuer']) && ($params['betreuer'] != '') ) ? ", " : '')).$params['co_worker_names'] : '');
                                    $this->Row(array(utf8_decode("Fachkraft Träger: ".$fachkraft_trager),"",""),array('L','','R'));
                                    $this->SetXY($this->x-20, $this->y);
                                    $this->Row(array(utf8_decode("Beginn der Maßnahmen: ".$params['date_from_formatted']),"",""),array('L','','R'));


                                    if ( (isset($params['case_studen'])) && ($params['case_studen']['case_studen'] != '')){
                                        
                                        
                                        $col22 = $col23 = $col33 = "";
                                        if ($studenValue){
                                            $col22 = "";
                                            $col23 = "Abgerechnete ".$studenValue.": ".$this->format_number($params['case_studen']['hours']);
                                            
                                        }else{
                                            $col22 = "Abgerechnete Wochenstunden:";
                                            if ($caseGesamt){
                                                $col23 = "Reststunden: ".$this->format_number($caseGesamt);
                                            }
                                                                                            
                                        }
                                        if (($befristetBisVal != '') && ($befristetBisVal != '00.00.0000')){
                                            $col33 .= "befristet bis1: ". $befristetBisVal;
                                        } 
                                        $this->SetXY($this->x-20, $this->y);
                                        $this->Row(array(utf8_decode("FLS/Stundenanzahl des Kontingents: ".$flsVal),$col22 ,$col23),array('L','','R'));
                                        $this->SetXY($this->x-20, $this->y);
                                        $this->Row(array("","" ,$col33),array('LB','B','RB'));
                                    }

                                    $this->page2_entries_table_type2($params); 
                                    
                                    $this->SetLeftMargin(10);                                   
                                    $this->SetTableBorder(false);
                                    $this->SetWidths(array(99,80,91));
                                    $this->SetAligns(array('L'));     
                                    $this->setStyle("black", "white", '', 9,'B');
                                    $this->SetXY($this->GetX(), $this->y+15);
                                    $this->Row(array(utf8_decode('Kurzbericht erstellt / Fachkraft / Träger / Datum'),"",utf8_decode("ASD MA / gelesen und zur Kenntnis genommen / Datum")));
                                    $this->setStyle("black", "white", '', 9,'');
                                    $this->SetXY($this->GetX(), $this->y+3);
                                    $this->Row(array($next_month.", ".$fachkraft_trager." (MOBAM)",""," "), array('B','','B') );
                                }
                            }else{
                                // pending - did not find a case yet with a different jug and invoice type =1
                            }
                        }
                        
                    }
                    // end of second page
                }                    

            break;

            case 3:
                //E.g. Rebecca Fuchs, Sep 2007

                list($yout_office_address_yAxis) = $this->top_header_type1($params);

                // Case details table
                if ((isset($params['case_data'])) && (is_object($params['case_data']))) {
                    $this->printSmallBoxes($betreuer_name_label.": ".utf8_decode($params['betreuer']), $this->x-20, $mobam_logo_yAxis, 120, "L", 0);
                    $this->printSmallBoxes("Betreuter: ".utf8_decode($params['case_data']->case_name), $this->x-20, $this->y, 120, "L", 0);
                    if ((isset($params['ansprechpartner_name'])) && ($params['ansprechpartner_name'] != '')) $this->printSmallBoxes($asd_label.": ".utf8_decode($params['ansprechpartner_name']), $this->x-20, $this->y, 120, "L", 0);

                    $this->setStyle("black", "white", '', 9,'B');
                    $this->printSmallBoxes("Abrechnungszeitraum: ".utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year'], $this->x, $yout_office_address_yAxis + 10, 100, "L",0);
                    
                    // print invoice number
                    if ($params['year'] >= 2008){
                        $this->setStyle("black", "white", '', 9);
                        $this->SetXY($this->x, $this->y + 10);                              
                        $this->printSmallBoxes("Rechnungsnummer: ".$params['invoice_number'], $this->x, $this->y+20, 80, "L", 0);
                    }

                    // Abrechnung
                   // $this->SetXY($this->x, $this->y+5);
                    $this->setStyle("black", "white", '', 9,'');
                    $this->printSmallBoxes("Abrechnung ".utf8_decode( ((isset($params['variable_name'])) && ($params['variable_name'] != '') ) ? $params['variable_name'] : ''), $this->x, $this->y, 130, "L", 0);

                    $this->SetTableBorder(false);
                    $this->SetWidths(array(50,50,50,30));
                    $this->SetAligns(array('C','C','C','R'));     
                    $this->setStyle("black", "grey", '', 9,'B');
                    $this->SetXY($this->x-20, $this->y+5);
                    $this->Row(array('Betreuungszeit','Fachleistungsstundensatz','Gegenstand der Betreuung','Betrag'),array('LT','LT','LT','LTR'),true);
                    $this->SetXY($this->x-20, $this->y);
                    $this->setStyle("black", "white", '', 9,'');
                    $this->Row(array($this->format_number($params['entries']['month_hours_total']),$this->format_number($params['hourly_rate']['rate'])." ".$this->euro_sign(),utf8_decode($params['case_data']->case_name),$this->format_number($params['invoice_amount_grand_total'])." ".$this->euro_sign() ), array('LT','LT','LT','LTR') );


                    $this->SetTableBorder(true);
                    $this->SetWidths(array((50 * 3),30));
                    $this->SetAligns(array('L','R'));   
                    $this->setStyle("black", "white", '', 9,'');
                    $this->SetXY($this->x-20, $this->y);
                    $rate_txt = "Aufwendungen / Betreuungzeiten für die Klienten:  Vorbereitungszeit, Handgeld,";
                    $rate_txt .= "\n(Eintrittsgelder, Geschenke, Einladungen, sonst. Berufl. Aufwendungen), Ämterkontakte, Krankheits-";
                    $rate_txt .= "\nund Urlaubsvertretung des Betreuers, Deeskalationsstelle, Dokumentation, Teamsitzungen, kollegiale.";
                    $rate_txt .= "\nBeratung, Fortbildung, Fahrt- und Wegezeiten, Kontakte, Netzwerkarbeit, Leitungsanteil, Nachbereitung";
                    $rate_txt .= "\n\ninsgesamt 25 % der Betreuungszeit pro Monat à ".$this->format_number($params['hourly_rate']['rate']);
                    
                    $betrag25 = (($params['entries']['month_hours_total'] * $params['hourly_rate']['rate'])*25)/100;
                    $betrag25_total = $params['invoice_amount_grand_total'] +  $betrag25;

                    $this->Row(array(utf8_decode($rate_txt)." ".$this->euro_sign(),$this->format_number($betrag25)." ".$this->euro_sign() ), array('LTR','TR') );
                    $this->SetXY($this->x-20, $this->y+5);
                    $this->setStyle("black", "grey", '', 9,'');
                    $this->Row(array("Betreuung",$this->format_number($betrag25_total)." ".$this->euro_sign() ), array('LTR','LTR'), true );
                    $this->SetXY($this->x-20, $this->y+10);
                    $this->setStyle("black", "grey", '', 9,'B');
                    $this->Row(array("Gesamtbetreuungsaufwand     ".utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year'],$this->format_number($betrag25_total)." ".$this->euro_sign() ), array('LTR','LTR'), true );

                    // page1_disclaimer
                    $this->setStyle("black", "white", '', 9,'');
                    $this->page1_disclaimer($params,array('total' => $this->format_number($betrag25_total)." ".$this->euro_sign(),'yAxisAdd' => 10));

                    // Date and signature row
                    $this->page1_date_sign_row(array('next_month' => $next_month, 'yAxis' => 260));      

                    // E.g. Integration: Ayaz Devin, Februar 2022, Mobam: Seegräber Lena, Dezember 2009
                    $this->AddPage('L','A4');
                        
                    $this->page2_block1_type2($params);
                    $this->page2_block2_type2($params);

                    if ($params['entries']['month_hours_total'] > 0 ) $this->page2_entries_table_type4($params);

                    // Date and signature row
                    $this->page1_date_sign_row(array('next_month' => $next_month, 'yAxis' => $this->y+10));      
                }
            break;

            case 4:
                if ($params['secondPage'] == 0){
                
                    $this->SetTableBorder(true);
                    $this->SetWidths(array( 90,90));
                    $this->SetAligns(array('L','L'));   
                    $this->setStyle("black", "white", '', 9,'BI');
                    $this->SetXY($this->x-20, $this->y+10);
                    $this->Row(array(utf8_decode('Träger/Honorarkraft'),'Abrechnungsmonat'));
                    $this->SetXY($this->x-20, $this->y);
                    $this->setStyle("black", "white", '', 9,'');
                    $this->Row(array(__('company_address.address_3.line_1')."\n".__('company_address.address_3.line_2')."\n".__('company_address.address_3.line_3')."\n".__('company_address.address_3.tel')."\n".__('company_address.address_3.fax')."\n".__('company_address.address_3.email'),utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year'] ) );

                
                    $this->printSmallBoxes(utf8_decode($params['case_data']->jugendamt_name), $this->x-20, $this->y+10, 100, "L", 0);	
                    if (isset($params['case_data']->jugendamt_address)) $this->printSmallBoxes(utf8_decode($params['case_data']->jugendamt_address), $this->x-20, $this->y, 80, "L", 0);	
                    if ((isset($params['case_data']->jugendamt_postcode)) && (isset($params['case_data']->jugendamt_town))) $this->printSmallBoxes($params['case_data']->jugendamt_postcode." ".utf8_decode($params['case_data']->jugendamt_town), $this->x-20, $this->y, 80, "L", 0);
                
                    if ($params['year'] >= 2008){
                        $this->setStyle("black", "grey", '', 11,'B');
                        $this->printSmallBoxes("Rechnung ".$params['invoice_number'], $this->x+30, $this->y+10, 80, "C", 1,true,10);
                    }
                    
                    $this->setStyle("black", "grey", '', 9,'');
                    $this->printSmallBoxes(utf8_decode("für die ".$params['variable_name']), $this->x-20, $this->y+10, 180, "L", 1,true,10);
                    $this->setStyle("black", "white", '', 9,'');
                    $this->printSmallBoxes(utf8_decode("Hilfeempfänger: ".$params['case_data']->case_name), $this->x-20, $this->y, 180, "L", 1,false,10);
                    
                    $this->SetTableBorder(true);
                    $this->SetWidths(array( 45,45,45,45));
                    $this->SetAligns(array('C','C','C','C'));   
                    $this->setStyle("black", "white", '', 9,'');
                    $this->SetXY($this->x-20, $this->y+10);
                    $this->Row(array(utf8_decode('Honorarkosten:'),utf8_decode('Gesamtstunden:')."\n".$this->format_number($params['entries']['month_hours_total']),utf8_decode('x Stundensatz in ').$this->euro_sign().":\n".$this->format_number($params['hourly_rate']['rate'])." ".$this->euro_sign(),$this->euro_sign()."\n".$this->format_number($params['invoice_amount_row'])." ".$this->euro_sign()) );
                    $this->SetWidths(array( 90,90));
                    $this->SetAligns(array('L','R'));  
                    $this->SetXY($this->x-20, $this->y); 
                    $this->Row(array("Monatlicher Pauschalbetrag (10,00 ".$this->euro_sign()."):",$this->euro_sign()) );
                    $this->SetXY($this->x-20, $this->y); 
                    $this->Row(array("Zwischensumme:",$this->format_number( $params['entries']['month_hours_total'] * $params['hourly_rate']['rate'] )." ".$this->euro_sign() ) );

                    $this->SetWidths(array( 45,45,45,45));
                    $this->SetAligns(array('L','C','C','R'));   
                    $this->setStyle("black", "white", '', 9,'');
                    $this->SetXY($this->x-20, $this->y+10);
                    $this->Row(array("Fahrtkosten:","Km-gesamt: ".$this->format_number($params['entries']['month_km_total']),"x ".$this->format_number($params['km_charge'])." ".$this->euro_sign(), $this->format_number($params['entries']['month_km_total'] * $params['km_charge'] )." ".$this->euro_sign() ));
                    

                    $this->SetWidths(array(45,90));
                    $this->SetAligns(array('L','R'));
                    $this->setStyle("black", "white", '', 9,'B');
                    $this->SetXY($this->x+20+5, $this->y+10);
                    $this->Row(array("Gesamtbetrag:", ($params['entries']['month_km_total'] * $params['km_charge'] ) + ($params['entries']['month_hours_total'] * $params['hourly_rate']['rate'])." ".$this->euro_sign() ));

                    $this->setStyle("black", "white", '', 9,'BU');
                    $this->printSmallBoxes(utf8_decode("Bankverbindung:"), $this->x-10  , $this->y+20, 50, "L", 0);
                    $this->setStyle("black", "white", '', 9,'');
                    $this->printSmallBoxes("IBAN: ".utf8_decode((__('company_address.iban')))."\n\nBank: ".utf8_decode((__('company_address.bank_name_1'))), $this->x+30, $this->y-5, 100, "L", 0);
                
                    $this->AddPage();
                }

                // page 2
                $this->setStyle("black", "white", '', 16,'BU');
                $this->printSmallBoxes("Stundendokumentation", $this->x-20, $this->y, 180, "C", 0);
                $this->setStyle("black", "white", '', 12,'BU');
                $this->printSmallBoxes(utf8_decode("für das Kreisjugendamt Haßberge"), $this->x-20, $this->y+2, 180, "C", 0);

                $this->SetWidths(array( 50, 135));
                $this->SetAligns(array('L','L'));   
                $this->setStyle("black", "white", '', 9,'');
                $this->SetXY($this->x-20, $this->y+15);
                $this->Row(array(utf8_decode("Träger/Honorarkraft:"),"MOBAM Mobile Betreuung Bamberg, Bamberger Str. 8, 96049 Bamberg"));
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array(utf8_decode("Name des Mitarbeiters:"),utf8_decode($params['betreuer_from_entries'])));
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array(utf8_decode("Dokumentationsmonat:"),utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year'] ));
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array(utf8_decode("Name & Addresse der Familie:"),utf8_decode($params['case_data']->case_name.", ".$params['case_data']->case_address.", ".$params['case_data']->case_postcode." ".$params['case_data']->case_location) ));
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array(utf8_decode("Monatliche Höchststundenzahl:"), ((isset($params['case_studen']['studen'])) ? $params['case_studen']['studen']  : '') ) );
                
                

                if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){
                    $this->SetTableBorder(true);
                    $this->SetWidths(array( 20, 40, 20, 20, 80));
                    $this->setStyle("black", "white", '', 9,'B');
                    $this->SetXY($this->x-20, $this->y+15);
                    $this->SetAligns(array('C','C','C','C','L'));
                    $this->Row(array("Datum","Uhrzeit\n(von - bis)","Anzahl der Stunden","Anzahl der Kilometer",utf8_decode("Kurze Tätigkeitsbeschreibung")));
                    foreach ($params['entries']['entry_array'] as $key=>$entry_values){
                        $this->SetXY($this->x-20, $this->y);
                        $this->setStyle("black", "white", '', 9,'');
                        $this->SetAligns(array('C','C','C','C','L'));
                        $this->Row(array($entry_values['date'], (($entry_values['hrs_from'] > 0) ? InvoiceFunctions::format_time($entry_values['hrs_from']) : "") ." - ". (($entry_values['hrs_to'] > 0) ? InvoiceFunctions::format_time($entry_values['hrs_to']) : "") ,$this->format_number($entry_values['hours']), ( ($entry_values['km'] > 0) ? $this->format_number($entry_values['km']) : '') ,utf8_decode($entry_values['entry_name'])));
                    }

                    $this->SetTableBorder(true);
                    $this->SetWidths(array( 60, 20, 20, 80));
                    $this->setStyle("black", "white", '', 9,'B');
                    $this->SetXY($this->x-20, $this->y);
                    $this->SetAligns(array('L','C','C','C'));
                    $this->Row(array("Gesamtsumme:",$this->format_number($params['entries']['month_hours_total']),$this->format_number($params['entries']['month_km_total'])) ) ;
                }
                
                $this->setStyle("black", "white", '', 9,'');
                $this->printSmallBoxes(utf8_decode("......................................."), $this->x-20, 265, 50, "C", 0);
                $this->printSmallBoxes(utf8_decode("......................................."), $this->x+100, 265, 50, "C", 0);
                $this->printSmallBoxes(utf8_decode("Unterschrift des Mitarbeiters"), $this->x-20, 270, 50, "C", 0);
                $this->printSmallBoxes(utf8_decode("Unterschrift Hilfeempfänger"), $this->x+100, 270, 50, "C", 0);
                
            break;
        }
            
        
    }

    function page2_block1_type1($params)
    {
        if ($params['integration'] == 1){            
            $page_2_first_heading = "Anlage zur Abrechnung";
            $integration = 1;

        }else{
            // Mobam invoices           
            $page_2_first_heading = "Anlage zur Abrechnung Betreuung SPFH / EB";
            $integration = 0;
        }
        $this->setStyle("black", "white", '', 9,'B');
        $this->printSmallBoxes($page_2_first_heading, $this->x-20, $this->y, 180, "L", 0);
        $this->setStyle("black", "white", '', 9,'');       
        $this->printSmallBoxes(utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year']." ".utf8_decode($params['case_data']->case_name), $this->x-20, $this->y, 180, "L", 0);
        
    }

    function page2_block1_type2($params)
    {
        $this->setStyle("black", "white", '', 9,'B');
        $this->printSmallBoxes("Fallname: ".utf8_decode($params['case_data']->case_name), $this->x-20, $this->y-15, 180, "L", 0);
        $this->printSmallBoxes("Abrechnungsmonat: ".utf8_decode(__('months.format_1.'.Str::padLeft($params['month'], 2,"0")))." ".$params['year'], $this->x-20, $this->y, 180, "L", 0);
        $this->printSmallBoxes(utf8_decode("Hilfe zur Erziehung gem. §§ 27 ff SGB VIII in Form der"), $this->x-20, $this->y+5, 180, "L", 0);

    }

    function page2_block2_type2($params)
    {
        $this->SetXY($this->x+5, $this->y+1);
        // Next table starts
        $this->SetTableBorder(false);
        $this->SetWidths(array(5,180));
        $this->SetAligns(array('R','L'));
        $this->setStyle("black", "white", '', 9,''); 
        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Sozialpädagogischen Familienhilfe',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),utf8_decode("Sozialpädagogischen Familienhilfe")));
        $this->SetXY($this->x+5, $this->y);
        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Erziehungsbeistandschaft',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),utf8_decode("Erziehungsbeistandschaft")));
        $this->SetXY($this->x+5, $this->y);
        $this->Row(array($this->Image(InvoiceFunctions::variable_name_check_image('Betreutes Wohnen / Intensive Sozialpädagogische Einzelbetreuung',$params['variable_name']), $this->x, $this->y+1, 3, 3, 'jpg', ''),utf8_decode("Betreutes Wohnen / Intensive Sozialpädagogische Einzelbetreuung")));
        
       

    }

    function page1_entries_table_type1($params)
    {
        if ((isset($params['entries'])) && (isset($params['entries']['month_hours_total']))) {
            $this->SetXY($this->x-20, $this->y+15);
            $this->setStyle("black", "white", '', 9,'B');
            $this->SetTableBorder(false);
            $this->SetWidths(array(50,50,50,30));
            $this->SetAligns(array('C','C','L','R'));
            $this->Row(array("Betreuungszeit","Fachleistungsstundensatz","Gegenstand der Betreuung","Betrag"),array('TB','TB','TB','TB'));
            $this->setStyle("black", "white", '', 9,'');
            $this->SetXY($this->x-20, $this->y+5);
            $this->Row(array($this->format_number($params['entries']['month_hours_total']) ,$this->format_number($params['hourly_rate']['rate'])." ".$this->euro_sign(),utf8_decode($params['case_data']->case_name), $this->format_number($params['invoice_amount_row'])." ".$this->euro_sign() ));

            if (($params['km_charge'] != '') && ($params['show_in_km_entry'] == 1)){
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array($this->format_number($params['entries']['month_km_total']),$this->format_number($params['km_charge'])." ".$this->euro_sign(),"Kilometergeld", $this->format_number($params['entries']['month_km_total'] * $params['km_charge'])." ".$this->euro_sign() ) );
            }
            if ((isset($params['handgeld'])) && ($params['handgeld'] != '') && ((float) $params['handgeld'] > 0 )){
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array("","","Handgeld", $this->format_number($params['handgeld'])." ".$this->euro_sign() ) );

            }
           
            if (isset($params['invoice_amount_grand_total'])){
                $this->SetXY($this->x-20, $this->y+5);
                $this->Row(array("Gesamtbetreuungsaufwand","","", $this->format_number($params['invoice_amount_grand_total'])." ".  $this->euro_sign()),array('TB','TB','TB','TB'));    
            }            
        }
    }

    function page2_entries_table_type1($params)
    {
        $this->setStyle("black", "white", '', 9,'B');
        $this->printSmallBoxes(utf8_decode("Arbeitseinsätze innerhalb und außerhalb der Familie"), $this->x-20, $this->y+5, 180, "L", 0);
        
        // table case 1
        $this->SetTableBorder(true);
        $this->SetXY($this->x-20, $this->y+5);
        if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){
            
            if ($params['case_km_hide'] == 1){
                $this->SetWidths(array(18,(87 + 45 ),30));
                $this->SetAligns(array('L','L','C'));
                $this->Row(array("Datum",utf8_decode("Tätigkeit"),"Stundenzahl (h)"));
            }else{
                $this->SetWidths(array(18,87,30,45));
                $this->SetAligns(array('L','L','C','C'));
                $this->Row(array("Datum",utf8_decode("Tätigkeit"),"Stundenzahl (h)","gefahrene Kilometer (km)"));
            }
            

            $this->setStyle("black", "white", '', 9,'');
            if ($params['case_km_hide'] == 1){
                $this->SetAligns(array('C','L','C'));  
            }else{
                $this->SetAligns(array('C','L','C','C'));  
            }

            $first_breakpoint = 40;  
            $sec_breakpoint = 0;  

            $c = 1;
            foreach ($params['entries']['entry_array'] as $key=>$entry_values){

                $this->SetXY($this->x-20, $this->GetY());
                if (isset($entry_values['entry_name'])){
                    if ($params['case_km_hide'] == 1){
                        $this->Row(array($entry_values['date'],utf8_decode($entry_values['entry_name']),$this->format_number($entry_values['hours']) ));
                    }else{
                        $this->Row(array($entry_values['date'],utf8_decode($entry_values['entry_name']),$this->format_number($entry_values['hours']),$this->format_number($entry_values['km']) ));
                    }
                }
                

                if (($c == $first_breakpoint) || (($sec_breakpoint > 0) && ($c== ($sec_breakpoint + 47)) ) ){
                    $sec_breakpoint = $c;
                    $this->SetXY($this->GetX()-20, $this->GetY());
                    $this->AddPage();
                    $this->SetXY($this->GetX()-20, $this->GetY());
                    $this->printSmallBoxes(" ", $this->GetX(), $this->GetY(), 180, "L", 0);
                }
                $c++;                                    
            }

            
            
            $this->page2_ending_totals($params);
            
        }
    }

    

    function page2_entries_table_type2($params)
    {
        $first_breakpoint = 6; // number of rows to break at
        $c = 1;
        if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){
                                            
            $this->SetTableBorder(true);
            $this->SetWidths(array(20,13,13,13,40,100,40,31));
            $this->SetAligns(array('L','C','C','C','C','C','C','C'));
            $this->SetXY($this->x-20, $this->y+5);
            $this->setStyle("black", "white", '', 8,'B');
            $this->Row(array("Datum","Beginn","Ende","Zeit/km","Ort",utf8_decode("Tätigkeit / Inhalt / Methode"),"Ziel gem HP/Ziffer XY","Tagesziel erreicht J/N/TW"));
            
            $this->setStyle("black", "white", '', 9,'');
           
            foreach ($params['entries']['entry_array'] as $key=>$entry_values){
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array($entry_values['date'],InvoiceFunctions::format_time($entry_values['hrs_from']),InvoiceFunctions::format_time($entry_values['hrs_to']),$this->format_number($entry_values['hours'])." ".$this->format_number($entry_values['km']),$entry_values['ort_option_text'],utf8_decode($entry_values['tatigmeth']),utf8_decode($entry_values['ziel']),utf8_decode($entry_values['erreicht_label'])));
                //$this->SetXY($this->GetX()-20, $this->GetY());
                //$this->printSmallBoxes(" ", $this->GetX(), $this->GetY(), 180, "L", 0);

                if ($c == $first_breakpoint){
                    $sec_breakpoint = $c;
                    $this->SetXY($this->GetX()-20, $this->GetY());
                    if ($params['invoice_type'] == 1) $this->AddPage('L','A4'); else $this->AddPage();
                    $this->SetXY($this->GetX()-20, $this->GetY());
                    $this->printSmallBoxes(" ", $this->GetX(), $this->GetY(), 180, "L", 0);
                }

                $c++;
            }

            if (isset($params['entry_special_vals'])){
                $this->SetTableBorder(false);
                $this->SetWidths(array(270));
                $this->SetAligns(array('L'));                                        
                $this->setStyle("black", "white", '', 9,'B');
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array(utf8_decode("Fachliche Einschätzung im Abrechnungsmonat")),array('LR'));
                $this->setStyle("black", "white", '', 9,'');
                $this->SetXY($this->x-20, $this->y);
                $this->Row(array(utf8_decode("Motivation / Mitwirkungsbereitschaft: ".((isset($params['entry_special_vals']['motivation'])) ? $params['entry_special_vals']['motivation'] : '')."\nPrognose / Einschätzung zur Erreichung der Hilfeziele: ".((isset($params['entry_special_vals']['prognose'])) ?  $params['entry_special_vals']['prognose']  : '')."\nBesonderheiten: ".((isset($params['entry_special_vals']['particular'])) ? $params['entry_special_vals']['particular'] : '')."\n ")),array('LBR'));
            }
            
           
        }  
    }
    
    function page2_entries_table_type3($params)
    {
        
        $this->setStyle("black", "white", '', 9,'B');
        $this->printSmallBoxes(utf8_decode("Arbeitseinsätze innerhalb und außerhalb der Familie"), $this->x-20, $this->y+5, 180, "L", 0);
        
        // table case 1
        $this->SetTableBorder(true);
        $this->SetXY($this->x-20, $this->y+5);
        if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){
            
            if ($params['case_km_hide'] == 1){
                $this->SetWidths(array(18,25,(87 + 45 ),30));
                $this->SetAligns(array('L','L','L','C'));
                $this->Row(array("Datum","Zeitraum",utf8_decode("Tätigkeit"),"Stundenzahl (h)"));
            }else{
                $this->SetWidths(array(18,25,87,30,45));
                $this->SetAligns(array('L','L','L','C','C'));
                $this->Row(array("Datum","Zeitraum",utf8_decode("Tätigkeit"),"Stundenzahl (h)","gefahrene Kilometer (km)"));
            }
            

            $this->setStyle("black", "white", '', 9,'');
            if ($params['case_km_hide'] == 1){
                $this->SetAligns(array('C','L','L','C'));  
            }else{
                $this->SetAligns(array('C','L','L','C','C'));  
            }

            $first_breakpoint = 40;  
            $sec_breakpoint = 0;  
            
            $c = 1;
            foreach ($params['entries']['entry_array'] as $key=>$entry_values){

                $this->SetXY($this->x-20, $this->GetY());
                if (isset($entry_values['entry_name'])){
                    if ($params['case_km_hide'] == 1){
                        $this->Row(array($entry_values['date'],InvoiceFunctions::format_time($entry_values['hrs_from'])." - ".InvoiceFunctions::format_time($entry_values['hrs_to']),utf8_decode($entry_values['entry_name']),$this->format_number($entry_values['hours']) ));
                    }else{
                        $this->Row(array($entry_values['date'],InvoiceFunctions::format_time($entry_values['hrs_from'])." - ".InvoiceFunctions::format_time($entry_values['hrs_to']),utf8_decode($entry_values['entry_name']),$this->format_number($entry_values['hours']),$this->format_number($entry_values['km']) ));
                    }
                }
                

                if (($c == $first_breakpoint) || (($sec_breakpoint > 0) && ($c== ($sec_breakpoint + 47)) ) ){
                    $sec_breakpoint = $c;
                    $this->SetXY($this->GetX()-20, $this->GetY());
                    $this->AddPage();
                    $this->SetXY($this->GetX()-20, $this->GetY());
                    $this->printSmallBoxes(" ", $this->GetX(), $this->GetY(), 180, "L", 0);
                }
                $c++;                                    
            }

            $this->page2_ending_totals($params,1);
            
            
        }
    }

    function page2_ending_totals($params,$type=0)
    {

        $this->SetXY($this->x-20, $this->GetY());
        $this->SetTableBorder(false);
        $col1Width = $col2Width = 0;
        $this->setStyle("black", "white", '', 9,'B');
        $this->SetAligns(array('L','C','C'));
       
        if ($params['case_km_hide'] == 1){
            if ($type == 1){
                $this->SetWidths(array( (18 + 25 + 87 + 45),30));
                $col1Width = (18 + 25 + 87 + 45);
            }else{
                $this->SetWidths(array( (18 +  87 + 45),30));
                $col1Width = (18 +  87 + 45);
            }
            
            $col2Width = 30;
            $this->Row(array("Summe",$this->format_number($params['entries']['month_hours_total']) ),array('BL','BLR'));
        }else{
            if ($type == 1){
                $this->SetWidths(array( (18 + 25 + 87),30,45));
                $col1Width = (18 + 25 + 87 + 30);
            }else{
                $this->SetWidths(array( (18 +  87),30,45));
                $col1Width = (18 +  87 + 30);
            }
           
            $col2Width = 45;
            $this->Row(array("Summe",$this->format_number($params['entries']['month_hours_total']),  $this->format_number($params['entries']['month_km_total']) ),array('BL','BL','BLR'));	
        }
        
        

        
        $this->SetTableBorder(false);
        $this->SetWidths(array($col1Width,$col2Width));
        $this->SetAligns(array('C','C'));
        $this->setStyle("black", "white", '', 9,'B');
        $this->SetXY($this->x-20, $this->GetY()+15);
        $this->Row(array("Honorarstunden Gesamt",$this->format_number($params['entries']['month_hours_total']) ),array('TB','TB' ));
        if($params['entries']['month_addi_percent'] > 0){           
            $this->SetXY($this->x-20, $this->GetY());
            $this->Row(array("10% Vor-/Nachbereitung",$this->format_number($params['entries']['month_addi_percent']) ),array('TB','TB' ));
            $this->SetXY($this->x-20, $this->GetY());
            $this->Row(array("Betreuungszeit Gesamt",$this->format_number( $params['entries']['month_addi_percent_total'] ) ),array('TB','TB' ));
        }	
        if ($params['case_km_hide'] == 0){
            $this->SetXY($this->x-20, $this->GetY());
            $this->Row(array("gefahrene Kilometer Gesamt",$this->format_number($params['entries']['month_km_total']) ),array('B','B' ));	
        }
        
       
    }

    function page2_entries_table_type4($params)
    {
        // Next table starts
        if ((isset($params['entries'])) && is_array($params['entries']) && count($params['entries'])){
                         
            $this->setStyle("black", "white", '', 9,'');
            $this->printSmallBoxes(utf8_decode("Nachfolgende direkte Kontakte mit der Familie, bzw. dem Kind haben stattgefunden:"), $this->x-20, $this->y+5, 180, "L", 0);

            $this->SetTableBorder(false);
            $this->setStyle("black", "white", '', 9,'B');
            $this->SetWidths(array(15,20,(13+13),20,(9 * 12) ));    
            $this->SetAligns(array('C','C','C','C','C'));
            $this->SetXY($this->x-20, $this->y+5);
            $this->Row(array(" "," ","Uhrzeit"," ",utf8_decode("Art des Kontaktes (Erläuterungen s. unten)")),array('LT','LT','LTB','LT','LTR'));

            $this->SetTableBorder(true);
            $this->SetWidths(array(15,20,13,13,20,9,9,9,9,9,9,9,9,9,9,9,9));    
            $this->SetAligns(array('C','C','C','C','C','C'));
            $this->SetXY($this->x-20, $this->y);
            $this->Row(array("lfd. Nr.","Datum","von","bis","Stunden","10","11","12","13","21","22","30","31","32","40","50","60"));

            $cols_total_net = [];
            $counter = 1;
            $colArrVals = array(10,11,12,13,21,22,30,31,32,40,50,60);

            foreach ($params['entries']['entry_array'] as $key=>$entry_values){

                if (!$entry_values['hours'] > 0){
                  continue;  
                }

                $cols_total = [];
                if ($entry_values['entry_name'] == 'Bürotermin') 
                    $cols_total[10] = ((isset($cols_total[10]))? $cols_total[10] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Hausbesuch mit Schwerpunkt Erziehungsberatung') 
                    $cols_total[11] = ((isset($cols_total[11]))? $cols_total[11] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Hausbesuch mit Schwerpunkt Grundversorgung') 
                    $cols_total[12] = ((isset($cols_total[12]))? $cols_total[12] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Hausbesuch - Sonstiges') 
                    $cols_total[13] = ((isset($cols_total[13]))? $cols_total[13] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Begleitung bei Ämtergängen/Institutionen') 
                    $cols_total[21] = ((isset($cols_total[21]))? $cols_total[21] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Begleitung bei - Sonstiges') 
                    $cols_total[22] = ((isset($cols_total[22]))? $cols_total[22] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Ressourcenerschließung innerhalb/außerhalb der Familie') 
                    $cols_total[30] = ((isset($cols_total[30]))? $cols_total[30] : 0 ) + 1;
                if ($entry_values['entry_name'] == 'Ressourcenerschließung - Soziale Integration') 
                    $cols_total[31] = ((isset($cols_total[31]))? $cols_total[31] : 0 ) + 1;   
                if ($entry_values['entry_name'] == 'Ressourcenerschließung - Sonstiges') 
                    $cols_total[32] = ((isset($cols_total[32]))? $cols_total[32] : 0 ) + 1; 
                if ($entry_values['entry_name'] == 'Freizeitangebote') 
                    $cols_total[40] = ((isset($cols_total[40]))? $cols_total[40] : 0 ) + 1; 
                if ($entry_values['entry_name'] == 'Hilfeplan / Helferkonferenz') 
                    $cols_total[50] = ((isset($cols_total[50]))? $cols_total[50] : 0 ) + 1; 
                if ($entry_values['entry_name'] == 'Geplatzter Termin') 
                    $cols_total[60] = ((isset($cols_total[60]))? $cols_total[60] : 0 ) + 1; 

                $this->SetXY($this->x-20, $this->y);
                $this->setStyle("black", "white", '', 9,'');     

                $this->Row(array( $counter, $entry_values['date'], InvoiceFunctions::format_time($entry_values['hrs_from']) , InvoiceFunctions::format_time($entry_values['hrs_to']) ,InvoiceFunctions::format_time($entry_values['hours'],true),
                ((isset($cols_total[10]))? $cols_total[10] : '' ),
                ((isset($cols_total[11]))? $cols_total[11] : '' ),
                ((isset($cols_total[12]))? $cols_total[12] : '' ),
                ((isset($cols_total[13]))? $cols_total[13] : '' ),
                ((isset($cols_total[21]))? $cols_total[21] : '' ),
                ((isset($cols_total[22]))? $cols_total[22] : '' ),
                ((isset($cols_total[30]))? $cols_total[30] : '' ),
                ((isset($cols_total[31]))? $cols_total[31] : '' ),
                ((isset($cols_total[32]))? $cols_total[32] : '' ),
                ((isset($cols_total[40]))? $cols_total[40] : '' ),
                ((isset($cols_total[50]))? $cols_total[50] : '' ),
                ((isset($cols_total[60]))? $cols_total[60] : '' )
                 ));

                foreach ($colArrVals as $colVal){
                    if ( (isset($cols_total[$colVal])) && ($cols_total[$colVal] > 0) ){
                        if (!isset($cols_total_net[$colVal]))
                            $cols_total_net[$colVal] = 0;
                        $cols_total_net[$colVal] += $cols_total[$colVal];
                    }
                }

                $cols_total = NULL;

                $counter++;
            }

            $this->SetTableBorder(true);
            $this->SetWidths(array((15+20+13+13),20,9,9,9,9,9,9,9,9,9,9,9,9));    
            $this->SetAligns(array('C','C','C','C','C','C'));
            $this->SetXY($this->x-20, $this->y);
            $this->setStyle("black", "white", '', 9,'B');
            $this->Row(array("Summen",InvoiceFunctions::format_time($params['entries']['month_hours_total']),
            ((isset($cols_total_net[10]))? $cols_total_net[10] : '0' ),
            ((isset($cols_total_net[11]))? $cols_total_net[11] : '0' ),
            ((isset($cols_total_net[12]))? $cols_total_net[12] : '0' ),
            ((isset($cols_total_net[13]))? $cols_total_net[13] : '0' ),
            ((isset($cols_total_net[21]))? $cols_total_net[21] : '0' ),
            ((isset($cols_total_net[22]))? $cols_total_net[22] : '0' ),
            ((isset($cols_total_net[30]))? $cols_total_net[30] : '0' ),
            ((isset($cols_total_net[31]))? $cols_total_net[31] : '0' ),
            ((isset($cols_total_net[32]))? $cols_total_net[32] : '0' ),
            ((isset($cols_total_net[40]))? $cols_total_net[40] : '0' ),
            ((isset($cols_total_net[50]))? $cols_total_net[50] : '0' ),
            ((isset($cols_total_net[60]))? $cols_total_net[60] : '0' )));

        }
        
        // text below table
        $this->setStyle("black", "white", '', 9,'');     

        // index table start
        $this->SetTableBorder(false);
        $this->SetWidths(array(7,7,90,7,7,90)); 
        $this->SetAligns(array('L','L','L','L','L','L'));
        $this->SetXY($this->x-20, $this->y+5);
        $this->Row(array("10","=",utf8_decode("Bürotermin"),"11","=",utf8_decode("Hausbesuch mit Schwerpunkt Erziehungsberatung")));
        $this->SetXY($this->x-20, $this->y);
        $this->Row(array("12","=","Hausbesuch mit Schwerpunkt Grundversorgung","13","=",utf8_decode("Hausbesuch - Sonstiges")));
        $this->SetXY($this->x-20, $this->y);
        $this->Row(array("21","=",utf8_decode("Begleitung bei Ämtergängen/Institutionen"),"22","=",utf8_decode("Begleitung bei - Sonstiges")));
        $this->SetXY($this->x-20, $this->y);
        $this->Row(array("30","=",utf8_decode("Ressourcenerschließung innerhalb/außerhalb der Familie"),"31","=",utf8_decode("Ressourcenerschließung - Soziale Integration")));
        $this->SetXY($this->x-20, $this->y);
        $this->Row(array("32","=",utf8_decode("Ressourcenerschließung - Sonstiges"),"40","=",utf8_decode("Freizeitangebote")));
        $this->SetXY($this->x-20, $this->y);
        $this->Row(array("50","=",utf8_decode("Hilfeplan / Helferkonferenz"),"60","=",utf8_decode("Geplatzter Termin")));
        
        
    }

    function print_case_studen_details($params,$extra_params=null)
    {
        $current_date_judge = (isset($extra_params['current_date_judge'])) ? $extra_params['current_date_judge'] : date("Y-m-d",mktime (0,0,0,$params['month']  ,1,$params['year']));
        $date_2010 = (isset($extra_params['date_2010'])) ? $extra_params['date_2010'] : date("Y-m-d",mktime (0,0,0,12,31,2010));
        
        $y_position = (isset($extra_params['yAxis'])) ?  $extra_params['yAxis'] : 0;
        $x_position = (isset($extra_params['xAxis'])) ?  $extra_params['xAxis'] : 82;
        if ( (isset($params['case_studen'])) && ($params['case_studen']['case_studen'] != '') && ($params['case_studen']['stand_der'] == 1) ){
            $this->setStyle("black", "white", '', 9,'B');
            
            $this->printSmallBoxes($extra_params['studenLabel'].": ".((isset($extra_params['studen'])) ? $this->format_number($extra_params['studen']) : ''), $this->x+($x_position), $this->y+5+($y_position), 90, "L", 0);
            $this->printSmallBoxes(utf8_decode("Gültig ab: ").$params['case_studen']['from_date'], $this->x+($x_position), $this->y, 90, "L", 0);
            $this->printSmallBoxes( $extra_params['hoursLabel'].": ".$this->format_number($params['case_studen']['hours']), $this->x+($x_position), $this->y, 90, "L", 0);    


           /* if (($params['invoice_type'] = 1) && (strtotime($current_date_judge)>strtotime($date_2010)) ){
                if (($params['case_studen']['case_studen'] == 'Gesamtstunden') || ($params['case_studen']['case_studen'] == 'Monatsstunden')){
                    $this->printSmallBoxes("Bewilligte ".utf8_decode($params['case_studen']['case_studen']).": ".utf8_decode($params['case_studen']['studen']), $this->x+($x_position), $this->y+5+($y_position), 90, "L", 0);
                    $this->printSmallBoxes(utf8_decode("Gültig ab: ").$params['case_studen']['from_date'], $this->x+($x_position), $this->y, 90, "L", 0);
                    $this->printSmallBoxes( (( $params['case_studen']['case_studen'] == 'Monatsstunden') ?  "Abgerechnet" : "Bisher abgerechnet" ).": ".$this->format_number($params['case_studen']['hours']), $this->x+($x_position), $this->y, 90, "L", 0);                            
                }else{
                    $this->printSmallBoxes("Bewilligte Monatsstunden: ".$this->format_number((float)$params['case_studen']['studen'] * 4.33), $this->x+($x_position), $this->y+5+($y_position), 90, "L", 0);
                    $this->printSmallBoxes(utf8_decode("Gültig ab: ").$params['case_studen']['from_date'], $this->x+($x_position), $this->y, 90, "L", 0);
                    $this->printSmallBoxes( "Abgerechnet: ".$this->format_number($params['case_studen']['hours']), $this->x+($x_position), $this->y, 90, "L", 0);                            
                }
            }else{
                $this->printSmallBoxes("Bewilligte ".utf8_decode($params['case_studen']['case_studen']).": ".utf8_decode($params['case_studen']['studen']), $this->x+($x_position), $this->y+5, 90, "L", 0);
                $this->printSmallBoxes(utf8_decode("Gültig ab: ").$params['case_studen']['from_date'], $this->x+($x_position), $this->y, 90, "L", 0);
                $this->printSmallBoxes( (( $params['case_studen']['case_studen'] == 'Monatsstunden') ?  "Abgerechnet" : "Bisher abgerechnet" ).": ".$this->format_number($params['case_studen']['hours']), $this->x+($x_position), $this->y, 90, "L", 0);                            
            }   */                         
        }
    }

    function page1_disclaimer($params,$extra_params)
    {
        $yAxisAdd = (isset($extra_params['yAxisAdd'])) ? $extra_params['yAxisAdd'] : (($params['integration'] == 1) ? 0 : 5);
        if ($params['invoice_type'] != 3){
            if($params['case_data']->jugendamt_name=="Stadtjugendamt Bamberg Beispiel"){
                $this->printSmallBoxes("Die Stundenaufstellung entnehmen Sie bitte der Anlage der Rechnung.", $this->x-20, $this->y+5, 180, "L", 0);
            }else{
                $this->printSmallBoxes(utf8_decode("Die Stundenaufstellung entnehmen Sie bitte der Anlage der Rechnung. Die Richtigkeit der geleisteten Stunden wird durch die Leitung bestätigt."), $this->x-20, $this->y+5, 180, "L", 0);
            }
        }
       
        $this->printSmallBoxes(utf8_decode("Bitte überweisen Sie den Betrag in Höhe von ").$extra_params['total'], $this->x-20, $this->y+$yAxisAdd, 180, "L", 0);
        $this->setStyle("black", "white", '', 9,'');
        $this->printSmallBoxes("auf unser Konto 329842150 bei der Hypo Vereinsbank BLZ 773 200 72", $this->x-20, $this->y, 180, "L", 0);
        $this->printSmallBoxes("IBAN: DE92 7732 0072 0329 8421 50", $this->x-20, $this->y, 180, "L", 0);
        $this->printSmallBoxes("BIC: HYVEDEMM412", $this->x-20, $this->y, 180, "L", 0);
    }

    function page1_date_sign_row($extra_params)
    {
        $this->SetTableBorder(false);
        $this->SetWidths(array(35,50,5,80,20));
        $this->SetAligns(array('C','C','C','C'));      
        $this->SetXY( (isset($extra_params['xAxis']) ? $extra_params['xAxis'] : $this->x-20) , $extra_params['yAxis']); 
        $this->SetXY(  $this->GetX() , $extra_params['yAxis']); 
        $this->Row(array(" ",$extra_params['next_month']," "," "));
        $this->SetAligns(array('L','C','L','C'));
        $this->SetXY((isset($extra_params['xAxis']) ? $extra_params['xAxis'] : $this->x-20), $this->y);        
        $this->Row(array(" ","Datum"," ","Unterschrift"), array(0,'T',0,'T'));
    }
    
    function top_header_type1($params)
    {
        $this->setStyle("black", "white", '', 9, 'BI');
        if ($this->show_logo) {
            $image_name = AdminHelper::public_path()."/images/mobam_logo.jpg";               
            $this->Image($image_name, $this->x+128, $this->y, 35, 44, 'jpg', '');
        }
        
        // Set company address
        $this->setStyle("black", "white", '', 7);
        $this->printSmallBoxes(__('company_address.address_1.line_1'), $this->x+128, $this->GetY()+45, 50, "L", 0);
        $this->printSmallBoxes(utf8_decode(__('company_address.address_1.line_2')), $this->x+128, $this->GetY()+2, 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.line_3'), $this->x+128, $this->GetY(), 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.line_4'), $this->x+128, $this->GetY()+3, 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.line_5'), $this->x+128, $this->GetY(), 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.tel'), $this->x+128, $this->GetY()+3, 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.fax'), $this->x+128, $this->GetY(), 50, "L", 0,false,3);	
        $this->printSmallBoxes(__('company_address.address_1.email'), $this->x+128, $this->GetY(), 50, "L", 0,false,3);	

        if ((isset($params['month'])) && ($params['month'] != ''))
            $this->printSmallBoxes(__('company_address.address_1.line_8').' '.$params['next_month'], $this->x+128, $this->GetY()+3, 50, "L", 0,false,3);	
        //$y_after_company_address = $this->GetY();

        // company line header

        $this->setStyle("black", "white", '', 7);
        $this->printSmallBoxes(__('company_address.address_2.line_1'), $this->x, 64, 50, "L",0);	
        $this->SetXY($this->x + 41, 64);            
        $this->setStyle("black", "white", '', 20);
        $this->printSmallBoxes(".", $this->x, $this->y-2, 5, "L", 0);	// 30 chars + 13pts for the next text

        $this->SetXY($this->x + 44, 64);
        $this->setStyle("black", "white", '', 7);
        $this->printSmallBoxes(__('company_address.address_2.line_2'), $this->x, $this->y, 60, "L", 0);	
        
        $this->SetXY($this->x + 44 + 20, 64);
        $this->setStyle("black", "white", '', 20);
        $this->printSmallBoxes(".", $this->x, $this->y-2, 5, "L", 0);	
        
        $this->SetXY($this->x + 44 + 20 + 3, 64);
        $this->setStyle("black", "white", '', 7, '','');
        $this->printSmallBoxes(__('company_address.address_2.line_3'), $this->x, $this->y, 20, "L", 0);	
        $yout_office_address_yAxis = $this->y;

        // Judgenment name and address
        if ( ($params['case_ignore_kunde'] != 1) && (isset($params['case_data']->jugendamt_name)) ) {
            $this->setStyle("black", "white", '', 9);
            $this->SetXY($this->x, $this->y +1);

            // comes here
            $this->printSmallBoxes(utf8_decode($params['case_data']->jugendamt_name), $this->x, $this->y, 100, "L", 0);	
            if (isset($params['case_data']->jugendamt_address)) $this->printSmallBoxes(utf8_decode($params['case_data']->jugendamt_address), $this->x, $this->y, 80, "L", 0);	
            if ((isset($params['case_data']->jugendamt_postcode)) && (isset($params['case_data']->jugendamt_town))) $this->printSmallBoxes($params['case_data']->jugendamt_postcode." ".utf8_decode($params['case_data']->jugendamt_town), $this->x, $this->y+4, 80, "L", 0);

            $yout_office_address_yAxis = $this->y;
        }

        return array($yout_office_address_yAxis);

    }

    

}

?>