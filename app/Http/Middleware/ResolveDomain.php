<?php

namespace App\Http\Middleware;

use App\Models\Domain;
use App\Services\DomainContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = Domain::normalizeHost($request->getHost());
        $domainContext = app(DomainContext::class);
        $domainContext->setHost($host);

        if ($host === '') {
            abort(400, 'Invalid host.');
        }

        $domain = Domain::query()->where('domain', $host)->first();

        if ($domain) {
            if (! $domain->isUsable()) {
                abort(403, 'This domain is inactive or unverified.');
            }

            $domainContext->setDomain($domain);
        }

        return $next($request);
    }
}
