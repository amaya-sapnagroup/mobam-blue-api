<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
		
	private $fpdf;
	
	public static $sortByOptions = [ 
			[ 'value' => 1, 'label'=>'Fallname'] , 
			[ 'value' => 2, 'label'=>'Rechungsbetrag aufsteigend'] ,
			[ 'value' => 3, 'label'=>'Rechungsbetrag absteigend'] ,
			[ 'value' => 4, 'label'=>'Rechnungsnummer']
		];

	// Fall list
	public function fall_drop_list()
	{
		$Query = DB::table('stammdaten as s');
		$Query->select('s.id as value', 's.case_name as label');
		return $cases = $Query->get();
		
	}

	public function invoice_init()
	{
		$return_data['sortByOptionsDefaultIndex'] = 0;
		$return_data['sortByOptions'] = self::$sortByOptions;
		$return_data['caseDrpOptions'] = $this->fall_drop_list();
		return $return_data;
	}

	/**
	 * Function to generate the pdf using FPDF library
	 */
	public function pdf_generate()
	{

		$this->fpdf = new Fpdf;
		$this->fpdf->AddPage("L", 'A4');
        $this->fpdf->SetFont('Courier', 'B', 18);
		$this->fpdf->Cell(50, 25, 'Hello World test 123!');
		//$this->fpdf->Output('D');
		//$this->fpdf->Output(storage_path('app/invoice/invoice.pdf'),'F');
		$generated_file = $this->fpdf->Output('S');
		$filename = "invoices/invoice_".time().'.pdf';
		Storage::disk('local')->put($filename, $generated_file);
		//Storage::putFileAs('invs', $generated_file ,"invoice_".time().'.pdf');
       	return response(['message' => 'SUCCESS', 'path' => storage_path($filename) ], 422);

	}

	
	
}