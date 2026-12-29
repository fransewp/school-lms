@extends('portal.layouts.app')

@section('title', __('portal.teacher_panel'))
@section('header', __('portal.teacher_panel'))

@section('content')
@if($assignments->isEmpty())
    <div class="mb-5 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700 font-semibold">
        ⚠️ Belum ada penugasan kelas/mapel. Minta Admin Sekolah mengatur di menu Master Data → Penugasan Guru.
    </div>
@endif

<!-- Tabs -->
<div class="bg-white rounded-2xl border border-slate-200 p-2 mb-6 flex flex-wrap gap-1.5 text-sm font-semibold">
    @php
        $tabs = [
            'students' => ['👨‍🎓', 'List Siswa ('.$students->total().')'],
            'exams' => ['📝', 'Ujian / Tryout ('.$exams->total().')'],
            'assignments' => ['📎', 'Tugas / PR ('.$lmsAssignments->total().')'],
            'materials' => ['📚', 'Materi ('.$materials->total().')'],
            'blueprints' => ['🧭', 'Kisi-Kisi ('.$blueprints->total().')'],
            'grades' => ['📊', 'Buku Nilai (Excel)'],
        ];
    @endphp
    @foreach($tabs as $key => [$icon, $label])
        <a href="{{ route('lms.teacher.index', ['tab' => $key]) }}"
           class="px-4 py-2 rounded-xl transition {{ $tab === $key ? 'bg-brand text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ $icon }} {{ $label }}
        </a>
    @endforeach
</div>

