<?php

namespace App\Http\Middleware;

use App\Models\Village;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenantContext->clear();

        $village = Village::where('is_active', true)->orderBy('id')->first()
            ?? Village::orderBy('id')->first();

        if ($village) {
            $this->tenantContext->setVillage($village);
        }

        return $next($request);
    }
}
