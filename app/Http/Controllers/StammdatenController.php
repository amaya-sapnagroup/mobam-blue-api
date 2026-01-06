<?php

namespace App\Http\Controllers;

use App\Helpers\AdminHelper;
use App\Helpers\StringHelper;
use App\Models\AgentMonthlyData;
use App\Models\CaseMonthlyData;
use App\Models\CasesEingestelltStatus;
use App\Models\CasesOldStatus;
use App\Models\Entrie;
use App\Models\FileUpload;
use App\Models\HourRateMonthlyData;
use App\Models\JudgeMonthlyData;
use App\Models\MabMonthlyData;
use App\Models\Person;
use App\Models\Stammdaten;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
// use App\Traits\FileUploadTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Validator;

class StammdatenController extends Controller
{
    private $dbField_array = ['case_name' => 'case_name', 'address' => 'address', 'plz' => 'plz', 'postcode' => 'postcode', 'km_entry' => 'km_entry', 'rech_status' => 'rech_status', 'variable_id' => 'variable_id', 'status' => 1, 'km_entry_non' => 'km_entry_non', 'km_entry_non_2' => 'km_entry_non_2', 'km_entry' => 'km_entry', 'stand_der' => 'stand_der', 'apply_alternate_rates' => 'apply_alternate_rates', 'sachkosten' => 'sachkosten', 'letzter' => 'letzter', 'nachster' => 'nachster', 'start_date' => 'start_date', 'approval_until_date' => 'approval_until_date', 'invoice_show_start_date' => 'invoice_show_start_date', 'stopped_date' => 'stopped_date', 'status' => 'status', 'km_charge' => 'km_charge', 'start_date' => 'start_date', 'show_in_km_entry' => 'show_in_km_entry', 'km_hide' => 'km_hide', 'ignore_kunde' => 'ignore_kunde', 'eingestellt_status' => 'eingestellt_status', 'old_status' => 'old_status', 'social_worker_id' => 'social_worker_id', 'admin_id' => 'admin_id', 'co_worker_id' => 'co_worker_id', 'co_worker_id2' => 'co_worker_id2', 'co_worker_id3' => 'co_worker_id3', 'mod_check' => 'mod_check', 'sonstiges_note' => 'sonstiges_note', 'sachkosten_hide' => 'sachkosten_hide', 'advice1' => 'advice1', 'advice2' => 'advice2', 'advice3' => 'advice3', 'advice1_name' => 'advice1_name', 'advice2_name' => 'advice2_name', 'advice3_name' => 'advice3_name', 'advice1_hide' => 'advice1_hide', 'advice2_hide' => 'advice2_hide', 'advice3_hide' => 'advice3_hide', 'active' => 'active', 'eingestellt_status_2' => 'eingestellt_status_2'];

    private $GridField_array = ['GID' => 'id', 'case_ref_id' => 'case_ref_id', 'cName' => 'case_name', 'cAddress' => 'address', 'cPlz' => 'plz',  'cPostcode' => 'postcode', 'cSocialWorker' => 'social_worker_name', 'cAmt' => 'amt', 'cStartDate' => 'start_end_date', 'cAsd' => 'asd', 'handgeld' => 'handgeld', 'Status' => 'active', 'oldStatus' => 'old_status', 'km_entry_non' => 'km_entry_non', 'km_entry' => 'km_entry', 'km_hide' => 'km_hide', 'km_selecttick' => 'km_selecttick', 'km_entry_non_2' => 'km_entry_non_2'];

    private $GridTitle_array = ['cName' => 'Case name', 'cAddress' => 'Address', 'cPlz' => 'Plz',  'cPostcode' => 'Postcode', 'cSocialWorker' => 'Betreuer', 'cAmt' => 'Amt', 'cStartDate' => 'Beginn', 'cAsd' => 'ASD', 'Status' => 'Status', 'oldStatus' => 'old_status', 'km_entry_non' => 'km_entry_non', 'km_entry' => 'km_entry', 'km_hide' => 'km_hide', 'km_selecttick' => 'km_selecttick', 'km_entry_non_2' => 'km_entry_non_2'];

    private $Stammdaten_Edit_array = ['GID' => 'id', 'case_name' => 'case_name', 'address' => 'address', 'plz' => 'plz', 'postcode' => 'postcode', 'km_entry' => 'km_entry', 'rech_status' => 'rech_status', 'variable_id' => 'variable_id', 'status' => 1, 'cAsd' => 'asd', 'jugendamtId' => 'jugendamt_id', 'km_entry_non' => 'km_entry_non', 'km_entry_non_2' => 'km_entry_non_2', 'km_entry' => 'km_entry', 'stand_der' => 'stand_der', 'apply_alternate_rates' => 'apply_alternate_rates', 'sachkosten' => 'sachkosten', 'letzter' => 'letzter', 'nachster' => 'nachster', 'start_date' => 'start_date', 'approval_until_date' => 'approval_until_date', 'invoice_show_start_date' => 'invoice_show_start_date', 'stopped_date' => 'stopped_date', 'status' => 'status', 'km_charge' => 'km_charge', 'start_date' => 'start_date', 'show_in_km_entry' => 'show_in_km_entry', 'km_hide' => 'km_hide', 'ignore_kunde' => 'ignore_kunde', 'eingestellt_status' => 'eingestellt_status', 'old_status' => 'old_status', 'social_worker_id' => 'social_worker_id', 'admin_id' => 'admin_id', 'createdAt' => 'created_at', 'updatedAt' => 'updated_at', 'co_worker_id' => 'co_worker_id', 'co_worker_id2' => 'co_worker_id2', 'co_worker_id3' => 'co_worker_id3', 'sonstiges_note' => 'sonstiges_note', 'mod_check' => 'mod_check', 'sachkosten_hide' => 'sachkosten_hide', 'advice1' => 'advice1', 'advice2' => 'advice2', 'advice3' => 'advice3', 'advice1_name' => 'advice1_name', 'advice2_name' => 'advice2_name', 'advice3_name' => 'advice3_name', 'advice1_hide' => 'advice1_hide', 'advice2_hide' => 'advice2_hide', 'advice3_hide' => 'advice3_hide', 'active' => 'active', 'eingestellt_status_2' => 'eingestellt_status_2'];

    private $upload_dbField_array = ['src_id' => 'src_id', 'src_table' => 'src_table', 'upload_type' => 'upload_type', 'dir_path' => 'dir_path', 'filename' => 'filename', 'file_type' => 'file_type', 'file_size' => 'file_size', 'slot_no' => 'slot_no', 'module_name' => 'module_name', 'status' => 1, 'created_by' => 'created_by', 'created_at' => 'created_at', 'updated_by' => 'updated_by', 'file_hash_id' => 'file_hash_id', 'uname' => 'uname', 'caption' => 'caption', 'alt_text' => 'alt_text'];

    private $upload_GridField_array = ['GID' => 'id', 'src_id' => 'src_id', 'src_table' => 'src_table', 'upload_type' => 'upload_type', 'dir_path' => 'dir_path', 'filename' => 'filename', 'file_type' => 'file_type', 'file_size' => 'file_size', 'slot_no' => 'slot_no', 'module_name' => 'module_name', 'status' => 1, 'created_by' => 'created_by', 'created_at' => 'created_at', 'updated_by' => 'updated_by', 'file_hash_id' => 'file_hash_id', 'uname' => 'uname', 'caption' => 'caption', 'alt_text' => 'alt_text', 'case_name' => 'case_name'];

