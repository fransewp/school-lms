@extends('portal.layouts.app')

@section('title', __('portal.grades'))
@section('header', __('portal.grades'))

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold text-slate-500">{{ __('portal.average_score') }}</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $summary['average'] }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold text-slate-500">Nilai Tertinggi</p>
        <p class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $summary['highest'] }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold text-slate-500">{{ __('portal.passed') }} (≥ 75)</p>
        <p class="text-3xl font-extrabold text-brand mt-1">{{ $summary['passed_count'] }} / {{ $summary['total_count'] }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200">
        <p class="text-xs font-semibold text-slate-500">Total Penilaian</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $summary['total_count'] }}</p>
    </div>
</div>

<form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 flex flex-wrap items-center gap-3">
    <select name="subject_id" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
        <option value="">{{ __('portal.all_subjects') }}</option>
        @foreach($subjects as $sub)
            <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
        @endforeach
    </select>
    <select name="category" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
        <option value="">Semua Kategori</option>
        @foreach(['latihan', 'tugas', 'ulangan_harian', 'uts', 'uas', 'praktik'] as $cat)
            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-4 py-2 rounded-xl btn-brand text-sm font-semibold">{{ __('portal.filter') }}</button>
</form>

@if($isStudent && $gradesBySubject->count() > 0)
    <div class="grid md:grid-cols-2 gap-5 mb-6">
        @foreach($gradesBySubject as $grp)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3 pb-3 mb-3 border-b border-slate-100">
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900">{{ $grp->subject_name }}</h3>
                        <p class="text-xs text-slate-500">{{ $grp->items->count() }} komponen penilaian</p>
                    </div>
                    <div class="text-right">
                        <span class="text-2xl font-extrabold {{ $grp->average >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $grp->average }}</span>
                        <span class="ml-1 px-2 py-0.5 rounded-md bg-slate-100 text-xs font-bold text-slate-700">{{ $grp->predicate }}</span>
                    </div>
                </div>
                <div class="space-y-2">
                    @foreach($grp->items as $item)
                        <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-50">
                            <div>
                                <span class="font-bold text-slate-800">{{ $item->gradeCategory?->name ?: ucfirst(str_replace('_', ' ', $item->category)) }}</span>
                                <span class="text-slate-500"> · {{ $item->title }}</span>
                            </div>
                            <span class="font-extrabold {{ $item->score >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $item->score }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                <tr>
                    @if(!$isStudent)
                        <th class="px-5 py-3.5">Siswa</th>
                    @endif
                    <th class="px-5 py-3.5">{{ __('portal.subject') }}</th>
                    <th class="px-5 py-3.5">Judul Penilaian</th>
                    <th class="px-5 py-3.5">{{ __('portal.category') }}</th>
                    <th class="px-5 py-3.5 text-center">{{ __('portal.score') }}</th>
                    <th class="px-5 py-3.5 text-center">{{ __('portal.predicate') }}</th>
                    <th class="px-5 py-3.5 text-center">{{ __('portal.status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($grades as $grade)
                    <tr class="hover:bg-slate-50/70">
                        @if(!$isStudent)
                            <td class="px-5 py-3.5 font-semibold text-slate-800">
                                {{ trim(($grade->student?->userprofile?->firstname ?? $grade->student?->name).' '.($grade->student?->userprofile?->lastname ?? '')) }}
                            </td>
                        @endif
                        <td class="px-5 py-3.5 font-semibold text-brand">{{ $grade->subject?->name }}</td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-slate-900">{{ $grade->title }}</p>
                            @if($grade->notes)
                                <p class="text-xs text-slate-500">{{ $grade->notes }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ ucfirst(str_replace('_', ' ', $grade->category)) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-center font-extrabold text-base {{ $grade->score >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $grade->score }}
                        </td>
                        <td class="px-5 py-3.5 text-center font-bold">{{ $grade->predicate }}</td>
                        <td class="px-5 py-3.5 text-center">
                            @if($grade->score >= 75)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">{{ __('portal.passed') }}</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700">{{ __('portal.not_passed') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400">{{ __('portal.no_data') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($grades->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $grades->links('pagination::tailwind') }}</div>
    @endif
</div>
@endsection
