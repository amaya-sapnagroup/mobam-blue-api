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


	public function push_to_glacier_mobam_normal(){
		$this->push_to_glacier(array(
				'integration' => 0,
				'position' => 1,
				'folder1' => 'jugendamtrechnungen',
				'filename' => 'Mobam-Mobile-Betreuung-Bamberg-[YYYY]-[MM].zip'
			));
	}

	public function push_to_glacier_mobam_freelancer(){
		$this->push_to_glacier(array(
				'integration' => 0,
				'position' => 2,
				'folder1' => 'freie_mitarbeiter_rechnungen',
				'filename' => 'Mobam-Mobile-Betreuung-Bamberg-[YYYY]-[MM].zip'
			));
	}

	function push_to_glacier($args=null){
		if (!$args) exit();
		
		$month_closed = MonthClosed::get_month_closed_before_glacier_push(array('integration' => $args['integration'] , 'position' => $args['position']));
		/*echo "11<pre>";
		print_r($month_closed);
		exit;*/
		if ((isset($month_closed)) && (is_object($month_closed)) && count($month_closed) ){
			for ($i=0; $i  < count($month_closed); $i++){
				$month_split = explode("-",$month_closed[$i]->month_id);
				
				$archive_zip_name = str_replace(array('[YYYY]','[MM]'), array($month_split[1],$month_split[0]), $args['filename']);
				$filename = $args['folder1']."/".$archive_zip_name;

				echo "<br/>filename: ".$filename;
				
				$filename_path = Storage::disk('invoice_zip_path')->path("").$filename;

				echo "<br/>filename_path: ".$filename_path;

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
							'archiveDescription' => $archive_zip_name,
							'body'      => fopen($filename_path, 'r')
						));
						$archiveId = $result->get('archiveId');

						echo "<br/>archiveId: ".$archiveId;

						// lets update the archive id
						if ($args['position'] == 2){
							MonthClosed::update_month_closed_after_glacier_push($month_closed[$i]->id, array('position' => $args['position'],'archiveId_freelencer' => $archiveId, 'archive_name_freelencer' =>  $archive_zip_name));
							echo "<br/>Updated: ".$month_closed[$i]->id;
						}else{
							MonthClosed::update_month_closed_after_glacier_push($month_closed[$i]->id, array('position' => $args['position'], 'archiveId' => $archiveId, 'archive_name' =>  $archive_zip_name));
							echo "<br/>Updated: ".$month_closed[$i]->id;
						}
						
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