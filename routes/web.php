<?php

/** @var \Laravel\Lumen\Routing\Router $router */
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
$router->get('/', function () {

    return '404';
    // // return $router->app->version();
    // $dd = print_R(app('router')->getRoutes());

    // return print_R($dd);
});

$router->get('/flush', function () {
    Cache::flush();
});

$router->get('/v1/stammdaten/data/download', 'StammdatenController@download');
$router->get('/v1/stammdaten/data/download_files', 'StammdatenController@download_files');
$router->get('/v1/invoice/download', 'InvoiceController@download_invoice');
$router->get('/v1/download_file', 'ExportsController@download_file');
$router->get('/v1/download_zip_file', 'MonthClosedController@download_zip_file');
// $router->get('/v1/store_excel','ExportsController@export');
$router->get('/v1/invoice/store_glacier_integration_normal', 'InvoiceController@store_glacier_integration_normal'); // create and store the glacier zip
$router->get('/v1/invoice/store_glacier_integration_freelancer', 'InvoiceController@store_glacier_integration_freelancer'); // create and store the glacier zip
$router->get('/v1/mis/download_statistics_report_normal', 'MisReportController@download_statistics_report_normal');
$router->get('/v1/mis/store_report_normal_download', 'MisReportController@store_report_normal_download');
$router->get('/v1/mis/download_statistics_report_freelancer', 'MisReportController@download_statistics_report_freelancer');
$router->get('/v1/download_monthly_invoice_export', 'ReportsController@download_monthly_invoice_export');
$router->get('/v1/download_monthly_hours_report', 'ReportsController@download_monthly_hours_report');
$router->get('/v1/download_monthly_contract_report', 'ReportsController@download_monthly_contract_report');
$router->get('/v1/download_monthly_check_hours_report', 'ReportsController@download_monthly_check_hours_report');

// crons
$router->get('/v1/invoice/store_glacier_mobam_normal', 'InvoiceController@store_glacier_mobam_normal'); // create and store the glacier zip
$router->get('/v1/invoice/store_glacier_mobam_freelancer', 'InvoiceController@store_glacier_mobam_freelancer'); // create and store the glacier zip
$router->get('/v1/cron/cron_base_hours_mobam', 'MisReportController@cron_base_hours_mobam'); // for all users from begining. to run in batches of 10, offset 0-limit10,offset 10,10
$router->get('/v1/cron/cron_base_hours_mobam_yearly', 'MisReportController@cron_base_hours_mobam_yearly'); // for all users run daily
$router->get('/v1/cron/cron_base_hours_integration', 'MisReportController@cron_base_hours_integration'); // for all users from begining. to run in batches of 10, offset 0-limit10,offset 10,10
$router->get('/v1/cron/cron_base_hours_integration_yearly', 'MisReportController@cron_base_hours_integration_yearly');  // for all users run daily
$router->get('/v1/cron/satz_cron', 'CronsController@satz_cron');
$router->get('/v1/cron/set_months_cron', 'CronsController@set_months_cron'); // Creates entry in MonthClsoed table for current month
$router->get('/v1/cron/set_months_integration_cron', 'CronsController@set_months_integration_cron'); // Creates entry in MonthClsoedIntegration table for current month
$router->get('/v1/cron/sallery_cron', 'CronsController@sallery_cron');
$router->get('/v1/cron/week_missing_cron', 'CronsController@week_missing_cron');
$router->get('/v1/cron/monthly_missing_hours', 'CronsController@monthly_missing_hours');
$router->get('/v1/cron/case_month_judge', 'CronsController@case_month_judge');
$router->get('/v1/cron/monthly_km_judge', 'CronsController@monthly_km_judge');
$router->get('/v1/cron/monthly_judege_kmselect', 'CronsController@monthly_judege_kmselect');
$router->get('/v1/cron/store_alt_rates', 'CronsController@store_alt_rates');
$router->get('/v1/cron/monthly_case_ignorekunde', 'CronsController@monthly_case_ignorekunde');
$router->get('/v1/cron/monthly_case_km', 'CronsController@monthly_case_km');
$router->get('/v1/cron/unlock_user', 'CronsController@unlock_user');
$router->get('/v1/cron/user_old_holidays', 'CronsController@user_old_holidays');
$router->get('/v1/cron/hours_not_set', 'CronsController@hours_not_set');
$router->get('/v1/cron/entries_more_hrs', 'CronsController@entries_more_hrs');
$router->get('/v1/cron/monthly_hrs_exceeds_max', 'CronsController@monthly_hrs_exceeds_max');
$router->get('/v1/cron/reminder_prof_asses', 'CronsController@reminder_prof_asses');
$router->get('/v1/cron/push_to_glacier_mobam_normal', 'GlacierController@push_to_glacier_mobam_normal'); // Mobam-permanent employess
$router->get('/v1/cron/push_to_glacier_mobam_freelancer', 'GlacierController@push_to_glacier_mobam_freelancer'); // Mobam-permanent freelancers
$router->get('/v1/cron/push_to_glacier_integration_normal', 'GlacierController@push_to_glacier_integration_normal'); // Integration permanent employess
$router->get('/v1/cron/push_to_glacier_integration_freelancer', 'GlacierController@push_to_glacier_integration_freelancer'); // Integration freelancers
$router->get('/v1/cron/check_htpass_if_empty', 'CronsController@check_htpass_if_empty'); // htpass cron
$router->get('/v1/cron/htpass_change_reminder', 'CronsController@htpass_change_reminder'); // htpass cron - htpass_change_reminder
$router->get('/v1/cron/update_holiday_req_total_days', 'CronsController@update_holiday_req_total_days');

