<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Helpers\StringHelper;
use App\Models\FileUpload;

trait FileUploadTrait {

    /**
     * Does very basic image validity checking and stores it.
     * @Notice: This is not an alternative to the model validation for this field.
     *
     * @param Request $request
     * @param $directory - local, public
     * @return $this|false|string
     */


    // public function verifyAndStoreImage( Request $request, $directory = '' ) {
      
    //     // pending: 
    //     // need to validate the type of images
    //     // creation of thumbnails


    //     // $this->validate($request, [

	//     	//'title' => 'required',

    //         //'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',

    //     //]);
    //     //
    //     if ($request->file('FileData')->isValid()){

    //         $file = $request->file('FileData');
    //         // Other method to store uploaded file inside app/images folder            
    //         //$file->store('images');
    //         //'its file valid: '.$file->path()." and extension is ".$file->extension()

    //         // Lets store the image file
    //         $filename = StringHelper::str_sanitize(StringHelper::str_lower(pathinfo($request->file('FileData')->getClientOriginalName(), PATHINFO_FILENAME)));
    //         $extension = StringHelper::str_lower($file->extension());
    //         $path = Storage::putFileAs($directory.'/avatars', $request->file('FileData'),$filename."_".time().'.'.$extension);

    //         if (Storage::exists($path)) {
    //             return response()->json([
    //                 'message' => 'file upload is successful',
    //                 'imagepath' => $path
    //             ]);
    //         }else{
    //             return response()->json([
    //                 'message' => 'FILE_UPLOAD_FAILED'                   
    //             ]);
    //         }
    //     }else{
    //         return response()->json([
	// 			'message' => 'FILE_UPLOAD_FAILED'
	// 		]);
    //     }        

    //     return null;

    // }

    // function verifyAndStoreDocument(Request $request, $directory = '',$slot = 1, $module_name=''){
        
    //     try {

    //         if ($request->file('FileData') && $request->file('FileData')->isValid()){
    //             $file = $request->file('FileData');
    //             $filename = StringHelper::str_sanitize(StringHelper::str_lower(pathinfo($request->file('FileData')->getClientOriginalName(), PATHINFO_FILENAME)));
    //             $extension = StringHelper::str_lower(pathinfo($request->file('FileData')->getClientOriginalName(), PATHINFO_EXTENSION));
    //             $full_file_name = $filename."_".time().'.'.$extension;
    //             $path = Storage::putFileAs($directory.'/uploads', $request->file('FileData'),$full_file_name);
    
               
    //             // lets store in table
    //             try
    //             {
    //                 $dbStore  = 	FileUpload::create([
    //                     'src_id' => 1,
    //                     'src_table' => 'stammdaten',
    //                     'upload_type' => ($request->file('FileData')->getType()) ? $request->file('FileData')->getType() : 'file',
    //                     'dir_path' => $path,
    //                     'filename' => $full_file_name,
    //                     'file_type' => mime_content_type($request->file('FileData')->getRealPath()), // gets the file at tmp/ 
    //                     'file_size' => $request->file('FileData')->getSize(),
    //                     'slot_no' => 1,
    //                     'module_name' => $module_name,                        
    //                     'status' => 1                        
    //                 ]);
    //             }
    //             catch (\Exception $e) 
    //             {			
    //                 return $e;
    //             }

    //             if (Storage::exists($path)) {
    //                 $res = array(
    //                     'message' => 'FILE_UPLOAD_SUCCESS',
    //                     'filepath' => $path,
    //                     'dbStore' => $dbStore
    //                 );                    
    //             }else{
    //                 $res = array(
    //                     'message' => 'FILE_UPLOAD_FAILED'                
    //                 );                   
    //             }
    //             return (object) $res;
                
    //         }else{
    //             $res = array(
    //                 'message' => 'FILE_UPLOAD_FAILED'                
    //             );
    //             return (object) $res;
               
    //         }  
    //     }
    //     catch(Exception $e) {
    //         $res = array(
    //             'message' => 'FILE_UPLOAD_FAILED' ,
    //             'error' => $e              
    //         );
    //         return (object) $res;
    //     }
        
    //     return null;
    // }

