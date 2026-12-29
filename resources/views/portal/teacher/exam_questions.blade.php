@extends('portal.layouts.app')

@section('title', 'Kelola Soal — '.$exam->title)
@section('header', 'Kelola Soal Ujian / Tryout')

@section('content')
<div class="mb-4 flex items-center justify-between">
    <a href="{{ route('lms.teacher.index', ['tab' => 'exams']) }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Ujian</a>
    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">
        {{ $exam->subject?->name }} · {{ $exam->standardLink?->standard?->name }} {{ $exam->standardLink?->section?->name }}
    </span>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-5 mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $exam->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                {{ $exam->is_published ? 'Published' : 'Draft' }}
            </span>
            <span class="text-xs uppercase font-bold text-slate-500">{{ $exam->type }}</span>
        </div>
        <h2 class="text-xl font-extrabold text-slate-900">{{ $exam->title }}</h2>
        <p class="text-xs text-slate-500 mt-1">
            Durasi: {{ $exam->duration_minutes }} menit · KKM: {{ $exam->passing_score }} · Total Soal: <strong>{{ $exam->questions->count() }}</strong>
        </p>
    </div>
    <a href="{{ route('lms.teacher.exams.edit', $exam->id) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
        ✏️ Edit Pengaturan & Jadwal
    </a>
</div>

<!-- 4 Kartu Monitoring Pengerjaan Ujian -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <p class="text-xs font-semibold text-slate-500">Sudah Mengerjakan</p>
        <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $attempts->pluck('student_id')->unique()->count() }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <p class="text-xs font-semibold text-slate-500">Belum Mengerjakan</p>
        <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $notStartedStudents->count() }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <p class="text-xs font-semibold text-slate-500">Tuntas (≥ KKM)</p>
        <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $passedCount }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <p class="text-xs font-semibold text-slate-500">Remedial (&lt; KKM)</p>
        <p class="text-2xl font-extrabold text-rose-600 mt-1">{{ $remedialCount }}</p>
    </div>
</div>

