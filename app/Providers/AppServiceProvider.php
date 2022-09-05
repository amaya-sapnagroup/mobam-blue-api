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
        DB::listen(function ($query) { 
            $type_sql = strstr($query->sql,' ',true);
            if ($type_sql == "select"){
                Log::channel('select_sqls')->info($query->sql." | Time: ".$query->time);
                Log::channel('select_sqls')->info($query->bindings);
            }
           
            
        });
    }
 
}
