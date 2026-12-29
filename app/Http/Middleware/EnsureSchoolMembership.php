<?php

namespace App\Http\Middleware;

use App\Models\SchoolUser;
use App\Models\User;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureSchoolMembership
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('portal.login');
        }

        $schoolId = $this->tenant->id();

        if ($schoolId === null) {
            abort(404, __('portal.school_not_found'));
        }

        // Super admin bypasses per-school membership restriction
        if ((int) $user->usergroup_id === User::SITEADMIN_USERGROUP_ID) {
            return $next($request);
        }

        $membership = SchoolUser::where('school_id', $schoolId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        // Backward compatibility with legacy users.school_id
        if (! $membership && (int) $user->school_id !== $schoolId) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('portal.unauthorized_school')], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')
                ->withErrors(['email' => __('portal.unauthorized_school')]);
        }

        // Keep active school_id synchronized for legacy GegoK12 code paths
        if ((int) $user->school_id !== $schoolId) {
            $user->school_id = $schoolId;
        }

        $request->attributes->set('school_membership', $membership);

        return $next($request);
    }
}
