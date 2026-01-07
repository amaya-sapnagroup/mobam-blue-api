<?php

namespace App\Http\Middleware;

use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Request;
use Closure;

class AccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();

        // if(!isset($_SERVER['HTTP_REFERER']) || $_SERVER['HTTP_REFERER']!=env('REACT_ADMIN_DOMAIN'))
        // {
        // return response('Unauthorized-001.', 401);
        // }

        if (isset($input['action']) && ($input['action'] == 'login' || $input['action'] == 'refresh')) {
            if ($input['api_key'] != env('REACT_ADMIN_APP_KEY')) {
                return response('Unauthorized.', 401);
            }

            $request->request->add(['client_id' => env('REACT_ADMIN_CLIENT_ID'), 'client_secret' => env('REACT_ADMIN_CLIENT_SECRET')]);

            switch ($input['action']) {
                case 'login':
                    $grant_type = 'password';
                    break;

                case 'refresh':
                    $grant_type = 'refresh_token';
                    break;
            }

            $request->request->add(['grant_type' => $grant_type]);
        }
        // return response($request);

        return $next($request);
    }
}
