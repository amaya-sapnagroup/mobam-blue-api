<?php
namespace App\Models;

 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\AdminHelper;
use Carbon\Carbon;

class MonthClosedIntegration extends Model
{
    use SoftDeletes;
    
     /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $table = 'month_closed_integration';
    protected $fillable = [
        'month', 'open_closed','judgement_id_val','month_locked','pdf_generated','archiveId','archive_name','dateTime','pdf_generated_freelencer','archiveId_freelencer','archive_name_freelencer','dateTime_freelencer','team_meeting_closed','month_id'
      
    ];

    public $timestamps = true;

    public static function boot()
    {
        parent::boot();
        
        /*
        this is commented because when the cron runs we dont have a logged in user
        so whereever it updates please send the created by seperately
        static::creating(function($model){
            $model->created_by = auth()->id();
        });

        static::saving(function ($model){
            $model->updated_by = auth()->id();
        });*/

    }

    public function created_by_user()
    {
        return $this->belongsTo(User::class, 'created_by');        
    }

    public function updated_by_user()
    {
        return $this->belongsTo(User::class, 'updated_by');        
    }

    public function getCreatedAtAttribute($value)
    {
        return AdminHelper::uk_date($value);
    }

    public function getUpdatedAtAttribute($value)
    {
        return AdminHelper::uk_date($value);
    }

    public static function delete_model($id){
        $data 					= 	self::find($id);
        if ($data){
            $data->active		=	2;
            $data->deleted_by	=	auth()->id();
            $data->save();
            $data->delete();
            return array('DELETED',$data->id);
        }else{
            return array('Could not find variable.');
        }
    }

    public static function get_month_closed_for_invoice_zip($params){
        $Query = self::query();
		$Query->select('id', 'month_id');
		$Query->where('month_locked',1);	
        if ($params['position'] == 1){
            $Query->where('pdf_generated',0);	
        }else{
            $Query->where('pdf_generated_freelencer',0);	
        }
		
		return $Query->get();
    }

    public static function update_month_closed_for_invoice_zip($id,$position){
        if (!$position) return;
        $data  = 	self::find($id);
        if ($position == 1){
            $data->pdf_generated	=	1;
        }else{
            $data->pdf_generated_freelencer	=	1;
        }
        
        $data->updated_by = 1;
        $data->save();
    }

    public static function get_month_closed_before_glacier_push($params){
        $Query = self::query();
		$Query->select('id', 'month_id');
		$Query->where('month_locked',1);			
        if ($params['position'] == 1){
            $Query->where('pdf_generated',1);	
            $Query->where('archiveId','');	
        }else{
            $Query->where('pdf_generated_freelencer',1);	
            $Query->where('archiveId_freelencer','');            
        }
		
		return $Query->get();
    }

    public static function update_month_closed_after_glacier_push($id,$args=[]){
        if (!$id) return;
        $data  = 	self::find($id);
        if ($args['position'] == 2){
            $data->archiveId_freelencer	    =	$args['archiveId_freelencer'];
            $data->archive_name_freelencer	=	$args['archive_name_freelencer'];
            $data->dateTime_freelencer      = Carbon::now();
        }else{
            $data->archiveId	=	$args['archiveId'];
            $data->archive_name	=	$args['archive_name'];
            $data->dateTime     = Carbon::now();
        }       
       
        $data->save();
    }
}
