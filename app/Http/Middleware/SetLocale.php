<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $locale = null;

        if ($request->hasSession() && $request->session()->has('app_locale')) {
            $locale = $request->session()->get('app_locale');
        }

        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = $this->tenant->locale();
        }

        App::setLocale($locale);

        return $next($request);
    }
}
