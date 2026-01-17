<?php

namespace App\Exports;

use App\Models\InvoiceNumber;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class PaymentStatusExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings
{
    private $tot_rows = 0;

    public function array(): array
    {
        $request = request()->all();
        $returnArr = self::paymentStatuslist(['mod_check' => $request['mod_check'], 'btn_export' => $request['btn_export'], 'show_paid' => $request['show_paid'], 'jugId' => $request['jugId']]);
        $this->tot_rows = count($returnArr);

        return $returnArr;
    }

    public static function paymentStatuslist($params)
    {
        $PaymentStatusGridField_array = ['GID' => 'id', 'invoice' => 'invoice', 'month_val' => 'month_val', 'jud_name' => 'jud_name', 'case_name' => 'case_name', 'invoice_amount' => 'invoice_amount', 'payment_status' => 'payment_status', 'payment_det' => 'payment_det'];

        $PaymentStatusGridTitle_array = ['GID' => 'id', 'invoice' => 'Rechnungsnummer', 'month_val' => 'Datum', 'jud_name' => 'Jugendamt', 'case_name' => 'Fall', 'invoice_amount' => 'Betrag', 'payment_status' => 'Bezahlt', 'payment_det' => 'Bezahlt'];

        $PaymentStatusGridFieldExport_array = ['invoice' => 'invoice', 'month_val' => 'month_val', 'jud_name' => 'jud_name', 'case_name' => 'case_name', 'invoice_amount' => 'invoice_amount', 'payment_det' => 'payment_det'];

        $invoice_number = ((isset($params['invoice_number'])) && ($params['invoice_number'] > 0)) ? $params['invoice_number'] : 0;
        $jugId = ((isset($params['jugId'])) && ($params['jugId'] > 0)) ? $params['jugId'] : 0;
        $grid_data = [];
        $grid = [];
        $row_count = 0;
        // if($invoice_number > 0 || $jugId > 0){
        $Query = InvoiceNumber::query();
        $Query->join('stammdaten as s', 's.id', '=', 'invoice_number.case_id');
        $Query->leftJoin('jugendamt as j', 'j.id', '=', 'invoice_number.invoice_judge');
        $Query->where('s.mod_check', '=', $params['mod_check']);
        if ($invoice_number > 0) {
            $Query->where('invoice_number.invoice', '=', $invoice_number);
        }
        if ($jugId > 0) {
            $Query->where('j.id', '=', $jugId);
        }
        if (isset($params['show_paid'])) {
            if ($params['show_paid'] == 1) {
                $Query->where('invoice_number.payment_status', '=', 1);
            } else {
                $Query->where('invoice_number.payment_status', '=', 0);
            }
        }

        /*if(!isset($params['btn_export'])){
            $total_data				=	$Query->get(DB::raw('count(invoice_number.id) as count_records'));
        }*/

        $Query->orderBy('invoice_number.id', 'asc');
        $Query->orderBy('invoice_number.case_name', 'asc');

        $Query->groupBy('invoice_number.id');
        if (! isset($params['btn_export'])) {
            $page = (is_numeric($params['Page'])) ? $params['Page'] : 1;
        }
        $Query->selectRaw('invoice_number.id,invoice_number.month_year,invoice_number.invoice,invoice_number.month_year,DATE_FORMAT(invoice_number.payment_date, "%d/%m/%Y" ) as payment_date,invoice_number.invoice_amount,invoice_number.case_name,invoice_number.payment_status, if(j.name1!="",j.name1,s.jugendamt_id) as jud_name, if(invoice_number.payment_status=1,CONCAT("Bezahlt am ",DATE_FORMAT(invoice_number.payment_date, "%d.%m.%Y")),"Ausstehend") as payment_det');

        $data_array = $Query->get();

        foreach ($data_array as $k1 => $data) {
            $data['month_val'] = $data['month_year'];
            $data['invoice_amount'] = number_format((float) $data['invoice_amount'], 2, ',', '.');
            if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
                foreach ($PaymentStatusGridFieldExport_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            } else {
                foreach ($PaymentStatusGridField_array as $grd_field => $db_field) {
                    $grid_data[$row_count][$grd_field] = $data[$db_field];
                }
            }

            $row_count++;
        }

        $grid['title'] = $PaymentStatusGridTitle_array;
        $grid['data'] = $grid_data;
        /*if(!isset($params['btn_export'])){
            $grid['total_records']	=	$total_data[0]['count_records'];
        }*/

        if ((isset($params['btn_export']) && $params['btn_export'] == '1')) {
            return $grid_data;
        } else {
            return $grid;
        }
    }

    public function headings(): array
    {
        $request = request()->all();
        $header_arr = ['Rechnungsnummer', 'Datum', 'Jugendamt', 'Fall', 'Betrag', 'Bezahlt'];
        // return $header_arr;

        return [
            ['Jugendamt -'.$request['jud_name']],
            [''],
            $header_arr,
        ];
    }

    public function registerEvents(): array
    {

        return [

            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->getStyle('A3:F3')
                    ->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('c0c0c0');
                // $event->sheet->getStyle("A1:M10000")->getAlignment()->setWrapText(true)->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                // $lastrow = $event->sheet->getActiveSheet()->getHighestRow();
                $this->tot_rows += 3;
                $event->sheet->getDelegate()->getStyle('A3:F'.$this->tot_rows)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

                $event->sheet->getDelegate()->getStyle('A3:F3')
                    ->getFont()
                    ->setBold(true);

                $event->sheet->getDelegate()->getStyle('A1')
                    ->getFont()
                    ->setBold(true);
            },

        ];

    }
}