    private $upload_GridTitle_array = ['src_id' => 'src_id', 'src_table' => 'src_table', 'upload_type' => 'upload_type', 'dir_path' => 'dir_path', 'filename' => 'filename', 'file_type' => 'file_type', 'file_size' => 'file_size', 'slot_no' => 'slot_no', 'module_name' => 'module_name', 'status' => 1, 'created_by' => 'created_by', 'created_at' => 'created_at', 'updated_by' => 'updated_by', 'file_hash_id' => 'file_hash_id', 'uname' => 'uname', 'caption' => 'caption', 'alt_text' => 'alt_text', 'case_name' => 'case_name'];

    public function getModuleAccessPermissions($params)
    {

        $ret_module_access = [
            'read_perm' => 0,
            'create_perm' => 0,
            'delete_perm' => 0,
            'edit_perm_all_fields' => 0,
            'edit_perm_some_fields' => 0,
            'editable_fields_case' => [],
        ];

        if ($params['user_type'] == 1) {
            // admin user allow editing all fields
            $ret_module_access['read_perm'] = 1;
            $ret_module_access['create_perm'] = 1;
            $ret_module_access['delete_perm'] = 1;
            $ret_module_access['edit_perm_all_fields'] = 1;
            $ret_module_access['edit_perm_some_fields'] = 0;
        } elseif ($params['user_type'] > 1) {

            $userModel = new User;
            $module_access = $userModel->get_module_list(null, $params['user_role'], $params['user_type']);

            foreach ($module_access as $k => $mod_val) {
                if ((strstr($mod_val['webpath'], '/Normal/cases/')) && ($params['mod_check'] == 0)) {
                    $ret_module_access['read_perm'] = $mod_val['read_perm'];
                    $ret_module_access['create_perm'] = $mod_val['create_perm'];
                    $ret_module_access['delete_perm'] = $mod_val['delete_perm'];
                    break;
                }

                if ((strstr($mod_val['webpath'], '/Integration/cases/')) && ($params['mod_check'] == 1)) {
                    $ret_module_access['read_perm'] = $mod_val['read_perm'];
                    $ret_module_access['create_perm'] = $mod_val['create_perm'];
                    $ret_module_access['delete_perm'] = $mod_val['delete_perm'];
                    break;
                }
            }

            if (($ret_module_access['read_perm'] == 1) && ($ret_module_access['create_perm'] == 0) && ($params['mod_check'] == 1)) {
                // for integration with read permissions we allow to view the case but no edits allowed
                $ret_module_access['edit_perm_all_fields'] = 0;
                $ret_module_access['edit_perm_some_fields'] = 1;
                $ret_module_access['editable_fields_case'] = [];
            } elseif (($ret_module_access['read_perm'] == 1) && ($ret_module_access['create_perm'] == 0) && ($params['mod_check'] == 0)) {
                // only for normal cases we allow below fields to be editable not for integration
                $ret_module_access['edit_perm_all_fields'] = 0;
                $ret_module_access['edit_perm_some_fields'] = 1;
                $ret_module_access['editable_fields_case'] = ['sachkosten', 'sachkosten_hide', 'advice1_hide', 'advice1', 'advice1_name', 'advice2', 'advice2_name', 'advice2_hide', 'advice3', 'advice3_name', 'advice3_hide', 'letzter', 'nachster', 'childlistadd', 'personlistadd'];
            } elseif ($ret_module_access['create_perm'] == 1) {				// if create permissions exists

                $ret_module_access['edit_perm_all_fields'] = 1;
                $ret_module_access['edit_perm_some_fields'] = 0;
                $ret_module_access['editable_fields_case'] = [];
            } else {
                $ret_module_access['edit_perm_all_fields'] = 0;
                $ret_module_access['edit_perm_some_fields'] = 0;
                $ret_module_access['editable_fields_case'] = [];
            }

        }

        return $ret_module_access;

    }

    public function getDBFields($input)
    {
        foreach ($input as $key => $value) {
            $key1 = (array_key_exists($key, $this->dbField_array) && $this->dbField_array[$key]) ? $this->dbField_array[$key] : $key;
            $field_array[$key1] = $value;
        }

        return $field_array;
    }

