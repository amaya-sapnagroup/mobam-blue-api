<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
		
	private $fpdf;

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