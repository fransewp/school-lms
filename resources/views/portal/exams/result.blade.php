@extends('portal.layouts.app')

@section('title', __('portal.view_result').' — '.$attempt->exam->title)
@section('header', __('portal.view_result'))

@section('content')
<div class="mb-4 flex items-center justify-between">
    <a href="{{ route('lms.exams.show', $attempt->exam->id) }}" class="text-sm font-semibold text-brand hover:underline">← {{ __('portal.back') }}</a>
    <a href="{{ route('lms.grades.index') }}" class="text-sm font-semibold text-brand hover:underline">📊 {{ __('portal.grades') }} →</a>
</div>

@php
    $hasPendingEssay = $attempt->status === 'submitted'
        && $attempt->exam->questions->contains(fn ($q) => $q->question_type === 'essay');
    $passed = ! $hasPendingEssay && $attempt->score >= $attempt->exam->passing_score;
@endphp

<div class="bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm mb-6 text-center">
    @if($hasPendingEssay)
        <span class="inline-block px-3.5 py-1 rounded-full text-xs font-bold mb-3 bg-amber-100 text-amber-800">
            ⏳ Menunggu Koreksi Guru (Ada Soal Essay)
        </span>
    @else
        <span class="inline-block px-3.5 py-1 rounded-full text-xs font-bold mb-3 {{ $passed ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
            {{ $passed ? '🎉 '.__('portal.passed') : '📌 '.__('portal.not_passed') }}
        </span>
    @endif

    <h1 class="text-2xl font-extrabold text-slate-900">{{ $attempt->exam->title }}</h1>
    <p class="text-sm text-slate-500 mt-1">{{ $attempt->exam->subject?->name }} · Percobaan #{{ $attempt->attempt_number }}</p>

    <div class="my-6 inline-flex items-baseline gap-2">
        <span class="text-6xl font-extrabold {{ $hasPendingEssay ? 'text-amber-600' : ($passed ? 'text-emerald-600' : 'text-rose-600') }}">{{ $attempt->score }}</span>
        <span class="text-lg font-bold text-slate-400">/ 100</span>
    </div>

    @if($hasPendingEssay)
        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-4 py-2.5 max-w-lg mx-auto mb-3">
            Skor di atas masih <strong>sementara</strong> (hanya dari Pilihan Ganda). Nilai akhir akan otomatis diperbarui setelah guru mengoreksi jawaban Essay Anda.
        </p>
    @endif

    <p class="text-xs text-slate-500">
        Poin diperoleh: <strong>{{ $attempt->earned_points }}</strong> / {{ $attempt->total_points }} · {{ __('portal.passing_grade') }}: {{ $attempt->exam->passing_score }}
    </p>
</div>

@if(! ($canViewAnswers ?? true))
    <div class="bg-white rounded-2xl border border-blue-200 p-6 text-center space-y-2">
        <p class="font-extrabold text-slate-900 text-base">🔒 Kunci Jawaban &amp; Pembahasan Disembunyikan Sementara</p>
        <p class="text-xs text-slate-500 max-w-lg mx-auto">
            Guru menyembunyikan rincian kunci jawaban dan pembahasan agar ujian tetap adil bagi teman-teman yang belum selesai mengerjakan. Jawaban Anda sudah tersimpan dengan aman.
        </p>
    </div>
@else
<div class="space-y-4">
    @foreach($attempt->exam->questions as $idx => $q)
        @php
            $ans = $answersByQuestion->get($q->id);
            $correctOpt = $q->options->firstWhere('is_correct', true);
            $isEssay = $q->question_type === 'essay';
            $isEssayPending = $isEssay && $attempt->status === 'submitted';

            if ($isEssayPending) {
                $cardBorder = 'border-amber-200';
                $badgeCls = 'bg-amber-100 text-amber-800';
                $badgeText = 'Menunggu Koreksi Guru';
            } elseif ($isEssay) {
                $awarded = (float) ($ans?->points_awarded ?? 0);
                $maxPts = (float) $q->points;
                $cardBorder = $awarded >= ($maxPts * 0.6) ? 'border-emerald-200' : ($awarded > 0 ? 'border-amber-200' : 'border-rose-200');
                $badgeCls = $awarded >= ($maxPts * 0.6) ? 'bg-emerald-100 text-emerald-700' : ($awarded > 0 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700');
                $badgeText = 'Skor Essay: '.$awarded.' / '.$maxPts;
            } else {
                $cardBorder = $ans?->is_correct ? 'border-emerald-200' : 'border-rose-200';
                $badgeCls = $ans?->is_correct ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700';
                $badgeText = $ans?->is_correct ? 'Benar (+'.$ans->points_awarded.')' : 'Salah (0)';
            }
        @endphp
        <div class="bg-white rounded-2xl border p-6 {{ $cardBorder }}">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-sm text-slate-900 whitespace-pre-line math-content">{{ $idx + 1 }}. {{ $q->question_text }}</p>
                    @if($q->image_path)
                        <img src="{{ route('lms.questions.image', $q->id) }}" alt="Gambar Soal" class="mt-2.5 max-h-56 rounded-xl border border-slate-200 object-contain bg-white p-1">
                    @endif
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold flex-shrink-0 {{ $badgeCls }}">
                    {{ $badgeText }}
                </span>
            </div>

            @if($q->question_type === 'multiple_choice')
                <div class="text-sm space-y-1.5 mb-3 math-content">
                    <p>
                        <span class="text-slate-500">{{ __('portal.your_answer') }}:</span>
                        <strong class="{{ $ans?->is_correct ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $ans?->selectedOption ? $ans->selectedOption->label.'. '.$ans->selectedOption->option_text : '(Tidak dijawab)' }}
                        </strong>
                    </p>
                    @if($correctOpt)
                        <p>
                            <span class="text-slate-500">{{ __('portal.correct_answer') }}:</span>
                            <strong class="text-emerald-700">{{ $correctOpt->label }}. {{ $correctOpt->option_text }}</strong>
                        </p>
                    @endif
                </div>
            @else
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-sm text-slate-700 mb-3 whitespace-pre-line">
                    <span class="text-xs font-bold uppercase text-slate-400 block mb-1">{{ __('portal.your_answer') }}</span>
                    {{ $ans?->essay_answer ?: '(Tidak dijawab)' }}
                </div>
                @if($ans?->teacher_feedback)
                    <div class="rounded-xl bg-blue-50 border border-blue-200 p-3 text-xs text-blue-800 mb-3">
                        <strong>💬 Catatan Guru:</strong> {{ $ans->teacher_feedback }}
                    </div>
                @endif
            @endif

            @if($q->explanation)
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs text-slate-700 math-content">
                    <strong class="text-slate-900">💡 {{ __('portal.explanation') }}:</strong> {{ $q->explanation }}
                </div>
            @endif
        </div>
    @endforeach
</div>
@endif
@endsection
