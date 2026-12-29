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
    <title>{{ __('portal.login') }} — {{ $portalTitle }}</title>
    <link rel="icon" href="{{ $tenantBranding?->school_logo ? route('portal.branding.logo') : $svgFavicon }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { --school-primary: {{ $primary }}; --school-secondary: {{ $secondary }}; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .bg-brand { background-color: var(--school-primary); }
        .bg-brand-dark { background-color: var(--school-secondary); }
        .text-brand { color: var(--school-primary); }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-5xl bg-white rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden grid lg:grid-cols-12">
    <!-- Left Branding Panel -->
    <div class="lg:col-span-5 bg-brand-dark text-white p-8 lg:p-10 flex flex-col justify-between relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full bg-brand opacity-20 blur-2xl"></div>
        <div class="relative z-10">
            <div class="inline-flex items-center gap-3 mb-8">
                <div class="w-11 h-11 rounded-2xl bg-brand flex items-center justify-center font-extrabold text-xl shadow-lg">
                    {{ strtoupper(substr($portalTitle, 0, 1)) }}
                </div>
                <div>
                    <p class="font-bold text-base leading-tight">{{ $portalTitle }}</p>
                    <p class="text-xs text-slate-300">{{ $schoolName }}</p>
                </div>
            </div>
            <h2 class="text-2xl lg:text-3xl font-extrabold leading-tight mb-3">
                {{ $tenantBranding?->welcome_message ?: __('portal.app_tagline') }}
            </h2>
            <p class="text-sm text-slate-300 leading-relaxed">
                {{ $tenantBranding?->description ?: 'Akses materi pelajaran, kisi-kisi ujian, latihan CBT online, dan daftar nilai dalam satu portal sekolah modern.' }}
            </p>
        </div>

        <div class="relative z-10 mt-8 pt-6 border-t border-white/15 text-xs text-slate-300 space-y-1">
            @if($tenantBranding?->address)
                <p>📍 {{ $tenantBranding->address }}</p>
            @endif
            @if($tenantBranding?->phone || $tenantBranding?->email)
                <p>📞 {{ $tenantBranding?->phone }} {{ $tenantBranding?->email ? '· '.$tenantBranding->email : '' }}</p>
            @endif
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="lg:col-span-7 p-8 lg:p-10">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('portal.welcome_back') }}</h1>
                <p class="text-sm text-slate-500 mt-0.5">{{ __('portal.login') }} — {{ $schoolName }}</p>
            </div>
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold">
                <form method="POST" action="{{ route('portal.locale', 'id') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-md {{ app()->getLocale() === 'id' ? 'bg-brand text-white' : 'text-slate-600' }}">ID</button>
                </form>
                <form method="POST" action="{{ route('portal.locale', 'en') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-md {{ app()->getLocale() === 'en' ? 'bg-brand text-white' : 'text-slate-600' }}">EN</button>
                </form>
            </div>
        </div>

        @if($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('portal.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('portal.email_or_nis') }}</label>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus
                       placeholder="siswa@smaharapan.co.id / NIS-2026-001"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('portal.password') }}</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300">
                    <span>{{ __('portal.remember_me') }}</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-brand text-white font-bold text-sm shadow-md hover:opacity-95 transition">
                {{ __('portal.login') }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            {{ __('portal.no_account') }}
            <a href="{{ route('portal.register') }}" class="font-bold text-brand hover:underline">{{ __('portal.register_now') }}</a>
        </p>

        <!-- Demo Account Card -->
        <div class="mt-6 rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
            <p class="font-bold text-slate-800 mb-2">🔑 Akun Admin Sekolah (Password: <code class="bg-white px-1.5 py-0.5 rounded border">password123</code>)</p>
            <div class="bg-white rounded-xl p-2.5 border border-slate-200 flex items-center justify-between">
                <span class="font-semibold text-slate-800">🛡️ Admin Sekolah</span>
                <span class="font-mono text-xs text-slate-600">admin@smaharapan.co.id</span>
            </div>
        </div>
    </div>
</div>
</body>
</html>
