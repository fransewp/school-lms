@extends('portal.layouts.app')

@section('title', $assignment->title)
@section('header', 'Detail Tugas / PR')

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.assignments.index') }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Tugas</a>
</div>

<div class="bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm mb-6">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $assignment->subject?->name }}</span>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
            {{ $assignment->standardLink?->standard?->name }} {{ $assignment->standardLink?->section?->name }}
        </span>
        @if($assignment->due_at)
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $assignment->isPastDue() ? 'bg-rose-100 text-rose-700' : 'bg-amber-50 text-amber-800' }}">
                Batas: {{ $assignment->due_at->format('d M Y H:i') }}
            </span>
        @endif
    </div>

    <h1 class="text-2xl font-extrabold text-slate-900 mb-3">{{ $assignment->title }}</h1>

    @if($assignment->description)
        <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50 border border-slate-200 rounded-2xl p-4 mb-4 math-content">{{ $assignment->description }}</div>
    @endif

    @if($assignment->attachment_path)
        <a href="{{ route('lms.assignments.attachment', $assignment->id) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
            📎 Download Lampiran Guru: {{ $assignment->attachment_name }}
        </a>
    @endif
</div>

@if($submission && $submission->score !== null)
    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase text-emerald-700">Tugas Sudah Dinilai</p>
            @if($submission->teacher_feedback)
                <p class="text-sm text-emerald-900 mt-1"><strong>Catatan Guru:</strong> {{ $submission->teacher_feedback }}</p>
            @endif
        </div>
        <div class="text-3xl font-extrabold text-emerald-700">{{ $submission->score }} <span class="text-sm font-semibold text-emerald-600">/ {{ (int) $assignment->max_score }}</span></div>
    </div>
@endif

@if((int) auth()->user()->usergroup_id === \App\Models\User::STUDENT_USERGROUP_ID)
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h3 class="font-extrabold text-base text-slate-900 mb-1">
            {{ $submission ? 'Perbarui Pengumpulan Tugas' : 'Kumpulkan Jawaban Tugas / PR' }}
        </h3>
        <p class="text-xs text-slate-500 mb-4">Anda dapat mengunggah foto hasil tulisan tangan (JPG/PNG) maupun file PDF/Word/PPT (maks. 10 MB).</p>

        @if($submission)
            <div class="mb-4 rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs space-y-1.5">
                <p class="text-slate-600">Dikumpulkan pada: <strong>{{ $submission->submitted_at?->format('d M Y H:i') }}</strong> {{ $submission->is_late ? '(Terlambat)' : '(Tepat Waktu)' }}</p>
                @if($submission->notes)
                    <p class="text-slate-700 whitespace-pre-line"><strong>Catatan Anda:</strong> {{ $submission->notes }}</p>
                @endif
                @if($submission->file_path)
                    <a href="{{ route('lms.assignments.submission.download', $submission->id) }}" class="inline-block font-bold text-brand hover:underline">
                        ⬇ Download File Jawaban Anda ({{ $submission->file_name }})
                    </a>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('lms.assignments.submit', $assignment->id) }}" enctype="multipart/form-data" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Upload File / Foto Jawaban</label>
                <input type="file" name="submission_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.webp,.zip" class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Catatan / Jawaban Teks (Opsional)</label>
                <textarea name="notes" rows="3" placeholder="Tulis keterangan atau jawaban singkat di sini..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('notes', $submission?->notes) }}</textarea>
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand font-bold text-xs shadow">
                {{ $submission ? 'Simpan & Perbarui Jawaban' : 'Kumpulkan Tugas' }}
            </button>
        </form>
    </div>
@endif
@endsection
