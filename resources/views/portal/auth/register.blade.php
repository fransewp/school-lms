<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $primary = $tenantBranding?->safePrimaryColor() ?? '#2563eb';
        $secondary = $tenantBranding?->safeSecondaryColor() ?? '#0f172a';
        $schoolName = config('app.school_name') ?: ($tenantSchool?->name ?? 'Portal Sekolah');
        $portalTitle = config('app.school_portal_title') ?: ($tenantBranding?->portal_title ?: $schoolName);
        $faviconInitial = strtoupper(substr($portalTitle, 0, 1));
        $svgFavicon = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="'.$primary.'"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="system-ui,sans-serif" font-weight="800" font-size="34">'.$faviconInitial.'</text></svg>');
    @endphp
    <title>{{ __('portal.register_student') }} — {{ $portalTitle }}</title>
    <link rel="icon" href="{{ $tenantBranding?->school_logo ? route('portal.branding.logo') : $svgFavicon }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { --school-primary: {{ $primary }}; --school-secondary: {{ $secondary }}; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .bg-brand { background-color: var(--school-primary); }
        .text-brand { color: var(--school-primary); }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-lg bg-white rounded-3xl shadow-xl border border-slate-200 p-8">
    <div class="text-center mb-6">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-brand text-white flex items-center justify-center font-extrabold text-xl mb-3 shadow">
            {{ strtoupper(substr($portalTitle, 0, 1)) }}
        </div>
        <h1 class="text-2xl font-extrabold text-slate-900">{{ __('portal.student_registration') }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $schoolName }}</p>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('portal.register.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('portal.full_name') }}</label>
            <input type="text" name="fullname" value="{{ old('fullname') }}" required placeholder="Contoh: Siti Rahmawati"
                   class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="siswa@email.com"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('portal.student_number') }}</label>
                <input type="text" name="registration_number" value="{{ old('registration_number') }}" placeholder="NIS-2026-099"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('portal.select_class') }}</label>
            <select name="standard_link_id" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">-- {{ __('portal.select_class') }} --</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" {{ old('standard_link_id') == $cls->id ? 'selected' : '' }}>
                        {{ $cls->standard?->name }} {{ $cls->section?->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('portal.password') }}</label>
                <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('portal.confirm_password') }}</label>
                <input type="password" name="password_confirmation" required minlength="6" placeholder="Ulangi kata sandi"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-brand text-white font-bold text-sm shadow-md hover:opacity-95 transition">
            {{ __('portal.register_student') }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        {{ __('portal.have_account') }}
        <a href="{{ route('portal.login') }}" class="font-bold text-brand hover:underline">{{ __('portal.login_here') }}</a>
    </p>
</div>
</body>
</html>
