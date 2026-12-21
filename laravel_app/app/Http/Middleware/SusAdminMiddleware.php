<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SusAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->get('sus_admin_authenticated', false)) {
            return redirect()->route('sus.login');
        }
        return $next($request);
    }
}
