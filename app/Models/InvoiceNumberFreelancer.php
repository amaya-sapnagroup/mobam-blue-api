<?php
namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class InvoiceNumberFreelancer extends Model
{
    
    protected $table = 'invoice_number_freelancer';
    //public $timestamps = false;

     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'month', 'year','user_id','user_name','case_name','case_id','invoice_number','invoice_amount','invoice_rate'
    ];
    public $timestamps = true;
    
    /**
     * month - format MM
     * year - format YYYY
     * case_name - passed from print_data call
     * case_id - passed from print_data call
     * type - 1 -> need to find out what this is
     * invoice_judge -> passed as actual_judge
     * amount -> passed as total
     */
    public static function generate_invoice_number($month="01",$year="2001",$user_id=0,$user_name=0,$case_name="",$case_id=0,$amount=0,$invoice_rate=0)
    {
        //update invoice rate for existing invoice entries of 2023 from old system
        $existing = self::where('month',$month)->where('year',$year)->where('user_id',$user_id);
        $existing->where('case_id',$case_id);
        $existing = $existing->first();
        // If entry exists
        if ($existing) {
            
            // If amount or rate has changed, update it
            if(
                bccomp($existing->invoice_amount, $amount, 2) !== 0 ||
                bccomp($existing->invoice_rate, $invoice_rate, 2) !== 0
            ) {
                Log::info((float) $existing->invoice_amount."--inv amt---". (float)$amount);
                Log::info((float) $existing->invoice_rate."--inv rate---". (float) $invoice_rate);
                bccomp($existing->invoice_amount, $amount, 2);
                bccomp($existing->invoice_rate, $invoice_rate, 2);
                $existing->update([
                    'invoice_amount' => $amount,
                    'invoice_rate' => $invoice_rate,
                    'updated_at' => Carbon::now(),
                ]);
            }
            // Return existing invoice number
            return $existing->invoice_number;
        }else{
            // Count how many invoices already exist for this user and year
            $count = self::where('user_id', $user_id)
                ->where('year', $year)
                ->lockForUpdate()
                ->count();

            // Use count + 1 as the next sequence number
            $nextSequence = $count + 1;
            $shortYear = substr($year, -2);
            $invoiceNumber = sprintf('%05d-%s-%06d', $user_id, $shortYear, $nextSequence);

            // Insert new record
            self::create([
                'month' => $month,
                'year' => $year,
                'user_id' => $user_id,
                'user_name' => $user_name,
                'case_name' => $case_name,
                'case_id' => $case_id,
                'invoice_number' => $invoiceNumber,
                'invoice_rate' => $invoice_rate,
                'invoice_amount' => $amount,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
            return $invoiceNumber;
        }
        
    }

}
