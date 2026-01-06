<?php

use Illuminate\Support\Facades\Route;

//use Illuminate\Support\Facades\App;

App::setLocale('de');

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/
// $router->get('/v1/invoice_pdf_generate4','InvoiceController@pdf_generate');
Route::get('/', function () {
    return view('welcome');
});

Route::get('/flush', function () {
    Cache::flush();
});


/*Route::get('/v1/key', function () {
    return \Illuminate\Support\Str::random(32);
});*/



use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StammdatenController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ChildrenController;
use App\Http\Controllers\VariablesController;
use App\Http\Controllers\JugendamtController;
use App\Http\Controllers\ContactPartnerController;
use App\Http\Controllers\EntrieController;
use App\Http\Controllers\HtPasswordController;
use App\Http\Controllers\HolidaysController;
use App\Http\Controllers\MonthClosedController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\FreelancersController;
use App\Http\Controllers\OrangeLoginController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ExportsController;
use App\Http\Controllers\MisReportController;
use App\Http\Controllers\CronsController;
use App\Http\Controllers\GlacierController;
use App\Http\Controllers\SickDayReqController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\FesteMitarbeiterUrlaubController;
use App\Http\Controllers\KugController;

Route::get('/v1/stammdaten/data/download', [StammdatenController::class, 'download']);
Route::get('/v1/stammdaten/data/download_files', [StammdatenController::class, 'download_files']);
Route::get('/v1/invoice/download', [InvoiceController::class, 'download_invoice']);
Route::get('/v1/download_file', [ExportsController::class, 'download_file']);
Route::get('/v1/download_zip_file', [MonthClosedController::class, 'download_zip_file']);
// $router->get('/v1/store_excel','ExportsController@export');
Route::get('/v1/invoice/store_glacier_integration_normal', [InvoiceController::class, 'store_glacier_integration_normal']); // create and store the glacier zip
Route::get('/v1/invoice/store_glacier_integration_freelancer', [InvoiceController::class, 'store_glacier_integration_freelancer']); // create and store the glacier zip
Route::get('/v1/mis/download_statistics_report_normal', [MisReportController::class, 'download_statistics_report_normal']);
Route::get('/v1/mis/store_report_normal_download', [MisReportController::class, 'store_report_normal_download']);
Route::get('/v1/mis/download_statistics_report_freelancer', [MisReportController::class, 'download_statistics_report_freelancer']);
Route::get('/v1/download_monthly_invoice_export', [ReportsController::class, 'download_monthly_invoice_export']);
Route::get('/v1/download_monthly_hours_report', [ReportsController::class, 'download_monthly_hours_report']);
Route::get('/v1/download_monthly_contract_report', [ReportsController::class, 'download_monthly_contract_report']);
Route::get('/v1/download_monthly_check_hours_report', [ReportsController::class, 'download_monthly_check_hours_report']);

// crons
Route::get('/v1/invoice/store_glacier_mobam_normal', [InvoiceController::class, 'store_glacier_mobam_normal']); // create and store the glacier zip
Route::get('/v1/invoice/store_glacier_mobam_freelancer', [InvoiceController::class, 'store_glacier_mobam_freelancer']); // create and store the glacier zip
Route::get('/v1/cron/cron_base_hours_mobam', [MisReportController::class, 'cron_base_hours_mobam']); // for all users from begining. to run in batches of 10, offset 0-limit10,offset 10,10
Route::get('/v1/cron/cron_base_hours_mobam_yearly', [MisReportController::class, 'cron_base_hours_mobam_yearly']); // for all users run daily
Route::get('/v1/cron/cron_base_hours_integration', [MisReportController::class, 'cron_base_hours_integration']); // for all users from begining. to run in batches of 10, offset 0-limit10,offset 10,10
Route::get('/v1/cron/cron_base_hours_integration_yearly', [MisReportController::class, 'cron_base_hours_integration_yearly']);  // for all users run daily
Route::get('/v1/cron/satz_cron', [CronsController::class, 'satz_cron']);
Route::get('/v1/cron/set_months_cron', [CronsController::class, 'set_months_cron']); // Creates entry in MonthClsoed table for current month
Route::get('/v1/cron/set_months_integration_cron', [CronsController::class, 'set_months_integration_cron']); // Creates entry in MonthClsoedIntegration table for current month
Route::get('/v1/cron/sallery_cron', [CronsController::class, 'sallery_cron']);
Route::get('/v1/cron/week_missing_cron', [CronsController::class, 'week_missing_cron']);
Route::get('/v1/cron/monthly_missing_hours', [CronsController::class, 'monthly_missing_hours']);
Route::get('/v1/cron/case_month_judge', [CronsController::class, 'case_month_judge']);
Route::get('/v1/cron/monthly_km_judge', [CronsController::class, 'monthly_km_judge']);
Route::get('/v1/cron/monthly_judege_kmselect', [CronsController::class, 'monthly_judege_kmselect']);
Route::get('/v1/cron/store_alt_rates', [CronsController::class, 'store_alt_rates']);
Route::get('/v1/cron/monthly_case_ignorekunde', [CronsController::class, 'monthly_case_ignorekunde']);
Route::get('/v1/cron/monthly_case_km', [CronsController::class, 'monthly_case_km']);
Route::get('/v1/cron/unlock_user', [CronsController::class, 'unlock_user']);
Route::get('/v1/cron/user_old_holidays', [CronsController::class, 'user_old_holidays']);
Route::get('/v1/cron/hours_not_set', [CronsController::class, 'hours_not_set']);
Route::get('/v1/cron/entries_more_hrs', [CronsController::class, 'entries_more_hrs']);
Route::get('/v1/cron/monthly_hrs_exceeds_max', [CronsController::class, 'monthly_hrs_exceeds_max']);
Route::get('/v1/cron/reminder_prof_asses', [CronsController::class, 'reminder_prof_asses']);
Route::get('/v1/cron/push_to_glacier_mobam_normal', [GlacierController::class, 'push_to_glacier_mobam_normal']); // Mobam-permanent employess
Route::get('/v1/cron/push_to_glacier_mobam_freelancer', [GlacierController::class, 'push_to_glacier_mobam_freelancer']); // Mobam-permanent freelancers
Route::get('/v1/cron/push_to_glacier_integration_normal', [GlacierController::class, 'push_to_glacier_integration_normal']); // Integration permanent employess
Route::get('/v1/cron/push_to_glacier_integration_freelancer', [GlacierController::class, 'push_to_glacier_integration_freelancer']); // Integration freelancers
Route::get('/v1/cron/check_htpass_if_empty', [CronsController::class, 'check_htpass_if_empty']); // htpass cron
Route::get('/v1/cron/htpass_change_reminder', [CronsController::class, 'htpass_change_reminder']); // htpass cron - htpass_change_reminder
Route::get('/v1/cron/update_holiday_req_total_days', [CronsController::class, 'update_holiday_req_total_days']);

