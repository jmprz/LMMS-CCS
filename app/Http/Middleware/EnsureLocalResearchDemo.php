<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureLocalResearchDemo
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(app()->environment('local') && in_array($request->ip(), ['127.0.0.1', '::1'], true), 404);
        return $next($request)->header('Cache-Control', 'private, no-store');
    }
}