    public function list(Request $request)
    {
        $user = $request->user();

        $Query = Stammdaten::query();
        $Query->leftJoin('users', 'users.id', '=', 'stammdaten.social_worker_id');

        // $Query->leftJoin('judge_monthly_deta','stammdaten.id', '=', 'judge_monthly_deta.user_id');
        $view_all_cases = trim($request['view_all_cases']);
        $userId = trim($request['userId']);
        if ($view_all_cases == '0' && ($user->limited_admin_rights === 0)) {
            $Query->join('users as a', function ($join) {
                $join->on('a.id', '=', 'stammdaten.social_worker_id')->orOn('a.id', '=', 'stammdaten.co_worker_id')->orOn('a.id', '=', 'stammdaten.co_worker_id2');
                $join->orOn('a.id', '=', 'stammdaten.co_worker_id3');
            });
            $Query->where('a.id', '=', $userId);
        }

        $Query->leftJoin('handgeld', function ($query) {
            $query->on('handgeld.case_id', '=', 'stammdaten.id')->whereRaw('handgeld.id IN (select MAX(h.id) from handgeld as h join stammdaten as s1 on s1.id = h.case_id group by h.case_id)');
        });

        $Query->leftJoin('judge_monthly_deta', function ($query) {
            $query->on('judge_monthly_deta.user_id', '=', 'stammdaten.id')
                ->whereRaw('judge_monthly_deta.id IN (select MAX(a2.id) from judge_monthly_deta as a2 join stammdaten as u2 on u2.id = a2.user_id group by u2.id)');
        });

        $Query->leftJoin('jugendamt', 'jugendamt.id', '=', 'judge_monthly_deta.judge');
        $Query->leftJoin('ansprechpartner', 'ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->leftJoin('cases_eingestellt_status', 'cases_eingestellt_status.id', '=', 'stammdaten.eingestellt_status')->leftJoin('cases_old_status', 'cases_old_status.id', '=', 'stammdaten.old_status')->where('stammdaten.active', 1)->orderBy('stammdaten.old_status', 'asc'); // ->orderBy('cases_old_status.old_status_title','asc' ); //->where('cases_old_status.id',1 );//->where('deleted_at', NULL);

        $Query->leftJoin(DB::raw('(SELECT case_id, COUNT(*) as entries_count FROM entries GROUP BY case_id) as entries_count'), 'entries_count.case_id', '=', 'stammdaten.id');

        $request['search_filter'] = trim($request['search_filter']);
        if ($request['search_filter']) {
            $search_filter = $request['search_filter'];
            // 	$Query->where('case_name', 'like', '%' . $request['cName'] . '%');
            /* $Query->where('case_name', 'LIKE', "%{$request['search_filter']}%")->orWhere('stammdaten.address', 'LIKE', "%{$request['search_filter']}%")->orWhere('jugendamt.name', 'LIKE', "%{$request['search_filter']}%")->orWhere('users.first_name', 'LIKE', "%{$request['search_filter']}%")->orWhere('users.last_name', 'LIKE', "%{$request['search_filter']}%")->orWhere('ansprechpartner.first_name', 'LIKE', "%{$request['search_filter']}%")->orWhere('ansprechpartner.surname', 'LIKE', "%{$request['search_filter']}%")->orWhere('stammdaten.start_date', 'LIKE', "%{$request['search_filter']}%")->orWhere('stammdaten.approval_until_date', 'LIKE', "%{$request['search_filter']}%"); */
            $Query->where(function ($query) use ($search_filter) {
                $query->where('case_name', 'LIKE', "%{$search_filter}%")->orWhere('stammdaten.address', 'LIKE', "%{$search_filter}%")->orWhere('jugendamt.name', 'LIKE', "%{$search_filter}%")->orWhere('users.first_name', 'LIKE', "%{$search_filter}%")->orWhere('users.last_name', 'LIKE', "%{$search_filter}%")->orWhere('ansprechpartner.first_name', 'LIKE', "%{$search_filter}%")->orWhere('ansprechpartner.surname', 'LIKE', "%{$search_filter}%")->orWhere('stammdaten.start_date', 'LIKE', "%{$search_filter}%")->orWhere('stammdaten.approval_until_date', 'LIKE', "%{$search_filter}%");
            });
        }

        $year = trim($request['old_status']);
        if ($year > 0) {
            $Query->where(function ($query) use ($year) {
                $query->where(DB::raw('old_status'), '=', $year);
            });
            // $Query->where( DB::raw('YEAR(from_date)'),'=',$request['year']);
        }

        $request['mod_check'] = trim($request['mod_check']);
        if ($request['mod_check'] >= 0) {
            $Query->where('stammdaten.mod_check', '=', "{$request['mod_check']}");
        }

        $request['case_id'] = trim($request['case_id']);
        if ($request['case_id']) {
            $Query->where('stammdaten.id', '=', "{$request['case_id']}");
        }

        $request['cName'] = trim($request['cName']);
        if ($request['cName']) {
            $Query->where('case_name', 'LIKE', "{$request['cName']}%");
        }

        $request['cAddress'] = trim($request['cAddress']);
        if ($request['cAddress']) {
            $Query->where('address', 'LIKE', "%{$request['cAddress']}%");
        }

        $request['cPlz'] = trim($request['cPlz']);
        if ($request['cPlz']) {
            $Query->where('plz', 'LIKE', "%{$request['cPlz']}%");
        }

        $request['cPostcode'] = trim($request['cPostcode']);
        if ($request['cPostcode']) {
            $Query->where('postcode', 'LIKE', "%{$request['cPostcode']}%");
        }
        // $request['old_status']	=	trim($request['old_status']);
        // if($request['old_status'])
        // {
        // 	$Query->where('old_status', 'LIKE', "{$request['old_status']}%");
        // }

        // $total_data				=	$Query->get(DB::raw('count(stammdaten.id) as count_records'));
        // $total_data		=	DB::table('handgeld')->select('handgeld.case_id')->distinct()->get();
        $Query->groupBy('stammdaten.id');
        // $Query->groupBy('handgeld.case_id');
        // $reorder_by			=	$request['OrderBy'];
        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->dbField_array) ? $this->dbField_array[$request['OrderBy']] : 'stammdaten.case_name';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {

            $Query->orderBy('stammdaten.case_name', 'asc');
            // $Query->orderBy('first_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        // $page_limit				=	(is_numeric($request['Page_Limit']))? $request['Page_Limit'] : 100;
        // $Query->offset(($page-1) * $page_limit)->limit($page_limit);

        // Get the results and return them.
        $Query->selectRaw('stammdaten.*,TRIM(CONCAT(IFNULL(DATE_FORMAT(stammdaten.start_date, "%d.%m.%Y"),\'\'),\'\n\',IFNULL(DATE_FORMAT(stammdaten.approval_until_date,"%d.%m.%Y"),\'\'))) as start_end_date,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as social_worker_name,GROUP_CONCAT(DISTINCT(jugendamt.name) SEPARATOR "\n") as amt,GROUP_CONCAT(TRIM((CONCAT(ansprechpartner.first_name,\' \',ansprechpartner.surname))) SEPARATOR "\n") as asd,TRIM(CONCAT(cases_eingestellt_status.eingestellt_status_title )) as eingestellt_status,TRIM(CONCAT(cases_old_status.old_status_title )) as old_status, TRIM(CONCAT(IFNULL(stammdaten.address,\'\'),\'\n\',IFNULL(stammdaten.postcode,\'\'),\' \',IFNULL(stammdaten.plz,\'\'))) as address,handgeld.id as handgeld,stammdaten.co_worker_id,stammdaten.co_worker_id2,jugendamt.km_selecttick, CASE WHEN IFNULL(entries_count.entries_count, 0) > 0 THEN 1 ELSE 0 END as entries_exist');
        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        if (isset($request['load_dropdown']) && $request['load_dropdown'] == '1') {
            $dropdown_data = [];
            if ($data_array && (count($data_array) > 0)) {
                foreach ($data_array as $k => $user_data) {
                    $dropdown_data[] = ['label' => $user_data->case_name, 'value' => $user_data->id];
                }
            }

            return $dropdown_data;
        } else {
            foreach ($data_array as $k1 => $data) {
                foreach ($this->GridField_array as $grd_field => $db_field) {
                    $co_worker = '';
                    if ($db_field == 'social_worker_name') {
                        $Query = DB::table('users as s');
                        $Query->selectRaw(DB::raw("concat(s.first_name, ' ',s.last_name) as name"));
                        $Query->where('s.id', '=', $data['co_worker_id']);
                        $co_worker_id = $Query->get();

                        $Query = DB::table('users as s');
                        $Query->selectRaw(DB::raw("concat(s.first_name, ' ',s.last_name) as name"));
                        $Query->where('s.id', '=', $data['co_worker_id2']);
                        $co_worker_id2 = $Query->get();

                        foreach ($co_worker_id as $k => $worker) {
                            $co_worker = "\n".$worker->name;
                        }
                        foreach ($co_worker_id2 as $k => $worker) {
                            $co_worker .= "\n".$worker->name;
                        }

                        $grid_data[$row_count][$grd_field] = $data[$db_field].$co_worker;
                    } else {
                        $grid_data[$row_count][$grd_field] = $data[$db_field];
                    }
                }
                $grid_data[$row_count]['entries_exist'] = $data['entries_exist'];
                $row_count++;
            }

            $grid['title'] = $this->GridTitle_array;
            $grid['data'] = $grid_data;
            // $grid['h_caseid']	=	$total_data;

            return $grid;
        }

    }

    public function handgeId(Request $request)
    {

        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;

        $Query = DB::table('handgeld');
        $Query->where('handgeld.case_id', '=', $case_id);
        // $Query->groupBy('handgeld.month_id');
        $Query->orderBy('handgeld.id', 'DESC');

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $Query->selectRaw('handgeld.*');
        // Get the results and return them.
        $users = $Query->get();
        $return_data = null;
        foreach ($users as $k => $user_data) {
            $return_data[] = ['label' => $user_data->month_year, 'value' => $user_data->money];
        }

        return $return_data;

    }

    public function personList(Request $request)
    {
        $Query = Person::query();

        // $total_data				=	$Query->get(DB::raw('count(persons.id) as count_records'));

        $Query->selectRaw('persons.*');

        // Get the results and return them.
        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            foreach ($this->GridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }

        $grid['title'] = $this->GridTitle_array;
        $grid['data'] = $grid_data;
        // $grid['total_records']	=	$total_data[0]['count_records'];

        return $grid;
    }

    public function supervisorDropDown(Request $request)
    {
        $case_id = (is_numeric($request['case_id'])) ? $request['case_id'] : 0;
        $Query = DB::table('stammdaten as s');
        $Query->leftJoin('users as a', function ($join) {
            $join->on('a.id', '=', 's.social_worker_id')->orOn('a.id', '=', 's.co_worker_id')->orOn('a.id', '=', 's.co_worker_id2');
            $join->orOn('a.id', '=', 's.co_worker_id3');
        });
        $Query->where('s.id', '=', $case_id);
        $Query->selectRaw("DISTINCT a.id, concat(a.first_name, ' ',a.last_name) as name");
        // Get the results and return them.
        $users = $Query->distinct()->get();

        $return_data = null;
        if ($users && (count($users) > 0)) {
            foreach ($users as $k => $user_data) {
                $return_data[] = ['label' => $user_data->name, 'value' => $user_data->id];
            }
        } else {
            $return_data[] = ['label' => '', 'value' => ''];
        }

        return $return_data;

    }

    //
    public function casestatuslist(Request $request)
    {
        $Query = CasesEingestelltStatus::where('cases_eingestellt_status.status', 1);
        $Query->orderBy('eingestellt_status_title', 'asc');
        $Query->selectRaw('cases_eingestellt_status.*');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_data[$data['id']] = $data['eingestellt_status_title'];
        }

        return $dropdown_data;

    }

