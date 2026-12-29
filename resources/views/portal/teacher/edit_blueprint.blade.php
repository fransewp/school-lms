@extends('portal.layouts.app')

@section('title', 'Edit Kisi-Kisi — '.$blueprint->title)
@section('header', 'Edit Kisi-Kisi Ujian (Multi-Indikator)')

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.teacher.index', ['tab' => 'blueprints']) }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Kisi-Kisi</a>
</div>

<div class="max-w-4xl bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm">
    <form method="POST" action="{{ route('lms.teacher.blueprints.update', $blueprint->id) }}" class="space-y-4 text-sm">
        @csrf @method('PUT')

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kelas & Mata Pelajaran</label>
                @php $currentKey = $blueprint->standard_link_id.':'.$blueprint->subject_id; @endphp
                <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                    @foreach($assignments as $asg)
                        <option value="{{ $asg->key }}" {{ $currentKey === $asg->key ? 'selected' : '' }}>
                            {{ $asg->class_name }} — {{ $asg->subject_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kategori Ujian</label>
                <select name="exam_category" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                    @foreach(['latihan' => 'Latihan', 'ulangan_harian' => 'Ulangan Harian', 'uts' => 'UTS', 'uas' => 'UAS', 'tryout' => 'Tryout'] as $val => $lbl)
                        <option value="{{ $val }}" {{ $blueprint->exam_category === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Judul Kisi-Kisi</label>
            <input type="text" name="title" value="{{ old('title', $blueprint->title) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Deskripsi (Opsional)</label>
            <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('description', $blueprint->description) }}</textarea>
        </div>

        <!-- Multi-Indikator Dinamis -->
        <div class="pt-2">
            <div class="flex items-center justify-between mb-2">
                <label class="font-bold text-slate-800">Daftar Indikator Kisi-Kisi</label>
                <button type="button" onclick="addIndicatorRow()" class="px-3 py-1.5 rounded-lg bg-blue-50 text-brand font-bold text-xs hover:bg-blue-100">
                    + Tambah Baris Indikator
                </button>
            </div>
            <div id="indicator-rows" class="space-y-3">
                @foreach(($blueprint->indicators ?: [['competency' => '', 'indicator' => '', 'level' => 'L2', 'form' => 'Pilihan Ganda', 'numbers' => '1-5']]) as $item)
                    <div class="indicator-row rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <input type="text" name="competency[]" value="{{ $item['competency'] ?? '' }}" required placeholder="Kompetensi Dasar / Topik" class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                            <button type="button" onclick="removeIndicatorRow(this)" class="text-xs font-bold text-rose-600 px-2 py-1 hover:bg-rose-50 rounded">Hapus</button>
                        </div>
                        <textarea name="indicator[]" rows="2" required placeholder="Indikator soal..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">{{ $item['indicator'] ?? '' }}</textarea>
                        <div class="grid grid-cols-3 gap-2">
                            <input type="text" name="level[]" value="{{ $item['level'] ?? 'L2' }}" placeholder="Level (L1/L2/L3)" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                            <input type="text" name="question_form[]" value="{{ $item['form'] ?? 'Pilihan Ganda' }}" placeholder="Bentuk Soal" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                            <input type="text" name="question_numbers[]" value="{{ $item['numbers'] ?? '-' }}" placeholder="No. Soal / Bobot" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $blueprint->is_published) ? 'checked' : '' }} class="rounded">
            <span>Publikasikan ke siswa</span>
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand font-bold text-xs shadow">Simpan Kisi-Kisi</button>
            <a href="{{ route('lms.teacher.index', ['tab' => 'blueprints']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function addIndicatorRow() {
    const container = document.getElementById('indicator-rows');
    const div = document.createElement('div');
    div.className = 'indicator-row rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2';
    div.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <input type="text" name="competency[]" required placeholder="Kompetensi Dasar / Topik" class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
            <button type="button" onclick="removeIndicatorRow(this)" class="text-xs font-bold text-rose-600 px-2 py-1 hover:bg-rose-50 rounded">Hapus</button>
        </div>
        <textarea name="indicator[]" rows="2" required placeholder="Indikator soal..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs"></textarea>
        <div class="grid grid-cols-3 gap-2">
            <input type="text" name="level[]" value="L2" placeholder="Level (L1/L2/L3)" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <input type="text" name="question_form[]" value="Pilihan Ganda" placeholder="Bentuk Soal" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <input type="text" name="question_numbers[]" value="-" placeholder="No. Soal / Bobot" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
        </div>`;
    container.appendChild(div);
}
function removeIndicatorRow(btn) {
    const rows = document.querySelectorAll('.indicator-row');
    if (rows.length > 1) btn.closest('.indicator-row').remove();
}
</script>
@endpush
