@extends('portal.layouts.app')

@section('title', __('portal.exams'))
@section('header', __('portal.exams'))

@section('content')
<form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 flex flex-wrap items-center gap-3">
    <select name="subject_id" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
        <option value="">{{ __('portal.all_subjects') }}</option>
        @foreach($subjects as $sub)
            <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-4 py-2 rounded-xl btn-brand text-sm font-semibold">{{ __('portal.filter') }}</button>
</form>

<div class="grid md:grid-cols-2 gap-5">
    @forelse($exams as $exam)
        @php
            $myAttempts = $exam->attempts;
            $finishedAttempts = $myAttempts->whereIn('status', ['submitted', 'graded'])->sortByDesc('id');
            $latestFinished = $finishedAttempts->first();
            $bestGradedScore = $myAttempts->where('status', 'graded')->max('score');
            $hasPendingEssay = $latestFinished && $latestFinished->status === 'submitted';
            $inProgress = $myAttempts->firstWhere('status', 'in_progress');
            $canRetry = ! $inProgress && $exam->isAvailableNow() && $myAttempts->count() < $exam->max_attempts;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between hover:shadow-md transition">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $exam->subject?->name }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                        {{ $exam->duration_minutes }} {{ __('portal.minutes') }}
                    </span>
                </div>
                <h3 class="font-extrabold text-lg text-slate-900 mb-2">{{ $exam->title }}</h3>
                <p class="text-xs text-slate-500 mb-4">
                    {{ $exam->questions_count }} soal · {{ __('portal.passing_grade') }}: {{ $exam->passing_score }} · Percobaan: {{ $myAttempts->count() }}/{{ $exam->max_attempts }}
                </p>

                @if($hasPendingEssay)
                    <div class="mb-4 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-800">
                        Status: <strong>Menunggu Koreksi Guru</strong> (Skor sementara: {{ $latestFinished->score }})
                    </div>
                @elseif($bestGradedScore !== null)
                    <div class="mb-4 px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                        Nilai Terbaik Anda: <strong>{{ $bestGradedScore }}</strong>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if($inProgress)
                    <a href="{{ route('lms.attempts.take', $inProgress->id) }}" class="flex-1 text-center py-2.5 rounded-xl bg-amber-500 text-white text-xs font-bold">
                        {{ __('portal.continue_exam') }}
                    </a>
                @elseif($latestFinished)
                    <a href="{{ route('lms.attempts.result', $latestFinished->id) }}" class="flex-1 text-center py-2.5 rounded-xl btn-brand text-xs font-bold">
                        Lihat Hasil &amp; Jawaban
                    </a>
                    @if($canRetry)
                        <a href="{{ route('lms.exams.show', $exam->id) }}" class="px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold">
                            Coba Lagi
                        </a>
                    @endif
                @else
                    <a href="{{ route('lms.exams.show', $exam->id) }}" class="flex-1 text-center py-2.5 rounded-xl btn-brand text-xs font-bold">
                        {{ __('portal.start_exam') }}
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
            {{ __('portal.no_data') }}
        </div>
    @endforelse
</div>
@if($exams->hasPages())
    <div class="mt-6">{{ $exams->links('pagination::tailwind') }}</div>
@endif
@endsection
