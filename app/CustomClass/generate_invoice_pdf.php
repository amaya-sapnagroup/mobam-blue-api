<?php

namespace App\CustomClass;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Helpers\AdminHelper;

class generate_invoice_pdf extends Fpdf
{

    protected $config_rgb;
    protected $cur_text_color;
    protected $cur_fontsize;
    protected $cur_fontstyle;
    protected $no_column_print;
    protected $show_header_row;
    protected $pagestart_y;
    protected $show_logo;
    protected $apply_new_invoice_layout_to = [];
    protected $show_second_page_only_to = [];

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

    function setApplyNewInvoiceLayoutTo($arr=null)
    {
        $this->apply_new_invoice_layout_to = $arr;
    }

    function setShowSecondPageOnlyTo($arr=null)
    {
        $this->show_second_page_only_to = $arr;
    }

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
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');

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

    /**
     * $params - array consists of below data
     * -- invoice_type: 1 or 2
     * -- actual_judge: judge/office ID
     * -- month: month passed from UI in format MM-YYYY
     */
    function printData($params)
    {
        if ( (isset($params['actual_judge'])) && (in_array($params['actual_judge'], $this->apply_new_invoice_layout_to) ) ){ 
            // pending for 19 jugen
        }else{
            $this->setStyle("black", "white", '', 9, 'BI','Arial');
            //$this->SetX(4);
            //$this->SetY(13);

            // Set the logo
            if ($this->show_logo) {
                $image_name = AdminHelper::public_path()."/images/mobam_logo.jpg";               
                $this->Image($image_name, $this->x+118, $this->y, 35, 44, 'jpg', '');
            }

            // Set company address
            $this->setStyle("black", "white", '', 7, '');
            $this->printSmallBoxes(__('company_address.address_1.line_1'), $this->x+118, $this->GetY()+45, 61, "L", 0);
            $this->printSmallBoxes(__('company_address.address_1.line_2'), $this->x+118, $this->GetY()+2, 65, "L", 0,false,3);	
            $this->printSmallBoxes(__('company_address.address_1.line_3'), $this->x+118, $this->GetY(), 65, "L", 0,false,3);	
            $this->printSmallBoxes(__('company_address.address_1.line_4'), $this->x+118, $this->GetY()+2, 65, "L", 0,false,3);	
            $this->printSmallBoxes(__('company_address.address_1.line_5'), $this->x+118, $this->GetY(), 65, "L", 0,false,3);	
            $this->printSmallBoxes(__('company_address.address_1.tel'), $this->x+118, $this->GetY()+2, 65, "L", 0,false,3);	
            $this->printSmallBoxes(__('company_address.address_1.fax'), $this->x+118, $this->GetY(), 65, "L", 0,false,3);	
            $this->printSmallBoxes(__('company_address.address_1.email'), $this->x+118, $this->GetY(), 65, "L", 0,false,3);	
            if ((isset($params['month'])) && ($params['month'] != ''))
                $this->printSmallBoxes(__('company_address.address_1.line_8').' 01.'.$params['month'].".".$params['year'], $this->x+118, $this->GetY()+2, 65, "L", 0,false,3);	
            
            // company line header

            $this->setStyle("black", "white", '', 7, '','Arial');
            $this->printSmallBoxes(__('company_address.address_2.line_1'), $this->x, 64, 50, "L",0);	
            $this->SetXY($this->x + 43, 64);
           // $this->setStyle("bullet", "white", 'B', 20, '', 'Arial');
            $this->printSmallBoxes(".", $this->x, $this->y, 3, "L", 0);	// 30 chars + 13pts for the next text
            $this->SetXY($this->x + 47, 64);
            $this->printSmallBoxes(__('company_address.address_2.line_2'), $this->x, $this->y, 60, "L", 0);	
            $this->SetXY($this->x + 47 + 23, 64);
            $this->printSmallBoxes(".", $this->x, $this->y, 3, "L", 0);	
            $this->SetXY($this->x + 47 + 23 + 5, 64);
            $this->printSmallBoxes(__('company_address.address_2.line_3'), $this->x, $this->y, 20, "L", 0);	

        }
    }


    public function create() {
        //return 
    }
}

?>