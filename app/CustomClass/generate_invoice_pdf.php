<?php

namespace App\CustomClass;

use Codedge\Fpdf\Fpdf\Fpdf;

class generate_invoice_pdf extends Fpdf
{

    protected $config_rgb;
    protected $cur_text_color;
    protected $cur_fontsize;
    protected $cur_fontstyle;
    protected $no_column_print;
    protected $show_header_row;
    protected $pagestart_y;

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
        $this->set_style("black", "", "", 10, "");
        $this->set_style($this->cur_text_color, "", "", $this->cur_fontsize, $this->cur_fontstyle);
        
        // Page number
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');

    }

    // Function to set parameters like color etc

	function set_style($text_color='', $fill_color='', $border_color='', $font_size='', $font_style='', $font_family='Arial') {
		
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

    public function create() {
        //return 
    }
}

?>