    public function caseoldstatuslist(Request $request)
    {
        $Query = CasesOldStatus::where('cases_old_status.status', 1);
        $Query->orderBy('old_status_title', 'asc');
        $Query->selectRaw('cases_old_status.*');
        // Get the results and return them.
        $data_array = $Query->get();

        $dropdown_old_data = [];
        foreach ($data_array as $k1 => $data) {
            $dropdown_old_data[$data['id']] = $data['old_status_title'];
        }

        return $dropdown_old_data;

    }
    //

    public function uploadList(Request $request)
    {

        $Query = FileUpload::query()->leftJoin('users', 'file_uploads.created_by', '=', 'users.id')->leftJoin('stammdaten', 'stammdaten.id', '=', 'file_uploads.src_id')->where('file_uploads.status', 1); // ->where('deleted_at', NULL);

        $request['case_id'] = trim($request['case_id']);
        if ($request['case_id']) {
            $Query->where('src_id', '=', "{$request['case_id']}");
        }

        $request['src_table'] = trim($request['src_table']);
        if ($request['src_table'] == 'download') {
            $Query->where('src_table', '=', 'download');
        } else {
            $Query->where(function ($Query) {
                $Query->where('src_table', '=', 'stammdaten')->orWhere('src_table', '=', '');
            });
        }

        // $request['mod_check']	=	trim($request['mod_check']);
        // if($request['mod_check'] == "all")
        // {
        // $Query->whereIn('users.mod_check',array('0','1'));
        // }else {
        // $Query->where('users.mod_check', "{$request['mod_check']}");

        // }
        /*if(empty($request['case_id'])){
            $Query->where('src_id', '=', 0);
        }*/

        // $total_data				=	$Query->get(DB::raw('count(file_uploads.id) as count_records'));
        // $Query->groupBy('file_uploads.id');
        // $reorder_by			=	$request['OrderBy'];

        $user = $request->user();
        $view_all_cases = trim($request['view_all_cases']);
        $userId = trim($request['userId']);
        if ($view_all_cases == '0' && ($user->limited_admin_rights === 0)) {
            $Query->join('users as a', function ($join) {
                $join->on('a.id', '=', 'stammdaten.social_worker_id')->orOn('a.id', '=', 'stammdaten.co_worker_id')->orOn('a.id', '=', 'stammdaten.co_worker_id2');
                $join->orOn('a.id', '=', 'stammdaten.co_worker_id3');
            });
            $Query->where('a.id', '=', $userId);
        }

        $request['Order'] = (isset($request['Order']) && $request['Order'] == 'DESC') ? 'DESC' : 'ASC';

        $request['OrderBy'] = array_key_exists($request['OrderBy'], $this->upload_dbField_array) ? $this->upload_dbField_array[$request['OrderBy']] : 'stammdaten.case_name';
        if (isset($request['OrderBy'])) {
            $Query->orderBy($request['OrderBy'], $request['Order']);
        } else {
            $Query->orderBy('src_id', 'asc');
            // $Query->orderBy('first_name', 'asc');
        }

        $page = (is_numeric($request['Page'])) ? $request['Page'] : 1;
        $page_limit = (is_numeric($request['Page_Limit'])) ? $request['Page_Limit'] : 100;
        $Query->offset(($page - 1) * $page_limit)->limit($page_limit);
        $Query->groupBy('file_uploads.id');
        $Query->selectRaw('file_uploads.*,GROUP_CONCAT(DISTINCT(stammdaten.case_name) SEPARATOR "\n") as case_name,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as uname');

        // Get the results and return them.
        // $Query->selectRaw('file_uploads.*,TRIM(CONCAT(IFNULL(DATE_FORMAT(file_uploads.start_date, "%d.%m.%Y"),\'\'),\'<br/>\',IFNULL(DATE_FORMAT(file_uploads.approval_until_date,"%d.%m.%Y"),\'\'))) as start_end_date,TRIM(CONCAT(users.first_name,\' \',users.last_name)) as social_worker_name,GROUP_CONCAT(jugendamt.name SEPARATOR "<br/>") as amt,GROUP_CONCAT(TRIM(CONCAT(ansprechpartner.first_name,\' \',ansprechpartner.surname)) SEPARATOR "<br/>") as asd');
        $data_array = $Query->get();
        $grid_data = [];
        $grid = [];
        $row_count = 0;

        foreach ($data_array as $k1 => $data) {
            foreach ($this->upload_GridField_array as $grd_field => $db_field) {

                $grid_data[$row_count][$grd_field] = $data[$db_field];
            }
            $row_count++;
        }

        $grid['title'] = $this->upload_GridTitle_array;
        $grid['data'] = $grid_data;

        // $grid['total_records']	=	$total_data[0]['count_records'];
        return $grid;

    }

