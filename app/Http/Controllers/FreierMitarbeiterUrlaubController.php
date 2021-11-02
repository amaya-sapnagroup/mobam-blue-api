<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\FreierMitarbeiterUrlaub;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Helpers\AdminHelper;
class FreierMitarbeiterUrlaubController extends Controller
{
    
    private $dbField_array      =   array('user_id'=>'user_id', 'active'=>'active', 'approved'=>'approved','first_half'=>'first_half', 'from_date'=>'from_date','to_date'=>'to_date','last_half'=>'last_half');
    private $GridField_array    =   array('GID'=>'id', 'user_id'=>'user_id','first_half'=>'first_half','approved'=>'approved','last_half'=>'last_half','from_date'=>'from_date','to_date'=>'to_date','Active'=>'active');
    private $GridTitle_array    =   array('user_id'=>'Freier Mitarbeiter','approved'=>'approved', 'Active'=>'Active');
    private $FreierMitarbeiterUrlaub_Edit_array      =   array('GID'=>'id','user_id'=>'user_id', 'active'=>'active','approved'=>'approved', 'first_half'=>'first_half', 'from_date'=>'from_date','to_date'=>'to_date','last_half'=>'last_half','createdAt' => 'created_at', 'updatedAt' => 'updated_at');
    public function getDBFields($input)
    {
        foreach($input as $key=>$value)
        {
            $key1               =   (array_key_exists($key, $this->dbField_array)  && $this->dbField_array[$key])?$this->dbField_array[$key]:$key;
            $field_array[$key1] =   $value;
        }
        
        return $field_array;
    }
    public function list(Request $request)
    {
        
        $Query              =   FreierMitarbeiterUrlaub::query()->whereIn('active',array(1,0));
        
        $request['user_id'] =   trim($request['user_id']);
        if($request['user_id'])
        {
            $Query->where('user_id', 'LIKE', "{$request['user_id']}%");
        }
        
        $request['from_date']  =   trim($request['from_date']);
        if($request['from_date'])
        {
            $Query->where('from_date', 'LIKE', "{$request['from_date']}%");
        }
        
        $request['to_date']    =   trim($request['to_date']);
        if($request['to_date'])
        {
            $Query->where('to_datew', 'LIKE', "{$request['to_date']}%");
        }
        
        
        
        $total_data             =   $Query->get(DB::raw('count(id) as count_records'));
        
        // $reorder_by          =   $request['OrderBy'];
        $request['Order']       =   (isset($request['Order']) && $request['Order']=='DESC')?'DESC':'ASC';
        
        
        $request['OrderBy']     =   array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'id';
        if(isset($request['OrderBy']))
        {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        }
        else
        {
            $Query->orderBy('user_id', 'asc');
            //$Query->orderBy('first_name', 'asc');
        }
        
        $page                   =   (is_numeric($request['Page']))? $request['Page'] : 1;
        $page_limit             =   (is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 10;
        $Query->offset(($page-1) * $page_limit)->limit($page_limit);
        
        // Get the results and return them.
        $data_array                                 =   $Query->get();
        
        $grid_data                                  =   array();
        $grid                                       =   array();
        $row_count                                  =   0;
        
        foreach($data_array as $k1=>$data)
        {
            foreach($this->GridField_array as $grd_field=>$db_field)
            {
                
                $grid_data[$row_count][$grd_field]  =   $data[$db_field];
            }       
            $row_count++;
        }
        
        $grid['title']          =   $this->GridTitle_array;
        $grid['data']           =   $grid_data;
        $grid['total_records']  =   $total_data[0]['count_records'];
        
        return $grid;
        
    }
    public function view($GID)
    {
        $validfields_array      =   [
                                        'GID' => 'required|numeric',
                                    ];
        
        $input['GID']           =   $GID;
    
        $validator              =   Validator::make($input, $validfields_array);

        if($validator->fails())
        {
            return response(['message' => 'Validation errors', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

        $data = FreierMitarbeiterUrlaub::query()->join('users','users.id','=','holiday_req.user_id')
		->where("holiday_req.id",$input['GID'])
		->orderBy('users.first_name', 'asc')
		->selectRaw('holiday_req.*,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as users_name')
		->get();
		$view_data				=	NULL;
		if($data)
		{
			foreach($data as $k1=>$data1)
  			{
				foreach($this->FreierMitarbeiterUrlaub_Edit_array as $grd_field=>$db_field)
				{
					$view_data[$grd_field]	=	$data1[$db_field];
				}
				$view_data['users_name']	=	$data1['users_name'];
            }
			$view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
			$view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);	
			return $view_data;
		}
		else
		{
			  return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
    }
    
    public function delete($GID)
    {
		$input['GID'] 					= 	$GID;		
		try
		{
			$msg	=	"";
			$id  	=	0; 
			if($input['GID'])
			{
				list($msg,$id) = FreierMitarbeiterUrlaub::delete_model($input['GID']);
			}
			return response()->json(['GID' => $id, 'message' => $msg], 201);
		}
		catch (\Exception $e) 
		{			
			return response()->json(['message' => 'Something went wrong! Please try again later.','error' => print_r($e, 1)], 409);
		}
	}
    public function freierDropDownList(Request $request)
    {
        $Query              =   FreierMitarbeiterUrlaub::where('active', 1);
        $Query->orderBy('user_id', 'asc');
        // Get the results and return them.
        $data_array     =   $Query->get();
        
        $dropdown_data  =   array();
        foreach($data_array as $k1=>$data)
        {
            $dropdown_data[$data['id']] =   $data['user_id'];   
        }
        
        return $dropdown_data;
        
    }
    public function save(Request $request)
    {
        // echo $user = $request->user()->modules;  exit;
        
        $input                  =   $request->all();
        $validfields_array      =   [
                                        'user_id' => 'required|string|max:255'
                                    ];
        
        $validator              =   Validator::make($input, $validfields_array);
        if($validator->fails())
        {
            return response(['message' => 'Please enter required fields', 'errors' =>  $validator->errors(), 'status' => false], 422);
        }

        
        $field_array            =   $this->getDBFields($input);
        
        try 
        {
            
            if(array_key_exists('GID', $input) && $input['GID'])
            {
                $freierMitarbeiterUrlaub        =   FreierMitarbeiterUrlaub::find($input['GID']);

                foreach($input as $key=>$val)
                {
                    if(array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key]))
                    {
                        $freierMitarbeiterUrlaub->{$this->dbField_array[$key]}   =   $val;
                    }
                }
                $freierMitarbeiterUrlaub->save();
                
                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);
                
                $msg    =   'UPDATED';
            }
            else
            {
                $freierMitarbeiterUrlaub                     =   FreierMitarbeiterUrlaub::create($field_array);
                $msg    =   'CREATED';
            }
            return response()->json(['GID' => $freierMitarbeiterUrlaub->id, 'message' => $msg], 201);
            
        } 
        catch (\Exception $e) 
        {
            /* if(strpos($e->errorInfo[2], 'Duplicate entry') !== false)
            {
                return response()->json(['message' => 'Something went wrong! E-mail already exists!!'], 409);
            }
            else
            { */
                //return response()->json(['message' => 'Something went wrong! Please try again later.'], 409);
            //}
         return response()->json(print_r($e, 1));
            // return response()->json(['message' => 'Something went wrong! Ensure this E-mail is unique'], 409);
        }
    }
}
