<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SuperAdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && auth()->user()->role === 'super-admin') {
            return $next($request);
        }

        return redirect('/')->with('error', 'You do not have super-admin access.');
    }
}

