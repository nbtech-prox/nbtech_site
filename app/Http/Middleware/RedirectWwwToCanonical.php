<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectWwwToCanonical
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonicalHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($canonicalHost) || $canonicalHost === '' || str_starts_with($canonicalHost, 'www.')) {
            return $next($request);
        }

        if ($request->getHost() !== 'www.'.$canonicalHost) {
            return $next($request);
        }

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: $request->getScheme();
        $target = $scheme.'://'.$canonicalHost.$request->getRequestUri();
        $status = in_array($request->method(), ['GET', 'HEAD'], true) ? 301 : 308;

        return redirect()->away($target, $status);
    }
}
