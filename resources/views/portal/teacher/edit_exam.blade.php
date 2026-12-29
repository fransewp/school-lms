@extends('portal.layouts.app')

@section('title', 'Edit Ujian — '.$exam->title)
@section('header', 'Edit Pengaturan & Jadwal Ujian')

@section('content')
<div class="mb-4 flex items-center justify-between">
    <a href="{{ route('lms.teacher.index', ['tab' => 'exams']) }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Ujian</a>
    <a href="{{ route('lms.teacher.exams.questions', $exam->id) }}" class="text-sm font-semibold text-brand hover:underline">Kelola Soal & Hasil →</a>
</div>

<div class="max-w-3xl bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm">
    <form method="POST" action="{{ route('lms.teacher.exams.update', $exam->id) }}" class="space-y-4 text-sm">
        @csrf @method('PUT')

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Kelas & Mata Pelajaran</label>
            @php $currentKey = $exam->standard_link_id.':'.$exam->subject_id; @endphp
            <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                @foreach($assignments as $asg)
                    <option value="{{ $asg->key }}" {{ $currentKey === $asg->key ? 'selected' : '' }}>
                        {{ $asg->class_name }} — {{ $asg->subject_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Judul Ujian / Tryout</label>
            <input type="text" name="title" value="{{ old('title', $exam->title) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis</label>
                <select name="type" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                    @foreach(['practice' => 'Latihan Soal', 'tryout' => 'Tryout', 'quiz' => 'Kuis', 'uts' => 'UTS', 'uas' => 'UAS'] as $val => $lbl)
                        <option value="{{ $val }}" {{ $exam->type === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kisi-Kisi Terkait (Opsional)</label>
                <select name="blueprint_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                    <option value="">Tanpa Kisi-Kisi</option>
                    @foreach($blueprints as $bp)
                        <option value="{{ $bp->id }}" {{ (int) $exam->blueprint_id === (int) $bp->id ? 'selected' : '' }}>{{ $bp->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Durasi (Menit)</label>
                <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $exam->duration_minutes) }}" required min="5" max="240" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">KKM</label>
                <input type="number" name="passing_score" value="{{ old('passing_score', $exam->passing_score) }}" required min="0" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Maks. Percobaan</label>
                <input type="number" name="max_attempts" value="{{ old('max_attempts', $exam->max_attempts) }}" required min="1" max="10" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jadwal Mulai (Opsional)</label>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $exam->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jadwal Selesai (Opsional)</label>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $exam->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Petunjuk Pengerjaan</label>
            <textarea name="instructions" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('instructions', $exam->instructions) }}</textarea>
        </div>

        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5 text-sm font-semibold text-slate-700">
            <p class="text-xs uppercase tracking-wider text-slate-400 font-bold">Keamanan &amp; Pengaturan Hasil</p>
            <label class="flex items-center gap-2">
                <input type="hidden" name="shuffle_questions" value="0">
                <input type="checkbox" name="shuffle_questions" value="1" {{ old('shuffle_questions', $exam->shuffle_questions) ? 'checked' : '' }} class="rounded">
                <span>Acak urutan soal per siswa (anti-nyontek)</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="hidden" name="shuffle_options" value="0">
                <input type="checkbox" name="shuffle_options" value="1" {{ old('shuffle_options', $exam->shuffle_options) ? 'checked' : '' }} class="rounded">
                <span>Acak urutan pilihan jawaban (A–E)</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="hidden" name="show_result_immediately" value="0">
                <input type="checkbox" name="show_result_immediately" value="1" {{ old('show_result_immediately', $exam->show_result_immediately) ? 'checked' : '' }} class="rounded">
                <span>Tampilkan kunci jawaban &amp; pembahasan ke siswa setelah submit</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="hidden" name="is_published" value="0">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', $exam->is_published) ? 'checked' : '' }} class="rounded">
                <span>Publikasikan ke siswa (hapus centang untuk simpan sebagai Draft)</span>
            </label>
        </div>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand font-bold text-xs shadow">Simpan Pengaturan</button>
            <a href="{{ route('lms.teacher.index', ['tab' => 'exams']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
