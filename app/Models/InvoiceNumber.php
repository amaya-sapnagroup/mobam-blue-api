<?php
namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class InvoiceNumber extends Model
{
    
     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'month_year', 'month_year_num','case_name','case_id','invoice','type','invoice_judge','invoice_amount','payment_status','payment_date','paid_amount'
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
    public static function generate_invoice_number($month="01",$year="2001",$case_name="",$case_id=0,$type=1,$invoice_judge=0,$amount=0)
    {
        $max_invoice_number = DB::table('invoice_number')->max('invoice');   
        if ((isset($max_invoice_number)) && ($max_invoice_number > 0)){
            $invoice_number = $max_invoice_number + 1;
        }else{
            $invoice_number = 20000;
        }

        // lets create a save the new invoice number
        $field_array['month_year'] =  __('months.format_1.'.Str::padLeft($month, 2,"0"))." ".$year;
        $field_array['month_year_num'] = Str::padLeft($month, 2,"0")."-".$year;
        $field_array['case_name'] = $case_name;
        $field_array['case_id'] = $case_id;
        $field_array['invoice'] = $invoice_number;
        $field_array['type'] = $type;
        $field_array['invoice_judge'] = $invoice_judge;
        $field_array['invoice_amount'] = $amount;               
        $field_array['payment_date'] = Carbon::now(); 
            
        self::create_new($field_array);

        return $invoice_number;
    }

    public static function create_new($field_array)
    {
        DB::table('invoice_number')->insert($field_array);
    }

}
