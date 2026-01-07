<?php

namespace App\CustomClass;

use Codedge\Fpdf\Fpdf\Fpdf;

class GeneratePdf extends Fpdf
{
    protected $config_rgb;

    protected $cur_text_color;

    protected $cur_fontsize;

    protected $cur_fontstyle;

    protected $no_column_print;

    protected $show_header_row;

    protected $pagestart_y;

    protected $show_logo;

    // protected $apply_new_invoice_layout_to = [];
    // protected $show_second_page_only_to = [];
    protected $widths;

    protected $aligns;

    protected $table_border;

    public function __construct($orientation = 'P', $unit = 'mm', $page_type = 'A4')
    {
        $this->config_rgb['grey']['R'] = 221;
        $this->config_rgb['grey']['G'] = 221;
        $this->config_rgb['grey']['B'] = 221;

        $this->config_rgb['black']['R'] = 0;
        $this->config_rgb['black']['G'] = 0;
        $this->config_rgb['black']['B'] = 0;

        $this->config_rgb['white']['R'] = 255;
        $this->config_rgb['white']['G'] = 255;
        $this->config_rgb['white']['B'] = 255;

        $this->config_rgb['red']['R'] = 255;
        $this->config_rgb['red']['G'] = 0;
        $this->config_rgb['red']['B'] = 0;

        parent::__construct($orientation, $unit, $page_type);
    }

    public function setShowHeaderRow($flag = false)
    {
        $this->show_header_row = $flag;
    }

    public function setShowLogo($flag = false)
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
    public function Header()
    {

        // Set the x and y coordiate for header
        $this->x = $this->lMargin;
        $this->y = $this->tMargin;

        // If it is any page other than first page, put the column headers

        if ($this->page > 1 && ! $this->no_column_print && $this->show_header_row) {
            $this->y += 10;
            // $this->print_header_column();
        }
        if (! $this->no_column_print) {
            $this->y += 10;
        }
        $this->pagestart_y = $this->y;
    }

    // Page footer
    public function Footer()
    {
        // Position from bottom
        $this->SetY(-$this->bMargin + 8);

        // Arial italic 8
        // $this->SetFont('Arial','I',8);
        $this->setStyle('black', '', '', 10, '');
        $this->setStyle($this->cur_text_color, '', '', $this->cur_fontsize, $this->cur_fontstyle);

        // Page number
        // $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');

    }

    // Function to print a box

    public function printBox($text, $box_width, $fill = false, $line_spacing = '5', $align = 'L', $border = 0)
    {

        // Store start page no and x and y position

        $page_details['page_start'] = $this->PageNo();
        $page_details['x_start'] = $this->GetX();
        $page_details['y_start'] = $this->GetY();

        $this->MultiCell($box_width, $line_spacing, $text, $border, $align, $fill);

        // Store end page no and x and y position

        $page_details['page_end'] = $this->PageNo();
        $page_details['x_end'] = $this->GetX();
        $page_details['y_end'] = $this->GetY();

        // Return back the start page, ending page, starting x and y position and ending x and y position

        return $page_details;

    }

    // Function to set parameters like color etc

    public function setStyle($text_color = '', $fill_color = '', $border_color = '', $font_size = '', $font_style = '', $font_family = 'Arial')
    {

        if (! empty($text_color)) {

            // Store the cur text color

            $this->cur_text_color = $text_color;
            $this->SetTextColor($this->config_rgb[$text_color]['R'], $this->config_rgb[$text_color]['G'], $this->config_rgb[$text_color]['B']);
        }
        if (! empty($fill_color)) {
            $this->SetFillColor($this->config_rgb[$fill_color]['R'], $this->config_rgb[$fill_color]['G'], $this->config_rgb[$fill_color]['B']);
        }
        if (! empty($font_size) || ! empty($font_style)) {
            if (! empty($font_size)) {
                $this->cur_fontsize = $font_size;
            }
            if (! empty($font_style)) {
                $this->cur_fontstyle = $font_style;
            }

            $this->SetFont($font_family, $font_style, $font_size);
        }
        if (! empty($border_color)) {
            $this->SetDrawColor($this->config_rgb[$border_color]['R'], $this->config_rgb[$border_color]['G'], $this->config_rgb[$border_color]['B']);
        }
    }

    public function printSmallBoxes($text, $x, $y, $width, $align, $border, $fill = 'false', $line_spacing = '5')
    {
        $this->x = $x;
        $this->y = $y;
        $cursor_pos = $this->printBox($text, $width, $fill, $line_spacing, $align, $border);
    }

    public function SetWidths($w)
    {
        // Set the array of column widths
        $this->widths = $w;
    }

    public function SetAligns($a)
    {
        // Set the array of column alignments
        $this->aligns = $a;
    }

    public function SetTableBorder($flag = false)
    {
        // Set the array of column alignments
        $this->table_border = $flag;
    }

    public function Row($data, $border = null, $fill = false, $height = 5)
    {
        // Calculate the height of the row
        $nb = 0;
        for ($i = 0; $i < count($data); $i++) {
            $w = isset($this->widths[$i]) ? $this->widths[$i] : 0;
            $nb = max($nb, $this->NbLines($w, $data[$i]));
        }
        $h = 5 * $nb;
        // Issue a page break first if needed
        $this->CheckPageBreak($h);
        // Draw the cells of the row
        for ($i = 0; $i < count($data); $i++) {
            $w = isset($this->widths[$i]) ? $this->widths[$i] : 0;
            $a = isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
            // Save the current position
            $x = $this->GetX();
            $y = $this->GetY();

            if ($this->table_border) {
                // Draw the border
                $this->Rect($x, $y, $w, $h);
            }

            // Print the text
            if ((isset($border)) && (is_array($border)) && (isset($border[$i]))) {
                $this->MultiCell($w, $height, $data[$i], $border[$i], $a, $fill);
            } else {
                $this->MultiCell($w, $height, $data[$i], 0, $a, $fill);
            }

            // Put the position to the right of the cell
            $this->SetXY($x + $w, $y);
        }
        // Go to the next line
        $this->Ln($h);
    }

    public function CheckPageBreak($h)
    {
        // If the height h would cause an overflow, add a new page immediately
        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
        }
    }

    public function NbLines($w, $txt)
    {
        // Computes the number of lines a MultiCell of width w will take
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 and $s[$nb - 1] == "\n") {
            $nb--;
        }
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;

                continue;
            }
            if ($c == ' ') {
                $sep = $i;
            }
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else {
                $i++;
            }
        }

        return $nl;
    }

    public function format_number($number)
    {
        return InvoiceFunctions::format_number($number);
    }

    public function euro_sign()
    {
        return chr(128);
    }

    public function format_time($time, $clock_time = false)
    {
        return InvoiceFunctions::format_time($time, $clock_time);
    }
}
