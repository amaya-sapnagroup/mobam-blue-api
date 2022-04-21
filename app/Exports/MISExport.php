<?php

namespace App\Exports;

//use App\Models\User;
//use Illuminate\Http\Request;
use Illuminate\Support\Str;
//use Illuminate\Support\Facades\DB;
//use App\CustomClass\ExportFunctions;
//use App\Models\InvoiceNumber;
use App\CustomClass\MISFunctions;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MISExport implements FromArray,ShouldAutoSize, WithEvents, WithStyles
{
	private $cell_with_black_border = [];
	private $cell_with_bold = [];
	private $cell_with_black_bottom_border = [];
	private $cell_with_black_right_border = [];
	private $cell_merge = [];
	private $cell_with_grey_fill = [];
	private $cell_with_center_align = [];

	public function __construct(array $params)
    {
        $this->month = Str::padLeft( (int) $params['month'] , 2,"0");
        $this->year = (int) $params['year'];
		
    }


    public function array():array
    {
		
		

		$returnArr[] = ["MIS für Feste Mitarbeiter ".__('months.format_1.'.Str::padLeft( $this->month, 2,"0"))." ". $this->year];
		$this->cell_with_bold[] = array("A1");
		$this->cell_with_black_bottom_border[] = "A1:M1";
		$this->cell_merge[] = array('A1:M1');

		$returnArr[] = [" " ," "];
		$this->cell_with_black_bottom_border[] = "A2:M2";
		$this->cell_merge[] = array('A2:M2');

		$returnArr[] = ["Gesamt Arbeitstage" , MISFunctions::working_days_of_month( array('month' => $this->month, 'year' => $this->year)) ];
		$this->cell_with_black_border[] = array("A3:M3");
		$this->cell_merge[] = array('B3:M3');
		$this->cell_with_bold[] = array("A3:M3");

		$returnArr[] = ["","","","","","","","","","","","Gesamtausgaben"];
		$this->cell_with_black_border[] = array("A4:M4");
		$this->cell_merge[] = array('A4:K4','L4:M4') ;
		$this->cell_with_bold[] = array("L4:M4");
		$this->cell_with_center_align[] = array("A4:M4");

		$returnArr[] = ["Betreuer" ,"Fall", "Beratung","Std. am Klient" , "Std. off Klient" , "Fahrzeit" , "Teamzeit", "km in Re. gestellt" , "nicht anrechenbaren Kilometer","Stundensaldo","Umsatz","Personalkosten","DB"];
		$returnArr[] = ["" ,"", "h","h" , "h" , "h" , "h", "" , "", "h" ,"ohne km","",""];
		$this->cell_with_grey_fill[] = array("A5:M5");
		$this->cell_with_center_align[] = array("A5:M6");
		$this->cell_with_bold[] = array("A5:M5");
		$this->cell_with_black_border[] = array("A5:M6");

		$user_data = MISFunctions::user_data(array('month' => $this->month, 'year' => $this->year));		
		
		
		$start_col = 65; $start_row = 7; $next_row = $start_row; 
		if ((is_array($user_data)) && count($user_data)){
			foreach ($user_data as $user_id => $user_details){
				
				if ((isset($user_details['case_details'])) && (is_array($user_details['case_details']))){
					$c = 1; $d=2;
					$row = null;
					$row[$d++] = "Arbeitstage: ".$user_details['working_days_of_user'];
					if (isset($user_details['week_hours_of_user']))									$row[$d++] = "Wochenstd: ".$user_details['week_hours_of_user'];
					if (isset($user_details['monatsstd'])) 											$row[$d++] = "Monatsstd: ".$user_details['monatsstd'];
					if ((isset($user_details['kug_hrs'])) && ($user_details['kug_hrs'] != '')) 		$row[$d++] = "Stunden Kurzarbeit: ".$user_details['kug_hrs'];
					if (isset($user_details['laufender_monat']))									$row[$d++] = "laufender_monat: ".$user_details['laufender_monat'];
					if (isset($user_details['gesamt']))												$row[$d++] = "gesamt:".$user_details['gesamt'];

					$last_row_displayed = 1;

					foreach($user_details['case_details'] as $case_id=>$case_details){

						if ($c == 1) {
							if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)){
								$returnArr[] = [$user_details['user_name'] ,$case_details['name'], $case_details['other_details']['monthly_total'], $case_details['other_details']['monthly_billable'] , $case_details['other_details']['monthly_non_billable'] , $case_details['other_details']['entry_case_array_drive'] , $case_details['other_details']['freelancer_team_hrs'], "xx" , "xx", "xx" , "xx" , "xx" , "xx"];
							}else{
								$returnArr[] = [$user_details['user_name'] , $case_details['name']];
							}
							

							$this->cell_with_bold[][] = "A".$next_row;
							$this->cell_with_black_border[] = array("B".$start_row.":M".$start_row);

						}else{
							if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)){
								$returnArr[] = [ (isset($row[$c]) ? $row[$c] : '') ,$case_details['name'], $case_details['other_details']['monthly_total'], $case_details['other_details']['monthly_billable'] , $case_details['other_details']['monthly_non_billable'] , $case_details['other_details']['entry_case_array_drive'] , "", "xx" , "xx", "xx" , "xx" , "" , ""];
							}else{
								$returnArr[] = [ (isset($row[$c]) ? $row[$c] : '') , $case_details['name']];
							}
							$last_row_displayed = $c;
							
							if (isset($row[$c])) $this->cell_with_black_border[] = array("A".$next_row);



						}
							
						$this->cell_with_bold[][] = "B".$next_row++;
						$this->cell_with_black_border[] = array("B".($start_row+1).":F".$next_row);
						$this->cell_with_black_border[] = array("H".($start_row+1).":K".$next_row);
						$this->cell_with_black_right_border[] = array("L".($start_row+1).":L".$next_row);
						$this->cell_with_black_right_border[] = array("M".($start_row+1).":M".$next_row);

						$c++;
					}
					//$this->cell_with_black_border[] = array("B".$start_row.":F".($next_row-1));
					//$this->cell_with_black_border[] = array("B".$start_row.":F".($next_row-1));

					// if any details are not displayedof the user it will get displayed here
					if ($last_row_displayed < count($row)+1){
						for ($i=$last_row_displayed+1; $i <= count($row)+1; $i++){
							$returnArr[] = [ $row[$i] ];
							$this->cell_with_black_border[] = array("A".$next_row++);
						}						
					}
					
				}

				// sum of all columns
				$returnArr[] = ["Summe" ,"","8,50","8,50"]; 
				$this->cell_with_grey_fill[] = array("A".$next_row.":M".$next_row);
				$this->cell_with_bold[] = array("A".$next_row.":M".$next_row);
				$next_row++;

				// one line gap
				$returnArr[] = [" "]; 
				$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
				$this->cell_with_black_border[] = array('A'.$next_row.':M'.$next_row);
				$next_row++;

				
				
			}

			// final row of grand total
			$returnArr[] = [""];
			$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
			$next_row++;

			$returnArr[] = [""];
			$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
			$next_row++;

			$returnArr[] = ["Gesamt" ,"","8,50","8,50"];
			$this->cell_with_bold[] = array('A'.$next_row.':M'.$next_row);
			$this->cell_with_grey_fill[] = array('A'.$next_row.':M'.$next_row);
			
		}


		return $returnArr;
      
    }
	

	/**
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

				// DEFAULT FOR ALL CELLS
				$event->sheet->setShowGridlines(false);
				$event->sheet->getStyle("A1:M100")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
				$event->sheet->freezePane('A7');
				$event->sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(40);
				$event->sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(40);
				$event->sheet->getColumnDimension('M')->setAutoSize(false)->setWidth(10);
				
				// SELECTED STYLES TO OVERRIDE DEFAULT
				foreach ($this->cell_with_bold as $cell_range_arr){
					if (is_array($cell_range_arr)){
						foreach ($cell_range_arr as $cell_range){
							$event->sheet->getStyle($cell_range)->applyFromArray([                   
								'font' => [
									'bold' => true
								],
							]);
						}						
					}
					
				}
				foreach ($this->cell_with_black_border as $cell_range_arr){
					if (is_array($cell_range_arr)){
						foreach ($cell_range_arr as $cell_range){
							$event->sheet->getStyle($cell_range)->applyFromArray([                   
								'borders' => [												
									'allBorders' => [
										'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
										'color' => ['argb' => '000000'],
									],
								],
							]);
						}
					}					
				}
				foreach ($this->cell_with_black_bottom_border as $cell_range){
					$event->sheet->getStyle($cell_range)->applyFromArray([                   
						'borders' => [
							'outline' => [
								'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
								'color' => ['argb' => '000000'],
							],
						],
					]);
				}
				foreach ($this->cell_with_grey_fill as $cell_range_arr){
					if (is_array($cell_range_arr)){
						foreach ($cell_range_arr as $cell_range){
							$event->sheet->getStyle($cell_range)->applyFromArray([                   
								'fill' => [
									'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
									
									'color' => [
										'argb' => '00C0C0C0',
									],
									
								],
							]);
						}
					}					
				}


				foreach ($this->cell_with_black_right_border as $cell_range_arr){
					if (is_array($cell_range_arr)){
						foreach ($cell_range_arr as $cell_range){
							$event->sheet->getStyle($cell_range)->applyFromArray([                   
								'borders' => [												
									'right' => [
										'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
										'color' => ['argb' => '000000'],
									],
								],
							]);
						}
					}					
				}

				foreach ($this->cell_with_center_align as $cell_range_arr){
					if (is_array($cell_range_arr)){
						foreach ($cell_range_arr as $cell_range){
							$event->sheet->getStyle($cell_range)->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
						}
					}					
				}				
				
				foreach ($this->cell_merge as $cell_range_arr){
					if (is_array($cell_range_arr)){
						foreach ($cell_range_arr as $cell_range){
							$event->sheet->getDelegate()->mergeCells($cell_range);
						}
					}					
				}

            }
        ];
    }
    
	public function styles(Worksheet $sheet)
    {
		
        //$sheet->getStyle('B')->getFont()->setBold(true);
    }
	

}
?>