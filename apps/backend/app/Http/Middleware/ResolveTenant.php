<?php

namespace App\Http\Middleware;

use App\Domain\Tenants\TenantContext;
use App\Domain\Tenants\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantResolver $resolver,
        private readonly TenantContext $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolver->fromHost($request->getHost());

        if ($tenant === null) {
            abort(404, 'Unknown host.');
        }

        $this->context->set($tenant);

        return $next($request);
    }
}
