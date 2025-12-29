<?php

use Illuminate\Support\Facades\Route;
        
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
*/

use Illuminate\Support\Facades\App;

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

    return '404';
    // // return $router->app->version();
    // $dd = print_R(app('router')->getRoutes());

    // return print_R($dd);
});

Route::get('/flush', function () {
    Cache::flush();
});

Route::get('/v1/stammdaten/data/download', 'StammdatenController@download');
Route::get('/v1/stammdaten/data/download_files', 'StammdatenController@download_files');
Route::get('/v1/invoice/download', 'InvoiceController@download_invoice');
Route::get('/v1/download_file', 'ExportsController@download_file');
Route::get('/v1/download_zip_file', 'MonthClosedController@download_zip_file');
// $router->get('/v1/store_excel','ExportsController@export');
Route::get('/v1/invoice/store_glacier_integration_normal', 'InvoiceController@store_glacier_integration_normal'); // create and store the glacier zip
Route::get('/v1/invoice/store_glacier_integration_freelancer', 'InvoiceController@store_glacier_integration_freelancer'); // create and store the glacier zip
Route::get('/v1/mis/download_statistics_report_normal', 'MisReportController@download_statistics_report_normal');
Route::get('/v1/mis/store_report_normal_download', 'MisReportController@store_report_normal_download');
Route::get('/v1/mis/download_statistics_report_freelancer', 'MisReportController@download_statistics_report_freelancer');
Route::get('/v1/download_monthly_invoice_export', 'ReportsController@download_monthly_invoice_export');
Route::get('/v1/download_monthly_hours_report', 'ReportsController@download_monthly_hours_report');
Route::get('/v1/download_monthly_contract_report', 'ReportsController@download_monthly_contract_report');
Route::get('/v1/download_monthly_check_hours_report', 'ReportsController@download_monthly_check_hours_report');

// crons
Route::get('/v1/invoice/store_glacier_mobam_normal', 'InvoiceController@store_glacier_mobam_normal'); // create and store the glacier zip
Route::get('/v1/invoice/store_glacier_mobam_freelancer', 'InvoiceController@store_glacier_mobam_freelancer'); // create and store the glacier zip
Route::get('/v1/cron/cron_base_hours_mobam', 'MisReportController@cron_base_hours_mobam'); // for all users from begining. to run in batches of 10, offset 0-limit10,offset 10,10
Route::get('/v1/cron/cron_base_hours_mobam_yearly', 'MisReportController@cron_base_hours_mobam_yearly'); // for all users run daily
Route::get('/v1/cron/cron_base_hours_integration', 'MisReportController@cron_base_hours_integration'); // for all users from begining. to run in batches of 10, offset 0-limit10,offset 10,10
Route::get('/v1/cron/cron_base_hours_integration_yearly', 'MisReportController@cron_base_hours_integration_yearly');  // for all users run daily
Route::get('/v1/cron/satz_cron', 'CronsController@satz_cron');
Route::get('/v1/cron/set_months_cron', 'CronsController@set_months_cron'); // Creates entry in MonthClsoed table for current month
Route::get('/v1/cron/set_months_integration_cron', 'CronsController@set_months_integration_cron'); // Creates entry in MonthClsoedIntegration table for current month
Route::get('/v1/cron/sallery_cron', 'CronsController@sallery_cron');
Route::get('/v1/cron/week_missing_cron', 'CronsController@week_missing_cron');
Route::get('/v1/cron/monthly_missing_hours', 'CronsController@monthly_missing_hours');
Route::get('/v1/cron/case_month_judge', 'CronsController@case_month_judge');
Route::get('/v1/cron/monthly_km_judge', 'CronsController@monthly_km_judge');
Route::get('/v1/cron/monthly_judege_kmselect', 'CronsController@monthly_judege_kmselect');
Route::get('/v1/cron/store_alt_rates', 'CronsController@store_alt_rates');
Route::get('/v1/cron/monthly_case_ignorekunde', 'CronsController@monthly_case_ignorekunde');
Route::get('/v1/cron/monthly_case_km', 'CronsController@monthly_case_km');
Route::get('/v1/cron/unlock_user', 'CronsController@unlock_user');
Route::get('/v1/cron/user_old_holidays', 'CronsController@user_old_holidays');
Route::get('/v1/cron/hours_not_set', 'CronsController@hours_not_set');
Route::get('/v1/cron/entries_more_hrs', 'CronsController@entries_more_hrs');
Route::get('/v1/cron/monthly_hrs_exceeds_max', 'CronsController@monthly_hrs_exceeds_max');
Route::get('/v1/cron/reminder_prof_asses', 'CronsController@reminder_prof_asses');
Route::get('/v1/cron/push_to_glacier_mobam_normal', 'GlacierController@push_to_glacier_mobam_normal'); // Mobam-permanent employess
Route::get('/v1/cron/push_to_glacier_mobam_freelancer', 'GlacierController@push_to_glacier_mobam_freelancer'); // Mobam-permanent freelancers
Route::get('/v1/cron/push_to_glacier_integration_normal', 'GlacierController@push_to_glacier_integration_normal'); // Integration permanent employess
Route::get('/v1/cron/push_to_glacier_integration_freelancer', 'GlacierController@push_to_glacier_integration_freelancer'); // Integration freelancers
Route::get('/v1/cron/check_htpass_if_empty', 'CronsController@check_htpass_if_empty'); // htpass cron
Route::get('/v1/cron/htpass_change_reminder', 'CronsController@htpass_change_reminder'); // htpass cron - htpass_change_reminder
Route::get('/v1/cron/update_holiday_req_total_days', 'CronsController@update_holiday_req_total_days');

