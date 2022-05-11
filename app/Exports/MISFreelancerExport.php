<?php

namespace App\Exports;

//use App\Models\User;
//use Illuminate\Http\Request;
use Illuminate\Support\Str;
//use Illuminate\Support\Facades\DB;
//use App\CustomClass\ExportFunctions;
use App\Helpers\AdminHelper;
use App\CustomClass\MISFunctions;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MISFreelancerExport implements FromArray,ShouldAutoSize, WithEvents
{
	
	private $cell_with_bold = [];
	private $cell_merge = [];
	private $cell_with_grey_fill = [];
	private $cell_with_center_align = [];

	public function __construct(array $params)
    {
        $this->raw_month = (($params['month'] != '') && ($params['month'] != '0')) ?  $params['month'] : 0;
        $this->month = (($params['month'] != '') && ($params['month'] != '0')) ?  Str::padLeft( (int) $params['month'] , 2,"0") : 0;
        $this->year = (int) $params['year'];
        $this->user_id = (int) ((isset($params['user_id'])) ? $params['user_id'] : 0);
		$this->jud_id = (int) (isset($params['jud_id'])) ? $params['jud_id'] : 0;
		
    }
	
	function get_excel_rows_data($params)
	{

		list($user_data,$month_data) = MISFunctions::user_data(array('month' => $params['month'], 'year' => $params['year'], 'user_id' => $params['user_id'], 'jud_id' => $params['jud_id'] , 'fester' => 1));		

		/*echo "<pre>";
		print_r($user_data);
		exit;*/

		$returnArr = [];
		$start_row = $params['start_row'];
		$next_row = $start_row; 

		$final_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0 ,'G' => 0, 'H' => 0 ];

		if ((is_array($user_data)) && count($user_data)){
			$returnArr[] = ["MIS für Freie Mitarbeiter ". (($params['month'] != 0) ?  __('months.format_1.'.Str::padLeft( $params['month'], 2,"0"))." " : ""). $params['year']];
			$this->cell_with_bold[] = array("A".$next_row);
			$this->cell_merge[] = array('A'.$next_row.':H'.$next_row);
			$next_row++;

			$returnArr[] = [""];
			$this->cell_merge[] = array('A'.$next_row.':H'.$next_row);
			$next_row++;

			$returnArr[] = ["Arbeitstage","20"];
			$this->cell_merge[] = array('B'.$next_row.':H'.$next_row);
			$this->cell_with_bold[] = array("A".$next_row.":B".$next_row);
			$next_row++;

			$returnArr[] = ["Betreuer","Fall","Gesamtstd.","km in Re. gestellt","nicht anrechenbaren Kilometer","Rechnung an JA","Rechnung an MOBAM","DB"];
			$this->cell_with_bold[] = array("A".$next_row.":H".$next_row);
			$this->cell_with_grey_fill[] = array("A".$next_row.":H".$next_row);
			$this->cell_with_center_align[] = array("A".$next_row.":H".$next_row);
			$next_row++;

			$returnArr[] = ["","","(H).","","","€","€","€"];
			$this->cell_with_bold[] = array("A".$next_row.":H".$next_row);
			$this->cell_with_grey_fill[] = array("A".$next_row.":H".$next_row);
			$this->cell_with_center_align[] = array("A".$next_row.":H".$next_row);
			$next_row++;

			$c = 1; 
			foreach ($user_data as $user_id => $user_details){
				$col_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0 ,'G' => 0, 'H' => 0];

				$d = $next_row;

				// team hours
				$team_hours = (isset($user_details['user_freelancer_entries']['month_hours_total']))? $user_details['user_freelancer_entries']['month_hours_total'] : 0;
				$freelancer_rate = (isset($user_details['user_freelancer_entries']['freelancer_rate']))? $user_details['user_freelancer_entries']['freelancer_rate'] : 0;
				$team_hours_total = $team_hours * $freelancer_rate;

				

				
				$returnArr[] = [$user_details['user_name'] ,"Team-Std.", AdminHelper::format_number($team_hours), AdminHelper::format_number(0),AdminHelper::format_number(0),AdminHelper::format_number(0), $team_hours ."*". $freelancer_rate."=".AdminHelper::format_number($team_hours_total)   ];

				$col_totals['C'] += $team_hours;
				$col_totals['G'] += $team_hours_total;

				$next_row++;

				foreach($user_details['case_details'] as $case_id=>$case_details){
					

					if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)){

						
						
						$monthly_total_hrs = (isset($case_details['other_details']['monthly_total_hrs']))? $case_details['other_details']['monthly_total_hrs'] : 0;

						
						// Col F
						$row_hours_total1 = ($case_details['other_details']['monthly_billable_hrs'] * $case_details['other_details']['hourly_rate_for_case']) + ($case_details['other_details']['entry_case_array_billable_kms'] * $case_details['other_details']['km_charge_for_office']) ;
						
						
						// IN old system the formular is
						// Monthly hours * hourly rate + Non billa kms * km charge from case + Billa hours * km charge for freelancer from youth office.
						// Col G
						$row_hours_total2 = ($monthly_total_hrs * $freelancer_rate) + (($case_details['other_details']['entry_case_array_nonbillable_kms'] + $case_details['other_details']['entry_case_array_billable_kms']) * $case_details['other_details']['km_charge']);
						

						$returnArr[] = ["",$case_details['name'], AdminHelper::format_number( $monthly_total_hrs), AdminHelper::format_number((isset($case_details['other_details']['entry_case_array_billable_kms']))? $case_details['other_details']['entry_case_array_billable_kms'] : 0 ), AdminHelper::format_number((isset($case_details['other_details']['entry_case_array_nonbillable_kms']))? $case_details['other_details']['entry_case_array_nonbillable_kms'] : 0 ),   AdminHelper::format_number($row_hours_total1)   ,  AdminHelper::format_number($row_hours_total2)  ];

						$col_totals['C'] += $monthly_total_hrs ;
						$col_totals['D'] += (isset($case_details['other_details']['entry_case_array_billable_kms']))? $case_details['other_details']['entry_case_array_billable_kms'] : 0 ;
						$col_totals['E'] += (isset($case_details['other_details']['entry_case_array_nonbillable_kms']))? $case_details['other_details']['entry_case_array_nonbillable_kms'] : 0 ;
						$col_totals['F'] +=  $row_hours_total1;

						
						$col_totals['G'] +=  $row_hours_total2;

						$next_row++;
						$c++;
					}

					
				}

				$this->cell_with_bold[] = array("A".$d.":B".($next_row-1));

				$final_totals['C'] += $col_totals['C'];
				$final_totals['D'] += $col_totals['D'];
				$final_totals['E'] += $col_totals['E'];
				$final_totals['F'] += $col_totals['F'];
				$final_totals['G'] += $col_totals['G'];
				$final_totals['H'] += $col_totals['H'];

				$returnArr[] = ["Summe","",AdminHelper::format_number($col_totals['C']),AdminHelper::format_number($col_totals['D']),AdminHelper::format_number($col_totals['E']) , AdminHelper::format_number($col_totals['F']), AdminHelper::format_number($col_totals['G']), AdminHelper::format_number($col_totals['H'])];
				$this->cell_with_grey_fill[] = array("A".$next_row.":H".$next_row);		
				$this->cell_with_bold[] = array("A".$next_row.":H".$next_row);
				$next_row++;

				$returnArr[] = [""];
				$this->cell_merge[] = array('B'.$next_row.':H'.$next_row);	
				$next_row++;
				
			}
			
			$returnArr[] = [""];
			$this->cell_merge[] = array('B'.$next_row.':H'.$next_row);	
			$next_row++;
			$returnArr[] = [""];
			$this->cell_merge[] = array('B'.$next_row.':H'.$next_row);	
			$next_row++;

			$returnArr[] = ["Gesamt","",AdminHelper::format_number($final_totals['C']),AdminHelper::format_number($final_totals['D']),AdminHelper::format_number($final_totals['E']) , AdminHelper::format_number($final_totals['F']), AdminHelper::format_number($final_totals['G']), AdminHelper::format_number($final_totals['H']) ];
			$this->cell_with_grey_fill[] = array("A".$next_row.":H".$next_row);		
			$this->cell_with_bold[] = array("A".$next_row.":H".$next_row);
			$next_row++;

		}
		return $returnArr;
	}

	function get_excel_rows_dataOLD($params)
	{
		list($user_data,$month_data) = MISFunctions::user_data(array('month' => $params['month'], 'year' => $params['year'], 'user_id' => $params['user_id'], 'jud_id' => $params['jud_id']));		

		$returnArr = [];
		$start_row = $params['start_row'];
		$next_row = $start_row; 

		if ((is_array($user_data)) && count($user_data)){
			$returnArr[] = ["MIS für Feste Mitarbeiter ". (($params['month'] != 0) ?  __('months.format_1.'.Str::padLeft( $params['month'], 2,"0"))." " : ""). $params['year']];
			$this->cell_with_bold[] = array("A".$next_row);
			$this->cell_with_black_bottom_border[] = "A".$next_row.":M".$next_row;
			$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
			$next_row++;
			
			$returnArr[] = [" " ," "];
			$this->cell_with_black_bottom_border[] = "A".$next_row.":M".$next_row;
			$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
			$next_row++;

			$returnArr[] = ["Gesamt Arbeitstage" , str_replace(".",",",$month_data['working_days']) ];
			$this->cell_with_black_border[] = array("A".$next_row.":M".$next_row);
			$this->cell_merge[] = array('B'.$next_row.':M'.$next_row);
			$this->cell_with_bold[] = array("A".$next_row.":M".$next_row);
			$next_row++;

			$returnArr[] = ["","","","","","","","","","","","Gesamtausgaben"];
			$this->cell_with_black_border[] =array("A".$next_row.":M".$next_row);
			$this->cell_merge[] = array('A'.$next_row.':K'.$next_row,'L'.$next_row.':M'.$next_row) ;
			$this->cell_with_bold[] = array("L".$next_row.":M".$start_row);
			$this->cell_with_center_align[] = array("A".$next_row.":M".$next_row);
			$next_row++;

			$returnArr[] = ["Betreuer" ,"Fall", "Beratung","Std. am Klient" , "Std. off Klient" , "Fahrzeit" , "Teamzeit", "km in Re. gestellt" , "nicht anrechenbaren Kilometer","Stundensaldo","Umsatz","Personalkosten","DB"];
			$returnArr[] = ["" ,"", "h","h" , "h" , "h" , "h", "" , "", "h" ,"ohne km","",""];
			$this->cell_with_grey_fill[] = array("A".$next_row.":M".$next_row);
			$this->cell_with_center_align[] = array("A".$next_row.":M".($next_row+1));
			$this->cell_with_bold[] = array("A".$next_row.":M".$next_row);
			$this->cell_with_black_border[] = array("A".$next_row.":M".($next_row+1));
			$next_row = $next_row + 2;
		}
		
		
		
		$final_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0 ,'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0 , 'M' => 0 ];

		if ((is_array($user_data)) && count($user_data)){

			
			$start_col = 65; 
			

			foreach ($user_data as $user_id => $user_details){

				$col_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0 ,'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0 , 'M' => 0 ];

				
				if ((isset($user_details['case_details'])) && (is_array($user_details['case_details']))){
					$c = 1; $d=2;
					$row = null;
					$row[$d++] = "Arbeitstage:    ".str_replace(".",",",$user_details['working_days_of_user']);
					if (isset($user_details['week_hours_of_user']))									$row[$d++] = "Wochenstd:    ".AdminHelper::format_number($user_details['week_hours_of_user']);
					if (isset($user_details['monatsstd'])) 											$row[$d++] = "Monatsstd:    ".AdminHelper::format_number($user_details['monatsstd']);
					if ((isset($user_details['kug_hrs'])) && ($user_details['kug_hrs'] > 0)) 		$row[$d++] = "Stunden Kurzarbeit:    ".AdminHelper::format_number($user_details['kug_hrs']);
					if (isset($user_details['laufender_monat']))									$row[$d++] = $user_details['laufender_monat_label'].":    ".AdminHelper::format_number($user_details['laufender_monat']);
					if (isset($user_details['base_hours_minus_diff']))								$row[$d++] = $user_details['base_hours_minus_diff_label'].":    ".AdminHelper::format_number(abs($user_details['base_hours_minus_diff']));
					if (isset($user_details['holidays_left']))										$row[$d++] = "Urlaubssaldo:    ".AdminHelper::format_number($user_details['holidays_left']);

					$last_row_displayed = 1;

					$col_totals = ['C' => 0, 'D' => 0, 'E' => 0, 'F' => 0 ,'G' => 0, 'H' => 0, 'I' => 0, 'J' => 0, 'K' => 0, 'L' => 0];
					
					foreach($user_details['case_details'] as $case_id=>$case_details){
						
						if ($c == 1) {
							if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)){
								$returnArr[] = [$user_details['user_name'] ,$case_details['name'], AdminHelper::format_number($case_details['other_details']['monthly_total_hrs']), AdminHelper::format_number($case_details['other_details']['monthly_billable_hrs']) , AdminHelper::format_number($case_details['other_details']['monthly_non_billable_hrs']) , AdminHelper::format_number($case_details['other_details']['entry_case_array_drive']), AdminHelper::format_number($case_details['other_details']['freelancer_team_hrs']), AdminHelper::format_number($case_details['other_details']['entry_case_array_billable_kms']), AdminHelper::format_number($case_details['other_details']['entry_case_array_nonbillable_kms']), AdminHelper::format_number($case_details['other_details']['grand_monthly_total_hrs']) , AdminHelper::format_number($case_details['other_details']['case_total']) , AdminHelper::format_number($case_details['other_details']['user_sallery']) , ""];

								$col_totals['L'] =  $case_details['other_details']['user_sallery'];
								$col_totals['G'] = $case_details['other_details']['freelancer_team_hrs'];
							}else{
								$returnArr[] = [$user_details['user_name'] , $case_details['name']];
							}
							

							$this->cell_with_bold[][] = "A".$next_row;
							$this->cell_with_black_border[] = array("B".$next_row.":M".$next_row);

							
						}else{
							if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)){
								$returnArr[] = [ (isset($row[$c]) ? $row[$c] : '') ,$case_details['name'], AdminHelper::format_number($case_details['other_details']['monthly_total_hrs']), AdminHelper::format_number($case_details['other_details']['monthly_billable_hrs']) , AdminHelper::format_number($case_details['other_details']['monthly_non_billable_hrs']) , AdminHelper::format_number($case_details['other_details']['entry_case_array_drive']) , "", AdminHelper::format_number($case_details['other_details']['entry_case_array_billable_kms']) , AdminHelper::format_number($case_details['other_details']['entry_case_array_nonbillable_kms']), AdminHelper::format_number($case_details['other_details']['grand_monthly_total_hrs']) , AdminHelper::format_number($case_details['other_details']['case_total']) ,  "" , ""];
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

						if ((isset($case_details['other_details'])) && ($case_details['other_details'] != null)){
							$col_totals['C'] = ((!isset($col_totals['C'])) && (array_key_exists('C',$col_totals)))  ? $case_details['other_details']['monthly_total_hrs'] : ((float) $col_totals['C'] + $case_details['other_details']['monthly_total_hrs']);
							$col_totals['D'] = ((!isset($col_totals['D'])) && (array_key_exists('D',$col_totals)))  ? $case_details['other_details']['monthly_billable_hrs'] : ((float) $col_totals['D'] + $case_details['other_details']['monthly_billable_hrs']);
							$col_totals['E'] = ((!isset($col_totals['E'])) && (array_key_exists('E',$col_totals)))  ? $case_details['other_details']['monthly_non_billable_hrs'] : ((float) $col_totals['E'] + $case_details['other_details']['monthly_non_billable_hrs']);
							$col_totals['F'] = ((!isset($col_totals['F'])) && (array_key_exists('F',$col_totals)))  ? $case_details['other_details']['entry_case_array_drive'] : ((float) $col_totals['F'] + $case_details['other_details']['entry_case_array_drive']);							
							$col_totals['H'] = ((!isset($col_totals['H'])) && (array_key_exists('H',$col_totals)))  ? $case_details['other_details']['entry_case_array_billable_kms'] : ((float) $col_totals['H'] + $case_details['other_details']['entry_case_array_billable_kms']);
							$col_totals['I'] = ((!isset($col_totals['I'])) && (array_key_exists('I',$col_totals)))  ? $case_details['other_details']['entry_case_array_nonbillable_kms'] : ((float) $col_totals['I'] + $case_details['other_details']['entry_case_array_nonbillable_kms']);
							$col_totals['J'] = ((!isset($col_totals['J'])) && (array_key_exists('J',$col_totals)))  ? $case_details['other_details']['grand_monthly_total_hrs'] : ((float) $col_totals['J'] + $case_details['other_details']['grand_monthly_total_hrs']);
							$col_totals['K'] = ((!isset($col_totals['K'])) && (array_key_exists('K',$col_totals)))  ? $case_details['other_details']['case_total'] : ((float) $col_totals['K'] + $case_details['other_details']['case_total']);

							
						}

						$c++;
					}
					 
					// if any details are not displayedof the user it will get displayed here
					if ($last_row_displayed < count($row)+1){
						for ($i=$last_row_displayed+1; $i <= count($row)+1; $i++){
							$returnArr[] = [ $row[$i] ];
							$this->cell_with_black_border[] = array("A".$next_row++);
						}						
					}
					
				}

				$col_totals['M'] = $col_totals['K'] - $col_totals['L'];

				$final_totals['C'] += $col_totals['C'];
				$final_totals['D'] += $col_totals['D'];
				$final_totals['E'] += $col_totals['E'];
				$final_totals['F'] += $col_totals['F'];
				$final_totals['G'] += $col_totals['G'];
				$final_totals['H'] += $col_totals['H'];
				$final_totals['I'] += $col_totals['I'];
				$final_totals['J'] += $col_totals['J'];
				$final_totals['K'] += $col_totals['K'];
				$final_totals['L'] += $col_totals['L'];
				$final_totals['M'] += $col_totals['M'];

				// sum of all columns
				$returnArr[] = ["Summe" ,"", AdminHelper::format_number($col_totals['C']), AdminHelper::format_number($col_totals['D']),  AdminHelper::format_number($col_totals['E']),  AdminHelper::format_number($col_totals['F']),  AdminHelper::format_number($col_totals['G']),  AdminHelper::format_number($col_totals['H']) ,  AdminHelper::format_number($col_totals['I']),  AdminHelper::format_number($col_totals['J']) ,  AdminHelper::format_number($col_totals['K']),  AdminHelper::format_number($col_totals['L']) , AdminHelper::format_number($col_totals['M']) ]; 
				$this->cell_with_grey_fill[] = array("A".$next_row.":M".$next_row);
				$this->cell_with_bold[] = array("A".$next_row.":M".$next_row);
				$next_row++;

				// one line gap
				$returnArr[] = [" "]; 
				$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
				$this->cell_with_black_border[] = array('A'.$next_row.':M'.$next_row);
				$next_row++;

				
				
			}

			$returnArr[] = [""];
			$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
			$next_row++;

			$returnArr[] = [""];
			$this->cell_merge[] = array('A'.$next_row.':M'.$next_row);
			$next_row++;

			
			
		}


		return array($returnArr,$next_row,$final_totals);
	}

    public function array():array
    {
		
		// for yearly report when month is not selected and only year is passed.
		
		$start_row = 1;
		
				
		$returnArr = $this->get_excel_rows_data(array('month' => $this->month, 'year' => $this->year, 'user_id' => $this->user_id , 'jud_id' =>$this->jud_id, 'start_row' => $start_row));

		/*echo "<pre>";
		print_r($returnArr);
		exit;*/

		/*$returnArr[] = ["MIS für Feste Mitarbeiter"];*/
		return  $returnArr;

		
      
    }

	/**
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

				// DEFAULT FOR ALL CELLS
				$event->sheet->setShowGridlines(true);
				$event->sheet->getStyle("A1:H100")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
				$event->sheet->freezePane('A6');
				$event->sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(40);
				$event->sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(40);
				$event->sheet->getColumnDimension('H')->setAutoSize(false)->setWidth(10);
				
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
	

	 

}
?>