$router->group(['middleware' => 'cors'], function () use ($router) {

    $router->get('/v1/key', function () {
        return \Illuminate\Support\Str::random(32);
    });

    /*Route::get('/v1/invoice_pdf_generate2', function (Codedge\Fpdf\Fpdf\Fpdf $fpdf) {

        $fpdf->AddPage();
        $fpdf->SetFont('Courier', 'B', 18);
        $fpdf->Cell(50, 25, 'Hello World!');
        $fpdf->Output('D');

    });*/
});

$router->group(['middleware' => ['cors', 'json.response', 'access']], function () use ($router) {

    $router->post('/v1/user/login', '\Laravel\Passport\Http\Controllers\AccessTokenController@issueToken');

    $router->post('/v1/user/password/request', 'PasswordResetController@create');
    $router->get('/v1/user/password/find/{token}', 'PasswordResetController@find');
    $router->post('/v1/user/password/reset', 'PasswordResetController@reset');
    $router->post('/v1/user/refresh', '\Laravel\Passport\Http\Controllers\AccessTokenController@issueToken');

    // $router->options('/v1/variable/data/save','VariablesController@save');
    // $router->post('/v1/variable/data/save','VariablesController@save');
    // $router->post('/v1/stammdaten/data/save','StammdatenController@save');
    $router->get('/v1/file_download/{folder}/{filename}', 'FileDownloadController@file_download'); // create and store the glacier zip

});