Route::middleware('cors')->group(function () {

    Route::get('/v1/key', function () {
        return \Illuminate\Support\Str::random(32);
    });

    /*Route::get('/v1/invoice_pdf_generate2', function (Codedge\Fpdf\Fpdf\Fpdf $fpdf) {

        $fpdf->AddPage();
        $fpdf->SetFont('Courier', 'B', 18);
        $fpdf->Cell(50, 25, 'Hello World!');
        $fpdf->Output('D');

    });*/
});

Route::middleware('cors', 'json.response', 'access')->group(function () {

    Route::post('/v1/user/login', [\Laravel\Passport\Http\Controllers\AccessTokenController::class, 'issueToken']);

    Route::post('/v1/user/password/request', [PasswordResetController::class,'create']);
    Route::get('/v1/user/password/find/{token}', [PasswordResetController::class,'find']);
    Route::post('/v1/user/password/reset', [PasswordResetController::class,'reset']);
    Route::post('/v1/user/refresh', [\Laravel\Passport\Http\Controllers\AccessTokenController::class, 'issueToken']);

    // $router->options('/v1/variable/data/save','VariablesController@save');
    // $router->post('/v1/variable/data/save','VariablesController@save');
    // $router->post('/v1/stammdaten/data/save','StammdatenController@save');
    Route::get('/v1/file_download/{folder}/{filename}', [FileDownloadController::class,'file_download']); // create and store the glacier zip

});

