<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\SchoolBranding;
use App\Models\SchoolSetting;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function edit(): View
    {
        $school = $this->tenant->school();
        $branding = $this->tenant->branding() ?? new SchoolBranding([
            'school_id' => $school?->id,
            'portal_title' => $school?->name,
            'primary_color' => '#2563eb',
            'secondary_color' => '#0f172a',
        ]);
        $schoolLocale = $this->tenant->locale();
        $user = Auth::user()->load('userprofile');
        $canManageBranding = in_array((int) $user->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
        ], true);

        $studentClass = null;
        if ((int) $user->usergroup_id === User::STUDENT_USERGROUP_ID && $school) {
            $classId = StudentAcademic::where('school_id', $school->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->value('standardLink_id');
            if ($classId) {
                $studentClass = StandardLink::where('school_id', $school->id)
                    ->with(['standard', 'section', 'teacher.userprofile'])
                    ->find($classId);
            }
        }

        return view('portal.settings.index', compact('school', 'branding', 'schoolLocale', 'canManageBranding', 'user', 'studentClass'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = Auth::user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array((int) $user->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
        ], true)) {
            abort(403, 'Hanya Admin Sekolah yang dapat mengubah branding sekolah.');
        }

        $schoolId = $this->tenant->id();

        $validated = $request->validate([
            'portal_title' => ['required', 'string', 'max:120'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'welcome_message' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'address' => ['nullable', 'string', 'max:300'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:191'],
            'locale' => ['required', 'in:id,en'],
            'school_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $data = [
            'portal_title' => strip_tags($validated['portal_title']),
            'primary_color' => $validated['primary_color'],
            'secondary_color' => $validated['secondary_color'],
            'welcome_message' => strip_tags((string) ($validated['welcome_message'] ?? '')),
            'description' => strip_tags((string) ($validated['description'] ?? '')),
            'address' => strip_tags((string) ($validated['address'] ?? '')),
            'phone' => strip_tags((string) ($validated['phone'] ?? '')),
            'email' => $validated['email'] ?? null,
        ];

        if ($request->hasFile('school_logo')) {
            $path = $request->file('school_logo')->store("schools/{$schoolId}/branding", 'local');
            $data['school_logo'] = $path;
        }

        SchoolBranding::updateOrCreate(['school_id' => $schoolId], $data);

        SchoolSetting::updateOrCreate(
            ['school_id' => $schoolId, 'key' => 'locale'],
            ['value' => $validated['locale']]
        );

        $request->session()->put('app_locale', $validated['locale']);

        return back()->with('success', __('portal.saved_successfully'));
    }

    public function logo(): StreamedResponse|BinaryFileResponse
    {
        $branding = $this->tenant->branding();
        if (! $branding || empty($branding->school_logo) || ! Storage::disk('local')->exists($branding->school_logo)) {
            abort(404);
        }

        return Storage::disk('local')->response($branding->school_logo);
    }
}
