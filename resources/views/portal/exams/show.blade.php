@extends('portal.layouts.app')

@section('title', $exam->title)
@section('header', __('portal.exams'))

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.exams.index') }}" class="text-sm font-semibold text-brand hover:underline">← {{ __('portal.back') }}</a>
</div>

<div class="bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm mb-6">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $exam->subject?->name }}</span>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
            {{ $exam->standardLink?->standard?->name }} {{ $exam->standardLink?->section?->name }}
        </span>
    </div>

    <h1 class="text-2xl lg:text-3xl font-extrabold text-slate-900 mb-3">{{ $exam->title }}</h1>

    @if($exam->instructions)
        <p class="text-sm text-slate-600 bg-slate-50 border border-slate-200 rounded-2xl p-4 mb-6">{{ $exam->instructions }}</p>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6 text-center">
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-xs text-slate-500">Jumlah Soal</p>
            <p class="text-xl font-extrabold text-slate-900 mt-1">{{ $exam->questions_count }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-xs text-slate-500">{{ __('portal.duration') }}</p>
            <p class="text-xl font-extrabold text-slate-900 mt-1">{{ $exam->duration_minutes }} {{ __('portal.minutes') }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-xs text-slate-500">{{ __('portal.passing_grade') }}</p>
            <p class="text-xl font-extrabold text-slate-900 mt-1">{{ $exam->passing_score }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <p class="text-xs text-slate-500">{{ __('portal.attempts') }}</p>
            <p class="text-xl font-extrabold text-slate-900 mt-1">{{ $attempts->count() }} / {{ $exam->max_attempts }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        @if($activeAttempt)
            <a href="{{ route('lms.attempts.take', $activeAttempt->id) }}" class="px-6 py-3 rounded-xl bg-amber-500 text-white font-bold text-sm shadow">
                ▶ {{ __('portal.continue_exam') }}
            </a>
        @elseif($attempts->count() < $exam->max_attempts)
            <form method="POST" action="{{ route('lms.exams.start', $exam->id) }}">
                @csrf
                <button type="submit" class="px-6 py-3 rounded-xl btn-brand font-bold text-sm shadow">
                    🚀 {{ __('portal.start_exam') }}
                </button>
            </form>
        @else
            <span class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-sm font-semibold">{{ __('portal.max_attempts_reached') }}</span>
        @endif

        @if($exam->blueprint)
            <a href="{{ route('lms.blueprints.show', $exam->blueprint->id) }}" class="px-5 py-3 rounded-xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50">
                🧭 {{ __('portal.view_blueprint') }}
            </a>
        @endif
    </div>
</div>

@if($attempts->count() > 0)
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h3 class="font-bold text-slate-900 mb-4">Riwayat Percobaan</h3>
        <div class="space-y-3">
            @foreach($attempts as $att)
                @php
                    $statusLabel = match ($att->status) {
                        'in_progress' => 'Sedang Dikerjakan',
                        'submitted' => 'Menunggu Koreksi Guru',
                        default => 'Selesai Dinilai',
                    };
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <p class="font-bold text-sm text-slate-900">Percobaan #{{ $att->attempt_number }}</p>
                        <p class="text-xs text-slate-500">{{ $att->started_at?->format('d M Y H:i') }} · {{ $statusLabel }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($att->status !== 'in_progress')
                            <span class="text-lg font-extrabold {{ $att->status === 'submitted' ? 'text-amber-600' : ($att->score >= $exam->passing_score ? 'text-emerald-600' : 'text-rose-600') }}">{{ $att->score }}</span>
                            <a href="{{ route('lms.attempts.result', $att->id) }}" class="px-3.5 py-2 rounded-lg btn-brand text-xs font-bold">
                                Lihat Hasil &amp; Jawaban
                            </a>
                        @else
                            <a href="{{ route('lms.attempts.take', $att->id) }}" class="px-3.5 py-2 rounded-lg bg-amber-500 text-white text-xs font-bold">
                                {{ __('portal.continue_exam') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