    // /**
    //  * This Function will delete a single file from the specified directory
    //  * When giving the path it should be the path after the storage root (/storage/app)
    //  * To use inside another controller you can call $this->deleteFile('public/avatars/filename.png');
    //  */
    // public function deleteFile($filePath,$disk='public'){
    //     // Pending: specify the visible as well so we check respective fodler
    //     //TO TRY: if (Storage::disk('s3')->exists('file.jpg')) {
    //     //if(Storage::exists($filePath)) {
    //     if (Storage::disk($disk)->exists($filePath)) {
    //         Storage::delete($filePath);
    //         return response()->json([
	// 			'message' => 'File deleted successfully.'                
	// 		]);
    //     }else{
    //         return response()->json([
	// 			'message' => 'File not found.'                
	// 		]);
    //     }        
    // }


    // /**
    //  * This function will delete entire directory inside the storage/app folder
    //  * To use inside another controller you can call $this->deleteDirectory('public/avatars');
    //  * This would delete the directory and its contents at storage/app/public/avatars
    //  * @param $dirPath - example: 'images'
    //  * @return Illuminate\Http\JsonResponse
    // */
    // public function deleteDirectory($dirPath){
    //     if(Storage::exists($dirPath)) {
    //         Storage::deleteDirectory($dirPath);
    //         return response()->json([
	// 			'message' => 'Directory deleted.'                
	// 		]);
    //     }else{
    //         return response()->json([
	// 			'message' => 'Directory not found.'                
	// 		]);
    //     }
    // }

    // /**
    //  * Function which returns the file url so it can be set to src of image tag
    //  * @param $filePath - avatars/user_1630413265.png
    //  * To use you can call inside your controller $this->retrieveFileUrl('avatars/user_1630413265.png');
    //  */
    // public function retrieveFileUrl($filePath=''){
    //     // check if the file really exists
    //     if (Storage::disk('public')->exists($filePath)) {
    //         $url = Storage::url($filePath);
    //         return $url;
    //     }else{
    //         return "FILE_NOT_FOUND";
    //     }
        
    // }

 function verifyAndStoreDocumentDynamic($fileData, $directory = '',$slot = 1, $module_name=''){
        		// mail('request', 'request', print_r($fileData, 1)); 
			// mail('in', 'in', print_r("in", 1)); 


        try {

 
            
            if ($fileData && $fileData->isValid()){
                $file = $fileData;
                $filename = StringHelper::str_sanitize(StringHelper::str_lower(pathinfo($fileData->getClientOriginalName(), PATHINFO_FILENAME)));
                $extension = StringHelper::str_lower(pathinfo($fileData->getClientOriginalName(), PATHINFO_EXTENSION));
                $full_file_name = $filename."_".time().'.'.$extension;
                $path = Storage::putFileAs($directory.'/uploads', $fileData,$full_file_name);
               
                // lets store in table
                try
                {
                    $dbStore  = 	FileUpload::create([
                        'src_id' => 1,
                        'src_table' => 'stammdaten',
                        'upload_type' => ($fileData->getType()) ? $fileData->getType() : 'file',
                        'dir_path' => $path,
                        'filename' => $full_file_name,
                        'file_type' => mime_content_type($fileData->getRealPath()), // gets the file at tmp/ 
                        'file_size' => $fileData->getSize(),
                        'slot_no' => $slot,
                        'module_name' => $module_name,                        
                        'status' => 1                        
                    ]);
                }
                catch (\Exception $e) 
                {			
                    return $e;
                }

                if (Storage::exists($path)) {
                    $res = array(
                        'message' => 'FILE_UPLOAD_SUCCESS',
                        'filepath' => $path,
                        'dbStore' => $dbStore
                    );                    
                }else{
                    $res = array(
                        'message' => 'FILE_UPLOAD_FAILED'                
                    );                   
                }
                return (object) $res;
                
            }else{
                $res = array(
                    'message' => 'FILE_UPLOAD_FAILED'                
                );
                return (object) $res;
               
            }  
        }
        catch(Exception $e) {
            $res = array(
                'message' => 'FILE_UPLOAD_FAILED' ,
                'error' => $e              
            );
            return (object) $res;
        }
        
        return null;
    }


}


?>