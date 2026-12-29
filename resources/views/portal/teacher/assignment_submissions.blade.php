@extends('portal.layouts.app')

@section('title', 'Pengumpulan Tugas — '.$assignment->title)
@section('header', 'Pengumpulan & Penilaian Tugas')

@section('content')
<div class="mb-4 flex items-center justify-between">
    <a href="{{ route('lms.teacher.index', ['tab' => 'assignments']) }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Tugas</a>
    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">
        {{ $assignment->subject?->name }} · {{ $assignment->standardLink?->standard?->name }} {{ $assignment->standardLink?->section?->name }}
    </span>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-extrabold text-slate-900">{{ $assignment->title }}</h2>
        <p class="text-xs text-slate-500 mt-1">
            Sudah kumpul: <strong>{{ $submissions->count() }}</strong> · Belum kumpul: <strong class="text-amber-600">{{ $missingStudents->count() }}</strong>
            @if($assignment->due_at)
                · Batas: {{ $assignment->due_at->format('d M Y H:i') }}
            @endif
        </p>
    </div>
    @if($assignment->attachment_path)
        <a href="{{ route('lms.assignments.attachment', $assignment->id) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
            📎 Lampiran Soal
        </a>
    @endif
</div>

<!-- Tabel Pengumpulan Siswa (Full-Width) -->
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden mb-6">
    <div class="p-4 border-b border-slate-200">
        <h3 class="font-extrabold text-base text-slate-900">Daftar Pengumpulan Siswa ({{ $submissions->count() }})</h3>
        <p class="text-xs text-slate-500">Nilai yang disimpan otomatis masuk ke Daftar Nilai siswa kategori Tugas.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Siswa</th>
                    <th class="px-4 py-3">Waktu &amp; Lampiran</th>
                    <th class="px-4 py-3">Penilaian &amp; Feedback</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($submissions as $sub)
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="font-bold text-slate-900">{{ trim(($sub->student?->userprofile?->firstname ?? $sub->student?->name).' '.($sub->student?->userprofile?->lastname ?? '')) }}</div>
                            <div class="text-xs text-slate-400 font-mono">{{ $sub->student?->registration_number }}</div>
                        </td>
                        <td class="px-4 py-4 text-xs space-y-1.5">
                            <div>
                                <span class="px-2 py-0.5 rounded-full font-bold {{ $sub->is_late ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $sub->is_late ? 'Terlambat' : 'Tepat Waktu' }}
                                </span>
                                <span class="text-slate-500 ml-1">{{ $sub->submitted_at?->format('d M Y H:i') }}</span>
                            </div>
                            @if($sub->notes)
                                <p class="text-slate-600 whitespace-pre-line bg-slate-50 rounded-lg p-2">{{ $sub->notes }}</p>
                            @endif
                            @if($sub->file_path)
                                <a href="{{ route('lms.assignments.submission.download', $sub->id) }}" class="inline-flex items-center gap-1.5 font-bold text-brand hover:underline">
                                    ⬇ Download File: {{ $sub->file_name }}
                                </a>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <form method="POST" action="{{ route('lms.teacher.assignments.submissions.grade', $sub->id) }}" class="flex flex-wrap items-center gap-2 text-xs">
                                @csrf
                                <input type="number" name="score" value="{{ $sub->score }}" required min="0" max="{{ $assignment->max_score }}" step="0.5" placeholder="0-{{ (int) $assignment->max_score }}" class="w-24 rounded-lg border border-slate-300 px-2.5 py-1.5 font-bold">
                                <input type="text" name="teacher_feedback" value="{{ $sub->teacher_feedback }}" placeholder="Catatan guru (opsional)" class="flex-1 min-w-[160px] rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg btn-brand font-bold">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400 text-xs">Belum ada siswa yang mengumpulkan tugas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($missingStudents->count() > 0)
    <div class="bg-white rounded-2xl border border-amber-200 overflow-hidden">
        <div class="p-4 border-b border-amber-100 bg-amber-50/50">
            <h3 class="font-extrabold text-sm text-amber-900">Belum Mengumpulkan ({{ $missingStudents->count() }})</h3>
        </div>
        <div class="p-4 flex flex-wrap gap-2">
            @foreach($missingStudents as $ms)
                <span class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                    {{ trim(($ms->userprofile?->firstname ?? $ms->name).' '.($ms->userprofile?->lastname ?? '')) }}
                </span>
            @endforeach
        </div>
    </div>
@endif
@endsection
