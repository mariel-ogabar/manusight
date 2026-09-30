<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyMlExportToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('services.ml_service.export_token');
        $provided = $request->header('X-ML-Export-Token', '');

        if (! $expected || ! hash_equals($expected, $provided)) {
            abort(401, 'Invalid or missing ML export token.');
        }

        return $next($request);
    }
}