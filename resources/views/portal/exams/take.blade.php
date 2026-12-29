@extends('portal.layouts.app')

@section('title', $attempt->exam->title)
@section('header', $attempt->exam->title)

@section('content')
<div class="sticky top-16 z-10 bg-white/95 backdrop-blur rounded-2xl border border-slate-200 p-4 mb-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-xs text-slate-500">{{ $attempt->exam->subject?->name }} · Percobaan #{{ $attempt->attempt_number }}</p>
        <p id="save-indicator" class="text-xs font-semibold text-emerald-600 mt-0.5">● {{ __('portal.autosaved') }}</p>
    </div>
    <div class="flex items-center gap-4">
        <div class="text-right">
            <p class="text-[11px] uppercase font-bold text-slate-400">{{ __('portal.time_remaining') }}</p>
            <p id="exam-timer" class="text-xl font-extrabold font-mono text-rose-600">--:--</p>
        </div>
        <button type="button" onclick="confirmSubmit()" class="px-5 py-2.5 rounded-xl btn-brand text-xs font-bold shadow">
            {{ __('portal.submit_exam') }}
        </button>
    </div>
</div>

<!-- Navigasi Kotak Nomor Soal (Ramah HP & Desktop) -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5">
    <p class="text-xs font-bold text-slate-500 uppercase mb-2.5">Navigasi Nomor Soal (Hijau = Sudah Dijawab)</p>
    <div class="flex flex-wrap gap-2">
        @foreach($questions as $index => $qNav)
            @php
                $navSaved = $savedAnswers->get($qNav->id);
                $isAnswered = $navSaved && ($navSaved->selected_option_id || trim((string) $navSaved->essay_answer) !== '');
            @endphp
            <a href="#question-{{ $qNav->id }}"
               id="nav-q-{{ $qNav->id }}"
               class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold border transition {{ $isAnswered ? 'bg-emerald-500 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-blue-400' }}">
                {{ $index + 1 }}
            </a>
        @endforeach
    </div>
</div>

<form id="exam-form" method="POST" action="{{ route('lms.attempts.submit', $attempt->id) }}" class="space-y-5">
    @csrf
    @foreach($questions as $index => $question)
        @php
            $saved = $savedAnswers->get($question->id);
        @endphp
        <div id="question-{{ $question->id }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm scroll-mt-36">
            <div class="flex items-start justify-between gap-4 mb-4">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-brand text-white font-bold text-sm flex-shrink-0">
                    {{ $index + 1 }}
                </span>
                <div class="flex-1">
                    <p class="text-base font-semibold text-slate-900 leading-relaxed whitespace-pre-line math-content">{{ $question->question_text }}</p>
                    @if($question->image_path)
                        <img src="{{ route('lms.questions.image', $question->id) }}" alt="Gambar Soal" class="mt-3 max-h-72 rounded-xl border border-slate-200 object-contain bg-white p-1">
                    @endif
                </div>
                <span class="text-xs font-semibold text-slate-400 flex-shrink-0">{{ $question->points }} poin</span>
            </div>

            @if($question->question_type === 'multiple_choice')
                <div class="space-y-2.5 pl-0 lg:pl-11">
                    @foreach($question->options as $optIdx => $opt)
                        @php $displayLabel = $attempt->exam->shuffle_options ? chr(65 + $optIdx) : $opt->label; @endphp
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 cursor-pointer transition">
                            <input type="radio"
                                   name="answers[{{ $question->id }}]"
                                   value="{{ $opt->id }}"
                                   data-question-id="{{ $question->id }}"
                                   class="mt-1 autosave-radio"
                                   {{ (int) ($saved?->selected_option_id) === (int) $opt->id ? 'checked' : '' }}>
                            <span class="font-bold text-sm text-brand w-5">{{ $displayLabel }}.</span>
                            <span class="text-sm text-slate-700 math-content">{{ $opt->option_text }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <div class="pl-0 lg:pl-11">
                    <textarea name="answers[{{ $question->id }}]"
                              data-question-id="{{ $question->id }}"
                              rows="4"
                              placeholder="Tulis jawaban esai Anda di sini..."
                              class="w-full rounded-xl border border-slate-300 p-3.5 text-sm autosave-essay focus:outline-none focus:ring-2 focus:ring-blue-500">{{ $saved?->essay_answer }}</textarea>
                </div>
            @endif
        </div>
    @endforeach

    <div class="flex justify-end pt-2">
        <button type="button" onclick="confirmSubmit()" class="px-8 py-3.5 rounded-2xl btn-brand font-bold text-sm shadow-lg">
            ✅ {{ __('portal.submit_exam') }}
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function() {
    let remaining = {{ (int) $remainingSeconds }};
    const timerEl = document.getElementById('exam-timer');
    const indicatorEl = document.getElementById('save-indicator');
    const formEl = document.getElementById('exam-form');
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const saveUrl = @json(route('lms.attempts.answer', $attempt->id));
    let submitted = false;

    function renderTimer() {
        const mins = Math.floor(remaining / 60);
        const secs = remaining % 60;
        timerEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        if (remaining <= 0 && !submitted) {
            submitted = true;
            formEl.submit();
        }
        remaining = Math.max(0, remaining - 1);
    }

    renderTimer();
    setInterval(renderTimer, 1000);

    async function autosave(payload) {
        indicatorEl.textContent = '● {{ __("portal.saving") }}';
        indicatorEl.className = 'text-xs font-semibold text-amber-600 mt-0.5';
        try {
            const res = await fetch(saveUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            if (res.status === 410) {
                const data = await res.json();
                if (data.redirect) window.location.href = data.redirect;
                return;
            }
            if (res.ok) {
                indicatorEl.textContent = '● {{ __("portal.autosaved") }}';
                indicatorEl.className = 'text-xs font-semibold text-emerald-600 mt-0.5';
            }
        } catch (e) {
            indicatorEl.textContent = '● Offline (akan dikirim saat submit)';
            indicatorEl.className = 'text-xs font-semibold text-rose-600 mt-0.5';
        }
    }

    function markNavAnswered(questionId, answered) {
        const nav = document.getElementById('nav-q-' + questionId);
        if (!nav) return;
        nav.className = answered
            ? 'w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold border transition bg-emerald-500 text-white border-emerald-600'
            : 'w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold border transition bg-slate-50 text-slate-700 border-slate-200 hover:border-blue-400';
    }

    document.querySelectorAll('.autosave-radio').forEach(el => {
        el.addEventListener('change', () => {
            markNavAnswered(el.dataset.questionId, true);
            autosave({
                question_id: Number(el.dataset.questionId),
                selected_option_id: Number(el.value)
            });
        });
    });

    let essayTimer = null;
    document.querySelectorAll('.autosave-essay').forEach(el => {
        el.addEventListener('input', () => {
            markNavAnswered(el.dataset.questionId, el.value.trim().length > 0);
            clearTimeout(essayTimer);
            essayTimer = setTimeout(() => {
                autosave({
                    question_id: Number(el.dataset.questionId),
                    essay_answer: el.value
                });
            }, 800);
        });
    });

    window.confirmSubmit = function() {
        if (confirm('Yakin ingin mengumpulkan semua jawaban sekarang?')) {
            submitted = true;
            formEl.submit();
        }
    };
})();
</script>
@endpush