{{-- TAB 1: LIST SISWA --}}
@if($tab === 'students')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-base text-slate-900">👨‍🎓 Daftar Siswa yang Anda Ajar</h3>
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="students">
                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <option value="">Semua Kelas Saya</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId === $cls->id ? 'selected' : '' }}>
                            {{ $cls->standard?->name }} {{ $cls->section?->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">NIS</th>
                        <th class="px-5 py-3.5">Nama Siswa</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5 text-center">Rata-Rata Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $stu)
                        @php
                            $sl = $stu->studentAcademicLatest?->standardLink;
                            $avg = $studentAverages->get($stu->id);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $stu->registration_number ?: '-' }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ trim(($stu->userprofile?->firstname ?? $stu->name).' '.($stu->userprofile?->lastname ?? '')) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $stu->email }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">
                                    {{ $sl ? ($sl->standard?->name.' '.$sl->section?->name) : '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-extrabold {{ ($avg?->avg_score ?? 0) >= 75 ? 'text-emerald-600' : 'text-slate-600' }}">
                                {{ $avg ? round((float) $avg->avg_score, 1) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada siswa pada kelas yang Anda ampu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $students->links('pagination::tailwind') }}</div>
        @endif
    </div>
@endif

{{-- TAB 2: BUAT & KELOLA UJIAN / TRYOUT (FULL-WIDTH + MODAL) --}}
@if($tab === 'exams')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Daftar Ujian, Tryout & Latihan</h3>
                <p class="text-xs text-slate-500">Klik <strong>Soal &amp; Hasil</strong> untuk menambah soal, memantau siswa, dan mengoreksi essay.</p>
            </div>
            <button type="button" onclick="openTeacherModal('modal-exam')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Buat Ujian / Tryout
            </button>
        </div>

        <div class="p-4 space-y-3">
            @forelse($exams as $ex)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/40 hover:bg-white p-4 sm:p-5 space-y-3 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $ex->subject?->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] uppercase font-bold bg-slate-200/70 text-slate-700">{{ $ex->type }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $ex->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $ex->is_published ? 'Published' : 'Draft' }}
                                </span>
                                <span class="text-xs font-semibold text-slate-500">{{ $ex->standardLink?->standard?->name }} {{ $ex->standardLink?->section?->name }}</span>
                            </div>
                            <h4 class="font-extrabold text-base text-slate-900">{{ $ex->title }}</h4>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $ex->questions_count }} soal · {{ $ex->duration_minutes }} menit · KKM {{ $ex->passing_score }} · Maks. {{ $ex->max_attempts }}x coba · {{ $ex->attempts_count }} pengerjaan
                                @if($ex->starts_at || $ex->ends_at)
                                    <span class="block sm:inline sm:ml-2 text-slate-500">🗓️ {{ $ex->starts_at?->format('d M H:i') ?? 'Sekarang' }} s/d {{ $ex->ends_at?->format('d M H:i') ?? 'Tanpa batas' }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('lms.teacher.exams.questions', $ex->id) }}" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm">
                                Soal &amp; Hasil
                            </a>
                            <a href="{{ route('lms.teacher.exams.edit', $ex->id) }}" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('lms.teacher.exams.toggle', $ex->id) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-3 py-2 rounded-xl border border-amber-200 bg-white text-amber-700 text-xs font-semibold hover:bg-amber-50">
                                    {{ $ex->is_published ? 'Jadikan Draft' : 'Publish' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('lms.teacher.exams.destroy', $ex->id) }}" onsubmit="return confirm('Hapus paket ujian ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl border border-rose-200 bg-white text-rose-600 text-xs font-semibold hover:bg-rose-50">Hapus</button>
                            </form>
                        </div>
                    </div>
                    @if($assignments->count() > 1)
                        <form method="POST" action="{{ route('lms.teacher.exams.duplicate', $ex->id) }}" class="pt-3 border-t border-slate-200/70 flex flex-wrap items-center gap-2 text-xs">
                            @csrf
                            <span class="text-slate-500 font-semibold">Salin ujian + soal ke:</span>
                            <select name="target_assignment_key" required class="rounded-lg border border-slate-300 px-2.5 py-1 bg-white text-xs">
                                @foreach($assignments as $asg)
                                    <option value="{{ $asg->key }}">{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 rounded-lg bg-slate-800 text-white font-bold">Salin</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-12 text-center text-slate-400 text-sm">
                    Belum ada paket ujian/tryout. Klik tombol <strong>+ Buat Ujian / Tryout</strong> di kanan atas.
                </div>
            @endforelse
            @if($exams->hasPages())
                <div class="pt-2">{{ $exams->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Buat Ujian / Tryout -->
    <div id="modal-exam" class="{{ $errors->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-base text-slate-900">Buat Latihan / Ujian / Tryout Baru</h3>
                    <p class="text-xs text-slate-500">Setelah dibuat, Anda langsung diarahkan untuk menambahkan soal PG / Essay.</p>
                </div>
                <button type="button" onclick="closeTeacherModal('modal-exam')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.teacher.exams.store') }}" class="p-6 space-y-3.5 text-sm max-h-[82vh] overflow-y-auto">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas &amp; Mata Pelajaran *</label>
                    <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
                        @foreach($assignments as $asg)
                            <option value="{{ $asg->key }}" {{ $activeAssignment && $activeAssignment->key === $asg->key ? 'selected' : '' }}>{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Judul Ujian / Tryout *</label>
                    <input type="text" name="title" required placeholder="Contoh: Tryout UTS Matematika Bab 1-2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis *</label>
                        <select name="type" id="exam-type-select" required onchange="syncDefaultMaxAttempts()" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="practice">Latihan Soal</option>
                            <option value="tryout">Tryout</option>
                            <option value="quiz">Kuis</option>
                            <option value="uts">UTS</option>
                            <option value="uas">UAS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kisi-Kisi (Opsional)</label>
                        <select name="blueprint_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="">Tanpa Kisi-Kisi</option>
                            @foreach($blueprintOptions as $bp)
                                <option value="{{ $bp->id }}">{{ $bp->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Durasi (Menit) *</label>
                        <input type="number" name="duration_minutes" required value="30" min="5" max="240" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">KKM *</label>
                        <input type="number" name="passing_score" required value="75" min="0" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Maks. Coba *</label>
                        <input type="number" id="exam-max-attempts" name="max_attempts" required value="3" min="1" max="10" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Jadwal Mulai (Opsional)</label>
                        <input type="datetime-local" name="starts_at" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Jadwal Selesai (Opsional)</label>
                        <input type="datetime-local" name="ends_at" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Petunjuk Pengerjaan</label>
                    <textarea name="instructions" rows="2" placeholder="Kerjakan dengan jujur dan teliti..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2"></textarea>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2 text-xs font-semibold text-slate-700">
                    <p class="text-[11px] uppercase tracking-wider text-slate-400 font-bold">Keamanan &amp; Pengaturan Hasil</p>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="shuffle_questions" value="0">
                        <input type="checkbox" name="shuffle_questions" value="1" class="rounded">
                        <span>Acak urutan soal per siswa (anti-nyontek)</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="shuffle_options" value="0">
                        <input type="checkbox" name="shuffle_options" value="1" class="rounded">
                        <span>Acak urutan pilihan jawaban (A–E)</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="show_result_immediately" value="0">
                        <input type="checkbox" id="exam-show-result" name="show_result_immediately" value="1" checked class="rounded">
                        <span>Tampilkan kunci jawaban &amp; pembahasan setelah siswa submit</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_published" value="0">
                        <input type="checkbox" name="is_published" value="1" checked class="rounded">
                        <span>Langsung publikasikan (hapus centang untuk simpan Draft)</span>
                    </label>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeTeacherModal('modal-exam')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">Buat Paket Ujian &amp; Tambah Soal →</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
    function syncDefaultMaxAttempts() {
        const typeEl = document.getElementById('exam-type-select');
        const maxEl = document.getElementById('exam-max-attempts');
        const showEl = document.getElementById('exam-show-result');
        if (!typeEl || !maxEl) return;
        maxEl.value = typeEl.value === 'practice' ? 3 : 1;
        if (showEl) {
            showEl.checked = !['uts', 'uas'].includes(typeEl.value);
        }
    }
    </script>
    @endpush
@endif

{{-- TAB 2B: TUGAS / PR (FULL-WIDTH + MODAL) --}}
@if($tab === 'assignments')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Daftar Tugas / PR (Upload File &amp; Foto)</h3>
                <p class="text-xs text-slate-500">Buat tugas PR dengan batas waktu, siswa bisa upload foto buku tulis atau PDF/Word.</p>
            </div>
            <button type="button" onclick="openTeacherModal('modal-lms-assignment')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Buat Tugas / PR
            </button>
        </div>
        <div class="p-4 space-y-3">
            @forelse($lmsAssignments as $ta)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/40 hover:bg-white p-4 sm:p-5 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $ta->subject?->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $ta->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $ta->is_published ? 'Published' : 'Draft' }}
                                </span>
                                <span class="text-xs font-semibold text-slate-500">{{ $ta->standardLink?->standard?->name }} {{ $ta->standardLink?->section?->name }}</span>
                            </div>
                            <h4 class="font-extrabold text-base text-slate-900">{{ $ta->title }}</h4>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $ta->submissions_count }} pengumpulan · Skor maks {{ (int) $ta->max_score }}
                                @if($ta->due_at)
                                    · Batas: <strong>{{ $ta->due_at->format('d M Y H:i') }}</strong>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('lms.teacher.assignments.submissions', $ta->id) }}" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm">
                                Pengumpulan &amp; Nilai
                            </a>
                            <form method="POST" action="{{ route('lms.teacher.assignments.toggle', $ta->id) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-3 py-2 rounded-xl border border-amber-200 bg-white text-amber-700 text-xs font-semibold hover:bg-amber-50">
                                    {{ $ta->is_published ? 'Jadikan Draft' : 'Publish' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('lms.teacher.assignments.destroy', $ta->id) }}" onsubmit="return confirm('Hapus tugas ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl border border-rose-200 bg-white text-rose-600 text-xs font-semibold hover:bg-rose-50">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-slate-400 text-sm">
                    Belum ada tugas / PR. Klik tombol <strong>+ Buat Tugas / PR</strong> di kanan atas.
                </div>
            @endforelse
            @if($lmsAssignments->hasPages())
                <div class="pt-2">{{ $lmsAssignments->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Buat Tugas / PR -->
    <div id="modal-lms-assignment" class="{{ $errors->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">Buat Tugas / PR Baru</h3>
                <button type="button" onclick="closeTeacherModal('modal-lms-assignment')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.teacher.assignments.store') }}" enctype="multipart/form-data" class="p-6 space-y-3.5 text-sm max-h-[82vh] overflow-y-auto">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas &amp; Mata Pelajaran *</label>
                    <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
                        @foreach($assignments as $asg)
                            <option value="{{ $asg->key }}" {{ $activeAssignment && $activeAssignment->key === $asg->key ? 'selected' : '' }}>{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Judul Tugas / PR *</label>
                    <input type="text" name="title" required placeholder="Contoh: Tugas LKS Halaman 24 (Upload Foto)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Instruksi Tugas</label>
                    <textarea name="description" rows="4" placeholder="Kerjakan di buku tulis, foto dengan jelas, lalu upload di sini..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2"></textarea>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Batas Waktu (Opsional)</label>
                        <input type="datetime-local" name="due_at" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Skor Maksimal</label>
                        <input type="number" name="max_score" value="100" min="1" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1 text-xs">Lampiran Soal (PDF/Word/Gambar, Opsional)</label>
                    <input type="file" name="attachment" class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-1.5">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" checked class="rounded">
                    <span>Langsung publikasikan ke siswa</span>
                </label>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeTeacherModal('modal-lms-assignment')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">Simpan Tugas</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- TAB 3: MATERI (FULL-WIDTH + MODAL) --}}
@if($tab === 'materials')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Daftar Materi Pembelajaran</h3>
                <p class="text-xs text-slate-500">Bagikan catatan, lampiran PDF/PPT/Word, atau video YouTube ke kelas Anda.</p>
            </div>
            <button type="button" onclick="openTeacherModal('modal-material')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Tambah Materi
            </button>
        </div>
        <div class="p-4 space-y-3">
            @forelse($materials as $m)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/40 hover:bg-white p-4 space-y-2.5 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="text-xs font-bold text-brand">{{ $m->subject?->name }} · {{ $m->standardLink?->standard?->name }} {{ $m->standardLink?->section?->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $m->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $m->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </div>
                            <a href="{{ route('lms.materials.show', $m->id) }}" class="font-bold text-slate-900 hover:text-brand">{{ $m->title }}</a>
                            @if($m->summary)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $m->summary }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <a href="{{ route('lms.teacher.materials.edit', $m->id) }}" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('lms.teacher.materials.toggle', $m->id) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-amber-200 bg-white font-semibold text-amber-700 hover:bg-amber-50">{{ $m->is_published ? 'Jadikan Draft' : 'Publish' }}</button>
                            </form>
                            <form method="POST" action="{{ route('lms.teacher.materials.destroy', $m->id) }}" onsubmit="return confirm('Hapus materi ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-rose-200 bg-white font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                            </form>
                        </div>
                    </div>
                    @if($assignments->count() > 1)
                        <form method="POST" action="{{ route('lms.teacher.materials.duplicate', $m->id) }}" class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center gap-2 text-xs">
                            @csrf
                            <span class="text-slate-500 font-semibold">Salin ke:</span>
                            <select name="target_assignment_key" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs">
                                @foreach($assignments as $asg)
                                    <option value="{{ $asg->key }}">{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold">Salin</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-12 text-center text-slate-400 text-sm">Belum ada materi. Klik <strong>+ Tambah Materi</strong> di kanan atas.</div>
            @endforelse
            @if($materials->hasPages())
                <div class="pt-2">{{ $materials->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah Materi -->
    <div id="modal-material" class="{{ $errors->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ __('portal.create_material') }}</h3>
                <button type="button" onclick="closeTeacherModal('modal-material')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.teacher.materials.store') }}" enctype="multipart/form-data" class="p-6 space-y-3.5 text-sm max-h-[82vh] overflow-y-auto">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas &amp; Mata Pelajaran *</label>
                    <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas &amp; Mata Pelajaran --</option>
                        @foreach($assignments as $asg)
                            <option value="{{ $asg->key }}" {{ $activeAssignment && $activeAssignment->key === $asg->key ? 'selected' : '' }}>{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Judul Materi *</label>
                    <input type="text" name="title" required placeholder="Contoh: Bab 1 — Persamaan Kuadrat" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Ringkasan Singkat</label>
                    <input type="text" name="summary" placeholder="Ringkasan materi (opsional)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Isi Materi *</label>
                    <textarea name="content" required rows="5" placeholder="Isi materi pembelajaran..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2"></textarea>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Link YouTube (Opsional)</label>
                        <input type="url" name="youtube_url" placeholder="https://youtube.com/watch?v=..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 text-xs">Lampiran File (PDF/PPT/DOC/IMG)</label>
                        <input type="file" name="attachment" class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-1.5">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" checked class="rounded">
                    <span>Langsung publikasikan ke siswa</span>
                </label>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeTeacherModal('modal-material')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ __('portal.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- TAB 4: KISI-KISI (FULL-WIDTH + MODAL MULTI-INDIKATOR) --}}
@if($tab === 'blueprints')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Daftar Kisi-Kisi Ujian</h3>
                <p class="text-xs text-slate-500">Susun kisi-kisi multi-indikator KD sebagai panduan belajar siswa sebelum ujian.</p>
            </div>
            <button type="button" onclick="openTeacherModal('modal-blueprint')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Buat Kisi-Kisi
            </button>
        </div>
        <div class="p-4 space-y-3">
            @forelse($blueprints as $bp)
                <div class="rounded-2xl border border-slate-200/90 bg-slate-50/40 hover:bg-white p-4 space-y-2.5 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="text-xs font-bold text-brand">{{ $bp->subject?->name }} · {{ strtoupper($bp->exam_category) }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $bp->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $bp->is_published ? 'Published' : 'Draft' }}
                                </span>
                                <span class="text-[11px] text-slate-400">{{ count($bp->indicators ?? []) }} indikator</span>
                            </div>
                            <a href="{{ route('lms.blueprints.show', $bp->id) }}" class="font-bold text-slate-900 hover:text-brand">{{ $bp->title }}</a>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <a href="{{ route('lms.teacher.blueprints.edit', $bp->id) }}" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('lms.teacher.blueprints.toggle', $bp->id) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-amber-200 bg-white font-semibold text-amber-700 hover:bg-amber-50">{{ $bp->is_published ? 'Jadikan Draft' : 'Publish' }}</button>
                            </form>
                            <form method="POST" action="{{ route('lms.teacher.blueprints.destroy', $bp->id) }}" onsubmit="return confirm('Hapus kisi-kisi ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-rose-200 bg-white font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                            </form>
                        </div>
                    </div>
                    @if($assignments->count() > 1)
                        <form method="POST" action="{{ route('lms.teacher.blueprints.duplicate', $bp->id) }}" class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center gap-2 text-xs">
                            @csrf
                            <span class="text-slate-500 font-semibold">Salin ke:</span>
                            <select name="target_assignment_key" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white text-xs">
                                @foreach($assignments as $asg)
                                    <option value="{{ $asg->key }}">{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold">Salin</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-12 text-center text-slate-400 text-sm">Belum ada kisi-kisi. Klik <strong>+ Buat Kisi-Kisi</strong> di kanan atas.</div>
            @endforelse
            @if($blueprints->hasPages())
                <div class="pt-2">{{ $blueprints->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Buat Kisi-Kisi -->
    <div id="modal-blueprint" class="{{ $errors->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ __('portal.create_blueprint') }} (Multi-Indikator)</h3>
                <button type="button" onclick="closeTeacherModal('modal-blueprint')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.teacher.blueprints.store') }}" class="p-6 space-y-3.5 text-sm max-h-[82vh] overflow-y-auto">
                @csrf
                <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                    <option value="">-- Pilih Kelas &amp; Mata Pelajaran --</option>
                    @foreach($assignments as $asg)
                        <option value="{{ $asg->key }}" {{ $activeAssignment && $activeAssignment->key === $asg->key ? 'selected' : '' }}>{{ $asg->class_name }} — {{ $asg->subject_name }}</option>
                    @endforeach
                </select>
                <div class="grid sm:grid-cols-2 gap-3">
                    <input type="text" name="title" required placeholder="Judul Kisi-Kisi (mis. Kisi-Kisi UTS)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    <select name="exam_category" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="latihan">Latihan</option>
                        <option value="ulangan_harian">Ulangan Harian</option>
                        <option value="uts">UTS</option>
                        <option value="uas">UAS</option>
                        <option value="tryout">Tryout</option>
                    </select>
                </div>
                <textarea name="description" rows="2" placeholder="Deskripsi kisi-kisi (opsional)..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs"></textarea>

                <div class="pt-1">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold uppercase text-slate-500">Baris Indikator KD</span>
                        <button type="button" onclick="addBpRow()" class="px-2.5 py-1 rounded-lg bg-blue-50 text-brand font-bold text-xs hover:bg-blue-100">+ Tambah Baris</button>
                    </div>
                    <div id="bp-rows" class="space-y-2.5">
                        <div class="bp-row rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                            <input type="text" name="competency[]" required placeholder="Kompetensi Dasar / Topik" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                            <textarea name="indicator[]" required rows="2" placeholder="Indikator soal..." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs"></textarea>
                            <div class="grid grid-cols-3 gap-1.5">
                                <input type="text" name="level[]" required value="L2" placeholder="Level" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                                <input type="text" name="question_form[]" required value="PG" placeholder="Bentuk" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                                <input type="text" name="question_numbers[]" required value="1-5" placeholder="No. Soal" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                            </div>
                        </div>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" checked class="rounded">
                    <span>Langsung publikasikan ke siswa</span>
                </label>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeTeacherModal('modal-blueprint')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ __('portal.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
    function addBpRow() {
        const c = document.getElementById('bp-rows');
        const d = document.createElement('div');
        d.className = 'bp-row rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2';
        d.innerHTML = `
            <div class="flex items-center gap-1.5">
                <input type="text" name="competency[]" required placeholder="Kompetensi Dasar / Topik" class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                <button type="button" onclick="this.closest('.bp-row').remove()" class="text-xs font-bold text-rose-600 px-2">×</button>
            </div>
            <textarea name="indicator[]" required rows="2" placeholder="Indikator soal..." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs"></textarea>
            <div class="grid grid-cols-3 gap-1.5">
                <input type="text" name="level[]" required value="L2" placeholder="Level" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                <input type="text" name="question_form[]" required value="PG" placeholder="Bentuk" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                <input type="text" name="question_numbers[]" required value="-" placeholder="No. Soal" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
            </div>`;
        c.appendChild(d);
    }
    </script>
    @endpush
@endif

{{-- TAB 5: BUKU NILAI GAYA EXCEL (GRADEBOOK SPREADSHEET MATRIX) --}}
@if($tab === 'grades')
    <!-- Bar Atas: Pilih Kelas & Mapel + Tambah Kategori Penilaian + Export CSV -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 mb-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="grades">
                <label class="text-xs font-bold text-slate-500 uppercase">Kelas & Mapel:</label>
                <select name="assignment_key" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-semibold bg-white">
                    @foreach($assignments as $asg)
                        <option value="{{ $asg->key }}" {{ $selectedAssignment && $selectedAssignment->key === $asg->key ? 'selected' : '' }}>
                            {{ $asg->class_name }} — {{ $asg->subject_name }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($selectedAssignment)
                <a href="{{ route('lms.teacher.grades.export', ['assignment_key' => $selectedAssignment->key]) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-sm hover:bg-emerald-700">
                    📥 Export Excel (CSV)
                </a>
            @endif
        </div>

        @if($selectedAssignment)
            <!-- Form Tambah Kolom Kategori Penilaian -->
            <form method="POST" action="{{ route('lms.teacher.grade_categories.store') }}" class="pt-4 border-t border-slate-100 flex flex-wrap items-end gap-2 text-xs">
                @csrf
                <input type="hidden" name="assignment_key" value="{{ $selectedAssignment->key }}">
                <div class="flex-1 min-w-[180px]">
                    <label class="block font-semibold text-slate-600 mb-1">Tambah Kolom Kategori Penilaian</label>
                    <input type="text" name="name" required placeholder="Contoh: Tugas 2, UH 2, Praktik, UAS" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="w-28">
                    <label class="block font-semibold text-slate-600 mb-1">Bobot (%)</label>
                    <input type="number" name="weight" required value="25" min="1" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl btn-brand font-bold text-xs shadow-sm">+ Tambah Kolom</button>
            </form>
        @endif
    </div>

    <!-- Spreadsheet Matrix -->
    @if($selectedAssignment)
        <form method="POST" action="{{ route('lms.teacher.grades.bulk') }}" class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            @csrf
            <input type="hidden" name="assignment_key" value="{{ $selectedAssignment->key }}">

            <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
                <div>
                    <h3 class="font-extrabold text-sm text-slate-900">📊 Buku Nilai: {{ $selectedAssignment->class_name }} — {{ $selectedAssignment->subject_name }}</h3>
                    <p class="text-[11px] text-slate-500">Ketik nilai langsung di kotak (0–100). Tekan <strong>Enter</strong> atau <strong>Panah Atas/Bawah</strong> untuk pindah baris seperti Excel.</p>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl btn-brand text-xs font-bold shadow">
                    💾 Simpan Semua Nilai
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-slate-100 border-b border-slate-200 text-xs text-slate-600">
                        <tr>
                            <th class="px-4 py-3 border-r border-slate-200 w-10 text-center">#</th>
                            <th class="px-4 py-3 border-r border-slate-200 min-w-[200px]">Siswa</th>
                            @foreach($gradeCategories as $cat)
                                <th class="px-3 py-3 border-r border-slate-200 text-center min-w-[115px]">
                                    <div class="font-bold text-slate-900">{{ $cat->name }}</div>
                                    <div class="text-[10px] text-slate-500">Bobot {{ (int) $cat->weight }}%</div>
                                </th>
                            @endforeach
                            <th class="px-4 py-3 text-center bg-blue-50/70 font-bold text-brand min-w-[100px]">Rata-Rata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($gradebookStudents as $rowIdx => $stu)
                            @php
                                $weightedSum = 0.0;
                                $weightTotal = 0.0;
                                foreach ($gradeCategories as $cat) {
                                    $v = $gradeMatrix[$stu->id][$cat->id] ?? null;
                                    if ($v !== null) {
                                        $weightedSum += ((float) $v * (float) $cat->weight);
                                        $weightTotal += (float) $cat->weight;
                                    }
                                }
                                $rowAvg = $weightTotal > 0 ? round($weightedSum / $weightTotal, 1) : null;
                            @endphp
                            <tr class="hover:bg-blue-50/20">
                                <td class="px-4 py-2.5 border-r border-slate-200 text-center text-xs text-slate-400">{{ $rowIdx + 1 }}</td>
                                <td class="px-4 py-2.5 border-r border-slate-200">
                                    <p class="font-semibold text-slate-900 text-xs">{{ trim(($stu->userprofile?->firstname ?? $stu->name).' '.($stu->userprofile?->lastname ?? '')) }}</p>
                                    <p class="text-[11px] font-mono text-slate-400">{{ $stu->registration_number }}</p>
                                </td>
                                @foreach($gradeCategories as $colIdx => $cat)
                                    @php $val = $gradeMatrix[$stu->id][$cat->id] ?? ''; @endphp
                                    <td class="p-1.5 border-r border-slate-200 text-center">
                                        <input type="number"
                                               name="scores[{{ $stu->id }}][{{ $cat->id }}]"
                                               value="{{ $val }}"
                                               min="0" max="100" step="0.5"
                                               data-row="{{ $rowIdx }}"
                                               data-col="{{ $colIdx }}"
                                               data-weight="{{ $cat->weight }}"
                                               placeholder="-"
                                               class="excel-cell w-20 text-center rounded-lg border border-slate-200 py-1.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-blue-50/40">
                                    </td>
                                @endforeach
                                <td class="px-4 py-2.5 text-center bg-blue-50/40 font-extrabold text-sm row-avg" data-row-avg="{{ $rowIdx }}">
                                    @if($rowAvg !== null)
                                        <span class="{{ $rowAvg >= 75 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $rowAvg }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $gradeCategories->count() + 3 }}" class="px-5 py-8 text-center text-slate-400 text-sm">
                                    Belum ada siswa terdaftar di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($gradeCategories->count() > 0)
                <div class="p-4 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-2 text-xs">
                        @foreach($gradeCategories as $cat)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600">
                                {{ $cat->name }}
                                <button type="button" onclick="if(confirm('Hapus kolom {{ $cat->name }}?')) document.getElementById('del-cat-{{ $cat->id }}').submit();" class="text-rose-500 font-bold hover:text-rose-700">×</button>
                            </span>
                        @endforeach
                    </div>
                    <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand text-xs font-bold shadow">
                        💾 Simpan Semua Nilai
                    </button>
                </div>
            @endif
        </form>

        @foreach($gradeCategories as $cat)
            <form id="del-cat-{{ $cat->id }}" method="POST" action="{{ route('lms.teacher.grade_categories.destroy', $cat->id) }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endforeach

        @push('scripts')
        <script>
        (function() {
            const cells = document.querySelectorAll('.excel-cell');
            cells.forEach(cell => {
                cell.addEventListener('keydown', e => {
                    const r = Number(cell.dataset.row);
                    const c = Number(cell.dataset.col);
                    if (e.key === 'Enter' || e.key === 'ArrowDown') {
                        e.preventDefault();
                        const next = document.querySelector(`.excel-cell[data-row="${r + 1}"][data-col="${c}"]`);
                        if (next) { next.focus(); next.select(); }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        const prev = document.querySelector(`.excel-cell[data-row="${r - 1}"][data-col="${c}"]`);
                        if (prev) { prev.focus(); prev.select(); }
                    }
                });
                cell.addEventListener('input', () => {
                    const r = cell.dataset.row;
                    const rowCells = document.querySelectorAll(`.excel-cell[data-row="${r}"]`);
                    let sum = 0, wTotal = 0;
                    rowCells.forEach(rc => {
                        if (rc.value !== '') {
                            const v = parseFloat(rc.value);
                            const w = parseFloat(rc.dataset.weight || '1');
                            if (!isNaN(v)) { sum += v * w; wTotal += w; }
                        }
                    });
                    const avgEl = document.querySelector(`[data-row-avg="${r}"]`);
                    if (avgEl) {
                        if (wTotal > 0) {
                            const avg = (sum / wTotal).toFixed(1);
                            avgEl.innerHTML = `<span class="${avg >= 75 ? 'text-emerald-600' : 'text-rose-600'}">${avg}</span>`;
                        } else {
                            avgEl.innerHTML = '<span class="text-slate-400">-</span>';
                        }
                    }
                });
            });
        })();
        </script>
        @endpush
    @endif
@endif

@push('scripts')
<script>
function openTeacherModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function closeTeacherModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="modal-"]').forEach(el => {
            if (!el.classList.contains('hidden')) {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }
        });
    }
});
</script>
@endpush
@endsection