<!-- Full-Width Sections: Hasil Pengerjaan + Daftar Soal + Modal Tambah Soal -->
<div class="space-y-6">
    <!-- 1. Hasil Pengerjaan Siswa (Full-Width) -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">📊 Hasil Pengerjaan Siswa</h3>
                <p class="text-xs text-slate-500">Default menampilkan 1 percobaan terbaru per siswa agar koreksi tetap cepat.</p>
            </div>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-bold">
                <a href="{{ route('lms.teacher.exams.questions', [$exam->id, 'attempt_view' => 'latest']) }}"
                   class="px-2.5 py-1 rounded-lg transition {{ $attemptView === 'latest' ? 'bg-brand text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Terbaru/Siswa
                </a>
                <a href="{{ route('lms.teacher.exams.questions', [$exam->id, 'attempt_view' => 'pending']) }}"
                   class="px-2.5 py-1 rounded-lg transition {{ $attemptView === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Perlu Koreksi ({{ $pendingGradeCount }})
                </a>
                <a href="{{ route('lms.teacher.exams.questions', [$exam->id, 'attempt_view' => 'all']) }}"
                   class="px-2.5 py-1 rounded-lg transition {{ $attemptView === 'all' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua ({{ $allAttemptsCount }})
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Siswa</th>
                    <th class="px-4 py-3">Percobaan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Nilai</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($attempts as $att)
                    @php
                        $essayAnswers = $att->answers->filter(fn ($a) => $a->question?->question_type === 'essay');
                        $isPendingEssay = $att->status === 'submitted' && $essayAnswers->count() > 0;
                        $isPassed = $att->status === 'graded' && $att->score >= $exam->passing_score;
                        $stuTotalAttempts = $attemptCountByStudent[$att->student_id] ?? 1;
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ trim(($att->student?->userprofile?->firstname ?? $att->student?->name).' '.($att->student?->userprofile?->lastname ?? '')) }}</td>
                        <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                            #{{ $att->attempt_number }}
                            @if($attemptView !== 'all' && $stuTotalAttempts > 1)
                                <span class="text-[10px] text-slate-400">({{ $stuTotalAttempts }}x coba)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            @if($att->status === 'in_progress')
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold">Mengerjakan</span>
                            @elseif($isPendingEssay)
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">⏳ Menunggu Koreksi</span>
                            @elseif($isPassed)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold">Tuntas</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold">Remedial</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-center font-extrabold {{ $isPendingEssay ? 'text-amber-600' : ($att->score >= $exam->passing_score ? 'text-emerald-600' : 'text-rose-600') }}">
                            {{ $att->score }}
                            @if($isPendingEssay)
                                <span class="block text-[10px] font-normal text-amber-600">sementara</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2.5">
                                @if($essayAnswers->count() > 0)
                                    <button type="button"
                                            onclick="toggleEssayRow('essay-row-{{ $att->id }}')"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $isPendingEssay ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                                        {{ $isPendingEssay ? '✍️ Koreksi' : '✏️ Nilai Essay' }}
                                    </button>
                                @endif
                                <form method="POST" action="{{ route('lms.teacher.attempts.reset', $att->id) }}" onsubmit="return confirm('Reset percobaan ini agar siswa dapat mengulang ujian?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-amber-700 hover:underline">🔄 Reset</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @if($essayAnswers->count() > 0)
                        <tr id="essay-row-{{ $att->id }}" class="bg-amber-50/40 {{ $isPendingEssay ? '' : 'hidden' }}">
                            <td colspan="5" class="px-5 py-3.5">
                                <form method="POST" action="{{ route('lms.teacher.attempts.grade_essay', $att->id) }}" class="space-y-2 text-xs">
                                    @csrf
                                    <p class="font-bold text-amber-800">
                                        ✍️ {{ $isPendingEssay ? 'Koreksi Jawaban Essay (Belum Dinilai):' : 'Nilai Jawaban Essay (Bisa Diubah):' }}
                                    </p>
                                    @foreach($essayAnswers as $ea)
                                        @php $maxPts = (float) ($ea->question?->points ?? 100); @endphp
                                        <div class="bg-white rounded-xl border border-amber-200 p-3 space-y-2">
                                            <p class="font-semibold text-slate-800">{{ $ea->question?->question_text }}</p>
                                            <p class="text-slate-600 bg-slate-50 rounded-lg p-2 whitespace-pre-line">{{ $ea->essay_answer ?: '(Kosong / tidak dijawab)' }}</p>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <input type="number"
                                                       id="essay-pts-{{ $ea->id }}"
                                                       name="essay_points[{{ $ea->id }}]"
                                                       value="{{ $isPendingEssay && $ea->is_correct === null ? '' : $ea->points_awarded }}"
                                                       required
                                                       min="0"
                                                       max="{{ $maxPts }}"
                                                       step="0.5"
                                                       class="w-24 rounded-lg border border-slate-300 px-2 py-1 font-bold"
                                                       placeholder="0 - {{ $maxPts }}">
                                                <span class="text-slate-500 font-semibold">/ {{ $maxPts }} poin</span>
                                                <div class="inline-flex items-center gap-1">
                                                    @foreach([0, 25, 50, 75, 100] as $pct)
                                                        <button type="button"
                                                                onclick="document.getElementById('essay-pts-{{ $ea->id }}').value = {{ round(($maxPts * $pct) / 100, 1) }}"
                                                                class="px-2 py-0.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-300 text-[11px] font-bold text-slate-600">
                                                            {{ $pct }}%
                                                        </button>
                                                    @endforeach
                                                </div>
                                                <input type="text" name="essay_feedback[{{ $ea->id }}]" value="{{ $ea->teacher_feedback }}" class="flex-1 min-w-[180px] rounded-lg border border-slate-300 px-2 py-1" placeholder="Catatan guru (opsional)">
                                            </div>
                                        </div>
                                    @endforeach
                                    <button type="submit" class="px-4 py-1.5 rounded-lg btn-brand font-bold text-xs">Simpan Nilai Essay &amp; Finalkan Skor</button>
                                </form>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400 text-xs">Tidak ada data pengerjaan pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    @if($notStartedStudents->count() > 0)
        <div class="bg-white rounded-2xl border border-amber-200 overflow-hidden">
            <div class="p-4 border-b border-amber-100 bg-amber-50/50">
                <h3 class="font-extrabold text-sm text-amber-900">⏳ Siswa Belum Mengerjakan ({{ $notStartedStudents->count() }})</h3>
            </div>
            <div class="p-4 flex flex-wrap gap-2">
                @foreach($notStartedStudents as $ns)
                    <span class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                        {{ trim(($ns->userprofile?->firstname ?? $ns->name).' '.($ns->userprofile?->lastname ?? '')) }}
                        <span class="text-slate-400 font-mono">({{ $ns->registration_number }})</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 2. Daftar Soal (Full-Width) -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">📋 Daftar Soal ({{ $exam->questions->count() }})</h3>
                <p class="text-xs text-slate-500">Total bobot saat ini: <strong>{{ $exam->questions->sum('points') }} poin</strong>.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openImportQuestionsModal()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold whitespace-nowrap">
                    📥 Import Soal CSV
                </button>
                <button type="button" onclick="openQuestionModal()" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                    + Tambah Soal Baru
                </button>
            </div>
        </div>
        <div class="p-4 space-y-3">
            @forelse($exam->questions as $idx => $q)
                @php $qStat = $questionStats[$q->id] ?? null; @endphp
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/40 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-sm text-slate-900 whitespace-pre-line math-content">{{ $idx + 1 }}. {{ $q->question_text }}</p>
                            @if($q->image_path)
                                <img src="{{ route('lms.questions.image', $q->id) }}" alt="Gambar Soal" class="mt-2.5 max-h-56 rounded-xl border border-slate-200 object-contain bg-white p-1">
                            @endif
                        </div>
                        <div class="flex items-center gap-2.5 flex-shrink-0 text-xs">
                            <a href="{{ route('lms.teacher.exams.questions.edit', [$exam->id, $q->id]) }}" class="font-semibold text-brand hover:underline">Edit</a>
                            <form method="POST" action="{{ route('lms.teacher.exams.questions.destroy', [$exam->id, $q->id]) }}" onsubmit="return confirm('Hapus soal ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                    @if($q->question_type === 'multiple_choice')
                        <ul class="text-xs space-y-1 text-slate-600 mb-2 math-content">
                            @foreach($q->options as $opt)
                                <li class="{{ $opt->is_correct ? 'font-bold text-emerald-700' : '' }}">
                                    {{ $opt->label }}. {{ $opt->option_text }} {!! $opt->is_correct ? '✅' : '' !!}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                        <span>Bobot: {{ $q->points }} poin · Tipe: {{ strtoupper($q->question_type) }}</span>
                        @if($qStat)
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $qStat['percent'] >= 50 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                Analisis: {{ $qStat['percent'] }}% benar ({{ $qStat['correct'] }}/{{ $qStat['total'] }})
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-slate-400 text-sm">
                    Belum ada soal. Klik tombol <strong>+ Tambah Soal Baru</strong> di kanan atas.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal Tambah Soal Baru (Math KaTeX + Upload Gambar) -->
