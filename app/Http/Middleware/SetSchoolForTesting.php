<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSchoolForTesting
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next)
    {
        // Only active in the testing environment — no-op everywhere else.
        if (!app()->environment('testing')) {
            return $next($request);
        }

        if (!app()->bound('school')) {
            $school = \App\Models\School::first();
            app()->instance('school', $school);
        }

        return $next($request);
    }
}