$router->group(['middleware' => ['cors', 'json.response', 'access', 'auth:api']], function () use ($router) {

    $router->options('/v1/user/logout', 'UsersController@logout');
    $router->get('/v1/user/logout', 'UsersController@logout');
    $router->options('/v1/user/profile', 'UsersController@profile');
    $router->get('/v1/user/profile', 'UsersController@profile');
    $router->options('/v1/user/data/list/usersDrp', 'UserController@usersDrp');
    $router->get('/v1/user/data/list/usersDrp', 'UserController@usersDrp');

    $router->options('/v1/user/data/userDropDownList', 'UsersController@userDropDownList');
    $router->post('/v1/user/data/userDropDownList', 'UsersController@userDropDownList');

    $router->options('/v1/user/data/list', 'UsersController@list');
    $router->post('/v1/user/data/list', 'UsersController@list');

    $router->options('/v1/user/data/view/{GID}', 'UsersController@view');
    $router->get('/v1/user/data/view/{GID}', 'UsersController@view');

    $router->options('/v1/user/data/save', 'UsersController@save');
    $router->post('/v1/user/data/save', 'UsersController@save');

    $router->options('/v1/user/data/delete/{GID}', 'UsersController@delete');
    $router->get('/v1/user/data/delete/{GID}', 'UsersController@delete');

    $router->options('/v1/user/data/checkEmail', 'UsersController@checkEmail');
    $router->get('/v1/user/data/checkEmail', 'UsersController@checkEmail');

    $router->options('/v1/stammdaten/data/save', 'StammdatenController@save');
    $router->post('/v1/stammdaten/data/save', 'StammdatenController@save');

    $router->options('/v1/stammdaten/data/assignDocsCases', 'StammdatenController@assignDocsCases');
    $router->post('/v1/stammdaten/data/assignDocsCases', 'StammdatenController@assignDocsCases');

    $router->options('/v1/stammdaten/data/list', 'StammdatenController@list');
    $router->post('/v1/stammdaten/data/list', 'StammdatenController@list');

    $router->options('/v1/persons/data/save', 'PersonController@save');
    $router->post('/v1/persons/data/save', 'PersonController@save');

    $router->options('/v1/persons/data/list', 'PersonController@list');
    $router->post('/v1/persons/data/list', 'PersonController@list');

    $router->options('/v1/persons/data/view/{GID}', 'PersonController@view');
    $router->get('/v1/persons/data/view/{GID}', 'PersonController@view');

    $router->options('/v1/persons/data/delete/{GID}', 'PersonController@delete');
    $router->get('/v1/persons/data/delete/{GID}', 'PersonController@delete');

    $router->options('/v1/children/data/save', 'ChildrenController@save');
    $router->post('/v1/children/data/save', 'ChildrenController@save');

    $router->options('/v1/children/data/list', 'ChildrenController@list');
    $router->post('/v1/children/data/list', 'ChildrenController@list');

    $router->options('/v1/persons/data/personDropDownList', 'PersonController@personDropDownList');
    $router->post('/v1/persons/data/personDropDownList', 'PersonController@personDropDownList');

    $router->options('/v1/persons/data/personCheckboxList', 'PersonController@personCheckboxList');
    $router->post('/v1/persons/data/personCheckboxList', 'PersonController@personCheckboxList');

    $router->options('/v1/children/data/view/{GID}', 'ChildrenController@view');
    $router->get('/v1/children/data/view/{GID}', 'ChildrenController@view');

    $router->options('/v1/children/data/delete/{GID}', 'ChildrenController@delete');
    $router->get('/v1/children/data/delete/{GID}', 'ChildrenController@delete');

    $router->options('/v1/stammdaten/data/supervisorDropDown', 'StammdatenController@supervisorDropDown');
    $router->post('/v1/stammdaten/data/supervisorDropDown', 'StammdatenController@supervisorDropDown');

    $router->options('/v1/stammdaten/data/handgeId', 'StammdatenController@handgeId');
    $router->post('/v1/stammdaten/data/handgeId', 'StammdatenController@handgeId');

    $router->options('/v1/stammdaten/data/view/{GID}', 'StammdatenController@view');
    $router->get('/v1/stammdaten/data/view/{GID}', 'StammdatenController@view');

    $router->options('/v1/stammdaten/data/delete/{GID}', 'StammdatenController@delete');
    $router->get('/v1/stammdaten/data/delete/{GID}', 'StammdatenController@delete');

    $router->options('/v1/cases_eingestellt_status/data/casestatuslist', 'StammdatenController@casestatuslist');
    $router->post('/v1/cases_eingestellt_status/data/casestatuslist', 'StammdatenController@casestatuslist');

    $router->options('/v1/cases_old_status/data/caseoldstatuslist', 'StammdatenController@caseoldstatuslist');
    $router->post('/v1/cases_old_status/data/caseoldstatuslist', 'StammdatenController@caseoldstatuslist');

    $router->options('/v1/file_uploads/data/uploadList', 'StammdatenController@uploadList');
    $router->post('/v1/file_uploads/data/uploadList', 'StammdatenController@uploadList');

    $router->options('/v1/file_uploads/data/deleteUploads/{GID}', 'StammdatenController@deleteUploads');
    $router->get('/v1/file_uploads/data/deleteUploads/{GID}', 'StammdatenController@deleteUploads');

    $router->options('/v1/stammdaten/data/upload_reviewer', 'StammdatenController@upload_reviewer');
    $router->post('/v1/stammdaten/data/upload_reviewer', 'StammdatenController@upload_reviewer');

    $router->options('/v1/variable/data/list', 'VariablesController@list');
    $router->post('/v1/variable/data/list', 'VariablesController@list');

    $router->options('/v1/variable/data/save', 'VariablesController@save');
    $router->post('/v1/variable/data/save', 'VariablesController@save');

    $router->options('/v1/variable/data/view/{GID}', 'VariablesController@view');
    $router->get('/v1/variable/data/view/{GID}', 'VariablesController@view');

    $router->options('/v1/variable/data/delete/{GID}', 'VariablesController@delete');
    $router->get('/v1/variable/data/delete/{GID}', 'VariablesController@delete');

    $router->options('/v1/jugendamt/data/list', 'JugendamtController@list');
    $router->post('/v1/jugendamt/data/list', 'JugendamtController@list');

    $router->options('/v1/jugendamt/data/save', 'JugendamtController@save');
    $router->post('/v1/jugendamt/data/save', 'JugendamtController@save');

    $router->options('/v1/jugendamt/data/view/{GID}', 'JugendamtController@view');
    $router->get('/v1/jugendamt/data/view/{GID}', 'JugendamtController@view');

    $router->options('/v1/jugendamt/data/delete/{GID}', 'JugendamtController@delete');
    $router->get('/v1/jugendamt/data/delete/{GID}', 'JugendamtController@delete');

    $router->options('/v1/jugendamt/data/jugDropDownList', 'JugendamtController@jugDropDownList');
    $router->post('/v1/jugendamt/data/jugDropDownList', 'JugendamtController@jugDropDownList');

    $router->options('/v1/contactPartner/data/list', 'ContactPartnerController@list');
    $router->post('/v1/contactPartner/data/list', 'ContactPartnerController@list');

    $router->options('/v1/contactPartner/data/save', 'ContactPartnerController@save');
    $router->post('/v1/contactPartner/data/save', 'ContactPartnerController@save');

    $router->options('/v1/contactPartner/data/view/{GID}', 'ContactPartnerController@view');
    $router->get('/v1/contactPartner/data/view/{GID}', 'ContactPartnerController@view');

    $router->options('/v1/contactPartner/data/delete/{GID}', 'ContactPartnerController@delete');
    $router->get('/v1/contactPartner/data/delete/{GID}', 'ContactPartnerController@delete');

    $router->options('/v1/variable/data/varDropDownList', 'VariablesController@varDropDownList');
    $router->post('/v1/variable/data/varDropDownList', 'VariablesController@varDropDownList');

    $router->options('/v1/contactPartner/data/cpDropDownList/{GID}', 'ContactPartnerController@cpDropDownList');
    $router->post('/v1/contactPartner/data/cpDropDownList/{GID}', 'ContactPartnerController@cpDropDownList');

    $router->options('/v1/entrie/data/save', 'EntrieController@save');
    $router->post('/v1/entrie/data/save', 'EntrieController@save');

    $router->options('/v1/entrie/data/list', 'EntrieController@list');
    $router->post('/v1/entrie/data/list', 'EntrieController@list');

    $router->options('/v1/entrie/data/monthYearDropDown', 'EntrieController@monthYearDropDown');
    $router->post('/v1/entrie/data/monthYearDropDown', 'EntrieController@monthYearDropDown');

    $router->options('/v1/entrie/data/view/{GID}', 'EntrieController@view');
    $router->get('/v1/entrie/data/view/{GID}', 'EntrieController@view');

    $router->options('/v1/entrie/data/delete/{GID}', 'EntrieController@delete');
    $router->get('/v1/entrie/data/delete/{GID}', 'EntrieController@delete');

    $router->options('/v1/entrie/data/judgval', 'EntrieController@judgval');
    $router->post('/v1/entrie/data/judgval', 'EntrieController@judgval');

    $router->options('/v1/user/loggedin-password-reset', 'PasswordResetController@resetLoggedInUserPassword');
    $router->post('/v1/user/loggedin-password-reset', 'PasswordResetController@resetLoggedInUserPassword');

    $router->options('/v1/user/htpass', 'HtPasswordController@htpass');
    $router->post('/v1/user/htpass', 'HtPasswordController@htpass');

    $router->options('/v1/entrie/data/tatigDropDownList', 'EntrieController@tatigDropDownList');
    $router->post('/v1/entrie/data/tatigDropDownList', 'EntrieController@tatigDropDownList');

    $router->options('/v1/holiday/data/save', 'HolidaysController@save');
    $router->post('/v1/holiday/data/save', 'HolidaysController@save');

    $router->options('/v1/holiday/data/list', 'HolidaysController@list');
    $router->post('/v1/holiday/data/list', 'HolidaysController@list');

    $router->options('/v1/holiday/data/view/{GID}', 'HolidaysController@view');
    $router->get('/v1/holiday/data/view/{GID}', 'HolidaysController@view');

    $router->options('/v1/holiday/data/delete/{GID}', 'HolidaysController@delete');
    $router->get('/v1/holiday/data/delete/{GID}', 'HolidaysController@delete');

    $router->options('/v1/holiday/data/holEventList', 'HolidaysController@holEventList');
    $router->post('/v1/holiday/data/holEventList', 'HolidaysController@holEventList');

    $router->options('/v1/sickday/data/save', 'SickDayReqController@save');
    $router->post('/v1/sickday/data/save', 'SickDayReqController@save');

    $router->options('/v1/sickday/data/list', 'SickDayReqController@list');
    $router->post('/v1/sickday/data/list', 'SickDayReqController@list');

    $router->options('/v1/sickday/data/view/{GID}', 'SickDayReqController@view');
    $router->get('/v1/sickday/data/view/{GID}', 'SickDayReqController@view');

    $router->options('/v1/sickday/data/delete/{GID}', 'SickDayReqController@delete');
    $router->get('/v1/sickday/data/delete/{GID}', 'SickDayReqController@delete');

    $router->options('/v1/sickday/data/sickDropDownList', 'SickDayReqController@sickDropDownList');
    $router->post('/v1/sickday/data/sickDropDownList', 'SickDayReqController@sickDropDownList');

    $router->options('/v1/sickday/data/yearDropDownList', 'SickDayReqController@yearDropDownList');
    $router->post('/v1/sickday/data/yearDropDownList', 'SickDayReqController@yearDropDownList');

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
    $router->options('/v1/userroles/data/list', 'UserRoleController@list');
    $router->post('/v1/userroles/data/list', 'UserRoleController@list');

    $router->options('/v1/userroles/data/list/userRoleDrp', 'UserRoleController@userRoleDrpList');
    $router->post('/v1/userroles/data/list/userRoleDrp', 'UserRoleController@userRoleDrpList');

    $router->options('/v1/userroles/data/view/{GID}', 'UserRoleController@view');
    $router->get('/v1/userroles/data/view/{GID}', 'UserRoleController@view');

    $router->options('/v1/userroles/data/save', 'UserRoleController@save');
    $router->post('/v1/userroles/data/save', 'UserRoleController@save');

    $router->options('/v1/userroles/data/delete/{GID}', 'UserRoleController@delete');
    $router->get('/v1/userroles/data/delete/{GID}', 'UserRoleController@delete');

    $router->options('/v1/userroles/data/userRoleDrp', 'UserRoleController@userRoleDrp');
    $router->post('/v1/userroles/data/userRoleDrp', 'UserRoleController@userRoleDrp');
    //
    $router->options('/v1/festemitarbeiterurlaub/data/save', 'FesteMitarbeiterUrlaubController@save');
    $router->post('/v1/festemitarbeiterurlaub/data/save', 'FesteMitarbeiterUrlaubController@save');

    $router->options('/v1/festemitarbeiterurlaub/data/list', 'FesteMitarbeiterUrlaubController@list');
    $router->post('/v1/festemitarbeiterurlaub/data/list', 'FesteMitarbeiterUrlaubController@list');

    $router->options('/v1/festemitarbeiterurlaub/data/view/{GID}', 'FesteMitarbeiterUrlaubController@view');
    $router->get('/v1/festemitarbeiterurlaub/data/view/{GID}', 'FesteMitarbeiterUrlaubController@view');

    $router->options('/v1/festemitarbeiterurlaub/data/delete/{GID}', 'FesteMitarbeiterUrlaubController@delete');
    $router->get('/v1/festemitarbeiterurlaub/data/delete/{GID}', 'FesteMitarbeiterUrlaubController@delete');

    $router->options('/v1/festemitarbeiterurlaub/data/festeDropDownList', 'FesteMitarbeiterUrlaubController@festeDropDownList');
    $router->post('/v1/festemitarbeiterurlaub/data/festeDropDownList', 'FesteMitarbeiterUrlaubController@festeDropDownList');

    $router->options('/v1/festemitarbeiterurlaub/data/leaveUserList', 'FesteMitarbeiterUrlaubController@leaveUserList');
    $router->post('/v1/festemitarbeiterurlaub/data/leaveUserList', 'FesteMitarbeiterUrlaubController@leaveUserList');

    $router->options('/v1/festemitarbeiterurlaub/data/hyDropDownList', 'FesteMitarbeiterUrlaubController@hyDropDownList');
    $router->post('/v1/festemitarbeiterurlaub/data/hyDropDownList', 'FesteMitarbeiterUrlaubController@hyDropDownList');

    // $router->options('/v1/festemitarbeiterurlaub/data/monthDropDownList','FesteMitarbeiterUrlaubController@monthDropDownList');
    // $router->post('/v1/festemitarbeiterurlaub/data/monthDropDownList','FesteMitarbeiterUrlaubController@monthDropDownList');

    // $router->options('/v1/holiday/data/monthDropDownList','HolidaysController@monthDropDownList');
    // $router->post('/v1/holiday/data/monthDropDownList','HolidaysController@monthDropDownList');

    $router->options('/v1/holiday/data/hyDropDownList', 'HolidaysController@hyDropDownList');
    $router->post('/v1/holiday/data/hyDropDownList', 'HolidaysController@hyDropDownList');

    $router->options('/v1/monthclosed/data/list', 'MonthClosedController@list');
    $router->post('/v1/monthclosed/data/list', 'MonthClosedController@list');

    $router->options('/v1/monthclosed/data/yearDropDownList', 'MonthClosedController@yearDropDownList');
    $router->post('/v1/monthclosed/data/yearDropDownList', 'MonthClosedController@yearDropDownList');

    $router->options('/v1/user/get_module_list', 'UsersController@get_module_list');
    $router->get('/v1/user/get_module_list', 'UsersController@get_module_list');

    $router->options('/v1/exports/data/year_drop_list', 'ExportsController@year_drop_list');
    $router->post('/v1/exports/data/year_drop_list', 'ExportsController@year_drop_list');

    $router->options('/v1/exports/data/month_drop_list', 'ExportsController@month_drop_list');
    $router->post('/v1/exports/data/month_drop_list', 'ExportsController@month_drop_list');

    $router->options('/v1/exports/data/jug_drop_list', 'ExportsController@jug_drop_list');
    $router->post('/v1/exports/data/jug_drop_list', 'ExportsController@jug_drop_list');

    $router->options('/v1/exports/data/users_drop_list', 'ExportsController@users_drop_list');
    $router->post('/v1/exports/data/users_drop_list', 'ExportsController@users_drop_list');

    $router->options('/v1/invoice_pdf_generate', 'InvoiceController@pdf_generate');
    $router->post('/v1/invoice_pdf_generate', 'InvoiceController@pdf_generate');

    $router->options('/v1/invoice_init', 'InvoiceController@invoice_init');
    $router->post('/v1/invoice_init', 'InvoiceController@invoice_init');
    $router->options('/v1/invoice_months', 'InvoiceController@month_drop_list');
    $router->post('/v1/invoice_months', 'InvoiceController@month_drop_list');
    $router->options('/v1/load_users', 'InvoiceController@load_users');
    $router->post('/v1/load_users', 'InvoiceController@load_users');
    $router->options('/v1/invoice_freelancer_pdf_generate', 'InvoiceController@freelancer_pdf_generate');
    $router->post('/v1/invoice_freelancer_pdf_generate', 'InvoiceController@freelancer_pdf_generate');

    $router->options('/v1/generate_export', 'ExportsController@generate_export');
    $router->post('/v1/generate_export', 'ExportsController@generate_export');

    $router->options('/v1/freelancerlist', 'ExportsController@freelancerlist');
    $router->post('/v1/freelancerlist', 'ExportsController@freelancerlist');

    $router->options('/v1/generateXML', 'ExportsController@generateXML');
    $router->post('/v1/generateXML', 'ExportsController@generateXML');

    $router->options('/v1/kug/data/list', 'KugController@list');
    $router->post('/v1/kug/data/list', 'KugController@list');

    $router->options('/v1/kug/data/save', 'KugController@save');
    $router->post('/v1/kug/data/save', 'KugController@save');

    $router->options('/v1/kug/data/view/{GID}', 'KugController@view');
    $router->get('/v1/kug/data/view/{GID}', 'KugController@view');

    $router->options('/v1/kug/data/delete/{GID}', 'KugController@delete');
    $router->get('/v1/kug/data/delete/{GID}', 'KugController@delete');

    $router->options('/v1/mis_init', 'MisReportController@mis_init');
    $router->post('/v1/mis_init', 'MisReportController@mis_init');
    $router->options('/v1/mis/report_normal', 'MisReportController@store_report_normal');
    $router->post('/v1/mis/report_normal', 'MisReportController@store_report_normal');
    $router->options('/v1/mis/report_freelancer', 'MisReportController@report_freelancer');
    $router->post('/v1/mis/report_freelancer', 'MisReportController@report_freelancer');
    $router->options('/v1/mis/report_freelancer_pdf', 'MisReportController@report_freelancer_pdf');
    $router->post('/v1/mis/report_freelancer_pdf', 'MisReportController@report_freelancer_pdf');

    $router->options('/v1/holiday/data/duplicate_holidays', 'HolidaysController@duplicate_holidays');
    $router->post('/v1/holiday/data/duplicate_holidays', 'HolidaysController@duplicate_holidays');

    $router->options('/v1/reports/data/approvalPeriodlist', 'ReportsController@approvalPeriodlist');
    $router->post('/v1/reports/data/approvalPeriodlist', 'ReportsController@approvalPeriodlist');

    $router->options('/v1/reports/data/viewEmail/{GID}', 'ReportsController@viewEmail');
    $router->get('/v1/reports/data/viewEmail/{GID}', 'ReportsController@viewEmail');

    $router->options('/v1/reports/data/saveEmail', 'ReportsController@saveEmail');
    $router->post('/v1/reports/data/saveEmail', 'ReportsController@saveEmail');

    $router->options('/v1/reports/data/monthlyHourslist', 'ReportsController@monthlyHourslist');
    $router->post('/v1/reports/data/monthlyHourslist', 'ReportsController@monthlyHourslist');

    $router->options('/v1/reports/data/monthlyDrivelist', 'ReportsController@monthlyDrivelist');
    $router->post('/v1/reports/data/monthlyDrivelist', 'ReportsController@monthlyDrivelist');

    $router->options('/v1/reports/data/monthlyAllowancelist', 'ReportsController@monthlyAllowancelist');
    $router->post('/v1/reports/data/monthlyAllowancelist', 'ReportsController@monthlyAllowancelist');

    $router->options('/v1/reports/data/invoiceUnpaidlist', 'ReportsController@invoiceUnpaidlist');
    $router->post('/v1/reports/data/invoiceUnpaidlist', 'ReportsController@invoiceUnpaidlist');

    $router->options('/v1/reports/data/invoice_update_paidamt', 'ReportsController@invoice_update_paidamt');
    $router->post('/v1/reports/data/invoice_update_paidamt', 'ReportsController@invoice_update_paidamt');

    $router->options('/v1/generate_monthly_drive_export', 'ReportsController@generate_monthly_drive_export');
    $router->post('/v1/generate_monthly_drive_export', 'ReportsController@generate_monthly_drive_export');

    $router->options('/v1/generate_monthly_allowance_export', 'ReportsController@generate_monthly_allowance_export');
    $router->post('/v1/generate_monthly_allowance_export', 'ReportsController@generate_monthly_allowance_export');

    $router->options('/v1/reports/data/monthlyInvoicelist', 'ReportsController@monthlyInvoicelist');
    $router->post('/v1/reports/data/monthlyInvoicelist', 'ReportsController@monthlyInvoicelist');

    $router->options('/v1/reports/data/monthlyCheckInvlist', 'ReportsController@monthlyCheckInvlist');
    $router->post('/v1/reports/data/monthlyCheckInvlist', 'ReportsController@monthlyCheckInvlist');

    $router->options('/v1/reports/data/monthlyContractlist', 'ReportsController@monthlyContractlist');
    $router->post('/v1/reports/data/monthlyContractlist', 'ReportsController@monthlyContractlist');

    $router->options('/v1/reports/data/caseDetailslist', 'ReportsController@caseDetailslist');
    $router->post('/v1/reports/data/caseDetailslist', 'ReportsController@caseDetailslist');

    $router->options('/v1/reports/data/caseAgentDetailslist', 'ReportsController@caseAgentDetailslist');
    $router->post('/v1/reports/data/caseAgentDetailslist', 'ReportsController@caseAgentDetailslist');

    $router->options('/v1/reports/data/monthlyCheckHourslist', 'ReportsController@monthlyCheckHourslist');
    $router->post('/v1/reports/data/monthlyCheckHourslist', 'ReportsController@monthlyCheckHourslist');

    $router->options('/v1/generate_monthly_check_inv_export', 'ReportsController@generate_monthly_check_inv_export');
    $router->post('/v1/generate_monthly_check_inv_export', 'ReportsController@generate_monthly_check_inv_export');

    $router->options('/v1/generate_invoice_unpaid_export', 'ReportsController@generate_invoice_unpaid_export');
    $router->post('/v1/generate_invoice_unpaid_export', 'ReportsController@generate_invoice_unpaid_export');

    $router->options('/v1/generate_case_details_export', 'ReportsController@generate_case_details_export');
    $router->post('/v1/generate_case_details_export', 'ReportsController@generate_case_details_export');

    $router->options('/v1/generate_case_agent_details_export', 'ReportsController@generate_case_agent_details_export');
    $router->post('/v1/generate_case_agent_details_export', 'ReportsController@generate_case_agent_details_export');

    $router->options('/v1/reports/data/caseStatisticslist', 'ReportsController@caseStatisticslist');
    $router->post('/v1/reports/data/caseStatisticslist', 'ReportsController@caseStatisticslist');

    $router->options('/v1/generate_case_statistics_export', 'ReportsController@generate_case_statistics_export');
    $router->post('/v1/generate_case_statistics_export', 'ReportsController@generate_case_statistics_export');

    $router->options('/v1/reports/data/caseStatisticsOfficeslist', 'ReportsController@caseStatisticsOfficeslist');
    $router->post('/v1/reports/data/caseStatisticsOfficeslist', 'ReportsController@caseStatisticsOfficeslist');

    $router->options('/v1/generate_case_statistics_offices_export', 'ReportsController@generate_case_statistics_offices_export');
    $router->post('/v1/generate_case_statistics_offices_export', 'ReportsController@generate_case_statistics_offices_export');

    $router->options('/v1/freelancers/data/list', 'FreelancersController@list');
    $router->post('/v1/freelancers/data/list', 'FreelancersController@list');

    $router->options('/v1/freelancers/data/save', 'FreelancersController@save');
    $router->post('/v1/freelancers/data/save', 'FreelancersController@save');

    $router->options('/v1/freelancers/data/view/{GID}', 'FreelancersController@view');
    $router->get('/v1/freelancers/data/view/{GID}', 'FreelancersController@view');

    $router->options('/v1/freelancers/data/delete/{GID}', 'FreelancersController@delete');
    $router->get('/v1/freelancers/data/delete/{GID}', 'FreelancersController@delete');

    $router->options('/v1/monthclosed/data/update_month_close', 'MonthClosedController@update_month_close');
    $router->post('/v1/monthclosed/data/update_month_close', 'MonthClosedController@update_month_close');

    $router->options('/v1/monthclosed/data/month_close_check', 'MonthClosedController@month_close_check');
    $router->post('/v1/monthclosed/data/month_close_check', 'MonthClosedController@month_close_check');

    $router->options('/v1/reports/data/paymentStatuslist', 'ReportsController@paymentStatuslist');
    $router->post('/v1/reports/data/paymentStatuslist','ReportsController@paymentStatuslist');

    $router->options('/v1/reports/data/updatePaymentStatus', 'ReportsController@updatePaymentStatus');
    $router->post('/v1/reports/data/updatePaymentStatus','ReportsController@updatePaymentStatus');

    $router->options('/v1/generate_payment_export','ReportsController@generate_payment_export');
    $router->post('/v1/generate_payment_export','ReportsController@generate_payment_export');

    $router->options('/v1/reports/data/exportList', 'ReportsController@exportList');
    $router->post('/v1/reports/data/exportList','ReportsController@exportList');

    $router->options('/v1/generate_export_list','ReportsController@generate_export_list');
    $router->post('/v1/generate_export_list','ReportsController@generate_export_list');

    $router->options('/v1/orangeLogin','OrangeLoginController@orangeLogin');
    $router->post('/v1/orangeLogin','OrangeLoginController@orangeLogin');

    $router->options('/v1/monthly_invoice_export','ReportsController@monthly_invoice_export');
    $router->post('/v1/monthly_invoice_export','ReportsController@monthly_invoice_export');

    $router->options('/v1/download','DownloadController@download');
    $router->post('/v1/download','DownloadController@download');

    $router->options('/v1/monthly_hours_report','ReportsController@monthly_hours_report');
    $router->post('/v1/monthly_hours_report','ReportsController@monthly_hours_report');

    $router->options('/v1/monthly_contract_report','ReportsController@monthly_contract_report');
    $router->post('/v1/monthly_contract_report','ReportsController@monthly_contract_report');

    $router->options('/v1/monthly_check_hours_report','ReportsController@monthly_check_hours_report');
    $router->post('/v1/monthly_check_hours_report','ReportsController@monthly_check_hours_report');

    $router->options('/v1/entrie/data/checkOfficeData', 'EntrieController@checkOfficeData');
    $router->post('/v1/entrie/data/checkOfficeData','EntrieController@checkOfficeData');

});
