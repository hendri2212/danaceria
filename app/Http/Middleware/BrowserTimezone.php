<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BrowserTimezone
{
    public function handle(Request $request, Closure $next)
    {
        $timezone = $request->cookie('browser_timezone', 'UTC');
        if (! is_string($timezone) || ! in_array($timezone, timezone_identifiers_list(), true)) {
            $timezone = 'UTC';
        }
        $request->attributes->set('browser_timezone', $timezone);

        return $next($request);
    }
}
