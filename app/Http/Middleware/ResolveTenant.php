<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\SchoolDomain;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (! Schema::hasTable('schools')) {
            return $next($request);
        }

        $host = strtolower($request->getHost());
        $school = null;

        // 1. Resolve from registered domain (production subdomains & custom domains)
        if (Schema::hasTable('school_domains')) {
            $domain = SchoolDomain::where('domain', $host)->first();
            if ($domain) {
                $school = School::find($domain->school_id);
                if (! $school || ! $school->status) {
                    abort(403, __('portal.school_inactive'));
                }
            }
        }

        // 2. Shared-hosting / local development fallback via ?school=slug or session
        $isLocalOrSharedRoot = in_array($host, ['localhost', '127.0.0.1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
            || $school === null;

        if (! $school && $isLocalOrSharedRoot) {
            $requestedSlug = $request->query('school');
            if (is_string($requestedSlug) && $requestedSlug !== '') {
                $matched = School::where('slug', $requestedSlug)->where('status', 1)->first();
                if ($matched) {
                    $request->session()->put('active_school_slug', $matched->slug);
                    $school = $matched;
                }
            }

            if (! $school && $request->hasSession() && $request->session()->has('active_school_slug')) {
                $school = School::where('slug', $request->session()->get('active_school_slug'))
                    ->where('status', 1)
                    ->first();
            }

            if (! $school) {
                $school = School::where('status', 1)->orderBy('id')->first();
            }
        }

        $this->tenant->setSchool($school);

        View::share('tenantSchool', $school);
        View::share('tenantBranding', $this->tenant->branding());

        return $next($request);
    }
}
