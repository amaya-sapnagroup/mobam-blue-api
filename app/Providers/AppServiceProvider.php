<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // $this->app->singleton('mailer', function ($app) {
			// $app->configure('services');
			// return $app->loadComponent('mail', 'Illuminate\Mail\MailServiceProvider', 'mailer');
		// });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        error_reporting(E_ERROR | E_PARSE);

        DB::listen(function ($query) { 
            $type_sql = strstr($query->sql,' ',true);

            // only on local lets enable this. check for env value/ or set a flag in env file for these logs
            if ( (env("SQL_LOGS_SELECT") == "yes") && ($type_sql == "select")) {
                Log::channel('select_sqls')->info($query->sql." | Time: ".$query->time);
                Log::channel('select_sqls')->info($query->bindings);
            }
            if ( (env("SQL_LOGS_INSERT") == "yes") && ($type_sql == "insert")) {
                Log::channel('insert_sqls')->info($query->sql." | Time: ".$query->time);
                Log::channel('insert_sqls')->info($query->bindings);
            }
            if ( (env("SQL_LOGS_UPDATE") == "yes") &&  ($type_sql == "update") ) {
                Log::channel('update_sqls')->info($query->sql." | Time: ".$query->time);
                Log::channel('update_sqls')->info($query->bindings);
            }
            if ( (env("SQL_LOGS_DELETE") == "yes") &&  ($type_sql == "delete") ) {
                Log::channel('delete_sqls')->info($query->sql." | Time: ".$query->time);
                Log::channel('delete_sqls')->info($query->bindings);
            }
            
        });
    }
 
}