<div id="modal-add-question" class="{{ $errors->any() && ! $errors->has('csv_file') ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden my-auto">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-extrabold text-base text-slate-900">Tambah Soal Baru (Mendukung Rumus Matematika &amp; Gambar)</h3>
            <button type="button" onclick="closeQuestionModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('lms.teacher.exams.questions.store', $exam->id) }}" enctype="multipart/form-data" class="p-6 space-y-3.5 text-sm max-h-[82vh] overflow-y-auto">
            @csrf
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tipe Soal *</label>
                    <select name="question_type" id="q-type" onchange="toggleMcOptions()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="multiple_choice">Pilihan Ganda (Auto-Grade)</option>
                        <option value="essay">Essay (Koreksi Guru)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Bobot Poin *</label>
                    <input type="number" name="points" required value="20" min="1" max="100" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label class="block font-semibold text-slate-700">Pertanyaan *</label>
                    <span class="text-[11px] text-slate-400">Gunakan <code>$...$</code> untuk rumus (klik tombol di bawah)</span>
                </div>
                <!-- Math Toolbar 1-Klik -->
                <div class="flex flex-wrap gap-1 mb-1.5 p-1.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-bold">
                    @foreach([
                        ['a/b', '$\\frac{a}{b}$'],
                        ['x²', '$x^{2}$'],
                        ['√x', '$\\sqrt{x}$'],
                        ['∫', '$\\int_{0}^{1} x\\,dx$'],
                        ['∑', '$\\sum_{i=1}^{n}$'],
                        ['±', '$\\pm$'],
                        ['≤', '$\\leq$'],
                        ['≥', '$\\geq$'],
                        ['≠', '$\\neq$'],
                        ['π', '$\\pi$'],
                        ['θ', '$\\theta$'],
                        ['°', '$^{\\circ}$'],
                    ] as [$lbl, $snippet])
                        <button type="button" onclick="insertMathSnippet('q-text-input', @js($snippet))" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:border-blue-400 hover:text-brand">{{ $lbl }}</button>
                    @endforeach
                </div>
                <textarea id="q-text-input" name="question_text" required rows="3" oninput="updateMathPreview('q-text-input', 'q-math-preview')" placeholder="Contoh: Tentukan hasil dari $\frac{2^3 + \sqrt{16}}{2}$ ..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2"></textarea>
                <div id="q-math-preview-wrap" class="hidden mt-1.5 rounded-xl bg-blue-50/60 border border-blue-100 p-2.5 text-xs">
                    <span class="text-[10px] font-bold uppercase text-blue-600 block mb-1">Preview Rumus:</span>
                    <div id="q-math-preview" class="text-slate-800 whitespace-pre-line"></div>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1 text-xs">Gambar Soal / Grafik / Foto Rumus (Opsional, PNG/JPG/WebP maks 3MB)</label>
                <input type="file" name="question_image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-1.5">
            </div>

            <div id="mc-options" class="space-y-2 pt-1">
                <p class="text-xs font-bold uppercase text-slate-500">Pilihan Jawaban (juga mendukung rumus <code>$...$</code>)</p>
                <div class="grid sm:grid-cols-2 gap-2">
                    <input type="text" name="option_a" placeholder="Opsi A (wajib)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="option_b" placeholder="Opsi B (wajib)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="option_c" placeholder="Opsi C" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="option_d" placeholder="Opsi D" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <input type="text" name="option_e" placeholder="Opsi E (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2 sm:col-span-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kunci Jawaban Benar</label>
                    <select name="correct_label" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white font-bold">
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                        <option value="E">E</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Pembahasan (Opsional)</label>
                <textarea name="explanation" rows="2" placeholder="Penjelasan jawaban benar (tampil ke siswa setelah submit)..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeQuestionModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">Simpan Soal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Soal CSV -->
