<?php

namespace App\Http\Controllers;

use Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\MonthClosed;
use Aws\Glacier\GlacierClient;


class GlacierController extends Controller
{
	
	function __construct(){
		// if you wish to use a mix of translations and want to overide the setting in route.php
		//app('translator')->setLocale('de');
		// After you set  app('translator')->getLocale() should give you de;		
		//if ($this->log_sqls) DB::enableQueryLog();
	}

	public function amazon_glacier_push_normal(){
		
		$month_closed = MonthClosed::get_month_closed_for_glacier_push(array('integration' => 0 , 'position' => 1));
		if ((isset($month_closed)) && (is_object($month_closed)) && count($month_closed) ){
			for ($i=0; $i  < count($month_closed); $i++){
				$month_split = explode("-",$month_closed[$i]->month_id);
				
				$filename = "jugendamtrechnungen/Mobam-Mobile-Betreuung-Bamberg-".$month_split[1]."-".$month_split[0].".zip";
				$filename_path = Storage::disk('invoice_zip_path')->path("").$filename;

				if (Storage::disk('invoice_zip_path')->has($filename)){
					
					$options = [
						'version' => 'latest',
						'region'      => env('AWS_GLACIER_REGION'),
						'credentials' => [
							'key'    => env('AWS_GLACIER_KEY'),
							'secret' => env('AWS_GLACIER_SECRET')
						]
					];

					$client = GlacierClient::factory($options);

					try {
						$result = $client->uploadArchive(array(
							'vaultName' => env('AWS_GLACIER_VAULT_NAME'),
							'archiveDescription' => "Mobam-Mobile-Betreuung-Bamberg-".$month_split[1]."-".$month_split[0].".zip",
							'body'      => fopen($filename_path, 'r')
						));
						$archiveId = $result->get('archiveId');
						echo "<br/>Archive id: ".$archiveId;
					}
					catch(\Exception $e) {
						echo "Error!";
						echo "<br/>".$e->getMessage();
					}
					
					
				}
			}
		}
	}

}