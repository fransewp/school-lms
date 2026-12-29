@extends('portal.layouts.app')

@section('title', 'Pengumuman Sekolah')
@section('header', 'Pengumuman Sekolah')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul atau isi pengumuman..." class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
            <select name="audience" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                <option value="">Semua Target</option>
                <option value="all" {{ $audience === 'all' ? 'selected' : '' }}>Semua (Guru &amp; Siswa)</option>
                <option value="teachers" {{ $audience === 'teachers' ? 'selected' : '' }}>Khusus Guru</option>
                <option value="students" {{ $audience === 'students' ? 'selected' : '' }}>Khusus Siswa</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">Filter</button>
            @if($search !== '' || $audience !== '')
                <a href="{{ route('lms.admin.announcements.index') }}" class="text-xs font-semibold text-slate-500 hover:underline px-1">Reset</a>
            @endif
        </form>
        <button type="button" onclick="openAnnModal()" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
            + Buat Pengumuman
        </button>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($announcements as $ann)
            @php
                $audLabel = match($ann->audience) {
                    'teachers' => ['Khusus Guru', 'bg-indigo-50 text-indigo-700'],
                    'students' => ['Khusus Siswa', 'bg-sky-50 text-sky-700'],
                    default => ['Semua (Guru & Siswa)', 'bg-emerald-50 text-emerald-700'],
                };
            @endphp
            <div class="p-5 hover:bg-slate-50/70 transition flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        @if($ann->is_pinned)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">PINNED</span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $audLabel[1] }}">{{ $audLabel[0] }}</span>
                        <span class="text-xs text-slate-400">{{ $ann->published_at?->format('d M Y H:i') }}</span>
                    </div>
                    <h3 class="font-extrabold text-base text-slate-900">{{ $ann->title }}</h3>
                    <p class="text-sm text-slate-600 mt-1 whitespace-pre-line">{{ $ann->content }}</p>
                </div>
                <div class="flex items-center gap-2 text-xs flex-shrink-0">
                    <form method="POST" action="{{ route('lms.admin.announcements.toggle_pin', $ann->id) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white font-semibold text-slate-700 hover:bg-slate-50">
                            {{ $ann->is_pinned ? 'Lepas Pin' : 'Sematkan' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('lms.admin.announcements.destroy', $ann->id) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-rose-200 bg-white font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="py-12 text-center text-slate-400 text-sm">
                Belum ada pengumuman sekolah. Klik <strong>+ Buat Pengumuman</strong> di kanan atas.
            </div>
        @endforelse
    </div>
    @if($announcements->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $announcements->links('pagination::tailwind') }}</div>
    @endif
</div>

<!-- Modal Buat Pengumuman -->
<div id="modal-announcement" class="{{ $errors->any() ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-extrabold text-base text-slate-900">Buat Pengumuman Sekolah</h3>
            <button type="button" onclick="closeAnnModal()" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
        </div>
        <form method="POST" action="{{ route('lms.admin.announcements.store') }}" class="p-6 space-y-3.5 text-sm">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Judul Pengumuman *</label>
                <input type="text" name="title" required placeholder="Contoh: Jadwal Pelaksanaan UTS Semester Ganjil" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Target Penerima *</label>
                <select name="audience" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                    <option value="all">Semua (Guru &amp; Siswa)</option>
                    <option value="teachers">Khusus Guru</option>
                    <option value="students">Khusus Siswa</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Isi Pengumuman *</label>
                <textarea name="content" required rows="4" placeholder="Tulis pengumuman resmi sekolah di sini..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                <input type="hidden" name="is_pinned" value="0">
                <input type="checkbox" name="is_pinned" value="1" class="rounded">
                <span>Sematkan di urutan paling atas (Pin)</span>
            </label>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeAnnModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">Publikasikan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openAnnModal() {
    const el = document.getElementById('modal-announcement');
    if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
}
function closeAnnModal() {
    const el = document.getElementById('modal-announcement');
    if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeAnnModal();
});
</script>
@endpush