    public function view($GID)
    {
        $user = Auth::user();

        $validfields_array = [
            'GID' => 'required|numeric',
        ];

        $input['GID'] = $GID;

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Validation errors', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        // $cases 					= 	Stammdaten::find($input['GID']);
        $data = Stammdaten::query()->leftJoin('mab_monthly_deta',
            'stammdaten.id', '=', 'mab_monthly_deta.user_id')->leftJoin('variables', 'variables.id', '=', 'mab_monthly_deta.mab')->leftJoin('case_monthly_deta', 'stammdaten.id', '=', 'case_monthly_deta.user_id')->leftJoin('judge_monthly_deta', 'stammdaten.id', '=', 'judge_monthly_deta.user_id')->leftJoin('jugendamt', 'jugendamt.id', '=', 'judge_monthly_deta.judge')->leftJoin('ansprechpartner', 'ansprechpartner.id', '=', 'judge_monthly_deta.judgeAsd')->leftJoin('agent_monthly_deta', 'stammdaten.id', '=', 'agent_monthly_deta.user_id')->leftJoin('ansprechpartner as cp', 'cp.id', '=', 'agent_monthly_deta.agentAsd')->leftJoin('users as u1', 'u1.id', '=', 'stammdaten.social_worker_id')->leftJoin('users as u2', 'u2.id', '=', 'stammdaten.admin_id')->leftJoin('users as u3', 'u3.id', '=', 'stammdaten.co_worker_id')->leftJoin('users as u4', 'u4.id', '=', 'stammdaten.co_worker_id2')
            ->leftJoin('users as u5', 'u5.id', '=', 'stammdaten.co_worker_id3')
            ->where('stammdaten.id', $input['GID'])->orderBy('mab_monthly_deta.date_from', 'asc')->orderBy('case_monthly_deta.date_from', 'asc')->orderBy('judge_monthly_deta.date_from', 'asc')->orderBy('agent_monthly_deta.date_from', 'asc')->selectRaw('stammdaten.*,variables.name,mab_monthly_deta.mab,mab_monthly_deta.id as mab_mon_id,mab_monthly_deta.date_from as date_from_mab,mab_monthly_deta.date_till as date_till_mab,case_monthly_deta.id as case_mon_id,case_monthly_deta.case_studen,case_monthly_deta.month_hours_user,case_monthly_deta.date_from as case_date_from,case_monthly_deta.date_till as case_date_till,judge_monthly_deta.id as judge_mon_id,judge_monthly_deta.judge as judgeId,judge_monthly_deta.judgeAsd,judge_monthly_deta.date_from as date_till_judge,jugendamt.name as case_judge_label,jugendamt.km_selecttick as km_selecttick,TRIM(CONCAT(ansprechpartner.first_name,\' \',ansprechpartner.surname)) as case_asd_label,agent_monthly_deta.id as agent_main_id,agent_monthly_deta.date_from as date_from_agent,agent_monthly_deta.show_invoice,agent_monthly_deta.agentAsd as case_agent,TRIM(CONCAT(cp.first_name,\' \',cp.surname)) as case_agent_label,u1.first_name as fname_det,u1.last_name as lname_det,u2.id as auser_id,u2.first_name as faname_det,u2.last_name as laname_det,u3.first_name as fname_co,u3.last_name as lname_co,u4.first_name as fname_co2,u4.last_name as lname_co2,u5.first_name as fname_co3,u5.last_name as lname_co3')->get();
        $view_data = null;
        if ($data) {
            foreach ($data as $k1 => $data1) {
                foreach ($this->Stammdaten_Edit_array as $grd_field => $db_field) {
                    $view_data[$grd_field] = $data1[$db_field];
                }
                $view_data['social_worker_id_label'] = $data1['fname_det'].' '.$data1['lname_det'];
                $view_data['co_worker_id_label'] = $data1['fname_co'].' '.$data1['lname_co'];
                $view_data['co_worker_id2_label'] = $data1['fname_co2'].' '.$data1['lname_co2'];
                $view_data['co_worker_id3_label'] = $data1['fname_co3'].' '.$data1['lname_co3'];
                $view_data['admin_id'] = $data1['auser_id'];
                $view_data['admin_id_label'] = $data1['faname_det'].' '.$data1['laname_det'];
                if (! empty($data1['mab'])) {
                    $view_data['mab_details'][$data1['date_from_mab']] = ['case_mahan_id' => $data1['mab'],
                        'case_mahan' => $data1['name'], 'date_from_mab' => $data1['date_from_mab'], 'date_till_mab' => $data1['date_till_mab']];
                }
                if (! empty($data1['case_studen'])) {
                    $entry_sum_hrs = '';
                    if ($data1['case_studen'] == 'Gesamtstunden') {
                        $case_date_till = $data1['case_date_till'];
                        if ($data1['case_date_till'] == '0000-00-00' || empty($data1['case_date_till'])) {
                            $case_date_till = date('Y-m').'-31';
                        }
                        $entrieQuery = Entrie::query()->where('case_id', $input['GID'])->where('date', '>=', $data1['case_date_from'])->where('date', '<=', $case_date_till);
                        $entrieQuery->selectRaw('entries.*,SUM(REPLACE (hours, ",",".")) as sum_hours');
                        $que = $entrieQuery->first();
                        $entry_sum_hrs = '';
                        if (isset($que->sum_hours) && (is_object($que))) {
                            $entry_sum_hrs = number_format((float) $que->sum_hours, 2, ',', '.');
                        }

                    }
                    $view_data['case_details'][$data1['case_date_from']] = ['case_studen' => $data1['case_studen'],
                        'case_studen_label' => $data1['case_studen'], 'date_till' => $data1['case_date_till'], 'date_from' => $data1['case_date_from'], 'month_hours_user' => $data1['month_hours_user'], 'entry_sum_hrs' => $entry_sum_hrs];
                }
                if (! empty($data1['judgeId'])) {
                    $view_data['judge_details'][$data1['date_till_judge']] = ['date_till_judge' => $data1['date_till_judge'],
                        'case_judge' => $data1['judgeId'], 'case_judge_label' => $data1['case_judge_label'], 'case_asd' => $data1['judgeAsd'], 'case_asd_label' => $data1['case_asd_label'], 'km_selecttick' => $data1['km_selecttick']];
                }
                if (! empty($data1['case_agent'])) {
                    $view_data['agent_details'][$data1['date_from_agent']] = ['date_from_agent' => $data1['date_from_agent'],
                        'case_agent' => $data1['case_agent'], 'case_agent_label' => $data1['case_agent_label'], 'show_invoice' => $data1['show_invoice']];
                }
                /*if(!empty($data1['user_name'])){
                    $view_data['hour_details'][$data1['hour_mon_id']]	=	array('date_till_user'=>$data1['date_till_user'],
                    'user_name'=>$data1['user_name'],'hourly_rate'=>$data1['hourly_rate']);
                }*/
            }
            $view_data['createdBy'] = AdminHelper::owner_info($data1->created_by_user);
            $view_data['updatedBy'] = AdminHelper::owner_info($data1->updated_by_user);

            $view_data['module_access_cases'] = $this->getModuleAccessPermissions(['user_role' => $user->user_role, 'user_type' => $user->user_type, 'mod_check' => $data1['mod_check']]);
            $view_data['edit_perm_all_fields'] = $view_data['module_access_cases']['edit_perm_all_fields'];
            $view_data['edit_perm_some_fields'] = $view_data['module_access_cases']['edit_perm_some_fields'];
            $view_data['module_access_cases_fields'] = $view_data['module_access_cases']['editable_fields_case'];
            $view_data['user_type'] = Auth::user()->user_type;
            $view_data['user_role'] = Auth::user()->user_role;

            return $view_data;
        } else {
            return response()->json(['message' => 'Invalid request'], 404);
        }
    }

