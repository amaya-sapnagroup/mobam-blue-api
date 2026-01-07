<?php

namespace App\Http\Middleware;

use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Request;
use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;

class Authenticate
{
    private $_gAllowedPathArr = ['user/logout', 'user/contact', 'user/profile', 'user/password/reset'];		// URLS like contact us / logout that are not a  module but allowed only to logged in user

    /**
     * The authentication guard factory instance.
     *
     * @var \Illuminate\Contracts\Auth\Factory
     */
    protected $auth;

    /**
     * Create a new middleware instance.
     *
     * @return void
     */
    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $guard = null): Response
    {
        if ($this->auth->guard($guard)->guest()) {
            return response('Unauthorized.', 401);
        }

        $path_version = (env('REACT_ADMIN_APP_VERSION')) ? env('REACT_ADMIN_APP_VERSION').'/' : '';

        $allowed = 0;
        if ($request->user()->user_type == 1) {
            $allowed = 1;	// all module functions are allowed to a superuser
        } else {
            foreach ($this->_gAllowedPathArr as $k1 => $pth) {
                if ($request->is($path_version.$pth)) {
                    $allowed = 1;
                    break;
                }
            }
            if ($allowed == 0 && $request->user()->user_type == 2) {	// only admin has access to modules. front end users dont have it.
                $allowed = 1;
                $moduleLinks = $request->user()->get_module_list($request, $request->user()->user_role, $request->user()->user_type);
                foreach ($moduleLinks as $k => $mod_val) {
                    if ($mod_val['read_perm'] == 1) {
                        $pth = $mod_val['apipath'];
                        if ($request->is($path_version.$pth)) {
                            $allowed = 1;
                            break;
                        }
                    }
                }
                /*$usermodules_arr	=	$request->user()->modules;
                foreach($usermodules_arr as $k=>$mod_obj)
                {
                    $view_url		=	$path_version.$mod_obj->webpath.'/data/view/*';
                    $list_url		=	$path_version.$mod_obj->webpath.'/data/list';

                    if (($request->is($view_url) || $request->is($list_url)) && $mod_obj->pivot->view_perm=='Y')
                    {
                        $allowed	=	1;
                        break;
                    }


                    $save_url		=	$path_version.$mod_obj->webpath.'/data/save';

                    if ($request->is($save_url) && $mod_obj->pivot->save_perm=='Y')
                    {
                        $allowed	=	1;
                        break;
                    }

                    $delete_url		=	$path_version.$mod_obj->webpath.'/data/delete/*';

                    if ($request->is($delete_url) && $mod_obj->pivot->delete_perm=='Y')
                    {
                        $allowed	=	1;
                        break;
                    }
                }*/
            }
            // $allowed	=	1;
        }
        if ($allowed == 0) {
            return response('Unauthorized.', 401);
        }

        return $next($request);
    }
}
