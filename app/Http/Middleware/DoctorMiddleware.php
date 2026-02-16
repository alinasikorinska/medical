<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DoctorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && auth()->user()->role === 'doctor') {
            return $next($request);
        }

        return redirect('/')->with('error', 'You do not have doctor access.');
    }
}