    /*public function delete($GID)
    {
        $input['GID'] 					= 	$GID;
        try
        {

            if($input['GID'])
            {
                $cases 				= 	Stammdaten::find($input['GID']);
                $cases->status	=	2;
                $cases->save();

                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg	=	'DELETED';
            }
            return response()->json(['GID' => $cases->id, 'message' => $msg], 201);

        }
        catch (\Exception $e)
        {
          return response()->json(print_r($e, 1));
        }
    }
    */
    public function delete($GID)
    {
        $input['GID'] = $GID;
        try {
            $msg = '';
            $id = 0;
            if ($input['GID']) {
                [$msg, $id] = Stammdaten::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    public function deleteUploads($GID)
    {
        $input['GID'] = $GID;
        try {
            $msg = '';
            $id = 0;
            if ($input['GID']) {
                [$msg, $id] = FileUpload::delete_model($input['GID']);
            }

            return response()->json(['GID' => $id, 'message' => $msg], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Something went wrong! Please try again later.', 'error' => print_r($e, 1)], 409);
        }
    }

    // ////////download
    public function download(Request $request)
    {
        $file = $request->file;
        $destination_path = 'file-uploads/';
        $full_path = $destination_path.$file;

        if (Storage::disk('local')->exists($full_path)) {
            return Storage::download($full_path);
        }

        // Fallback for legacy files in storage/app/file-uploads
        $legacyPath = storage_path('app/'.$full_path);
        if (file_exists($legacyPath)) {
            $path = realpath($legacyPath);

            return response()->download($path);
        }

        abort(404, 'File not found');
    }

    // ////////download for download module
    public function download_files(Request $request)
    {
        $file = $request->file;
        $destination_path = 'download-files/';
        $full_path = $destination_path.$file;

        if (Storage::disk('local')->exists($full_path)) {
            return Storage::download($full_path);
        }

        // Fallback for legacy files in storage/app/download-files
        $legacyPath = storage_path('app/'.$full_path);
        if (file_exists($legacyPath)) {
            $path = realpath($legacyPath);

            return response()->download($path);
        }

        abort(404, 'File not found');
    }

    public function verifyAndStoreDocumentDynamics($fileData, $case_id, $directory = '', $slot = 1, $module_name = '', $alt_name = '', $assign_case = '')
    {

        if ($fileData && $fileData->isValid()) {
            $file = $fileData;
            $filename = StringHelper::str_sanitize(StringHelper::str_lower(pathinfo($fileData->getClientOriginalName(), PATHINFO_FILENAME)));
            $extension = StringHelper::str_lower(pathinfo($fileData->getClientOriginalName(), PATHINFO_EXTENSION));
            $caption = $filename.'.'.$extension;
            $count = FileUpload::query()->where('caption', $caption)->get(DB::raw('count(file_uploads.id) as count'));
            $num['count'] = $count[0]['count'];
            if ($num['count'] > 0) {
                $full_file_name = $filename.'-'.$num['count'].'_'.time().'.'.$extension;
            } else {
                $full_file_name = $filename.'_'.time().'.'.$extension;
            }

            $path = Storage::putFileAs($directory, $fileData, $full_file_name);
            if ($directory == 'download-files') {
                $src_table = 'download';
            } else {
                $src_table = '';
            }
            $caseValueArr[] = $case_id;
            if ((isset($assign_case) && ! empty($assign_case))) {
                $caseValueArr = isset($assign_case) ? array_map('intval', explode(',', $assign_case)) : [];
            }
            // $url = Storage::url($full_file_name);
            // mail('path', 'path', print_r($url, 1));
            // mail('case_id1', 'case_id1', print_r($case_id, 1));

            // lets store in table
            try {
                foreach ($caseValueArr as $case_src_id) {
                    $dbStore = FileUpload::create([
                        'src_id' => $case_src_id,
                        'src_table' => (($case_src_id > 0) ? 'stammdaten' : $src_table),
                        'upload_type' => ($fileData->getType()) ? $fileData->getType() : 'file/image',
                        'dir_path' => $path,
                        'filename' => $full_file_name,
                        'file_type' => mime_content_type($fileData->getRealPath()), // gets the file at tmp/
                        'file_size' => $fileData->getSize(),
                        'order_no' => $slot,
                        'slot_no' => $slot,
                        'module_name' => $module_name,
                        'status' => 1,
                        'caption' => $caption,
                        'alt_text' => $alt_name,
                    ]);
                }
            } catch (\Exception $e) {
                return $e;
            }

            if (Storage::exists($path)) {
                $res = [
                    'message' => 'FILE_UPLOAD_SUCCESS',
                    'filepath' => $path,
                    'dbStore' => $dbStore,
                ];
            } else {
                $res = [
                    'message' => 'FILE_UPLOAD_FAILED',
                ];
            }

            return (object) $res;

        } else {
            $res = [
                'message' => 'FILE_UPLOAD_FAILED',
            ];

            return (object) $res;

        }

        return null;
    }

    public function upload_reviewer(Request $request)
    {
        // $this->deleteDirectory('uploads');
        // $this->deleteDirectory('logs');
        // mail('case_id', 'case_id', print_r($request['directory'], 1));
        $error_list = 'Reviewer';
        $i = 0;
        $counter = 1;
        $file_hash = [];
        foreach ($request->file() as $fileName) {
            $alt_name = $request['altName'.$i];
            $assign_case = $request['assignCase'.$i];
            $request['case_id'] = trim($request['case_id']);
            $case_id = $request['case_id'];
            if (empty($request['case_id'])) {
                $case_id = 0;
            }
            if ($request['directory'] == 'download-files') {
                $directory = $request['directory'];
            } else {
                $directory = 'file-uploads';
            }
            // mail('case_id', 'case_id', print_r($case_id, 1));

            $uploadStatus = $this->verifyAndStoreDocumentDynamics($fileName, $case_id, $directory, $counter, 'stammdaten', $alt_name, $assign_case);

            $counter++;
            $i++;

            $response_array = [];

            if ($uploadStatus && $uploadStatus->message == 'FILE_UPLOAD_SUCCESS') {

                if (Storage::exists($uploadStatus->filepath)) {
                    // $required_headers = ['case_ref_id'];

                    $file_hash[] = $uploadStatus->dbStore->file_hash_id;
                    // mail('file_hash', 'file_hash', print_r($file_hash, 1));

                    $response_array = [
                        'message' => 'file upload is successful',
                        'file_path_token' => $file_hash,
                        // 'imagepath' => "/v1/relation/data/importcsv_job?path=".$uploadStatus->filepath."&uploadedby=".Auth::id()."&token=".$uploadStatus->dbStore->file_hash_id
                    ];

                } else {

                    $response_array = [
                        'message' => 'file not found.',
                        'imagepath' => $uploadStatus->filepath,
                    ];

                }
            } else {

                $response_array = [
                    'message' => 'file upload has failed',
                ];

            }

        }

        // var_dump($response_array);
        return response()->json($response_array);

        // $uploadStatus = $this->verifyAndStoreDocument($request, '','1','csv_import_conflcit');

    }

    public function save(Request $request)
    {
        $module_access_cases = $this->getModuleAccessPermissions(['user_role' => $request->user()->user_role, 'user_type' => $request->user()->user_type, 'mod_check' => $request->mod_check]);

        if ($request->mod_check == 0) {
            if (($module_access_cases['edit_perm_all_fields'] == 0) && ($module_access_cases['edit_perm_some_fields'] == 0)) {
                // You do not have enough permissions to update case data.
                return response(['message' => 'Sie haben nicht genügend Berechtigungen, um die Falldaten zu aktualisieren.2', 'errors' => [], 'status' => false], 422);
            }
        }

        $input = $request->all();
        // start date not set or invalid date
        if (empty($input['start_date'])) {
            $input['start_date'] = null;
        }
        if ($input['start_date'] == 'Invalid date' || $input['start_date'] == 'null') {
            $input['start_date'] = null;
        }

        // approval date not set or invalid date
        if (empty($input['approval_until_date'])) {
            $input['approval_until_date'] = null;
        }
        if ($input['approval_until_date'] == 'Invalid date' || $input['approval_until_date'] == 'null') {
            $input['approval_until_date'] = null;
        }

        // advice1 advice2 advice3 not set or invalid date
        if (empty($input['advice1'])) {
            $input['advice1'] = null;
        }
        if ($input['advice1'] == 'Invalid date' || $input['advice1'] == 'null') {
            $input['advice1'] = null;
        }
        if (empty($input['advice2'])) {
            $input['advice2'] = null;
        }
        if ($input['advice2'] == 'Invalid date' || $input['advice2'] == 'null') {
            $input['advice2'] = null;
        }
        if (empty($input['advice3'])) {
            $input['advice3'] = null;
        }
        if ($input['advice3'] == 'Invalid date' || $input['advice3'] == 'null') {
            $input['advice3'] = null;
        }

        $validfields_array = [
            'case_name' => 'required|string|max:255',
        ];

        $validator = Validator::make($input, $validfields_array);
        if ($validator->fails()) {
            return response(['message' => 'Please enter required fields', 'errors' => $validator->errors(), 'status' => false], 422);
        }

        $field_array = $this->getDBFields($input);

        try {

            if (array_key_exists('GID', $input) && $input['GID']) {
                $cases = Stammdaten::find($input['GID']);

                // if all fields are editable then do below
                if ($module_access_cases['edit_perm_all_fields'] == 1) {
                    foreach ($input as $key => $val) {
                        if (array_key_exists($key, $this->dbField_array) && isset($this->dbField_array[$key])) {
                            $cases->{$this->dbField_array[$key]} = $val;
                        }
                    }
                    $cases->save();
                } elseif (($module_access_cases['edit_perm_all_fields'] == 0) && ($module_access_cases['edit_perm_some_fields'] == 1)) {
                    if (is_array($module_access_cases['editable_fields_case'])) {
                        foreach ($input as $key => $val) {
                            if (in_array($key, $module_access_cases['editable_fields_case'])) {
                                $cases->{$key} = $val;
                            }
                        }
                        $cases->save();
                    } else {
                        return response(['message' => 'There are no fields defined for editing.', 'errors' => [], 'status' => false], 422);
                    }
                }

                if (($module_access_cases['edit_perm_all_fields'] == 1) || (($module_access_cases['edit_perm_all_fields'] == 0) && ($module_access_cases['edit_perm_some_fields'] == 1) && (is_array($module_access_cases['editable_fields_case'])) && (in_array('mab_details', $module_access_cases['editable_fields_case'])))) {

                    $mab_details = $input['mab_details'];
                    $mab_details = json_decode($mab_details, true);
                    if (is_array($mab_details) || is_object($mab_details)) {
                        $mabDel = MabMonthlyData::where('user_id', $cases->id);
                        $mabDel->delete();
                        foreach ($mab_details as $mKey => $mVal) {
                            if (! empty($mVal['date_from_mab_p'])) {
                                $MabData_array = [];
                                $MabData_array['user_id'] = $cases->id;
                                $MabData_array['date_from'] = $mVal['date_from_mab_p'];
                                $MabData_array['date_till'] = (! empty($mVal['date_till_mab_p']) && $mVal['date_till_mab_p'] != 'Invalid date') ? $mVal['date_till_mab_p'] : null;
                                $MabData_array['mab'] = $mVal['case_mahan'];
                                $MabData_array['admin_id'] = $input['user_id'];
                                $mab = MabMonthlyData::create($MabData_array);
                            }
                        }
                    }
                }

                if (($module_access_cases['edit_perm_all_fields'] == 1) || (($module_access_cases['edit_perm_all_fields'] == 0) && ($module_access_cases['edit_perm_some_fields'] == 1) && (is_array($module_access_cases['editable_fields_case'])) && (in_array('case_details', $module_access_cases['editable_fields_case'])))) {

                    $case_details = $input['case_details'];
                    $case_details = json_decode($case_details, true);
                    if (is_array($case_details) || is_object($case_details)) {
                        $caseDel = CaseMonthlyData::where('user_id', $cases->id);
                        $caseDel->delete();
                        foreach ($case_details as $mKey => $mVal) {
                            if (! empty($mVal['date_from_p'])) {
                                $CaseData_array = [];
                                $CaseData_array['user_id'] = $cases->id;
                                $CaseData_array['month_hours_user'] = $mVal['month_hours_user'];
                                $CaseData_array['date_from'] = $mVal['date_from_p'];
                                $CaseData_array['date_till'] = (! empty($mVal['date_till_p']) && $mVal['date_till_p'] != 'Invalid date') ? $mVal['date_till_p'] : null;
                                $CaseData_array['case_studen'] = $mVal['case_studen_label'];
                                $CaseData_array['for_task'] = 12;
                                $CaseData_array['admin_id'] = $input['user_id'];
                                $casMon = CaseMonthlyData::create($CaseData_array);
                            }
                        }
                    }
                }

                if (($module_access_cases['edit_perm_all_fields'] == 1) || (($module_access_cases['edit_perm_all_fields'] == 0) && ($module_access_cases['edit_perm_some_fields'] == 1) && (is_array($module_access_cases['editable_fields_case'])) && (in_array('judge_details', $module_access_cases['editable_fields_case'])))) {

                    $judge_details = $input['judge_details'];
                    $judge_details = json_decode($judge_details, true);
                    if (is_array($judge_details) || is_object($judge_details)) {
                        $caseDel = JudgeMonthlyData::where('user_id', $cases->id);
                        $caseDel->delete();
                        foreach ($judge_details as $mKey => $mVal) {
                            if (! empty($mVal['date_till_judge_p'])) {
                                $JudgeData_array = [];
                                $JudgeData_array['user_id'] = $cases->id;
                                $JudgeData_array['date_from'] = $mVal['date_till_judge_p'];
                                $JudgeData_array['judge'] = $mVal['case_judge'];
                                $JudgeData_array['judgeAsd'] = (! empty($mVal['case_asd'])) ? $mVal['case_asd'] : 0;
                                $JudgeData_array['admin_id'] = $input['user_id'];
                                $judgeMon = JudgeMonthlyData::create($JudgeData_array);

                                [$year, $month, $day] = explode('-', $mVal['date_till_judge_p']);
                                $current_year = Carbon::now()->format('Y');
                                $edDate = date('Y-m-d', mktime(0, 0, 0, $month, date('t', mktime(0, 0, 0, $month, 1, $year)), $year));
                                if ($year >= $current_year) {
                                    $affected = DB::table('entries as e');
                                    // $affected->whereRaw(" e.date >= ? and e.date <= ?", [$mVal['date_till_judge_p'],$edDate]);
                                    $affected->where('e.case_id', $cases->id);
                                    $affected->where('e.date', '>=', [$mVal['date_till_judge_p']]);
                                    $affected->where('e.entry_judge', '!=', $mVal['case_judge']);
                                    $affected->update(['e.entry_judge' => $mVal['case_judge']]);
                                }
                            }
                        }
                    }
                }

                if (($module_access_cases['edit_perm_all_fields'] == 1) || (($module_access_cases['edit_perm_all_fields'] == 0) && ($module_access_cases['edit_perm_some_fields'] == 1) && (is_array($module_access_cases['editable_fields_case'])) && (in_array('agent_details', $module_access_cases['editable_fields_case'])))) {

                    $agent_details = $input['agent_details'];
                    $agent_details = json_decode($agent_details, true);
                    if (is_array($agent_details) || is_object($agent_details)) {
                        $agemtDel = AgentMonthlyData::where('user_id', $cases->id);
                        $agemtDel->delete();
                        foreach ($agent_details as $mKey => $mVal) {
                            if (! empty($mVal['date_from_agent_p'])) {
                                $AgentData_array = [];
                                $AgentData_array['user_id'] = $cases->id;
                                $AgentData_array['date_from'] = $mVal['date_from_agent_p'];
                                $AgentData_array['agentAsd'] = $mVal['agent_asd'];
                                $AgentData_array['show_invoice'] = $mVal['show_invoice'];
                                $AgentData_array['admin_id'] = $input['user_id'];
                                $agent = AgentMonthlyData::create($AgentData_array);
                            }
                        }
                    }
                }

                /*$hour_details = $input['hour_details'];
                $hour_details = json_decode($hour_details, true);
                if (is_array($hour_details) || is_object($hour_details))
                {
                    $caseDel = HourRateMonthlyData::where('user_id', $cases->id);
                    $caseDel->delete();
                    foreach($hour_details as $mKey=>$mVal){
                        if(!empty($mVal['date_till_user_p'])){
                            $hourData_array = array();
                            $hourData_array['user_id']=$cases->id;
                            $hourData_array['date_from']=$mVal['date_till_user_p'];
                            $hourData_array['user_name']=$mVal['user_name'];
                            $hourData_array['hourly_rate']=$mVal['hourly_rate'];
                            $hourData_array['admin_id']=$input['user_id'];
                            $hourMon = HourRateMonthlyData::create($hourData_array);
                        }
                    }
                }*/
                // return response()->json(['GID' => $user->id, 'message' => 'UPDATED'], 201);

                $msg = 'UPDATED';
            } else {
                $cases = Stammdaten::create($field_array);

                $Query = Stammdaten::query();
                $case_ref_id = $Query->max('case_ref_id');

                $upd_cases = Stammdaten::find($cases->id);
                $upd_cases->case_ref_id = $case_ref_id + 1;
                $upd_cases->save();
                $mab_details = $input['mab_details'];
                $mab_details = json_decode($mab_details, true);
                if (is_array($mab_details) || is_object($mab_details)) {
                    foreach ($mab_details as $mKey => $mVal) {
                        if (! empty($mVal['date_from_mab_p'])) {
                            $MabData_array = [];
                            $MabData_array['user_id'] = $cases->id;
                            $MabData_array['date_from'] = $mVal['date_from_mab_p'];
                            $MabData_array['date_till'] = (! empty($mVal['date_till_mab_p']) && $mVal['date_till_mab_p'] != 'Invalid date') ? $mVal['date_till_mab_p'] : null;
                            $MabData_array['mab'] = $mVal['case_mahan'];
                            $MabData_array['admin_id'] = $input['user_id'];
                            $mab = MabMonthlyData::create($MabData_array);
                        }
                    }
                }

                $case_details = $input['case_details'];
                $case_details = json_decode($case_details, true);
                if (is_array($case_details) || is_object($case_details)) {
                    foreach ($case_details as $mKey => $mVal) {
                        if (! empty($mVal['date_from_p'])) {
                            $CaseData_array = [];
                            $CaseData_array['user_id'] = $cases->id;
                            $CaseData_array['month_hours_user'] = $mVal['month_hours_user'];
                            $CaseData_array['date_from'] = $mVal['date_from_p'];
                            $CaseData_array['date_till'] = (! empty($mVal['date_till_p']) && $mVal['date_till_p'] != 'Invalid date') ? $mVal['date_till_p'] : null;
                            $CaseData_array['case_studen'] = $mVal['case_studen_label'];
                            $CaseData_array['for_task'] = 12;
                            $CaseData_array['admin_id'] = $input['user_id'];
                            $casMon = CaseMonthlyData::create($CaseData_array);
                        }
                    }
                }

                $judge_details = $input['judge_details'];
                $judge_details = json_decode($judge_details, true);
                if (is_array($judge_details) || is_object($judge_details)) {
                    foreach ($judge_details as $mKey => $mVal) {
                        if (! empty($mVal['date_till_judge_p'])) {
                            $JudgeData_array = [];
                            $JudgeData_array['user_id'] = $cases->id;
                            $JudgeData_array['date_from'] = $mVal['date_till_judge_p'];
                            $JudgeData_array['judge'] = $mVal['case_judge'];
                            $JudgeData_array['judgeAsd'] = (! empty($mVal['case_asd'])) ? $mVal['case_asd'] : 0;
                            $JudgeData_array['admin_id'] = $input['user_id'];
                            $judgeMon = JudgeMonthlyData::create($JudgeData_array);

                            [$year, $month, $day] = explode('-', $mVal['date_till_judge_p']);
                            $current_year = Carbon::now()->format('Y');
                            $edDate = date('Y-m-d', mktime(0, 0, 0, $month, date('t', mktime(0, 0, 0, $month, 1, $year)), $year));
                            if ($year >= $current_year) {
                                $affected = DB::table('entries as e');
                                // $affected->whereRaw(" e.date >= ? and e.date <= ?", [$mVal['date_till_judge_p'],$edDate]);
                                $affected->where('e.case_id', $cases->id);
                                $affected->where('e.date', '>=', [$mVal['date_till_judge_p']]);
                                $affected->where('e.entry_judge', '!=', $mVal['case_judge']);
                                $affected->update(['e.entry_judge' => $mVal['case_judge']]);
                            }
                        }
                    }
                }

                $agent_details = $input['agent_details'];
                $agent_details = json_decode($agent_details, true);
                if (is_array($agent_details) || is_object($agent_details)) {
                    foreach ($agent_details as $mKey => $mVal) {
                        if (! empty($mVal['date_from_agent_p'])) {
                            $AgentData_array = [];
                            $AgentData_array['user_id'] = $cases->id;
                            $AgentData_array['date_from'] = $mVal['date_from_agent_p'];
                            $AgentData_array['agentAsd'] = $mVal['agent_asd'];
                            $AgentData_array['show_invoice'] = $mVal['show_invoice'];
                            $AgentData_array['admin_id'] = $input['user_id'];
                            $agent = AgentMonthlyData::create($AgentData_array);
                        }
                    }
                }

                /*$hour_details = $input['hour_details'];
                $hour_details = json_decode($hour_details, true);
                if (is_array($hour_details) || is_object($hour_details))
                {
                    foreach($hour_details as $mKey=>$mVal){
                        if(!empty($mVal['date_till_user_p'])){
                            $hourData_array = array();
                            $hourData_array['user_id']=$cases->id;
                            $hourData_array['date_from']=$mVal['date_till_user_p'];
                            $hourData_array['user_name']=$mVal['user_name'];
                            $hourData_array['hourly_rate']=$mVal['hourly_rate'];
                            $hourData_array['admin_id']=$input['user_id'];
                            $hourMon = HourRateMonthlyData::create($hourData_array);
                        }
                    }
                }*/

                $msg = 'CREATED';
            }

            return response()->json(['GID' => $cases->id, 'message' => $msg, 'smessage' => __('general_messages.SuccesMessage')], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => __('general_messages.ErrMessage'), 'emessage' => 'Error:'.print_r($e, 1), 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }

    public function assignDocsCases(Request $request)
    {

        $uploadIdArr = isset($request['uploadId_arr']) ? array_map('intval', explode(',', $request['uploadId_arr'])) : [];
        if ((count($uploadIdArr) > 0) && (isset($request['assign_to_case_id']) && ! empty($request['assign_to_case_id']))) {
            $Query = DB::table('file_uploads as f');
            // $Query->select('src_table', 'src_id', 'upload_type', 'dir_path', 'filename', 'file_type', 'file_size', 'width', 'height', 'alt_text', 'caption', 'order_no', 'slot_no', 'module_name', 'status');
            if (count($uploadIdArr) > 0) {
                $Query->whereIn('f.id', $uploadIdArr);
            }
            $Query->orderBy('f.id');
            $upload_data = $Query->get();
            if ((isset($upload_data)) && (is_object($upload_data)) && count($upload_data)) {
                /*if($upload_data[0]->id)
                {
                    list($msg,$id) = FileUpload::delete_model($upload_data[0]->id);
                }*/
                $caseValueArr = isset($request['assign_to_case_id']) ? array_map('intval', explode(',', $request['assign_to_case_id'])) : [];
                for ($i = 0; $i < count($upload_data); $i++) {
                    foreach ($caseValueArr as $case_src_id) {
                        $fData_array = [];
                        $fData_array['file_hash_id'] = (string) Str::uuid();
                        $fData_array['src_table'] = $upload_data[$i]->src_table;
                        $fData_array['src_id'] = $case_src_id;
                        $fData_array['upload_type'] = $upload_data[$i]->upload_type;
                        $fData_array['dir_path'] = $upload_data[$i]->dir_path;
                        $fData_array['filename'] = $upload_data[$i]->filename;
                        $fData_array['file_type'] = $upload_data[$i]->file_type;
                        $fData_array['file_size'] = $upload_data[$i]->file_size;
                        $fData_array['width'] = $upload_data[$i]->width;
                        $fData_array['height'] = $upload_data[$i]->height;
                        $fData_array['alt_text'] = $upload_data[$i]->alt_text;
                        $fData_array['caption'] = $upload_data[$i]->caption;
                        $fData_array['order_no'] = $upload_data[$i]->order_no;
                        $fData_array['slot_no'] = $upload_data[$i]->slot_no;
                        $fData_array['module_name'] = $upload_data[$i]->module_name;
                        $fData_array['status'] = $upload_data[$i]->status;
                        $fileAdded = FileUpload::create($fData_array);
                    }
                }
            }
            // $select	= $Query->get();
            // DB::table('file_uploads')->insertUsing(['src_table', 'src_id', 'upload_type', 'dir_path', 'filename', 'file_type', 'file_size', 'width', 'height', 'alt_text', 'caption', 'order_no', 'slot_no', 'module_name', 'status'], $Query);

            /*$affected = DB::table('file_uploads as f');
            if(count($uploadIdArr) > 0)	{
                $affected->whereIn('f.id',$uploadIdArr);
            }
            $affected->update(['src_id' => $request['assign_to_case_id'],'file_hash_id'=>(string) Str::uuid()]);*/

            // return 1;
            return response()->json(['message' => 'case assigned'], 201);
        } else {
            return response()->json(['message' => 'Error:', 'errors' => 'Something went wrong! Please try again later.'], 409);
        }
    }
}
