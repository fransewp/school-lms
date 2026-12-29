<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $primary = $tenantBranding?->safePrimaryColor() ?? '#2563eb';
        $secondary = $tenantBranding?->safeSecondaryColor() ?? '#0f172a';
        $schoolName = config('app.school_name') ?: ($tenantSchool?->name ?? 'Portal Sekolah');
        $portalTitle = config('app.school_portal_title') ?: ($tenantBranding?->portal_title ?: $schoolName);
        $faviconInitial = strtoupper(substr($portalTitle, 0, 1));
        $svgFavicon = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="'.$primary.'"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="system-ui,sans-serif" font-weight="800" font-size="34">'.$faviconInitial.'</text></svg>');
    @endphp
    <title>@yield('title', __('portal.dashboard')) — {{ $portalTitle }}</title>
    <link rel="icon" href="{{ $tenantBranding?->school_logo ? route('portal.branding.logo') : $svgFavicon }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js" onload="window.renderAllMath && window.renderAllMath()"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --school-primary: {{ $primary }};
            --school-secondary: {{ $secondary }};
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
        }
        .bg-brand { background-color: var(--school-primary); }
        .text-brand { color: var(--school-primary); }
        .border-brand { border-color: var(--school-primary); }
        .bg-brand-dark { background-color: var(--school-secondary); }
        .btn-brand {
            background-color: var(--school-primary);
            color: #ffffff;
            transition: all .15s ease;
        }
        .btn-brand:hover { filter: brightness(0.93); transform: translateY(-0.5px); }
        .card-modern {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .card-modern-hover {
            transition: all .18s ease;
        }
        .card-modern-hover:hover {
            border-color: color-mix(in srgb, var(--school-primary) 45%, #cbd5e1);
            box-shadow: 0 8px 24px -8px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }
    </style>
    @stack('styles')
</head>
<body class="text-slate-800 antialiased min-h-screen">
@php
    $ug = (int) auth()->user()->usergroup_id;
    $isStudent = $ug === \App\Models\User::STUDENT_USERGROUP_ID;
    $isTeacher = $ug === \App\Models\User::TEACHER_USERGROUP_ID;
    $isAdmin = in_array($ug, [\App\Models\User::SITEADMIN_USERGROUP_ID, \App\Models\User::SCHOOLADMIN_USERGROUP_ID], true);
    $isHomeroom = $isTeacher && \App\Models\StandardLink::where('school_id', $tenantSchool?->id)->where('class_teacher_id', auth()->id())->exists();

    $roleLabel = $isAdmin ? 'Admin Sekolah' : ($isTeacher ? 'Guru' : 'Siswa');
    $roleBadgeCls = $isAdmin ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : ($isTeacher ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200');

    $activeCls = 'bg-brand text-white font-semibold shadow-sm shadow-black/15';
    $idleCls = 'text-slate-300/90 hover:bg-white/[0.08] hover:text-white';
    $navItem = fn(bool $active) => $active ? $activeCls : $idleCls;
    $currentTeacherTab = request()->query('tab', 'students');
@endphp

<!-- Mobile Sidebar Backdrop -->
<div id="sidebar-backdrop" onclick="toggleMobileSidebar(false)" class="hidden fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-xs lg:hidden"></div>

<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside id="app-sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 bg-brand-dark text-slate-200 flex-shrink-0 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out border-r border-white/10">
        <!-- Brand Header -->
        <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if($tenantBranding?->school_logo)
                    <img src="{{ route('portal.branding.logo') }}" alt="{{ $portalTitle }}" class="w-9 h-9 rounded-xl object-contain bg-white p-1 shadow-sm flex-shrink-0">
                @else
                    <div class="w-9 h-9 rounded-xl bg-brand flex items-center justify-center text-white font-extrabold text-base shadow-sm flex-shrink-0">
                        {{ strtoupper(substr($portalTitle, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="font-bold text-white text-sm tracking-tight truncate">{{ $portalTitle }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ $schoolName }}</p>
                </div>
            </div>
            <button type="button" onclick="toggleMobileSidebar(false)" class="lg:hidden text-slate-400 hover:text-white p-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="px-3 py-4 space-y-1 flex-1 overflow-y-auto text-[13px]">
            <a href="{{ route('lms.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.dashboard')) }}">
                <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V9.5"/></svg>
                <span>{{ __('portal.dashboard') }}</span>
            </a>

            @if($isStudent)
                <div class="pt-4 pb-1.5 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Akademik</div>
                <a href="{{ route('lms.grades.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.grades.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 4 3 5-6"/></svg>
                    <span>{{ __('portal.grades') }}</span>
                </a>
                <a href="{{ route('lms.materials.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.materials.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span>{{ __('portal.materials') }}</span>
                </a>
                <a href="{{ route('lms.blueprints.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.blueprints.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>{{ __('portal.blueprints') }}</span>
                </a>
                <a href="{{ route('lms.assignments.index') }}" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.assignments.*')) }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        <span>Tugas / PR</span>
                    </span>
                    @if(($studentPendingAssignmentsCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white">{{ $studentPendingAssignmentsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('lms.exams.index') }}" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.exams.*') || request()->routeIs('lms.attempts.*')) }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>{{ __('portal.exams') }}</span>
                    </span>
                    @if(($studentPendingExamsCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white">{{ $studentPendingExamsCount }}</span>
                    @endif
                </a>
            @elseif($isTeacher)
                <div class="pt-4 pb-1.5 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Menu Mengajar</div>
                <a href="{{ route('lms.teacher.index', ['tab' => 'students']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.teacher.index') && $currentTeacherTab === 'students') }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Kelas & Siswa Saya</span>
                </a>
                <a href="{{ route('lms.teacher.index', ['tab' => 'materials']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem((request()->routeIs('lms.teacher.index') && $currentTeacherTab === 'materials') || request()->routeIs('lms.teacher.materials.*') || request()->routeIs('lms.materials.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span>{{ __('portal.materials') }}</span>
                </a>
                <a href="{{ route('lms.teacher.index', ['tab' => 'blueprints']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem((request()->routeIs('lms.teacher.index') && $currentTeacherTab === 'blueprints') || request()->routeIs('lms.teacher.blueprints.*') || request()->routeIs('lms.blueprints.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>{{ __('portal.blueprints') }}</span>
                </a>
                <a href="{{ route('lms.teacher.index', ['tab' => 'assignments']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem((request()->routeIs('lms.teacher.index') && $currentTeacherTab === 'assignments') || request()->routeIs('lms.teacher.assignments.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    <span>Tugas / PR</span>
                </a>
                <a href="{{ route('lms.teacher.index', ['tab' => 'exams']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem((request()->routeIs('lms.teacher.index') && $currentTeacherTab === 'exams') || request()->routeIs('lms.teacher.exams.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Ujian & Tryout</span>
                </a>
                <a href="{{ route('lms.teacher.index', ['tab' => 'grades']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.teacher.index') && $currentTeacherTab === 'grades') }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <span>Buku Nilai (Excel)</span>
                </a>

                @if($isHomeroom)
                    <div class="pt-4 pb-1.5 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Wali Kelas</div>
                    <a href="{{ route('lms.teacher.homeroom') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.teacher.homeroom')) }}">
                        <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                        <span>Rekap Wali Kelas</span>
                    </a>
                @endif
            @elseif($isAdmin)
                <div class="pt-4 pb-1.5 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Admin Sekolah</div>
                <a href="{{ route('lms.admin.master') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.admin.master*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                    <span>{{ __('portal.master_data') }}</span>
                </a>
                <a href="{{ route('lms.admin.announcements.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.admin.announcements.*')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                    <span>Pengumuman Sekolah</span>
                </a>
                <a href="{{ route('lms.teacher.homeroom') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.teacher.homeroom')) }}">
                    <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Rekap Nilai Kelas</span>
                </a>
            @endif

            <div class="pt-4 pb-1.5 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">{{ __('portal.settings') }}</div>
            <a href="{{ route('lms.settings.edit') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $navItem(request()->routeIs('lms.settings.*')) }}">
                <svg class="w-[18px] h-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>{{ $isAdmin ? __('portal.branding').' & '.__('portal.settings') : __('portal.account_settings') }}</span>
            </a>
        </nav>

        <!-- User Footer -->
        <div class="p-3.5 border-t border-white/10 bg-black/15">
            <div class="flex items-center gap-2.5 mb-3">
                <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                    {{ strtoupper(substr(auth()->user()->userprofile?->firstname ?? auth()->user()->name, 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-white truncate">
                        {{ trim((auth()->user()->userprofile?->firstname ?? auth()->user()->name).' '.(auth()->user()->userprofile?->lastname ?? '')) }}
                    </p>
                    <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('portal.logout') }}">
                @csrf
                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-white/10 hover:bg-rose-500/90 text-xs font-semibold text-white transition flex items-center justify-center gap-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>{{ __('portal.logout') }}</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Glassmorphic Topbar -->
        <header class="bg-white/85 backdrop-blur-md border-b border-slate-200/80 px-4 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-3 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleMobileSidebar(true)" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">@yield('header', __('portal.dashboard'))</h1>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $roleBadgeCls }}">{{ $roleLabel }}</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if(isset($navbarAssignments) && $navbarAssignments->count() > 0)
                    <form method="POST" action="{{ route('lms.teacher.switch_context') }}" class="flex items-center gap-1.5">
                        @csrf
                        <input type="hidden" name="redirect_to" value="{{ request()->getRequestUri() }}">
                        <label for="navbar-class-switch" class="hidden md:inline text-[11px] font-bold uppercase tracking-wider text-slate-400">Kelas Aktif:</label>
                        <select id="navbar-class-switch"
                                name="assignment_key"
                                onchange="this.form.submit()"
                                class="rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-slate-800 font-bold text-xs px-3 py-1.5 max-w-[260px] focus:outline-none focus:ring-2 focus:ring-blue-500/30 cursor-pointer transition">
                            @foreach($navbarAssignments as $asg)
                                <option value="{{ $asg->key }}" {{ ($navbarActiveKey ?? '') === $asg->key ? 'selected' : '' }}>
                                    {{ $asg->label }}
                                </option>
                            @endforeach
                            @if($navbarAssignments->count() > 1)
                                <option value="all" {{ ($navbarActiveKey ?? '') === 'all' ? 'selected' : '' }}>
                                    Semua Kelas & Mapel
                                </option>
                            @endif
                        </select>
                    </form>
                @endif

                <!-- Language Switcher -->
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-[11px] font-bold">
                    <form method="POST" action="{{ route('portal.locale', 'id') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg transition {{ app()->getLocale() === 'id' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">ID</button>
                    </form>
                    <form method="POST" action="{{ route('portal.locale', 'en') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg transition {{ app()->getLocale() === 'en' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">EN</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="p-4 lg:p-8 flex-1 max-w-7xl w-full mx-auto">
            @if(session('success'))
                <div class="mb-5 rounded-2xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs flex-shrink-0">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-5 rounded-2xl bg-rose-50 border border-rose-200/80 px-4 py-3 text-sm text-rose-800 font-medium flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-rose-500 text-white flex items-center justify-center text-xs flex-shrink-0">!</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if(session('info'))
                <div class="mb-5 rounded-2xl bg-blue-50 border border-blue-200/80 px-4 py-3 text-sm text-blue-800 font-medium flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-blue-500 text-white flex items-center justify-center text-xs flex-shrink-0">i</span>
                    <span>{{ session('info') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-5 rounded-2xl bg-rose-50 border border-rose-200/80 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
function toggleMobileSidebar(open) {
    const sb = document.getElementById('app-sidebar');
    const bd = document.getElementById('sidebar-backdrop');
    if (!sb || !bd) return;
    if (open) {
        sb.classList.remove('-translate-x-full');
        bd.classList.remove('hidden');
    } else {
        sb.classList.add('-translate-x-full');
        bd.classList.add('hidden');
    }
}
window.renderMathIn = function(el) {
    if (!el || typeof renderMathInElement !== 'function') return;
    renderMathInElement(el, {
        delimiters: [
            {left: '$$', right: '$$', display: true},
            {left: '$', right: '$', display: false}
        ],
        throwOnError: false
    });
};
window.renderAllMath = function() {
    document.querySelectorAll('.math-content').forEach(el => window.renderMathIn(el));
};
document.addEventListener('DOMContentLoaded', function() {
    window.renderAllMath();
});
</script>
@stack('scripts')
</body>
</html>
