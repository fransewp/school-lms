@extends('portal.layouts.app')

@section('title', 'Edit Materi — '.$material->title)
@section('header', 'Edit Materi Belajar')

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.teacher.index', ['tab' => 'materials']) }}" class="text-sm font-semibold text-brand hover:underline">← Kembali ke Daftar Materi</a>
</div>

<div class="max-w-3xl bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm">
    <form method="POST" action="{{ route('lms.teacher.materials.update', $material->id) }}" enctype="multipart/form-data" class="space-y-4 text-sm">
        @csrf @method('PUT')

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Kelas & Mata Pelajaran</label>
            @php $currentKey = $material->standard_link_id.':'.$material->subject_id; @endphp
            <select name="assignment_key" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 bg-white">
                @foreach($assignments as $asg)
                    <option value="{{ $asg->key }}" {{ $currentKey === $asg->key ? 'selected' : '' }}>
                        {{ $asg->class_name }} — {{ $asg->subject_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Judul Materi</label>
            <input type="text" name="title" value="{{ old('title', $material->title) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Ringkasan Singkat</label>
            <input type="text" name="summary" value="{{ old('summary', $material->summary) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Isi Materi</label>
            <textarea name="content" rows="8" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">{{ old('content', $material->content) }}</textarea>
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Link YouTube (Opsional)</label>
            <input type="url" name="youtube_url" value="{{ old('youtube_url', $material->youtube_url) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
        </div>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Tambah Lampiran Baru (Opsional)</label>
            @if($material->attachments->count() > 0)
                <p class="text-xs text-slate-500 mb-1.5">Lampiran saat ini: {{ $material->attachments->pluck('original_name')->implode(', ') }}</p>
            @endif
            <input type="file" name="attachment" class="w-full text-xs text-slate-600">
        </div>

        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $material->is_published) ? 'checked' : '' }} class="rounded">
            <span>Publikasikan ke siswa (nonaktifkan untuk simpan sebagai Draft)</span>
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand font-bold text-xs shadow">Simpan Perubahan</button>
            <a href="{{ route('lms.teacher.index', ['tab' => 'materials']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
