<?php

namespace App\Http\Middleware;

use App\Services\TenancyManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenancy
{
    public function __construct(protected TenancyManager $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        $host = strtolower($request->getHost());

        if ($this->tenancy->isCentralHost($host)) {
            return $next($request);
        }

        if ($request->is('super-admin', 'super-admin/*')) {
            abort(404);
        }

        $tenant = $this->tenancy->resolveTenantByHost($host);

        if (! $tenant) {
            abort(404, "Workspace not found for domain: {$host}");
        }

        if (! $tenant->isActive()) {
            abort(403, 'This workspace is currently suspended. Please contact support.');
        }

        $this->tenancy->initialize($tenant, $request);

        return $next($request);
    }
}