<div id="modal-import-questions" class="{{ $errors->has('csv_file') ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-extrabold text-base text-slate-900">📥 Import Soal Massal (CSV)</h3>
            <button type="button" onclick="closeImportQuestionsModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('lms.teacher.exams.questions.import_csv', $exam->id) }}" enctype="multipart/form-data" class="p-6 space-y-4 text-sm">
            @csrf
            <div class="rounded-xl bg-blue-50 border border-blue-100 p-3 text-xs text-slate-600 space-y-1">
                <p>Import puluhan soal PG &amp; Essay (termasuk rumus <code>$...$</code>) sekaligus dari Excel/CSV.</p>
                <a href="{{ route('lms.teacher.exams.questions.template_csv', $exam->id) }}" class="inline-block font-bold text-brand hover:underline">⬇ Download Template CSV Soal</a>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">File CSV *</label>
                <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-2">
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeImportQuestionsModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 text-white font-bold text-xs">Upload &amp; Import</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleMcOptions() {
    const type = document.getElementById('q-type').value;
    document.getElementById('mc-options').style.display = type === 'multiple_choice' ? 'block' : 'none';
}
function toggleEssayRow(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('hidden');
}
function openQuestionModal() {
    const el = document.getElementById('modal-add-question');
    if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
}
function closeQuestionModal() {
    const el = document.getElementById('modal-add-question');
    if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
}
function openImportQuestionsModal() {
    const el = document.getElementById('modal-import-questions');
    if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
}
function closeImportQuestionsModal() {
    const el = document.getElementById('modal-import-questions');
    if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
}
function insertMathSnippet(textareaId, snippet) {
    const ta = document.getElementById(textareaId);
    if (!ta) return;
    const start = ta.selectionStart || ta.value.length;
    const end = ta.selectionEnd || ta.value.length;
    ta.value = ta.value.substring(0, start) + snippet + ta.value.substring(end);
    ta.focus();
    ta.selectionStart = ta.selectionEnd = start + snippet.length;
    updateMathPreview(textareaId, 'q-math-preview');
}
function updateMathPreview(textareaId, previewId) {
    const ta = document.getElementById(textareaId);
    const pv = document.getElementById(previewId);
    const wrap = document.getElementById(previewId + '-wrap');
    if (!ta || !pv || !wrap) return;
    if (ta.value.includes('$')) {
        wrap.classList.remove('hidden');
        pv.textContent = ta.value;
        if (window.renderMathIn) window.renderMathIn(pv);
    } else {
        wrap.classList.add('hidden');
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeQuestionModal();
        closeImportQuestionsModal();
    }
});
</script>
@endpush