Route::middleware('cors', 'json.response', 'access', 'auth:api')->group(function () {
    Route::options('/v1/user/logout', [UsersController::class, 'logout']);
    Route::get('/v1/user/logout', [UsersController::class, 'logout']);
    Route::options('/v1/user/profile', [UsersController::class, 'profile']);
    Route::get('/v1/user/profile', [UsersController::class, 'profile']);
    Route::options('/v1/user/data/list/usersDrp', [UserController::class, 'usersDrp']);
    Route::get('/v1/user/data/list/usersDrp', [UserController::class, 'usersDrp']);

    Route::options('/v1/user/data/userDropDownList', [UsersController::class, 'userDropDownList']);
    Route::post('/v1/user/data/userDropDownList', [UsersController::class, 'userDropDownList']);

    Route::options('/v1/user/data/list', [UsersController::class, 'list']);
    Route::post('/v1/user/data/list', [UsersController::class, 'list']);

    Route::options('/v1/user/data/view/{GID}', [UsersController::class, 'view']);
    Route::get('/v1/user/data/view/{GID}', [UsersController::class, 'view']);

    Route::options('/v1/user/data/save', [UsersController::class, 'save']);
    Route::post('/v1/user/data/save', [UsersController::class, 'save']);

    Route::options('/v1/user/data/delete/{GID}', [UsersController::class, 'delete']);
    Route::get('/v1/user/data/delete/{GID}', [UsersController::class, 'delete']);

    Route::options('/v1/user/data/checkEmail', [UsersController::class, 'checkEmail']);
    Route::get('/v1/user/data/checkEmail', [UsersController::class, 'checkEmail']);

    Route::options('/v1/stammdaten/data/save', [StammdatenController::class, 'save']);
    Route::post('/v1/stammdaten/data/save', [StammdatenController::class, 'save']);

    Route::options('/v1/stammdaten/data/assignDocsCases', [StammdatenController::class, 'assignDocsCases']);
    Route::post('/v1/stammdaten/data/assignDocsCases', [StammdatenController::class, 'assignDocsCases']);

    Route::options('/v1/stammdaten/data/list', [StammdatenController::class, 'list']);
    Route::post('/v1/stammdaten/data/list', [StammdatenController::class, 'list']);

    Route::options('/v1/persons/data/save', [PersonController::class, 'save']);
    Route::post('/v1/persons/data/save', [PersonController::class, 'save']);

    Route::options('/v1/persons/data/list', [PersonController::class, 'list']);
    Route::post('/v1/persons/data/list', [PersonController::class, 'list']);

    Route::options('/v1/persons/data/view/{GID}', [PersonController::class, 'view']);
    Route::get('/v1/persons/data/view/{GID}', [PersonController::class, 'view']);

    Route::options('/v1/persons/data/delete/{GID}', [PersonController::class, 'delete']);
    Route::get('/v1/persons/data/delete/{GID}', [PersonController::class, 'delete']);

    Route::options('/v1/children/data/save', [ChildrenController::class, 'save']);
    Route::post('/v1/children/data/save', [ChildrenController::class, 'save']);

    Route::options('/v1/children/data/list', [ChildrenController::class, 'list']);
    Route::post('/v1/children/data/list', [ChildrenController::class, 'list']);

    Route::options('/v1/persons/data/personDropDownList', [PersonController::class, 'personDropDownList']);
    Route::post('/v1/persons/data/personDropDownList', [PersonController::class, 'personDropDownList']);

    Route::options('/v1/persons/data/personCheckboxList', [PersonController::class, 'personCheckboxList']);
    Route::post('/v1/persons/data/personCheckboxList', [PersonController::class, 'personCheckboxList']);

    Route::options('/v1/children/data/view/{GID}', [ChildrenController::class, 'view']);
    Route::get('/v1/children/data/view/{GID}', [ChildrenController::class, 'view']);

    Route::options('/v1/children/data/delete/{GID}', [ChildrenController::class, 'delete']);
    Route::get('/v1/children/data/delete/{GID}', [ChildrenController::class, 'delete']);

    Route::options('/v1/stammdaten/data/supervisorDropDown', [StammdatenController::class, 'supervisorDropDown']);
    Route::post('/v1/stammdaten/data/supervisorDropDown', [StammdatenController::class, 'supervisorDropDown']);

    Route::options('/v1/stammdaten/data/handgeId', [StammdatenController::class, 'handgeId']);
    Route::post('/v1/stammdaten/data/handgeId', [StammdatenController::class, 'handgeId']);

    Route::options('/v1/stammdaten/data/view/{GID}', [StammdatenController::class, 'view']);
    Route::get('/v1/stammdaten/data/view/{GID}', [StammdatenController::class, 'view']);

    Route::options('/v1/stammdaten/data/delete/{GID}', [StammdatenController::class, 'delete']);
    Route::get('/v1/stammdaten/data/delete/{GID}', [StammdatenController::class, 'delete']);

    Route::options('/v1/cases_eingestellt_status/data/casestatuslist', [StammdatenController::class, 'casestatuslist']);
    Route::post('/v1/cases_eingestellt_status/data/casestatuslist', [StammdatenController::class, 'casestatuslist']);

    Route::options('/v1/cases_old_status/data/caseoldstatuslist', [StammdatenController::class, 'caseoldstatuslist']);
    Route::post('/v1/cases_old_status/data/caseoldstatuslist', [StammdatenController::class, 'caseoldstatuslist']);

    Route::options('/v1/file_uploads/data/uploadList', [StammdatenController::class, 'uploadList']);
    Route::post('/v1/file_uploads/data/uploadList', [StammdatenController::class, 'uploadList']);

    Route::options('/v1/file_uploads/data/deleteUploads/{GID}', [StammdatenController::class, 'deleteUploads']);
    Route::get('/v1/file_uploads/data/deleteUploads/{GID}', [StammdatenController::class, 'deleteUploads']);

    Route::options('/v1/stammdaten/data/upload_reviewer', [StammdatenController::class, 'upload_reviewer']);
    Route::post('/v1/stammdaten/data/upload_reviewer', [StammdatenController::class, 'upload_reviewer']);

    Route::options('/v1/variable/data/list', [VariablesController::class, 'list']);
    Route::post('/v1/variable/data/list', [VariablesController::class, 'list']);

    Route::options('/v1/variable/data/save', [VariablesController::class, 'save']);
    Route::post('/v1/variable/data/save', [VariablesController::class, 'save']);

    Route::options('/v1/variable/data/view/{GID}', [VariablesController::class, 'view']);
    Route::get('/v1/variable/data/view/{GID}', [VariablesController::class, 'view']);

    Route::options('/v1/variable/data/delete/{GID}', [VariablesController::class, 'delete']);
    Route::get('/v1/variable/data/delete/{GID}', [VariablesController::class, 'delete']);

    Route::options('/v1/jugendamt/data/list', [JugendamtController::class, 'list']);
    Route::post('/v1/jugendamt/data/list', [JugendamtController::class, 'list']);

    Route::options('/v1/jugendamt/data/save', [JugendamtController::class, 'save']);
    Route::post('/v1/jugendamt/data/save', [JugendamtController::class, 'save']);

    Route::options('/v1/jugendamt/data/view/{GID}', [JugendamtController::class, 'view']);
    Route::get('/v1/jugendamt/data/view/{GID}', [JugendamtController::class, 'view']);

    Route::options('/v1/jugendamt/data/delete/{GID}', [JugendamtController::class, 'delete']);
    Route::get('/v1/jugendamt/data/delete/{GID}', [JugendamtController::class, 'delete']);

    Route::options('/v1/jugendamt/data/jugDropDownList', [JugendamtController::class, 'jugDropDownList']);
    Route::post('/v1/jugendamt/data/jugDropDownList', [JugendamtController::class, 'jugDropDownList']);

    Route::options('/v1/contactPartner/data/list', [ContactPartnerController::class, 'list']);
    Route::post('/v1/contactPartner/data/list', [ContactPartnerController::class, 'list']);

    Route::options('/v1/contactPartner/data/save', [ContactPartnerController::class, 'save']);
    Route::post('/v1/contactPartner/data/save', [ContactPartnerController::class, 'save']);

    Route::options('/v1/contactPartner/data/view/{GID}', [ContactPartnerController::class, 'view']);
    Route::get('/v1/contactPartner/data/view/{GID}', [ContactPartnerController::class, 'view']);

    Route::options('/v1/contactPartner/data/delete/{GID}', [ContactPartnerController::class, 'delete']);
    Route::get('/v1/contactPartner/data/delete/{GID}', [ContactPartnerController::class, 'delete']);

    Route::options('/v1/variable/data/varDropDownList', [VariablesController::class, 'varDropDownList']);
    Route::post('/v1/variable/data/varDropDownList', [VariablesController::class, 'varDropDownList']);

    Route::options('/v1/contactPartner/data/cpDropDownList/{GID}', [ContactPartnerController::class, 'cpDropDownList']);
    Route::post('/v1/contactPartner/data/cpDropDownList/{GID}', [ContactPartnerController::class, 'cpDropDownList']);

    Route::options('/v1/entrie/data/save', [EntrieController::class, 'save']);
    Route::post('/v1/entrie/data/save', [EntrieController::class, 'save']);

    Route::options('/v1/entrie/data/list', [EntrieController::class, 'list']);
    Route::post('/v1/entrie/data/list', [EntrieController::class, 'list']);

    Route::options('/v1/entrie/data/monthYearDropDown', [EntrieController::class, 'monthYearDropDown']);
    Route::post('/v1/entrie/data/monthYearDropDown', [EntrieController::class, 'monthYearDropDown']);

    Route::options('/v1/entrie/data/view/{GID}', [EntrieController::class, 'view']);
    Route::get('/v1/entrie/data/view/{GID}', [EntrieController::class, 'view']);

    Route::options('/v1/entrie/data/delete/{GID}', [EntrieController::class, 'delete']);
    Route::get('/v1/entrie/data/delete/{GID}', [EntrieController::class, 'delete']);

    Route::options('/v1/entrie/data/judgval', [EntrieController::class, 'judgval']);
    Route::post('/v1/entrie/data/judgval', [EntrieController::class, 'judgval']);

    Route::options('/v1/user/loggedin-password-reset', [PasswordResetController::class, 'resetLoggedInUserPassword']);
    Route::post('/v1/user/loggedin-password-reset', [PasswordResetController::class, 'resetLoggedInUserPassword']);

    Route::options('/v1/user/htpass', [HtPasswordController::class, 'htpass']);
    Route::post('/v1/user/htpass', [HtPasswordController::class, 'htpass']);

    Route::options('/v1/entrie/data/tatigDropDownList', [EntrieController::class, 'tatigDropDownList']);
    Route::post('/v1/entrie/data/tatigDropDownList', [EntrieController::class, 'tatigDropDownList']);

    Route::options('/v1/holiday/data/save', [HolidaysController::class, 'save']);
    Route::post('/v1/holiday/data/save', [HolidaysController::class, 'save']);

    Route::options('/v1/holiday/data/list', [HolidaysController::class, 'list']);
    Route::post('/v1/holiday/data/list', [HolidaysController::class, 'list']);

    Route::options('/v1/holiday/data/view/{GID}', [HolidaysController::class, 'view']);
    Route::get('/v1/holiday/data/view/{GID}', [HolidaysController::class, 'view']);

    Route::options('/v1/holiday/data/delete/{GID}', [HolidaysController::class, 'delete']);
    Route::get('/v1/holiday/data/delete/{GID}', [HolidaysController::class, 'delete']);

    Route::options('/v1/holiday/data/holEventList', [HolidaysController::class, 'holEventList']);
    Route::post('/v1/holiday/data/holEventList', [HolidaysController::class, 'holEventList']);

    Route::options('/v1/sickday/data/save', [SickDayReqController::class, 'save']);
    Route::post('/v1/sickday/data/save', [SickDayReqController::class, 'save']);

    Route::options('/v1/sickday/data/list', [SickDayReqController::class, 'list']);
    Route::post('/v1/sickday/data/list', [SickDayReqController::class, 'list']);

    Route::options('/v1/sickday/data/view/{GID}', [SickDayReqController::class, 'view']);
    Route::get('/v1/sickday/data/view/{GID}', [SickDayReqController::class, 'view']);

    Route::options('/v1/sickday/data/delete/{GID}', [SickDayReqController::class, 'delete']);
    Route::get('/v1/sickday/data/delete/{GID}', [SickDayReqController::class, 'delete']);

    Route::options('/v1/sickday/data/sickDropDownList', [SickDayReqController::class, 'sickDropDownList']);
    Route::post('/v1/sickday/data/sickDropDownList', [SickDayReqController::class, 'sickDropDownList']);

    Route::options('/v1/sickday/data/yearDropDownList', [SickDayReqController::class, 'yearDropDownList']);
    Route::post('/v1/sickday/data/yearDropDownList', [SickDayReqController::class, 'yearDropDownList']);

    //
    // $router->options('/v1/holidayreq/data/save','HolidayReqController@save');
    // $router->post('/v1/holidayreq/data/save','HolidayReqController@save');

    // $router->options('/v1/holidayreq/data/list', 'HolidayReqController@list');
    // $router->post('/v1/holidayreq/data/list','HolidayReqController@list');

    // $router->options('/v1/holidayreq/data/view/{GID}', 'HolidayReqController@view');
    // $router->get('/v1/holidayreq/data/view/{GID}','HolidayReqController@view');

    // $router->options('/v1/holidayreq/data/delete/{GID}','HolidayReqController@delete');
    // $router->get('/v1/holidayreq/data/delete/{GID}','HolidayReqController@delete');

    // $router->options('/v1/holidayreq/data/holidayreqDropDownList','HolidayReqController@holidayreqDropDownList');
    // $router->post('/v1/holidayreq/data/holidayreqDropDownList','HolidayReqController@holidayreqDropDownList');
    //
    Route::options('/v1/userroles/data/list', [UserRoleController::class, 'list']);
    Route::post('/v1/userroles/data/list', [UserRoleController::class, 'list']);

    Route::options('/v1/userroles/data/list/userRoleDrp', [UserRoleController::class, 'userRoleDrpList']);
    Route::post('/v1/userroles/data/list/userRoleDrp', [UserRoleController::class, 'userRoleDrpList']);

    Route::options('/v1/userroles/data/view/{GID}', [UserRoleController::class, 'view']);
    Route::get('/v1/userroles/data/view/{GID}', [UserRoleController::class, 'view']);

    Route::options('/v1/userroles/data/save', [UserRoleController::class, 'save']);
    Route::post('/v1/userroles/data/save', [UserRoleController::class, 'save']);

    Route::options('/v1/userroles/data/delete/{GID}', [UserRoleController::class, 'delete']);
    Route::get('/v1/userroles/data/delete/{GID}', [UserRoleController::class, 'delete']);

    Route::options('/v1/userroles/data/userRoleDrp', [UserRoleController::class, 'userRoleDrp']);
    Route::post('/v1/userroles/data/userRoleDrp', [UserRoleController::class, 'userRoleDrp']);
    //
    Route::options('/v1/festemitarbeiterurlaub/data/save', [FesteMitarbeiterUrlaubController::class, 'save']);
    Route::post('/v1/festemitarbeiterurlaub/data/save', [FesteMitarbeiterUrlaubController::class, 'save']);

    Route::options('/v1/festemitarbeiterurlaub/data/list', [FesteMitarbeiterUrlaubController::class, 'list']);
    Route::post('/v1/festemitarbeiterurlaub/data/list', [FesteMitarbeiterUrlaubController::class, 'list']);

    Route::options('/v1/festemitarbeiterurlaub/data/view/{GID}', [FesteMitarbeiterUrlaubController::class, 'view']);
    Route::get('/v1/festemitarbeiterurlaub/data/view/{GID}', [FesteMitarbeiterUrlaubController::class, 'view']);

    Route::options('/v1/festemitarbeiterurlaub/data/delete/{GID}', [FesteMitarbeiterUrlaubController::class, 'delete']);
    Route::get('/v1/festemitarbeiterurlaub/data/delete/{GID}', [FesteMitarbeiterUrlaubController::class, 'delete']);

    Route::options('/v1/festemitarbeiterurlaub/data/festeDropDownList', [FesteMitarbeiterUrlaubController::class, 'festeDropDownList']);
    Route::post('/v1/festemitarbeiterurlaub/data/festeDropDownList', [FesteMitarbeiterUrlaubController::class, 'festeDropDownList']);

    Route::options('/v1/festemitarbeiterurlaub/data/leaveUserList', [FesteMitarbeiterUrlaubController::class, 'leaveUserList']);
    Route::post('/v1/festemitarbeiterurlaub/data/leaveUserList', [FesteMitarbeiterUrlaubController::class, 'leaveUserList']);

    Route::options('/v1/festemitarbeiterurlaub/data/hyDropDownList', [FesteMitarbeiterUrlaubController::class, 'hyDropDownList']);
    Route::post('/v1/festemitarbeiterurlaub/data/hyDropDownList', [FesteMitarbeiterUrlaubController::class, 'hyDropDownList']);

    // $router->options('/v1/festemitarbeiterurlaub/data/monthDropDownList','FesteMitarbeiterUrlaubController@monthDropDownList');
    // $router->post('/v1/festemitarbeiterurlaub/data/monthDropDownList','FesteMitarbeiterUrlaubController@monthDropDownList');

    // $router->options('/v1/holiday/data/monthDropDownList','HolidaysController@monthDropDownList');
    // $router->post('/v1/holiday/data/monthDropDownList','HolidaysController@monthDropDownList');

    Route::options('/v1/holiday/data/hyDropDownList', [HolidaysController::class, 'hyDropDownList']);
    Route::post('/v1/holiday/data/hyDropDownList', [HolidaysController::class, 'hyDropDownList']);

    Route::options('/v1/monthclosed/data/list', [MonthClosedController::class, 'list']);
    Route::post('/v1/monthclosed/data/list', [MonthClosedController::class, 'list']);

    Route::options('/v1/monthclosed/data/yearDropDownList', [MonthClosedController::class, 'yearDropDownList']);
    Route::post('/v1/monthclosed/data/yearDropDownList', [MonthClosedController::class, 'yearDropDownList']);

    Route::options('/v1/user/get_module_list', [UsersController::class, 'get_module_list']);
    Route::get('/v1/user/get_module_list', [UsersController::class, 'get_module_list']);

    Route::options('/v1/exports/data/year_drop_list', [ExportsController::class, 'year_drop_list']);
    Route::post('/v1/exports/data/year_drop_list', [ExportsController::class, 'year_drop_list']);

    Route::options('/v1/exports/data/month_drop_list', [ExportsController::class, 'month_drop_list']);
    Route::post('/v1/exports/data/month_drop_list', [ExportsController::class, 'month_drop_list']);

    Route::options('/v1/exports/data/jug_drop_list', [ExportsController::class, 'jug_drop_list']);
    Route::post('/v1/exports/data/jug_drop_list', [ExportsController::class, 'jug_drop_list']);

    Route::options('/v1/exports/data/users_drop_list', [ExportsController::class, 'users_drop_list']);
    Route::post('/v1/exports/data/users_drop_list', [ExportsController::class, 'users_drop_list']);

    Route::options('/v1/invoice_pdf_generate', [InvoiceController::class, 'pdf_generate']);
    Route::post('/v1/invoice_pdf_generate', [InvoiceController::class, 'pdf_generate']);

    Route::options('/v1/invoice_init', [InvoiceController::class, 'invoice_init']);
    Route::post('/v1/invoice_init', [InvoiceController::class, 'invoice_init']);
    Route::options('/v1/invoice_months', [InvoiceController::class, 'month_drop_list']);
    Route::post('/v1/invoice_months', [InvoiceController::class, 'month_drop_list']);
    Route::options('/v1/load_users', [InvoiceController::class, 'load_users']);
    Route::post('/v1/load_users', [InvoiceController::class, 'load_users']);
    Route::options('/v1/invoice_freelancer_pdf_generate', [InvoiceController::class, 'freelancer_pdf_generate']);
    Route::post('/v1/invoice_freelancer_pdf_generate', [InvoiceController::class, 'freelancer_pdf_generate']);

    Route::options('/v1/generate_export', [ExportsController::class, 'generate_export']);
    Route::post('/v1/generate_export', [ExportsController::class, 'generate_export']);

    Route::options('/v1/freelancerlist', [ExportsController::class, 'freelancerlist']);
    Route::post('/v1/freelancerlist', [ExportsController::class, 'freelancerlist']);

    Route::options('/v1/generateXML', [ExportsController::class, 'generateXML']);
    Route::post('/v1/generateXML', [ExportsController::class, 'generateXML']);

    Route::options('/v1/kug/data/list', [KugController::class, 'list']);
    Route::post('/v1/kug/data/list', [KugController::class, 'list']);

    Route::options('/v1/kug/data/save', [KugController::class, 'save']);
    Route::post('/v1/kug/data/save', [KugController::class, 'save']);

    Route::options('/v1/kug/data/view/{GID}', [KugController::class, 'view']);
    Route::get('/v1/kug/data/view/{GID}', [KugController::class, 'view']);

    Route::options('/v1/kug/data/delete/{GID}', [KugController::class, 'delete']);
    Route::get('/v1/kug/data/delete/{GID}', [KugController::class, 'delete']);

    Route::options('/v1/mis_init', [MisReportController::class, 'mis_init']);
    Route::post('/v1/mis_init', [MisReportController::class, 'mis_init']);
    Route::options('/v1/mis/report_normal', [MisReportController::class, 'store_report_normal']);
    Route::post('/v1/mis/report_normal', [MisReportController::class, 'store_report_normal']);
    Route::options('/v1/mis/report_freelancer', [MisReportController::class, 'report_freelancer']);
    Route::post('/v1/mis/report_freelancer', [MisReportController::class, 'report_freelancer']);
    Route::options('/v1/mis/report_freelancer_pdf', [MisReportController::class, 'report_freelancer_pdf']);
    Route::post('/v1/mis/report_freelancer_pdf', [MisReportController::class, 'report_freelancer_pdf']);

    Route::options('/v1/holiday/data/duplicate_holidays', [HolidaysController::class, 'duplicate_holidays']);
    Route::post('/v1/holiday/data/duplicate_holidays', [HolidaysController::class, 'duplicate_holidays']);

    Route::options('/v1/reports/data/approvalPeriodlist', [ReportsController::class, 'approvalPeriodlist']);
    Route::post('/v1/reports/data/approvalPeriodlist', [ReportsController::class, 'approvalPeriodlist']);

    Route::options('/v1/reports/data/viewEmail/{GID}', [ReportsController::class, 'viewEmail']);
    Route::get('/v1/reports/data/viewEmail/{GID}', [ReportsController::class, 'viewEmail']);

    Route::options('/v1/reports/data/saveEmail', [ReportsController::class, 'saveEmail']);
    Route::post('/v1/reports/data/saveEmail', [ReportsController::class, 'saveEmail']);

    Route::options('/v1/reports/data/monthlyHourslist', [ReportsController::class, 'monthlyHourslist']);
    Route::post('/v1/reports/data/monthlyHourslist', [ReportsController::class, 'monthlyHourslist']);

    Route::options('/v1/reports/data/monthlyDrivelist', [ReportsController::class, 'monthlyDrivelist']);
    Route::post('/v1/reports/data/monthlyDrivelist', [ReportsController::class, 'monthlyDrivelist']);

    Route::options('/v1/reports/data/monthlyAllowancelist', [ReportsController::class, 'monthlyAllowancelist']);
    Route::post('/v1/reports/data/monthlyAllowancelist', [ReportsController::class, 'monthlyAllowancelist']);

    Route::options('/v1/reports/data/invoiceUnpaidlist', [ReportsController::class, 'invoiceUnpaidlist']);
    Route::post('/v1/reports/data/invoiceUnpaidlist', [ReportsController::class, 'invoiceUnpaidlist']);

    Route::options('/v1/reports/data/invoice_update_paidamt', [ReportsController::class, 'invoice_update_paidamt']);
    Route::post('/v1/reports/data/invoice_update_paidamt', [ReportsController::class, 'invoice_update_paidamt']);

    Route::options('/v1/generate_monthly_drive_export', [ReportsController::class, 'generate_monthly_drive_export']);
    Route::post('/v1/generate_monthly_drive_export', [ReportsController::class, 'generate_monthly_drive_export']);

    Route::options('/v1/generate_monthly_allowance_export', [ReportsController::class, 'generate_monthly_allowance_export']);
    Route::post('/v1/generate_monthly_allowance_export', [ReportsController::class, 'generate_monthly_allowance_export']);

    Route::options('/v1/reports/data/monthlyInvoicelist', [ReportsController::class, 'monthlyInvoicelist']);
    Route::post('/v1/reports/data/monthlyInvoicelist', [ReportsController::class, 'monthlyInvoicelist']);

    Route::options('/v1/reports/data/monthlyCheckInvlist', [ReportsController::class, 'monthlyCheckInvlist']);
    Route::post('/v1/reports/data/monthlyCheckInvlist', [ReportsController::class, 'monthlyCheckInvlist']);

    Route::options('/v1/reports/data/monthlyContractlist', [ReportsController::class, 'monthlyContractlist']);
    Route::post('/v1/reports/data/monthlyContractlist', [ReportsController::class, 'monthlyContractlist']);

    Route::options('/v1/reports/data/caseDetailslist', [ReportsController::class, 'caseDetailslist']);
    Route::post('/v1/reports/data/caseDetailslist', [ReportsController::class, 'caseDetailslist']);

    Route::options('/v1/reports/data/caseAgentDetailslist', [ReportsController::class, 'caseAgentDetailslist']);
    Route::post('/v1/reports/data/caseAgentDetailslist', [ReportsController::class, 'caseAgentDetailslist']);

    Route::options('/v1/reports/data/monthlyCheckHourslist', [ReportsController::class, 'monthlyCheckHourslist']);
    Route::post('/v1/reports/data/monthlyCheckHourslist', [ReportsController::class, 'monthlyCheckHourslist']);

    Route::options('/v1/generate_monthly_check_inv_export', [ReportsController::class, 'generate_monthly_check_inv_export']);
    Route::post('/v1/generate_monthly_check_inv_export', [ReportsController::class, 'generate_monthly_check_inv_export']);

    Route::options('/v1/generate_invoice_unpaid_export', [ReportsController::class, 'generate_invoice_unpaid_export']);
    Route::post('/v1/generate_invoice_unpaid_export', [ReportsController::class, 'generate_invoice_unpaid_export']);

    Route::options('/v1/generate_case_details_export', [ReportsController::class, 'generate_case_details_export']);
    Route::post('/v1/generate_case_details_export', [ReportsController::class, 'generate_case_details_export']);

    Route::options('/v1/generate_case_agent_details_export', [ReportsController::class, 'generate_case_agent_details_export']);
    Route::post('/v1/generate_case_agent_details_export', [ReportsController::class, 'generate_case_agent_details_export']);

    Route::options('/v1/reports/data/caseStatisticslist', [ReportsController::class, 'caseStatisticslist']);
    Route::post('/v1/reports/data/caseStatisticslist', [ReportsController::class, 'caseStatisticslist']);

    Route::options('/v1/generate_case_statistics_export', [ReportsController::class, 'generate_case_statistics_export']);
    Route::post('/v1/generate_case_statistics_export', [ReportsController::class, 'generate_case_statistics_export']);

    Route::options('/v1/reports/data/caseStatisticsOfficeslist', [ReportsController::class, 'caseStatisticsOfficeslist']);
    Route::post('/v1/reports/data/caseStatisticsOfficeslist', [ReportsController::class, 'caseStatisticsOfficeslist']);

    Route::options('/v1/generate_case_statistics_offices_export', [ReportsController::class, 'generate_case_statistics_offices_export']);
    Route::post('/v1/generate_case_statistics_offices_export', [ReportsController::class, 'generate_case_statistics_offices_export']);

    Route::options('/v1/freelancers/data/list', [FreelancersController::class, 'list']);
    Route::post('/v1/freelancers/data/list', [FreelancersController::class, 'list']);

    Route::options('/v1/freelancers/data/save', [FreelancersController::class, 'save']);
    Route::post('/v1/freelancers/data/save', [FreelancersController::class, 'save']);

    Route::options('/v1/freelancers/data/view/{GID}', [FreelancersController::class, 'view']);
    Route::get('/v1/freelancers/data/view/{GID}', [FreelancersController::class, 'view']);

    Route::options('/v1/freelancers/data/delete/{GID}', [FreelancersController::class, 'delete']);
    Route::get('/v1/freelancers/data/delete/{GID}', [FreelancersController::class, 'delete']);

    Route::options('/v1/monthclosed/data/update_month_close', [MonthClosedController::class, 'update_month_close']);
    Route::post('/v1/monthclosed/data/update_month_close', [MonthClosedController::class, 'update_month_close']);

    Route::options('/v1/monthclosed/data/month_close_check', [MonthClosedController::class, 'month_close_check']);
    Route::post('/v1/monthclosed/data/month_close_check', [MonthClosedController::class, 'month_close_check']);

    Route::options('/v1/reports/data/paymentStatuslist', [ReportsController::class, 'paymentStatuslist']);
    Route::post('/v1/reports/data/paymentStatuslist', [ReportsController::class, 'paymentStatuslist']);

    Route::options('/v1/reports/data/updatePaymentStatus', [ReportsController::class, 'updatePaymentStatus']);
    Route::post('/v1/reports/data/updatePaymentStatus', [ReportsController::class, 'updatePaymentStatus']);

    Route::options('/v1/generate_payment_export', [ReportsController::class, 'generate_payment_export']);
    Route::post('/v1/generate_payment_export', [ReportsController::class, 'generate_payment_export']);

    Route::options('/v1/reports/data/exportList', [ReportsController::class, 'exportList']);
    Route::post('/v1/reports/data/exportList', [ReportsController::class, 'exportList']);

    Route::options('/v1/generate_export_list', [ReportsController::class, 'generate_export_list']);
    Route::post('/v1/generate_export_list', [ReportsController::class, 'generate_export_list']);

    Route::options('/v1/orangeLogin', [OrangeLoginController::class, 'orangeLogin']);
    Route::post('/v1/orangeLogin', [OrangeLoginController::class, 'orangeLogin']);

    Route::options('/v1/monthly_invoice_export', [ReportsController::class, 'monthly_invoice_export']);
    Route::post('/v1/monthly_invoice_export', [ReportsController::class, 'monthly_invoice_export']);

    Route::options('/v1/download', [DownloadController::class, 'download']);
    Route::post('/v1/download', [DownloadController::class, 'download']);

    Route::options('/v1/monthly_hours_report', [ReportsController::class, 'monthly_hours_report']);
    Route::post('/v1/monthly_hours_report', [ReportsController::class, 'monthly_hours_report']);

    Route::options('/v1/monthly_contract_report', [ReportsController::class, 'monthly_contract_report']);
    Route::post('/v1/monthly_contract_report', [ReportsController::class, 'monthly_contract_report']);

    Route::options('/v1/monthly_check_hours_report', [ReportsController::class, 'monthly_check_hours_report']);
    Route::post('/v1/monthly_check_hours_report', [ReportsController::class, 'monthly_check_hours_report']);

    Route::options('/v1/entrie/data/checkOfficeData', [EntrieController::class, 'checkOfficeData']);
    Route::post('/v1/entrie/data/checkOfficeData', [EntrieController::class, 'checkOfficeData']);

});
