<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->expectsJson()) {
            if (!$request->session()->has('is_login')) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }
        } else {
            if (!$request->session()->has('is_login')) {
                return redirect()->route('login');
            }
        }
        
        return $next($request);
    }
}
