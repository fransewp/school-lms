@extends('portal.layouts.app')

@section('title', __('portal.dashboard'))
@section('header', __('portal.dashboard'))

@section('content')
@php
    $displayName = trim(($user->userprofile?->firstname ?? $user->name).' '.($user->userprofile?->lastname ?? ''));
    $schoolTitle = config('app.school_name') ?: $tenantSchool?->name;
@endphp

@if(isset($announcements) && $announcements->count() > 0)
    <div class="mb-6 card-modern p-4 sm:p-5 border-l-4 border-l-blue-600">
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand">Pengumuman Sekolah</h3>
            @if($isAdmin)
                <a href="{{ route('lms.admin.announcements.index') }}" class="text-xs font-bold text-brand hover:underline">Kelola Pengumuman →</a>
            @endif
        </div>
        <div class="space-y-2.5">
            @foreach($announcements as $ann)
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-bold text-sm text-slate-900">
                            @if($ann->is_pinned)
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] mr-1">PIN</span>
                            @endif
                            {{ $ann->title }}
                        </p>
                        <span class="text-[11px] text-slate-400">{{ $ann->published_at?->format('d M Y') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 whitespace-pre-line">{{ $ann->content }}</p>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- ==================== 1. DASHBOARD GURU ==================== --}}
@if($isTeacher && $teacherData)
    <!-- Hero Header -->
    <div class="rounded-3xl bg-brand-dark text-white p-6 lg:p-7 mb-6 relative overflow-hidden shadow-lg">
        <div class="absolute right-0 top-0 w-80 h-80 bg-brand opacity-25 rounded-full blur-3xl -mr-20 -mt-20"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-semibold text-slate-200 mb-2.5">
                    <span>{{ $schoolTitle }}</span>
                    @if($activeYear)
                        <span class="opacity-50">•</span>
                        <span>TA {{ $activeYear->name }}</span>
                    @endif
                    @if($teacherData['active_assignment'])
                        <span class="opacity-50">•</span>
                        <span class="text-white font-bold">{{ $teacherData['active_assignment']->class_name }} — {{ $teacherData['active_assignment']->subject_name }}</span>
                    @else
                        <span class="opacity-50">•</span>
                        <span>Semua Kelas Diampu</span>
                    @endif
                </div>
                <h2 class="text-2xl lg:text-3xl font-extrabold tracking-tight">
                    {{ __('portal.welcome_back') }}, {{ $user->userprofile?->firstname ?? $user->name }}!
                </h2>
                <p class="text-sm text-slate-300 mt-1">
                    Pantau progres pengerjaan ujian/tugas, rata-rata nilai, dan siswa terbaik di kelas Anda secara real-time.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('lms.teacher.index', ['tab' => 'grades']) }}" class="px-4 py-2.5 rounded-xl bg-brand text-white text-xs font-bold shadow hover:opacity-95 transition">
                    Input Buku Nilai
                </a>
                <a href="{{ route('lms.teacher.index', ['tab' => 'exams']) }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/15 transition">
                    + Buat Ujian / Tryout
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Actionable Teacher KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <!-- KPI 1: Belum Mengerjakan -->
        <div class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Belum Mengerjakan Ujian</p>
                <p class="text-3xl font-extrabold mt-2 {{ $teacherData['pending_students_count'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $teacherData['pending_students_count'] }}
                    <span class="text-sm font-semibold text-slate-400">siswa</span>
                </p>
                <p class="text-[11px] mt-1.5 {{ $teacherData['pending_students_count'] > 0 ? 'text-rose-600 font-semibold' : 'text-emerald-600 font-semibold' }}">
                    {{ $teacherData['pending_students_count'] > 0 ? 'Perlu diingatkan segera' : 'Semua sudah mengerjakan!' }}
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl {{ $teacherData['pending_students_count'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <!-- KPI 2: Rata-rata Nilai -->
        <div class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Rata-Rata Nilai</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $teacherData['average_score'] }}</p>
                <p class="text-[11px] mt-1.5 text-slate-500">
                    Dari <strong class="text-slate-700">{{ $teacherData['total_grades_count'] }}</strong> entri nilai tercatat
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 4 3 5-6"/></svg>
            </div>
        </div>

        <!-- KPI 3: Tingkat Ketuntasan -->
        <div class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div class="flex-1">
                <p class="text-xs font-semibold text-slate-500">Ketuntasan (≥ 75)</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $teacherData['pass_rate'] }}%</p>
                <div class="w-full h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, $teacherData['pass_rate']) }}%"></div>
                </div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <!-- KPI 4: Siswa & Materi -->
        <div class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Total Siswa Diampu</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $teacherData['students_count'] }}</p>
                <p class="text-[11px] mt-1.5 text-slate-500">
                    {{ $teacherData['exams_count'] }} ujian · {{ $teacherData['materials_count'] }} materi · {{ $teacherData['blueprints_count'] }} kisi-kisi
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
        </div>
    </div>

    <!-- Main Analytics Grid -->
    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Left 7 cols: Progres Ujian & Siswa Belum Mengerjakan + Ringkasan Per Kelas + Distribusi Nilai -->
        <div class="lg:col-span-7 space-y-6">
            @if($teacherData['per_class_summary']->count() > 1)
                <!-- Ringkasan Nilai Per Kelas -->
                <div class="card-modern overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-base">Ringkasan per Kelas & Mapel</h3>
                            <p class="text-xs text-slate-500">Perbandingan jumlah siswa, rata-rata, dan ketuntasan tiap kelas.</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Kelas & Mapel</th>
                                    <th class="px-4 py-3 text-center">Siswa</th>
                                    <th class="px-4 py-3 text-center">Rata-Rata</th>
                                    <th class="px-4 py-3 text-center">Tuntas (≥75)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($teacherData['per_class_summary'] as $row)
                                    <tr class="hover:bg-slate-50 {{ $teacherData['active_assignment'] && $teacherData['active_assignment']->key === $row->key ? 'bg-blue-50/40' : '' }}">
                                        <td class="px-5 py-3">
                                            <span class="font-bold text-slate-900">{{ $row->class_name }}</span>
                                            <span class="text-slate-400 mx-1">·</span>
                                            <span class="font-semibold text-brand">{{ $row->subject_name }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $row->students_count }}</td>
                                        <td class="px-4 py-3 text-center font-extrabold {{ $row->avg_score === null ? 'text-slate-400' : ($row->avg_score >= 75 ? 'text-emerald-600' : 'text-rose-600') }}">
                                            {{ $row->avg_score ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-slate-700">
                                            {{ $row->pass_rate !== null ? $row->pass_rate.'%' : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Progres Ujian / Tugas -->
            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-base">Progres Pengerjaan Ujian & Latihan</h3>
                        <p class="text-xs text-slate-500">Pantau siapa saja siswa yang belum mengumpulkan.</p>
                    </div>
                    <a href="{{ route('lms.teacher.index', ['tab' => 'exams']) }}" class="text-xs font-bold text-brand hover:underline">Kelola Ujian →</a>
                </div>

                <div class="space-y-4">
                    @forelse($teacherData['exam_progress'] as $item)
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                                <div>
                                    <span class="text-[11px] font-bold text-brand">{{ $item->exam->subject?->name }} · {{ $item->exam->standardLink?->standard?->name }} {{ $item->exam->standardLink?->section?->name }}</span>
                                    <a href="{{ route('lms.teacher.exams.questions', $item->exam->id) }}" class="block font-bold text-sm text-slate-900 hover:text-brand transition">
                                        {{ $item->exam->title }}
                                    </a>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $item->missing_count > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $item->missing_count > 0 ? $item->missing_count.' belum mengerjakan' : '100% Selesai' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-3 text-xs text-slate-600 mb-2">
                                <div class="flex-1 h-2 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $item->completion_pct >= 80 ? 'bg-emerald-500' : ($item->completion_pct >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $item->completion_pct }}%"></div>
                                </div>
                                <span class="font-bold text-slate-700 whitespace-nowrap">{{ $item->done_count }} / {{ $item->total_students }} ({{ $item->completion_pct }}%)</span>
                            </div>

                            @if(count($item->missing_names) > 0)
                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    <span class="text-[11px] text-slate-400">Belum:</span>
                                    @foreach($item->missing_names as $mName)
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-rose-200 text-[11px] font-medium text-rose-700">{{ $mName }}</span>
                                    @endforeach
                                    @if($item->missing_count > count($item->missing_names))
                                        <a href="{{ route('lms.teacher.exams.questions', $item->exam->id) }}" class="text-[11px] font-bold text-brand hover:underline">
                                            +{{ $item->missing_count - count($item->missing_names) }} lainnya
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-8 text-sm text-slate-400">
                            Belum ada ujian/latihan yang dipublikasikan untuk kelas ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Distribusi Nilai Visual -->
            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-base">Distribusi Predikat Nilai</h3>
                        <p class="text-xs text-slate-500">Sebaran nilai siswa berdasarkan rentang predikat.</p>
                    </div>
                    <a href="{{ route('lms.teacher.index', ['tab' => 'grades']) }}" class="text-xs font-bold text-brand hover:underline">Buka Buku Nilai →</a>
                </div>
                @php
                    $distMeta = [
                        'A' => ['Sangat Baik (90–100)', 'bg-emerald-500', 'text-emerald-700 bg-emerald-50'],
                        'B' => ['Baik (80–89)', 'bg-blue-500', 'text-blue-700 bg-blue-50'],
                        'C' => ['Cukup (70–79)', 'bg-amber-500', 'text-amber-700 bg-amber-50'],
                        'D' => ['Perlu Bimbingan (<70)', 'bg-rose-500', 'text-rose-700 bg-rose-50'],
                    ];
                @endphp
                <div class="space-y-3">
                    @foreach($distMeta as $gradeKey => [$label, $barCls, $badgeCls])
                        @php
                            $val = $teacherData['distribution'][$gradeKey] ?? 0;
                            $pct = round(($val / $teacherData['max_dist']) * 100);
                        @endphp
                        <div class="flex items-center gap-3 text-xs">
                            <span class="w-8 h-7 rounded-lg font-extrabold flex items-center justify-center {{ $badgeCls }}">{{ $gradeKey }}</span>
                            <div class="flex-1">
                                <div class="flex justify-between mb-1">
                                    <span class="font-semibold text-slate-700">{{ $label }}</span>
                                    <span class="font-bold text-slate-900">{{ $val }} nilai</span>
                                </div>
                                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $barCls }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right 5 cols: Siswa Terbaik (Top 5) + Siswa Remedial -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Top 5 Siswa Terbaik -->
            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-base">Siswa Terbaik (Top 5)</h3>
                        <p class="text-xs text-slate-500">Berdasarkan rata-rata nilai tertinggi.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Leaderboard</span>
                </div>
                <div class="space-y-2.5">
                    @forelse($teacherData['top_students'] as $idx => $stu)
                        @php
                            $rankCls = match($idx) {
                                0 => 'bg-amber-400 text-white',
                                1 => 'bg-slate-300 text-slate-800',
                                2 => 'bg-amber-700/80 text-white',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/70">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-7 h-7 rounded-lg font-extrabold text-xs flex items-center justify-center flex-shrink-0 {{ $rankCls }}">
                                    {{ $idx + 1 }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-slate-900 truncate">{{ $stu->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $stu->class_name }} · {{ $stu->grades_count }} nilai</p>
                                </div>
                            </div>
                            <span class="text-base font-extrabold text-emerald-600 whitespace-nowrap">{{ $stu->avg_score }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 py-4 text-center">Belum ada data nilai siswa.</p>
                    @endforelse
                </div>
            </div>

            <!-- Siswa Perlu Perhatian / Remedial -->
            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-base">Perlu Perhatian (Rata-rata &lt; 75)</h3>
                        <p class="text-xs text-slate-500">Siswa yang membutuhkan bimbingan / remedial.</p>
                    </div>
                </div>
                <div class="space-y-2.5">
                    @forelse($teacherData['remedial_students'] as $stu)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-rose-100 bg-rose-50/40">
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-slate-900 truncate">{{ $stu->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $stu->class_name }} · {{ $stu->grades_count }} nilai</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-700 font-extrabold text-sm">{{ $stu->avg_score }}</span>
                        </div>
                    @empty
                        <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-4 text-xs font-semibold text-emerald-700 text-center">
                            Tidak ada siswa di bawah KKM saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

{{-- ==================== 2. DASHBOARD ADMIN SEKOLAH ==================== --}}
@elseif($isAdmin && $adminData)
    <!-- Hero Header -->
    <div class="rounded-3xl bg-brand-dark text-white p-6 lg:p-7 mb-6 relative overflow-hidden shadow-lg">
        <div class="absolute right-0 top-0 w-80 h-80 bg-brand opacity-25 rounded-full blur-3xl -mr-20 -mt-20"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-semibold text-slate-200 mb-2.5">
                    <span>{{ $schoolTitle }}</span>
                    @if($activeYear)
                        <span class="opacity-50">•</span>
                        <span class="text-white font-bold">Tahun Ajaran Aktif: {{ $activeYear->name }}</span>
                    @endif
                </div>
                <h2 class="text-2xl lg:text-3xl font-extrabold tracking-tight">
                    {{ __('portal.welcome_back') }}, {{ $user->userprofile?->firstname ?? $user->name }}!
                </h2>
                <p class="text-sm text-slate-300 mt-1">
                    Ringkasan operasional sekolah, sebaran kelas, dan performa akademik siswa.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('lms.admin.master', ['tab' => 'students']) }}" class="px-4 py-2.5 rounded-xl bg-brand text-white text-xs font-bold shadow hover:opacity-95 transition">
                    Kelola Master Data
                </a>
                <a href="{{ route('lms.settings.edit') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/15 transition">
                    Branding Sekolah
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Modern Admin KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('lms.admin.master', ['tab' => 'teachers']) }}" class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Total Guru</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $adminData['teachers_total'] }}</p>
                <p class="text-[11px] text-emerald-600 font-semibold mt-1.5">{{ $adminData['teachers_active'] }} aktif mengajar</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
        </a>

        <a href="{{ route('lms.admin.master', ['tab' => 'students']) }}" class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Total Siswa</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $adminData['students_total'] }}</p>
                <p class="text-[11px] text-slate-500 mt-1.5">
                    L: <strong class="text-blue-600">{{ $adminData['students_male'] }}</strong> · P: <strong class="text-pink-600">{{ $adminData['students_female'] }}</strong>
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
        </a>

        <a href="{{ route('lms.admin.master', ['tab' => 'classes']) }}" class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Total Kelas</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $adminData['classes_count'] }}</p>
                <p class="text-[11px] text-slate-500 mt-1.5">{{ $adminData['subjects_count'] }} mapel · {{ $adminData['assignments_count'] }} penugasan</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </div>
        </a>

        <a href="{{ route('lms.teacher.homeroom') }}" class="card-modern card-modern-hover p-5 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Rata-Rata Nilai Keseluruhan</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $adminData['avg_school_score'] }}</p>
                <p class="text-[11px] text-slate-500 mt-1.5">{{ $adminData['exams_count'] }} ujian · {{ $adminData['materials_count'] }} materi aktif</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </a>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Ringkasan Siswa & Rata-Rata Nilai per Kelas -->
        <div class="lg:col-span-7 card-modern overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-slate-900 text-base">Ringkasan Siswa & Rata-Rata Nilai per Kelas</h3>
                    <p class="text-xs text-slate-500">Data dikelompokkan per kelas untuk memantau jumlah siswa dan performa akademik tiap kelas.</p>
                </div>
                <a href="{{ route('lms.admin.master', ['tab' => 'classes']) }}" class="text-xs font-bold text-brand hover:underline whitespace-nowrap">Kelola Kelas →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kelas & Wali Kelas</th>
                            <th class="px-4 py-3 text-center">Jumlah Siswa</th>
                            <th class="px-4 py-3 text-center">Rata-Rata Nilai</th>
                            <th class="px-4 py-3 text-center">Tuntas (≥75)</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($adminData['class_breakdown'] as $cls)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 text-sm">{{ $cls->name }}</div>
                                    <div class="text-[11px] text-slate-400">Wali: {{ $cls->homeroom }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <a href="{{ route('lms.admin.master', ['tab' => 'students', 'class_id' => $cls->id]) }}" class="px-2.5 py-1 rounded-full font-bold bg-blue-50 text-brand hover:underline">
                                        {{ $cls->students_count }} siswa
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-center font-extrabold text-sm {{ $cls->avg_score === null ? 'text-slate-400' : ($cls->avg_score >= 75 ? 'text-emerald-600' : 'text-rose-600') }}">
                                    {{ $cls->avg_score ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-slate-700">
                                    {{ $cls->pass_rate !== null ? $cls->pass_rate.'%' : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('lms.teacher.homeroom', ['class_id' => $cls->id]) }}" class="font-semibold text-brand hover:underline">Rekap Nilai</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada kelas terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top 5 Siswa Sekolah + Quick Actions -->
        <div class="lg:col-span-5 space-y-6">
            <div class="card-modern p-6">
                <h3 class="font-extrabold text-slate-900 text-base mb-1">Top 5 Siswa Sekolah</h3>
                <p class="text-xs text-slate-500 mb-4">Rata-rata nilai tertinggi di seluruh kelas.</p>
                <div class="space-y-2.5">
                    @forelse($adminData['top_students'] as $idx => $stu)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/70">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-6 h-6 rounded-lg font-extrabold text-xs flex items-center justify-center {{ $idx === 0 ? 'bg-amber-400 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $idx + 1 }}</span>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-slate-900 truncate">{{ $stu->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $stu->class_name }}</p>
                                </div>
                            </div>
                            <span class="font-extrabold text-emerald-600 text-sm">{{ $stu->avg_score }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-4">Belum ada data nilai siswa.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-modern p-5">
                <h3 class="font-extrabold text-slate-900 text-sm mb-3">Pintasan Cepat</h3>
                <div class="grid grid-cols-2 gap-2.5 text-xs font-semibold">
                    <a href="{{ route('lms.admin.master', ['tab' => 'students']) }}" class="p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 text-slate-700 transition">Data Siswa &amp; CSV</a>
                    <a href="{{ route('lms.admin.master', ['tab' => 'teachers']) }}" class="p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 text-slate-700 transition">Data Guru</a>
                    <a href="{{ route('lms.admin.announcements.index') }}" class="p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 text-slate-700 transition">Pengumuman Sekolah</a>
                    <a href="{{ route('lms.teacher.homeroom') }}" class="p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 text-slate-700 transition">Rekap Nilai Kelas</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Monitoring Aktivitas Guru -->
    <div class="mt-6 card-modern overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base">Monitoring Aktivitas Guru</h3>
                <p class="text-xs text-slate-500">Ringkasan kontribusi tiap guru dalam mengunggah materi, tugas, ujian, dan input nilai.</p>
            </div>
            <a href="{{ route('lms.admin.master', ['tab' => 'teachers']) }}" class="text-xs font-bold text-brand hover:underline">Kelola Guru →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Guru</th>
                        <th class="px-4 py-3 text-center">Kelas/Mapel</th>
                        <th class="px-4 py-3 text-center">Materi</th>
                        <th class="px-4 py-3 text-center">Tugas</th>
                        <th class="px-4 py-3 text-center">Ujian CBT</th>
                        <th class="px-4 py-3 text-center">Nilai Diinput</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($adminData['teacher_activity'] as $ta)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-bold text-slate-900">{{ $ta->name }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $ta->assignments_count }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $ta->materials_count }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $ta->tasks_count }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $ta->exams_count }}</td>
                            <td class="px-4 py-3 text-center font-extrabold text-brand">{{ $ta->grades_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada data guru.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- ==================== 3. DASHBOARD SISWA ==================== --}}
@elseif($studentData)
    @php $sl = $studentData['standard_link']; @endphp

    <!-- Hero Banner -->
    <div class="rounded-3xl bg-brand-dark text-white p-6 lg:p-7 mb-6 relative overflow-hidden shadow-lg">
        <div class="absolute right-0 top-0 w-80 h-80 bg-brand opacity-25 rounded-full blur-3xl -mr-20 -mt-20"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-semibold text-slate-200 mb-2.5">
                    <span>{{ $schoolTitle }}</span>
                    @if($sl)
                        <span class="opacity-50">•</span>
                        <span class="text-white font-bold">{{ __('portal.my_class') }}: {{ $sl->standard?->name }} {{ $sl->section?->name }}</span>
                    @endif
                </div>
                <h2 class="text-2xl lg:text-3xl font-extrabold tracking-tight">
                    {{ __('portal.welcome_back') }}, {{ $user->userprofile?->firstname ?? $user->name }}!
                </h2>
                @if($sl && $sl->teacher)
                    <p class="text-sm text-slate-300 mt-1">
                        {{ __('portal.homeroom_teacher') }}: <strong class="text-white">{{ trim(($sl->teacher->userprofile?->firstname ?? $sl->teacher->name).' '.($sl->teacher->userprofile?->lastname ?? '')) }}</strong>
                    </p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('lms.exams.index') }}" class="px-4 py-2.5 rounded-xl bg-brand text-white text-xs font-bold shadow hover:opacity-95 transition">
                    {{ __('portal.exams') }}
                    @if($studentData['pending_exams_count'] > 0)
                        <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-white/25 text-[10px]">{{ $studentData['pending_exams_count'] }}</span>
                    @endif
                </a>
                <a href="{{ route('lms.materials.index') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/15 transition">
                    {{ __('portal.materials') }}
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Student KPI Cards -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('lms.grades.index') }}" class="card-modern card-modern-hover p-5">
            <p class="text-xs font-semibold text-slate-500">{{ __('portal.average_score') }}</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $studentData['average_score'] }}</p>
            <p class="text-[11px] font-semibold text-brand mt-1.5">{{ __('portal.grades') }} →</p>
        </a>
        <a href="{{ route('lms.exams.index') }}" class="card-modern card-modern-hover p-5">
            <p class="text-xs font-semibold text-slate-500">Ujian Belum Dikerjakan</p>
            <p class="text-3xl font-extrabold mt-2 {{ $studentData['pending_exams_count'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ $studentData['pending_exams_count'] }}
            </p>
            <p class="text-[11px] text-slate-500 mt-1.5">{{ $studentData['completed_exams_count'] }} sudah selesai</p>
        </a>
        <a href="{{ route('lms.materials.index') }}" class="card-modern card-modern-hover p-5">
            <p class="text-xs font-semibold text-slate-500">{{ __('portal.total_materials') }}</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $studentData['materials_count'] }}</p>
            <p class="text-[11px] font-semibold text-brand mt-1.5">{{ __('portal.materials') }} →</p>
        </a>
        <a href="{{ route('lms.blueprints.index') }}" class="card-modern card-modern-hover p-5">
            <p class="text-xs font-semibold text-slate-500">{{ __('portal.total_blueprints') }}</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $studentData['blueprints_count'] }}</p>
            <p class="text-[11px] font-semibold text-brand mt-1.5">{{ __('portal.blueprints') }} →</p>
        </a>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Left 7 cols: Ujian Menunggu + Materi Terbaru -->
        <div class="lg:col-span-7 space-y-6">
            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-extrabold text-slate-900 text-base">Ujian & Latihan Menunggu Dikerjakan</h3>
                    <a href="{{ route('lms.exams.index') }}" class="text-xs font-bold text-brand hover:underline">Lihat semua</a>
                </div>
                <div class="space-y-3">
                    @forelse($studentData['pending_exams'] as $ex)
                        <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl border border-slate-200/80 bg-slate-50/70">
                            <div>
                                <span class="text-[11px] font-bold text-brand">{{ $ex->subject?->name }}</span>
                                <p class="font-bold text-sm text-slate-900">{{ $ex->title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $ex->questions_count }} soal · {{ $ex->duration_minutes }} {{ __('portal.minutes') }} · KKM {{ $ex->passing_score }}</p>
                            </div>
                            <a href="{{ route('lms.exams.show', $ex->id) }}" class="px-3.5 py-2 rounded-xl btn-brand text-xs font-bold shadow-xs">
                                Kerjakan →
                            </a>
                        </div>
                    @empty
                        <div class="rounded-xl bg-emerald-50 border border-emerald-100 p-4 text-xs font-semibold text-emerald-700 text-center">
                            Semua ujian / latihan saat ini sudah Anda kerjakan!
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-extrabold text-slate-900 text-base">{{ __('portal.materials') }} Terbaru</h3>
                    <a href="{{ route('lms.materials.index') }}" class="text-xs font-bold text-brand hover:underline">Lihat semua</a>
                </div>
                <div class="space-y-3">
                    @forelse($studentData['recent_materials'] as $m)
                        <a href="{{ route('lms.materials.show', $m->id) }}" class="block p-3.5 rounded-xl border border-slate-100 bg-slate-50/70 hover:bg-blue-50/40 hover:border-blue-200 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-brand">{{ $m->subject?->name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $m->published_at?->diffForHumans() }}</span>
                            </div>
                            <p class="font-bold text-sm text-slate-900 mt-1">{{ $m->title }}</p>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400">{{ __('portal.no_data') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right 5 cols: Performa per Mapel + Kisi-Kisi -->
        <div class="lg:col-span-5 space-y-6">
            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-extrabold text-slate-900 text-base">Performa per Mata Pelajaran</h3>
                    <a href="{{ route('lms.grades.index') }}" class="text-xs font-bold text-brand hover:underline">Detail</a>
                </div>
                <div class="space-y-3">
                    @forelse($studentData['subject_averages'] as $sa)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-slate-800">{{ $sa->subject_name }}</span>
                                <span class="font-extrabold {{ $sa->avg >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $sa->avg }}</span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $sa->avg >= 75 ? 'bg-emerald-500' : 'bg-rose-500' }}" style="width: {{ min(100, $sa->avg) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-4">Belum ada nilai yang masuk.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-modern p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-extrabold text-slate-900 text-base">{{ __('portal.blueprints') }}</h3>
                    <a href="{{ route('lms.blueprints.index') }}" class="text-xs font-bold text-brand hover:underline">Lihat semua</a>
                </div>
                <div class="space-y-2.5">
                    @forelse($studentData['recent_blueprints'] as $bp)
                        <a href="{{ route('lms.blueprints.show', $bp->id) }}" class="block p-3 rounded-xl border border-slate-100 bg-slate-50/70 hover:border-blue-200 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-brand">{{ $bp->subject?->name }}</span>
                                <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ str_replace('_', ' ', $bp->exam_category) }}</span>
                            </div>
                            <p class="font-bold text-sm text-slate-900 mt-1">{{ $bp->title }}</p>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400">{{ __('portal.no_data') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
