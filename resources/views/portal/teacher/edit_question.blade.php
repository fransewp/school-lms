@extends('portal.layouts.app')

@section('title', 'Edit Soal — '.$exam->title)
@section('header', 'Edit Soal Ujian')

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.teacher.exams.questions', $exam->id) }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Soal</a>
</div>

<div class="max-w-3xl bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm">
    <form method="POST" action="{{ route('lms.teacher.exams.questions.update', [$exam->id, $question->id]) }}" enctype="multipart/form-data" class="space-y-4 text-sm">
        @csrf @method('PUT')

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tipe Soal</label>
                <select name="question_type" id="q-type" onchange="toggleMcOptions()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                    <option value="multiple_choice" {{ $question->question_type === 'multiple_choice' ? 'selected' : '' }}>Pilihan Ganda</option>
                    <option value="essay" {{ $question->question_type === 'essay' ? 'selected' : '' }}>Essay</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Bobot Poin</label>
                <input type="number" name="points" value="{{ old('points', $question->points) }}" required min="1" max="100" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Pertanyaan</label>
            <div class="flex flex-wrap gap-1 mb-1.5 p-1.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-bold">
                @foreach([['a/b','$\\frac{a}{b}$'],['x²','$x^{2}$'],['√x','$\\sqrt{x}$'],['∫','$\\int_{0}^{1} x\\,dx$'],['∑','$\\sum_{i=1}^{n}$'],['±','$\\pm$'],['≤','$\\leq$'],['≥','$\\geq$'],['≠','$\\neq$'],['π','$\\pi$'],['θ','$\\theta$'],['°','$^{\\circ}$']] as [$lbl, $snippet])
                    <button type="button" onclick="insertEditMath(@js($snippet))" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:border-blue-400 hover:text-brand">{{ $lbl }}</button>
                @endforeach
            </div>
            <textarea id="edit-q-text" name="question_text" rows="4" required oninput="renderEditMath()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">{{ old('question_text', $question->question_text) }}</textarea>
            <div id="edit-math-preview-wrap" class="hidden mt-2 rounded-xl bg-blue-50/60 border border-blue-100 p-3 text-xs">
                <span class="text-[10px] font-bold uppercase text-blue-600 block mb-1">Preview Rumus:</span>
                <div id="edit-math-preview" class="text-slate-800 whitespace-pre-line"></div>
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1 text-xs">Gambar Soal (Opsional, PNG/JPG/WebP maks 3MB)</label>
            @if($question->image_path)
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ route('lms.questions.image', $question->id) }}" alt="Gambar Soal" class="max-h-32 rounded-xl border border-slate-200">
                    <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-semibold">
                        <input type="checkbox" name="remove_image" value="1" class="rounded">
                        <span>Hapus gambar</span>
                    </label>
                </div>
            @endif
            <input type="file" name="question_image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-1.5">
        </div>

        <div id="mc-options" class="space-y-2.5" style="{{ $question->question_type === 'multiple_choice' ? '' : 'display:none;' }}">
            <p class="text-xs font-bold uppercase text-slate-500">Pilihan Jawaban</p>
            @foreach(['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d', 'E' => 'option_e'] as $lbl => $field)
                <div class="flex items-center gap-2">
                    <span class="w-6 text-center font-bold text-brand">{{ $lbl }}.</span>
                    <input type="text" name="{{ $field }}" value="{{ old($field, $optionsByLabel->get($lbl)?->option_text) }}" placeholder="Opsi {{ $lbl }}" class="flex-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
            @endforeach
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kunci Jawaban Benar</label>
                <select name="correct_label" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white font-bold">
                    @foreach(['A','B','C','D','E'] as $lbl)
                        <option value="{{ $lbl }}" {{ old('correct_label', $correctLabel) === $lbl ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Pembahasan (Opsional)</label>
            <textarea name="explanation" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('explanation', $question->explanation) }}</textarea>
        </div>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand font-bold text-xs shadow">Simpan Perubahan Soal</button>
            <a href="{{ route('lms.teacher.exams.questions', $exam->id) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function toggleMcOptions() {
    const type = document.getElementById('q-type').value;
    document.getElementById('mc-options').style.display = type === 'multiple_choice' ? 'block' : 'none';
}
function insertEditMath(snippet) {
    const ta = document.getElementById('edit-q-text');
    if (!ta) return;
    const s = ta.selectionStart || ta.value.length;
    const e = ta.selectionEnd || ta.value.length;
    ta.value = ta.value.substring(0, s) + snippet + ta.value.substring(e);
    ta.focus();
    renderEditMath();
}
function renderEditMath() {
    const ta = document.getElementById('edit-q-text');
    const pv = document.getElementById('edit-math-preview');
    const wrap = document.getElementById('edit-math-preview-wrap');
    if (!ta || !pv || !wrap) return;
    if (ta.value.includes('$')) {
        wrap.classList.remove('hidden');
        pv.textContent = ta.value;
        if (window.renderMathIn) window.renderMathIn(pv);
    } else {
        wrap.classList.add('hidden');
    }
}
document.addEventListener('DOMContentLoaded', renderEditMath);
</script>
@endpush
