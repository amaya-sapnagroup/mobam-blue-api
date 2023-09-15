<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Notifications\PasswordResetRequest;
use App\Notifications\PasswordResetSuccess;
use App\Models\User;
use App\Models\PasswordReset;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class FileDownloadController extends Controller
{
    public function file_download(Request $request)
    { 
	
		if(isset($_SERVER['PHP_AUTH_USER'])){
			$userEml = 	User::where('email', $_SERVER['PHP_AUTH_USER'])->whereIn('status',array('1'));
			$userEml->selectRaw('users.*');
			$users_data = $userEml->distinct()->get();
			
			if ($users_data && (count($users_data) >0) ){
				if(Hash::check($_SERVER['PHP_AUTH_PW'], $users_data[0]['password'])){
					$data['id'] = $users_data[0]['id'];
					
				}else{
					unset($data['id']);
				}
			}
			
		}
		
		if(!isset($data['id']) && (intval($data['id']) == 0) && ($default_user == 0)){
			header('WWW-Authenticate: Basic realm="Enter your login details"');
			header('HTTP/1.0 401 Unauthorized');
			echo "<h1>Authorization Required</h1>";
			echo "<p>This server could not verify that you are authorized to access the document requested. Either you supplied the wrong credentials (e.g., bad password), or your browser doesn't understand how to supply the credentials required.</p>";
			exit;
		}
		
		if(isset($data['id']) || ($default_user == 1))
		{
			$request->filename =  urldecode($request->filename);
			$file =  env('CONFIG_WEB_FOLDER_PATH')."Downloads/".$request->folder."/".str_replace('%20',' ',$request->filename);
			
			if(Storage::disk('download')->has(str_replace('%20',' ',$request->filename))){
				header("Content-type: application/octet-stream");
				header("Content-Length: " . filesize($file));
				readfile($file);
				return Storage::disk('download')->download($request->filename, str_replace('%20',' ',$request->filename));;
			}
		}
		
    }
}