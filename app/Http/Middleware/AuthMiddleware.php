<?php

namespace App\Http\Middleware;

use Auth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthMiddleware
{

    public function handle(Request $request, Closure $next): Response
    {
        //Guest only pages (login, register...). Logged in user go to own dashboard.
        if(Auth::check()){
            if(Auth::user()->admin) return redirect()->route('admin.dashboard');
            if(\App\Support\Package::userPanel()) return redirect()->route('user.dashboard');
            if(\App\Support\Package::active()) return redirect()->route('index');
            // no theme + not admin: nothing to open, stay on the page (logout link there)
        }
        return $next($request);
    }

    
}
