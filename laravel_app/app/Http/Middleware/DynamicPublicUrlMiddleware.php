<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class DynamicPublicUrlMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();

        if ($host !== '') {
            $forwardedProto = strtolower((string) $request->headers->get('X-Forwarded-Proto', ''));
            $scheme = str_starts_with($forwardedProto, 'https') ? 'https' : $request->getScheme();
            $port = (int) $request->getPort();

            $authority = $host;
            if (($scheme === 'http' && $port !== 80) || ($scheme === 'https' && $port !== 443 && $port !== 80)) {
                $authority .= ':' . $port;
            }

            URL::forceRootUrl($scheme . '://' . $authority);
            URL::forceScheme($scheme);
        }

        return $next($request);
    }
}
