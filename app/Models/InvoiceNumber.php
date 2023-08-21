<?php
namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class InvoiceNumber extends Model
{
    
    protected $table = 'invoice_number';
    public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'month_year', 'month_year_num','case_name','case_id','invoice','invoice_unique','type','invoice_judge','invoice_amount','payment_status','payment_date','paid_amount','invoice_rate'
    ];

    
    /**
     * month - format MM
     * year - format YYYY
     * case_name - passed from print_data call
     * case_id - passed from print_data call
     * type - 1 -> need to find out what this is
     * invoice_judge -> passed as actual_judge
     * amount -> passed as total
     */
    public static function generate_invoice_number($month="01",$year="2001",$case_name="",$case_id=0,$type=1,$invoice_judge=0,$amount=0,$invoice_rate=0)
    {
        
        $current_year = Carbon::now()->format('Y');
        $month_year = Str::padLeft($month, 2,"0")."-".$year;

        if($invoice_judge > 0){
            $last_month_date = date("Y-m-t", mktime(0,0,0, Str::padLeft($month, 2,"0") ,1, $year));
        }

        if(!empty($invoice_rate)){
            $last_month_date_rate = date("Y-m-t", mktime(0,0,0, Str::padLeft($month, 2,"0") ,1, $year));
        }

        //update invoice rate for existing invoice entries of 2023 from old system
        $Query = self::where('month_year_num',$month_year)->where('case_id',$case_id)->where('type',$type);
        $Query->where('month_year_num', 'LIKE', "%-{$current_year}");

        if (($invoice_judge > 0) && ($last_month_date >= "2013-02-28")){
            $Query->where('invoice_judge',$invoice_judge);
        }
        $invoice_rate_check = $Query->select('id','invoice','case_id','invoice_rate')->first();
        if ((isset($invoice_rate_check)) && (is_object($invoice_rate_check)) && (empty($invoice_rate_check->invoice_rate))){

            // update the invoice rate
            self::where('id', $invoice_rate_check->id)->update(['invoice_rate' => $invoice_rate]);
            
        }
        //end of update invoice rate for 2023 invoicies

        // check if the invoice exists
        $Query = self::where('month_year_num',$month_year)->where('case_id',$case_id)->where('type',$type);
        if (($invoice_judge > 0) && ($last_month_date >= "2013-02-28")){
            $Query->where('invoice_judge',$invoice_judge);
        }

        if (!empty($invoice_rate) && ($last_month_date_rate > "2022-12-31")){
            $Query->where('invoice_rate',$invoice_rate);
        }

        $invoice_check = $Query->select('id','invoice','case_id')->first();
        if ((isset($invoice_check)) && (is_object($invoice_check)) && ($invoice_check->invoice > 0)){
            

            $invoice_number = $invoice_check->invoice;

            // update the invoice total
            self::where('id', $invoice_check->id)->update(['invoice_amount' => (float) $amount]);
            
        }else{
            
            $max_invoice_number = self::max('invoice');   
            if ((isset($max_invoice_number)) && ($max_invoice_number > 0)){
                $invoice_number = $max_invoice_number + 1;
            }else{
                $invoice_number = 20000;
            }

            // lets create a save the new invoice number
            $field_array['month_year'] =  __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;
            $field_array['month_year_num'] = $month_year;
            $field_array['case_name'] = $case_name;
            $field_array['case_id'] = $case_id;
            $field_array['invoice'] = $invoice_number;
            $field_array['invoice_unique'] = $invoice_number;
            $field_array['type'] = $type;
            $field_array['invoice_judge'] = (isset($invoice_judge))? $invoice_judge : 0;
            $field_array['invoice_amount'] = $amount;               
            $field_array['payment_date'] = Carbon::now(); 
            $field_array['invoice_rate'] = (!empty($invoice_rate))? $invoice_rate : 0;
            self::create($field_array);

        }
        return $invoice_number;
    }

    public static function update_paid_amount($id,$paid_amount,$total)
    {
        if($id > 0){
            $paid_amount_int = str_replace(".", "",$paid_amount);
		    $paid_amount_int = str_replace(",", ".",$paid_amount_int);

            $total_int = str_replace(".", "",$total);
		    $total_int = str_replace(",", ".",$total_int);

            $cell_color ='green';
            if($total_int > $paid_amount_int){
                $cell_color = 'red';
            }

            //$paid_amount = str_replace(",", ".", $paid_amount);
            // update the invoice total
            self::where('id', $id)->update(['paid_amount' => $paid_amount]);
        }
        return ['status'=>'success','cell_color'=>$cell_color];
    }

}