Route::group(['middleware' => 'cors'], function () use ($router) {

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

Route::group(['middleware' => ['cors', 'json.response', 'access']], function () use ($router) {

    Route::post('/v1/user/login', '\Laravel\Passport\Http\Controllers\AccessTokenController@issueToken');

    Route::post('/v1/user/password/request', 'PasswordResetController@create');
    Route::get('/v1/user/password/find/{token}', 'PasswordResetController@find');
    Route::post('/v1/user/password/reset', 'PasswordResetController@reset');
    Route::post('/v1/user/refresh', '\Laravel\Passport\Http\Controllers\AccessTokenController@issueToken');

    // $router->options('/v1/variable/data/save','VariablesController@save');
    // $router->post('/v1/variable/data/save','VariablesController@save');
    // $router->post('/v1/stammdaten/data/save','StammdatenController@save');
    Route::get('/v1/file_download/{folder}/{filename}', 'FileDownloadController@file_download'); // create and store the glacier zip

});

Route::group(['middleware' => ['cors', 'json.response', 'access', 'auth:api']], function () use ($router) {

    Route::options('/v1/user/logout', 'UsersController@logout');
    Route::get('/v1/user/logout', 'UsersController@logout');
    Route::options('/v1/user/profile', 'UsersController@profile');
    Route::get('/v1/user/profile', 'UsersController@profile');
    Route::options('/v1/user/data/list/usersDrp', 'UserController@usersDrp');
    Route::get('/v1/user/data/list/usersDrp', 'UserController@usersDrp');

    Route::options('/v1/user/data/userDropDownList', 'UsersController@userDropDownList');
    Route::post('/v1/user/data/userDropDownList', 'UsersController@userDropDownList');

    Route::options('/v1/user/data/list', 'UsersController@list');
    Route::post('/v1/user/data/list', 'UsersController@list');

    Route::options('/v1/user/data/view/{GID}', 'UsersController@view');
    Route::get('/v1/user/data/view/{GID}', 'UsersController@view');

    Route::options('/v1/user/data/save', 'UsersController@save');
    Route::post('/v1/user/data/save', 'UsersController@save');

    Route::options('/v1/user/data/delete/{GID}', 'UsersController@delete');
    Route::get('/v1/user/data/delete/{GID}', 'UsersController@delete');

    Route::options('/v1/user/data/checkEmail', 'UsersController@checkEmail');
    Route::get('/v1/user/data/checkEmail', 'UsersController@checkEmail');

    Route::options('/v1/stammdaten/data/save', 'StammdatenController@save');
    Route::post('/v1/stammdaten/data/save', 'StammdatenController@save');

    Route::options('/v1/stammdaten/data/assignDocsCases', 'StammdatenController@assignDocsCases');
    Route::post('/v1/stammdaten/data/assignDocsCases', 'StammdatenController@assignDocsCases');

    Route::options('/v1/stammdaten/data/list', 'StammdatenController@list');
    Route::post('/v1/stammdaten/data/list', 'StammdatenController@list');

    Route::options('/v1/persons/data/save', 'PersonController@save');
    Route::post('/v1/persons/data/save', 'PersonController@save');

    Route::options('/v1/persons/data/list', 'PersonController@list');
    Route::post('/v1/persons/data/list', 'PersonController@list');

    Route::options('/v1/persons/data/view/{GID}', 'PersonController@view');
    Route::get('/v1/persons/data/view/{GID}', 'PersonController@view');

    Route::options('/v1/persons/data/delete/{GID}', 'PersonController@delete');
    Route::get('/v1/persons/data/delete/{GID}', 'PersonController@delete');

    Route::options('/v1/children/data/save', 'ChildrenController@save');
    Route::post('/v1/children/data/save', 'ChildrenController@save');

    Route::options('/v1/children/data/list', 'ChildrenController@list');
    Route::post('/v1/children/data/list', 'ChildrenController@list');

    Route::options('/v1/persons/data/personDropDownList', 'PersonController@personDropDownList');
    Route::post('/v1/persons/data/personDropDownList', 'PersonController@personDropDownList');

    Route::options('/v1/persons/data/personCheckboxList', 'PersonController@personCheckboxList');
    Route::post('/v1/persons/data/personCheckboxList', 'PersonController@personCheckboxList');

    Route::options('/v1/children/data/view/{GID}', 'ChildrenController@view');
    Route::get('/v1/children/data/view/{GID}', 'ChildrenController@view');

    Route::options('/v1/children/data/delete/{GID}', 'ChildrenController@delete');
    Route::get('/v1/children/data/delete/{GID}', 'ChildrenController@delete');

    Route::options('/v1/stammdaten/data/supervisorDropDown', 'StammdatenController@supervisorDropDown');
    Route::post('/v1/stammdaten/data/supervisorDropDown', 'StammdatenController@supervisorDropDown');

    Route::options('/v1/stammdaten/data/handgeId', 'StammdatenController@handgeId');
    Route::post('/v1/stammdaten/data/handgeId', 'StammdatenController@handgeId');

    Route::options('/v1/stammdaten/data/view/{GID}', 'StammdatenController@view');
    Route::get('/v1/stammdaten/data/view/{GID}', 'StammdatenController@view');

    Route::options('/v1/stammdaten/data/delete/{GID}', 'StammdatenController@delete');
    Route::get('/v1/stammdaten/data/delete/{GID}', 'StammdatenController@delete');

    Route::options('/v1/cases_eingestellt_status/data/casestatuslist', 'StammdatenController@casestatuslist');
    Route::post('/v1/cases_eingestellt_status/data/casestatuslist', 'StammdatenController@casestatuslist');

    Route::options('/v1/cases_old_status/data/caseoldstatuslist', 'StammdatenController@caseoldstatuslist');
    Route::post('/v1/cases_old_status/data/caseoldstatuslist', 'StammdatenController@caseoldstatuslist');

    Route::options('/v1/file_uploads/data/uploadList', 'StammdatenController@uploadList');
    Route::post('/v1/file_uploads/data/uploadList', 'StammdatenController@uploadList');

    Route::options('/v1/file_uploads/data/deleteUploads/{GID}', 'StammdatenController@deleteUploads');
    Route::get('/v1/file_uploads/data/deleteUploads/{GID}', 'StammdatenController@deleteUploads');

    Route::options('/v1/stammdaten/data/upload_reviewer', 'StammdatenController@upload_reviewer');
    Route::post('/v1/stammdaten/data/upload_reviewer', 'StammdatenController@upload_reviewer');

    Route::options('/v1/variable/data/list', 'VariablesController@list');
    Route::post('/v1/variable/data/list', 'VariablesController@list');

    Route::options('/v1/variable/data/save', 'VariablesController@save');
    Route::post('/v1/variable/data/save', 'VariablesController@save');

    Route::options('/v1/variable/data/view/{GID}', 'VariablesController@view');
    Route::get('/v1/variable/data/view/{GID}', 'VariablesController@view');

    Route::options('/v1/variable/data/delete/{GID}', 'VariablesController@delete');
    Route::get('/v1/variable/data/delete/{GID}', 'VariablesController@delete');

    Route::options('/v1/jugendamt/data/list', 'JugendamtController@list');
    Route::post('/v1/jugendamt/data/list', 'JugendamtController@list');

    Route::options('/v1/jugendamt/data/save', 'JugendamtController@save');
    Route::post('/v1/jugendamt/data/save', 'JugendamtController@save');

    Route::options('/v1/jugendamt/data/view/{GID}', 'JugendamtController@view');
    Route::get('/v1/jugendamt/data/view/{GID}', 'JugendamtController@view');

    Route::options('/v1/jugendamt/data/delete/{GID}', 'JugendamtController@delete');
    Route::get('/v1/jugendamt/data/delete/{GID}', 'JugendamtController@delete');

    Route::options('/v1/jugendamt/data/jugDropDownList', 'JugendamtController@jugDropDownList');
    Route::post('/v1/jugendamt/data/jugDropDownList', 'JugendamtController@jugDropDownList');

    Route::options('/v1/contactPartner/data/list', 'ContactPartnerController@list');
    Route::post('/v1/contactPartner/data/list', 'ContactPartnerController@list');

    Route::options('/v1/contactPartner/data/save', 'ContactPartnerController@save');
    Route::post('/v1/contactPartner/data/save', 'ContactPartnerController@save');

    Route::options('/v1/contactPartner/data/view/{GID}', 'ContactPartnerController@view');
    Route::get('/v1/contactPartner/data/view/{GID}', 'ContactPartnerController@view');

    Route::options('/v1/contactPartner/data/delete/{GID}', 'ContactPartnerController@delete');
    Route::get('/v1/contactPartner/data/delete/{GID}', 'ContactPartnerController@delete');

    Route::options('/v1/variable/data/varDropDownList', 'VariablesController@varDropDownList');
    Route::post('/v1/variable/data/varDropDownList', 'VariablesController@varDropDownList');

    Route::options('/v1/contactPartner/data/cpDropDownList/{GID}', 'ContactPartnerController@cpDropDownList');
    Route::post('/v1/contactPartner/data/cpDropDownList/{GID}', 'ContactPartnerController@cpDropDownList');

    Route::options('/v1/entrie/data/save', 'EntrieController@save');
    Route::post('/v1/entrie/data/save', 'EntrieController@save');

    Route::options('/v1/entrie/data/list', 'EntrieController@list');
    Route::post('/v1/entrie/data/list', 'EntrieController@list');

    Route::options('/v1/entrie/data/monthYearDropDown', 'EntrieController@monthYearDropDown');
    Route::post('/v1/entrie/data/monthYearDropDown', 'EntrieController@monthYearDropDown');

    Route::options('/v1/entrie/data/view/{GID}', 'EntrieController@view');
    Route::get('/v1/entrie/data/view/{GID}', 'EntrieController@view');

    Route::options('/v1/entrie/data/delete/{GID}', 'EntrieController@delete');
    Route::get('/v1/entrie/data/delete/{GID}', 'EntrieController@delete');

    Route::options('/v1/entrie/data/judgval', 'EntrieController@judgval');
    Route::post('/v1/entrie/data/judgval', 'EntrieController@judgval');

    Route::options('/v1/user/loggedin-password-reset', 'PasswordResetController@resetLoggedInUserPassword');
    Route::post('/v1/user/loggedin-password-reset', 'PasswordResetController@resetLoggedInUserPassword');

    Route::options('/v1/user/htpass', 'HtPasswordController@htpass');
    Route::post('/v1/user/htpass', 'HtPasswordController@htpass');

    Route::options('/v1/entrie/data/tatigDropDownList', 'EntrieController@tatigDropDownList');
    Route::post('/v1/entrie/data/tatigDropDownList', 'EntrieController@tatigDropDownList');

    Route::options('/v1/holiday/data/save', 'HolidaysController@save');
    Route::post('/v1/holiday/data/save', 'HolidaysController@save');

    Route::options('/v1/holiday/data/list', 'HolidaysController@list');
    Route::post('/v1/holiday/data/list', 'HolidaysController@list');

    Route::options('/v1/holiday/data/view/{GID}', 'HolidaysController@view');
    Route::get('/v1/holiday/data/view/{GID}', 'HolidaysController@view');

    Route::options('/v1/holiday/data/delete/{GID}', 'HolidaysController@delete');
    Route::get('/v1/holiday/data/delete/{GID}', 'HolidaysController@delete');

    Route::options('/v1/holiday/data/holEventList', 'HolidaysController@holEventList');
    Route::post('/v1/holiday/data/holEventList', 'HolidaysController@holEventList');

    Route::options('/v1/sickday/data/save', 'SickDayReqController@save');
    Route::post('/v1/sickday/data/save', 'SickDayReqController@save');

    Route::options('/v1/sickday/data/list', 'SickDayReqController@list');
    Route::post('/v1/sickday/data/list', 'SickDayReqController@list');

    Route::options('/v1/sickday/data/view/{GID}', 'SickDayReqController@view');
    Route::get('/v1/sickday/data/view/{GID}', 'SickDayReqController@view');

    Route::options('/v1/sickday/data/delete/{GID}', 'SickDayReqController@delete');
    Route::get('/v1/sickday/data/delete/{GID}', 'SickDayReqController@delete');

    Route::options('/v1/sickday/data/sickDropDownList', 'SickDayReqController@sickDropDownList');
    Route::post('/v1/sickday/data/sickDropDownList', 'SickDayReqController@sickDropDownList');

    Route::options('/v1/sickday/data/yearDropDownList', 'SickDayReqController@yearDropDownList');
    Route::post('/v1/sickday/data/yearDropDownList', 'SickDayReqController@yearDropDownList');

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
    Route::options('/v1/userroles/data/list', 'UserRoleController@list');
    Route::post('/v1/userroles/data/list', 'UserRoleController@list');

    Route::options('/v1/userroles/data/list/userRoleDrp', 'UserRoleController@userRoleDrpList');
    Route::post('/v1/userroles/data/list/userRoleDrp', 'UserRoleController@userRoleDrpList');

    Route::options('/v1/userroles/data/view/{GID}', 'UserRoleController@view');
    Route::get('/v1/userroles/data/view/{GID}', 'UserRoleController@view');

    Route::options('/v1/userroles/data/save', 'UserRoleController@save');
    Route::post('/v1/userroles/data/save', 'UserRoleController@save');

    Route::options('/v1/userroles/data/delete/{GID}', 'UserRoleController@delete');
    Route::get('/v1/userroles/data/delete/{GID}', 'UserRoleController@delete');

    Route::options('/v1/userroles/data/userRoleDrp', 'UserRoleController@userRoleDrp');
    Route::post('/v1/userroles/data/userRoleDrp', 'UserRoleController@userRoleDrp');
    //
    Route::options('/v1/festemitarbeiterurlaub/data/save', 'FesteMitarbeiterUrlaubController@save');
    Route::post('/v1/festemitarbeiterurlaub/data/save', 'FesteMitarbeiterUrlaubController@save');

    Route::options('/v1/festemitarbeiterurlaub/data/list', 'FesteMitarbeiterUrlaubController@list');
    Route::post('/v1/festemitarbeiterurlaub/data/list', 'FesteMitarbeiterUrlaubController@list');

    Route::options('/v1/festemitarbeiterurlaub/data/view/{GID}', 'FesteMitarbeiterUrlaubController@view');
    Route::get('/v1/festemitarbeiterurlaub/data/view/{GID}', 'FesteMitarbeiterUrlaubController@view');

    Route::options('/v1/festemitarbeiterurlaub/data/delete/{GID}', 'FesteMitarbeiterUrlaubController@delete');
    Route::get('/v1/festemitarbeiterurlaub/data/delete/{GID}', 'FesteMitarbeiterUrlaubController@delete');

    Route::options('/v1/festemitarbeiterurlaub/data/festeDropDownList', 'FesteMitarbeiterUrlaubController@festeDropDownList');
    Route::post('/v1/festemitarbeiterurlaub/data/festeDropDownList', 'FesteMitarbeiterUrlaubController@festeDropDownList');

    Route::options('/v1/festemitarbeiterurlaub/data/leaveUserList', 'FesteMitarbeiterUrlaubController@leaveUserList');
    Route::post('/v1/festemitarbeiterurlaub/data/leaveUserList', 'FesteMitarbeiterUrlaubController@leaveUserList');

    Route::options('/v1/festemitarbeiterurlaub/data/hyDropDownList', 'FesteMitarbeiterUrlaubController@hyDropDownList');
    Route::post('/v1/festemitarbeiterurlaub/data/hyDropDownList', 'FesteMitarbeiterUrlaubController@hyDropDownList');

    // $router->options('/v1/festemitarbeiterurlaub/data/monthDropDownList','FesteMitarbeiterUrlaubController@monthDropDownList');
    // $router->post('/v1/festemitarbeiterurlaub/data/monthDropDownList','FesteMitarbeiterUrlaubController@monthDropDownList');

    // $router->options('/v1/holiday/data/monthDropDownList','HolidaysController@monthDropDownList');
    // $router->post('/v1/holiday/data/monthDropDownList','HolidaysController@monthDropDownList');

    Route::options('/v1/holiday/data/hyDropDownList', 'HolidaysController@hyDropDownList');
    Route::post('/v1/holiday/data/hyDropDownList', 'HolidaysController@hyDropDownList');

    Route::options('/v1/monthclosed/data/list', 'MonthClosedController@list');
    Route::post('/v1/monthclosed/data/list', 'MonthClosedController@list');

    Route::options('/v1/monthclosed/data/yearDropDownList', 'MonthClosedController@yearDropDownList');
    Route::post('/v1/monthclosed/data/yearDropDownList', 'MonthClosedController@yearDropDownList');

    Route::options('/v1/user/get_module_list', 'UsersController@get_module_list');
    Route::get('/v1/user/get_module_list', 'UsersController@get_module_list');

    Route::options('/v1/exports/data/year_drop_list', 'ExportsController@year_drop_list');
    Route::post('/v1/exports/data/year_drop_list', 'ExportsController@year_drop_list');

    Route::options('/v1/exports/data/month_drop_list', 'ExportsController@month_drop_list');
    Route::post('/v1/exports/data/month_drop_list', 'ExportsController@month_drop_list');

    Route::options('/v1/exports/data/jug_drop_list', 'ExportsController@jug_drop_list');
    Route::post('/v1/exports/data/jug_drop_list', 'ExportsController@jug_drop_list');

    Route::options('/v1/exports/data/users_drop_list', 'ExportsController@users_drop_list');
    Route::post('/v1/exports/data/users_drop_list', 'ExportsController@users_drop_list');

    Route::options('/v1/invoice_pdf_generate', 'InvoiceController@pdf_generate');
    Route::post('/v1/invoice_pdf_generate', 'InvoiceController@pdf_generate');

    Route::options('/v1/invoice_init', 'InvoiceController@invoice_init');
    Route::post('/v1/invoice_init', 'InvoiceController@invoice_init');
    Route::options('/v1/invoice_months', 'InvoiceController@month_drop_list');
    Route::post('/v1/invoice_months', 'InvoiceController@month_drop_list');
    Route::options('/v1/load_users', 'InvoiceController@load_users');
    Route::post('/v1/load_users', 'InvoiceController@load_users');
    Route::options('/v1/invoice_freelancer_pdf_generate', 'InvoiceController@freelancer_pdf_generate');
    Route::post('/v1/invoice_freelancer_pdf_generate', 'InvoiceController@freelancer_pdf_generate');

    Route::options('/v1/generate_export', 'ExportsController@generate_export');
    Route::post('/v1/generate_export', 'ExportsController@generate_export');

    Route::options('/v1/freelancerlist', 'ExportsController@freelancerlist');
    Route::post('/v1/freelancerlist', 'ExportsController@freelancerlist');

    Route::options('/v1/generateXML', 'ExportsController@generateXML');
    Route::post('/v1/generateXML', 'ExportsController@generateXML');

    Route::options('/v1/kug/data/list', 'KugController@list');
    Route::post('/v1/kug/data/list', 'KugController@list');

    Route::options('/v1/kug/data/save', 'KugController@save');
    Route::post('/v1/kug/data/save', 'KugController@save');

    Route::options('/v1/kug/data/view/{GID}', 'KugController@view');
    Route::get('/v1/kug/data/view/{GID}', 'KugController@view');

    Route::options('/v1/kug/data/delete/{GID}', 'KugController@delete');
    Route::get('/v1/kug/data/delete/{GID}', 'KugController@delete');

    Route::options('/v1/mis_init', 'MisReportController@mis_init');
    Route::post('/v1/mis_init', 'MisReportController@mis_init');
    Route::options('/v1/mis/report_normal', 'MisReportController@store_report_normal');
    Route::post('/v1/mis/report_normal', 'MisReportController@store_report_normal');
    Route::options('/v1/mis/report_freelancer', 'MisReportController@report_freelancer');
    Route::post('/v1/mis/report_freelancer', 'MisReportController@report_freelancer');
    Route::options('/v1/mis/report_freelancer_pdf', 'MisReportController@report_freelancer_pdf');
    Route::post('/v1/mis/report_freelancer_pdf', 'MisReportController@report_freelancer_pdf');

    Route::options('/v1/holiday/data/duplicate_holidays', 'HolidaysController@duplicate_holidays');
    Route::post('/v1/holiday/data/duplicate_holidays', 'HolidaysController@duplicate_holidays');

    Route::options('/v1/reports/data/approvalPeriodlist', 'ReportsController@approvalPeriodlist');
    Route::post('/v1/reports/data/approvalPeriodlist', 'ReportsController@approvalPeriodlist');

    Route::options('/v1/reports/data/viewEmail/{GID}', 'ReportsController@viewEmail');
    Route::get('/v1/reports/data/viewEmail/{GID}', 'ReportsController@viewEmail');

    Route::options('/v1/reports/data/saveEmail', 'ReportsController@saveEmail');
    Route::post('/v1/reports/data/saveEmail', 'ReportsController@saveEmail');

    Route::options('/v1/reports/data/monthlyHourslist', 'ReportsController@monthlyHourslist');
    Route::post('/v1/reports/data/monthlyHourslist', 'ReportsController@monthlyHourslist');

    Route::options('/v1/reports/data/monthlyDrivelist', 'ReportsController@monthlyDrivelist');
    Route::post('/v1/reports/data/monthlyDrivelist', 'ReportsController@monthlyDrivelist');

    Route::options('/v1/reports/data/monthlyAllowancelist', 'ReportsController@monthlyAllowancelist');
    Route::post('/v1/reports/data/monthlyAllowancelist', 'ReportsController@monthlyAllowancelist');

    Route::options('/v1/reports/data/invoiceUnpaidlist', 'ReportsController@invoiceUnpaidlist');
    Route::post('/v1/reports/data/invoiceUnpaidlist', 'ReportsController@invoiceUnpaidlist');

    Route::options('/v1/reports/data/invoice_update_paidamt', 'ReportsController@invoice_update_paidamt');
    Route::post('/v1/reports/data/invoice_update_paidamt', 'ReportsController@invoice_update_paidamt');

    Route::options('/v1/generate_monthly_drive_export', 'ReportsController@generate_monthly_drive_export');
    Route::post('/v1/generate_monthly_drive_export', 'ReportsController@generate_monthly_drive_export');

    Route::options('/v1/generate_monthly_allowance_export', 'ReportsController@generate_monthly_allowance_export');
    Route::post('/v1/generate_monthly_allowance_export', 'ReportsController@generate_monthly_allowance_export');

    Route::options('/v1/reports/data/monthlyInvoicelist', 'ReportsController@monthlyInvoicelist');
    Route::post('/v1/reports/data/monthlyInvoicelist', 'ReportsController@monthlyInvoicelist');

    Route::options('/v1/reports/data/monthlyCheckInvlist', 'ReportsController@monthlyCheckInvlist');
    Route::post('/v1/reports/data/monthlyCheckInvlist', 'ReportsController@monthlyCheckInvlist');

    Route::options('/v1/reports/data/monthlyContractlist', 'ReportsController@monthlyContractlist');
    Route::post('/v1/reports/data/monthlyContractlist', 'ReportsController@monthlyContractlist');

    Route::options('/v1/reports/data/caseDetailslist', 'ReportsController@caseDetailslist');
    Route::post('/v1/reports/data/caseDetailslist', 'ReportsController@caseDetailslist');

    Route::options('/v1/reports/data/caseAgentDetailslist', 'ReportsController@caseAgentDetailslist');
    Route::post('/v1/reports/data/caseAgentDetailslist', 'ReportsController@caseAgentDetailslist');

    Route::options('/v1/reports/data/monthlyCheckHourslist', 'ReportsController@monthlyCheckHourslist');
    Route::post('/v1/reports/data/monthlyCheckHourslist', 'ReportsController@monthlyCheckHourslist');

    Route::options('/v1/generate_monthly_check_inv_export', 'ReportsController@generate_monthly_check_inv_export');
    Route::post('/v1/generate_monthly_check_inv_export', 'ReportsController@generate_monthly_check_inv_export');

    Route::options('/v1/generate_invoice_unpaid_export', 'ReportsController@generate_invoice_unpaid_export');
    Route::post('/v1/generate_invoice_unpaid_export', 'ReportsController@generate_invoice_unpaid_export');

    Route::options('/v1/generate_case_details_export', 'ReportsController@generate_case_details_export');
    Route::post('/v1/generate_case_details_export', 'ReportsController@generate_case_details_export');

    Route::options('/v1/generate_case_agent_details_export', 'ReportsController@generate_case_agent_details_export');
    Route::post('/v1/generate_case_agent_details_export', 'ReportsController@generate_case_agent_details_export');

    Route::options('/v1/reports/data/caseStatisticslist', 'ReportsController@caseStatisticslist');
    Route::post('/v1/reports/data/caseStatisticslist', 'ReportsController@caseStatisticslist');

    Route::options('/v1/generate_case_statistics_export', 'ReportsController@generate_case_statistics_export');
    Route::post('/v1/generate_case_statistics_export', 'ReportsController@generate_case_statistics_export');

    Route::options('/v1/reports/data/caseStatisticsOfficeslist', 'ReportsController@caseStatisticsOfficeslist');
    Route::post('/v1/reports/data/caseStatisticsOfficeslist', 'ReportsController@caseStatisticsOfficeslist');

    Route::options('/v1/generate_case_statistics_offices_export', 'ReportsController@generate_case_statistics_offices_export');
    Route::post('/v1/generate_case_statistics_offices_export', 'ReportsController@generate_case_statistics_offices_export');

    Route::options('/v1/freelancers/data/list', 'FreelancersController@list');
    Route::post('/v1/freelancers/data/list', 'FreelancersController@list');

    Route::options('/v1/freelancers/data/save', 'FreelancersController@save');
    Route::post('/v1/freelancers/data/save', 'FreelancersController@save');

    Route::options('/v1/freelancers/data/view/{GID}', 'FreelancersController@view');
    Route::get('/v1/freelancers/data/view/{GID}', 'FreelancersController@view');

    Route::options('/v1/freelancers/data/delete/{GID}', 'FreelancersController@delete');
    Route::get('/v1/freelancers/data/delete/{GID}', 'FreelancersController@delete');

    Route::options('/v1/monthclosed/data/update_month_close', 'MonthClosedController@update_month_close');
    Route::post('/v1/monthclosed/data/update_month_close', 'MonthClosedController@update_month_close');

    Route::options('/v1/monthclosed/data/month_close_check', 'MonthClosedController@month_close_check');
    Route::post('/v1/monthclosed/data/month_close_check', 'MonthClosedController@month_close_check');

    Route::options('/v1/reports/data/paymentStatuslist', 'ReportsController@paymentStatuslist');
    Route::post('/v1/reports/data/paymentStatuslist','ReportsController@paymentStatuslist');

    Route::options('/v1/reports/data/updatePaymentStatus', 'ReportsController@updatePaymentStatus');
    Route::post('/v1/reports/data/updatePaymentStatus','ReportsController@updatePaymentStatus');

    Route::options('/v1/generate_payment_export','ReportsController@generate_payment_export');
    Route::post('/v1/generate_payment_export','ReportsController@generate_payment_export');

    Route::options('/v1/reports/data/exportList', 'ReportsController@exportList');
    Route::post('/v1/reports/data/exportList','ReportsController@exportList');

    Route::options('/v1/generate_export_list','ReportsController@generate_export_list');
    Route::post('/v1/generate_export_list','ReportsController@generate_export_list');

    Route::options('/v1/orangeLogin','OrangeLoginController@orangeLogin');
    Route::post('/v1/orangeLogin','OrangeLoginController@orangeLogin');

    Route::options('/v1/monthly_invoice_export','ReportsController@monthly_invoice_export');
    Route::post('/v1/monthly_invoice_export','ReportsController@monthly_invoice_export');

    Route::options('/v1/download','DownloadController@download');
    Route::post('/v1/download','DownloadController@download');

    Route::options('/v1/monthly_hours_report','ReportsController@monthly_hours_report');
    Route::post('/v1/monthly_hours_report','ReportsController@monthly_hours_report');

    Route::options('/v1/monthly_contract_report','ReportsController@monthly_contract_report');
    Route::post('/v1/monthly_contract_report','ReportsController@monthly_contract_report');

    Route::options('/v1/monthly_check_hours_report','ReportsController@monthly_check_hours_report');
    Route::post('/v1/monthly_check_hours_report','ReportsController@monthly_check_hours_report');

    Route::options('/v1/entrie/data/checkOfficeData', 'EntrieController@checkOfficeData');
    Route::post('/v1/entrie/data/checkOfficeData','EntrieController@checkOfficeData');

});
