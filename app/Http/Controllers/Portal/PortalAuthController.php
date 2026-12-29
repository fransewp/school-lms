<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolUser;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Models\Userprofile;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('lms.dashboard');
        }

        return view('portal.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string'],
        ]);

        $schoolId = $this->tenant->id();
        $loginInput = trim($credentials['login']);

        $user = User::where(function ($q) use ($loginInput) {
            $q->whereRaw('LOWER(email) = ?', [strtolower($loginInput)])
                ->orWhere('registration_number', $loginInput);
        })->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => __('portal.invalid_credentials')]);
        }

        if ($user->status !== 'active') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => __('portal.unauthorized_school')]);
        }

        // Validate membership in active tenant (unless platform super admin)
        if ((int) $user->usergroup_id !== User::SITEADMIN_USERGROUP_ID && $schoolId !== null) {
            $isMember = SchoolUser::where('school_id', $schoolId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();

            if (! $isMember && (int) $user->school_id !== $schoolId) {
                return back()
                    ->withInput($request->only('login'))
                    ->withErrors(['login' => __('portal.unauthorized_school')]);
            }
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('lms.dashboard'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('lms.dashboard');
        }

        $schoolId = $this->tenant->id();
        $classes = $schoolId
            ? StandardLink::where('school_id', $schoolId)
                ->where('status', 1)
                ->with(['standard', 'section'])
                ->orderBy('id')
                ->get()
            : collect();

        return view('portal.auth.register', compact('classes'));
    }

    public function register(Request $request): RedirectResponse
    {
        $schoolId = $this->tenant->id();
        if (! $schoolId) {
            abort(404, __('portal.school_not_found'));
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'registration_number' => trim((string) $request->input('registration_number')) ?: null,
        ]);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'registration_number' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('users', 'registration_number')->where('school_id', $schoolId)],
            'standard_link_id' => ['required', 'integer'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'registration_number.unique' => 'NIS sudah terdaftar di sekolah ini.',
        ]);

        $standardLink = StandardLink::where('school_id', $schoolId)
            ->where('id', $validated['standard_link_id'])
            ->firstOrFail();

        $academicYear = AcademicYear::where('school_id', $schoolId)
            ->where('status', 1)
            ->first();

        $parts = preg_split('/\s+/', trim($validated['fullname']), 2);
        $firstName = $parts[0] ?? $validated['fullname'];
        $lastName = $parts[1] ?? '';

        $user = DB::transaction(function () use ($validated, $schoolId, $standardLink, $academicYear, $firstName, $lastName) {
            $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $firstName)).rand(1000, 9999);
            $nis = $validated['registration_number'] ?: ('NIS-'.date('Y').'-'.rand(1000, 9999));

            $user = User::create([
                'school_id' => $schoolId,
                'usergroup_id' => User::STUDENT_USERGROUP_ID,
                'name' => $username,
                'email' => strtolower($validated['email']),
                'registration_number' => $nis,
                'password' => Hash::make($validated['password']),
                'status' => 'active',
                'email_verified' => 1,
                'email_verified_at' => now(),
            ]);

            Userprofile::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'usergroup_id' => User::STUDENT_USERGROUP_ID,
                'firstname' => $firstName,
                'lastname' => $lastName,
                'status' => 'active',
                'registration_number' => $nis,
            ]);

            SchoolUser::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'usergroup_id' => User::STUDENT_USERGROUP_ID,
                'role' => 'student',
                'status' => 'active',
                'is_default' => true,
            ]);

            if ($academicYear) {
                StudentAcademic::create([
                    'school_id' => $schoolId,
                    'academic_year_id' => $academicYear->id,
                    'user_id' => $user->id,
                    'standardLink_id' => $standardLink->id,
                    'roll_number' => $nis,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('lms.dashboard')
            ->with('success', __('portal.welcome_back').', '.$validated['fullname'].'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    public function switchLocale(Request $request, string $lang): RedirectResponse
    {
        if (in_array($lang, ['id', 'en'], true)) {
            $request->session()->put('app_locale', $lang);
        }

        return back();
    }
}
