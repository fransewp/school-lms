@extends('portal.layouts.app')

@section('title', __('portal.master_data'))
@section('header', __('portal.master_data'))

@section('content')
@php
    $hasFormErrors = $errors->any();
@endphp

<!-- Tabs Navigation -->
<div class="bg-white rounded-2xl border border-slate-200 p-2 mb-5 flex flex-wrap gap-1.5 text-sm font-semibold">
    @php
        $tabs = [
            'teachers' => ['👨‍🏫', 'Guru', $counts['teachers']],
            'students' => ['👨‍🎓', 'Siswa', $counts['students']],
            'classes' => ['🏫', 'Kelas', $counts['classes']],
            'subjects' => ['📖', 'Mata Pelajaran', $counts['subjects']],
            'assignments' => ['📌', 'Penugasan Guru', $counts['assignments']],
            'academic_years' => ['📅', 'Tahun Ajaran', $counts['academic_years']],
        ];
    @endphp
    @foreach($tabs as $key => [$icon, $label, $total])
        <a href="{{ route('lms.admin.master', ['tab' => $key]) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl transition {{ $tab === $key ? 'bg-brand text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>{{ $icon }}</span>
            <span>{{ $label }}</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $total }}</span>
        </a>
    @endforeach
</div>

{{-- ==================== TAB 1: GURU ==================== --}}
@if($tab === 'teachers')
    @php
        $openTeacherModal = $editingTeacher || $hasFormErrors;
        $editTeacherName = $editingTeacher ? trim(($editingTeacher->userprofile?->firstname ?? $editingTeacher->name).' '.($editingTeacher->userprofile?->lastname ?? '')) : '';
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <!-- Toolbar -->
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="teachers">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, email, NIP, atau HP..." class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
                <select name="gender" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Gender</option>
                    <option value="male" {{ $filterGender === 'male' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="female" {{ $filterGender === 'female' ? 'selected' : '' }}>Perempuan</option>
                </select>
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $filterStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $filterStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <select name="per_page" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                    @foreach([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">Filter</button>
                @if($search !== '' || $filterGender !== '' || $filterStatus !== '')
                    <a href="{{ route('lms.admin.master', ['tab' => 'teachers']) }}" class="text-xs font-semibold text-slate-500 hover:underline px-1">Reset</a>
                @endif
            </form>
            <button type="button" onclick="openModal('modal-teacher')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Tambah Guru
            </button>
        </div>

        <!-- Full-Width Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">NIP</th>
                        <th class="px-4 py-3.5">Nama & Email</th>
                        <th class="px-4 py-3.5">L/P & Tgl Lahir</th>
                        <th class="px-4 py-3.5">Kontak & Alamat</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($teachers as $t)
                        @php $p = $t->userprofile; @endphp
                        <tr class="hover:bg-slate-50 {{ $t->status !== 'active' ? 'opacity-60' : '' }}">
                            <td class="px-4 py-3.5 font-mono text-xs text-slate-600 whitespace-nowrap">
                                {{ $t->registration_number ?: ($p?->registration_number ?: '-') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ trim(($p?->firstname ?? $t->name).' '.($p?->lastname ?? '')) }}</div>
                                <div class="text-xs text-slate-500">{{ $t->email }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                @if($p?->gender)
                                    <span class="px-2 py-0.5 rounded-md font-bold {{ $p->gender === 'male' ? 'bg-blue-50 text-blue-700' : 'bg-pink-50 text-pink-700' }}">
                                        {{ $p->gender === 'male' ? 'L' : 'P' }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                                @if($p?->date_of_birth)
                                    <span class="ml-1 text-slate-500">{{ $p->date_of_birth->format('d M Y') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                <div class="font-medium text-slate-800">{{ $t->mobile_no ?: '-' }}</div>
                                @if($p?->address)
                                    <div class="text-slate-400 truncate max-w-[220px]" title="{{ $p->address }}">{{ $p->address }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $t->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $t->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2.5">
                                    <a href="{{ route('lms.admin.master', array_merge(request()->query(), ['tab' => 'teachers', 'edit_id' => $t->id])) }}" class="text-xs font-semibold text-brand hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('lms.admin.master.users.toggle_status', $t->id) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold {{ $t->status === 'active' ? 'text-slate-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $t->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.admin.master.users.reset_password', $t->id) }}" onsubmit="return confirm('Reset password guru ini menjadi password123?')">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-amber-600 hover:underline">Reset PW</button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.admin.master.users.destroy', $t->id) }}" onsubmit="return confirm('Hapus guru ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada data guru yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div>Menampilkan {{ $teachers->firstItem() ?? 0 }}–{{ $teachers->lastItem() ?? 0 }} dari {{ $teachers->total() }} guru</div>
            @if($teachers->hasPages())
                <div>{{ $teachers->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah/Edit Guru -->
    <div id="modal-teacher" class="{{ $openTeacherModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ $editingTeacher ? '✏️ Edit Data Guru' : '➕ Tambah Guru Baru' }}</h3>
                @if($editingTeacher)
                    <a href="{{ route('lms.admin.master', ['tab' => 'teachers']) }}" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</a>
                @else
                    <button type="button" onclick="closeModal('modal-teacher')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                @endif
            </div>
            <form method="POST" action="{{ $editingTeacher ? route('lms.admin.master.teachers.update', $editingTeacher->id) : route('lms.admin.master.teachers.store') }}" class="p-6 space-y-4 text-sm">
                @csrf
                @if($editingTeacher) @method('PUT') @endif
                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="fullname" value="{{ old('fullname', $editTeacherName) }}" required placeholder="Contoh: Rina Wijaya, S.Pd." class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" value="{{ old('email', $editingTeacher?->email) }}" required placeholder="rina@smaharapan.co.id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIP (Opsional)</label>
                        <input type="text" name="registration_number" value="{{ old('registration_number', $editingTeacher?->registration_number) }}" placeholder="NIP-19890101002" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="gender" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                            <option value="">-- Pilih --</option>
                            <option value="male" {{ old('gender', $editingTeacher?->userprofile?->gender) === 'male' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="female" {{ old('gender', $editingTeacher?->userprofile?->gender) === 'female' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $editingTeacher?->userprofile?->date_of_birth?->format('Y-m-d')) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="mobile_no" value="{{ old('mobile_no', $editingTeacher?->mobile_no) }}" placeholder="081234567890" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $editingTeacher ? 'Password Baru (Opsional)' : 'Password (Default: password123)' }}</label>
                        <input type="password" name="password" placeholder="{{ $editingTeacher ? 'Kosongkan jika tidak diganti' : 'Kosongkan untuk password123' }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Alamat</label>
                        <textarea name="address" rows="2" placeholder="Jl. ..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('address', $editingTeacher?->userprofile?->address) }}</textarea>
                    </div>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    @if($editingTeacher)
                        <a href="{{ route('lms.admin.master', ['tab' => 'teachers']) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
                    @else
                        <button type="button" onclick="closeModal('modal-teacher')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ $editingTeacher ? 'Simpan Perubahan' : 'Simpan Guru' }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ==================== TAB 2: SISWA ==================== --}}
@if($tab === 'students')
    @php
        $openStudentModal = $editingStudent || ($hasFormErrors && ! $errors->has('csv_file'));
        $openImportModal = $errors->has('csv_file');
        $editStuName = $editingStudent ? trim(($editingStudent->userprofile?->firstname ?? $editingStudent->name).' '.($editingStudent->userprofile?->lastname ?? '')) : '';
        $editStuClassId = $editingStudent?->studentAcademicLatest?->standardLink_id;
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <!-- Toolbar & Multi-Filter -->
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="students">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIS, NISN, email, HP, ortu..." class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $filterClassId === $cls->id ? 'selected' : '' }}>
                            {{ $cls->standard?->name }} {{ $cls->section?->name }}
                        </option>
                    @endforeach
                </select>
                <select name="gender" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Gender</option>
                    <option value="male" {{ $filterGender === 'male' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="female" {{ $filterGender === 'female' ? 'selected' : '' }}>Perempuan</option>
                </select>
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $filterStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $filterStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <select name="per_page" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                    @foreach([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">Filter</button>
                @if($search !== '' || $filterClassId || $filterGender !== '' || $filterStatus !== '')
                    <a href="{{ route('lms.admin.master', ['tab' => 'students']) }}" class="text-xs font-semibold text-slate-500 hover:underline px-1">Reset</a>
                @endif
            </form>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('lms.admin.master.students.export_csv', array_filter(['class_id' => $filterClassId])) }}" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold whitespace-nowrap">
                    📤 Export CSV
                </a>
                <button type="button" onclick="openModal('modal-promote-class')" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold whitespace-nowrap">
                    🎓 Naik Kelas Massal
                </button>
                <button type="button" onclick="openModal('modal-import-csv')" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold whitespace-nowrap">
                    📥 Import CSV
                </button>
                <button type="button" onclick="openModal('modal-student')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                    + Tambah Siswa
                </button>
            </div>
        </div>

        <!-- Full-Width Student Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">NIS / NISN</th>
                        <th class="px-4 py-3.5">Siswa</th>
                        <th class="px-4 py-3.5">L/P & Tgl Lahir</th>
                        <th class="px-4 py-3.5">Kelas</th>
                        <th class="px-4 py-3.5">Kontak & Orang Tua</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $s)
                        @php
                            $sl = $s->studentAcademicLatest?->standardLink;
                            $p = $s->userprofile;
                        @endphp
                        <tr class="hover:bg-slate-50 {{ $s->status !== 'active' ? 'opacity-60' : '' }}">
                            <td class="px-4 py-3.5 font-mono text-xs whitespace-nowrap">
                                <div class="font-semibold text-slate-700">{{ $s->registration_number ?: '-' }}</div>
                                @if($p?->EMIS_number)
                                    <div class="text-[11px] text-slate-400">NISN: {{ $p->EMIS_number }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ trim(($p?->firstname ?? $s->name).' '.($p?->lastname ?? '')) }}</div>
                                <div class="text-xs text-slate-500">{{ $s->email }}</div>
                                @if($p?->address)
                                    <div class="text-[11px] text-slate-400 truncate max-w-[210px]" title="{{ $p->address }}">{{ $p->address }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                @if($p?->gender)
                                    <span class="px-2 py-0.5 rounded-md font-bold {{ $p->gender === 'male' ? 'bg-blue-50 text-blue-700' : 'bg-pink-50 text-pink-700' }}">
                                        {{ $p->gender === 'male' ? 'L' : 'P' }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                                @if($p?->date_of_birth)
                                    <div class="text-slate-500 mt-1">{{ $p->birth_place ? $p->birth_place.', ' : '' }}{{ $p->date_of_birth->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <form method="POST" action="{{ route('lms.admin.master.students.assign_class', $s->id) }}" class="inline-flex items-center">
                                    @csrf @method('PATCH')
                                    <select name="standard_link_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-blue-50 text-brand text-xs font-bold px-2.5 py-1">
                                        @foreach($classes as $cls)
                                            <option value="{{ $cls->id }}" {{ $sl && $sl->id === $cls->id ? 'selected' : '' }}>
                                                {{ $cls->standard?->name }} {{ $cls->section?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="text-slate-700">📱 {{ $s->mobile_no ?: '-' }}</div>
                                @if($p?->parent_name || $p?->alternate_no)
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        👪 {{ $p?->parent_name ?: 'Ortu' }}{{ $p?->alternate_no ? ' · '.$p->alternate_no : '' }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $s->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $s->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2.5">
                                    <a href="{{ route('lms.admin.master', array_merge(request()->query(), ['tab' => 'students', 'edit_id' => $s->id])) }}" class="text-xs font-semibold text-brand hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('lms.admin.master.users.toggle_status', $s->id) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold {{ $s->status === 'active' ? 'text-slate-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $s->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.admin.master.users.reset_password', $s->id) }}" onsubmit="return confirm('Reset password siswa ini menjadi password123?')">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-amber-600 hover:underline">Reset PW</button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.admin.master.users.destroy', $s->id) }}" onsubmit="return confirm('Hapus siswa ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data siswa yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div>Menampilkan {{ $students->firstItem() ?? 0 }}–{{ $students->lastItem() ?? 0 }} dari {{ $students->total() }} siswa</div>
            @if($students->hasPages())
                <div>{{ $students->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah/Edit Siswa (Biodata Lengkap) -->
    <div id="modal-student" class="{{ $openStudentModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ $editingStudent ? '✏️ Edit Biodata Siswa' : '➕ Tambah Siswa Baru' }}</h3>
                @if($editingStudent)
                    <a href="{{ route('lms.admin.master', ['tab' => 'students']) }}" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</a>
                @else
                    <button type="button" onclick="closeModal('modal-student')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                @endif
            </div>
            <form method="POST" action="{{ $editingStudent ? route('lms.admin.master.students.update', $editingStudent->id) : route('lms.admin.master.students.store') }}" class="p-6 space-y-4 text-sm max-h-[82vh] overflow-y-auto">
                @csrf
                @if($editingStudent) @method('PUT') @endif

                <div class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Identitas & Akun</div>
                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="fullname" value="{{ old('fullname', $editStuName) }}" required placeholder="Contoh: Bagas Pratama" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" value="{{ old('email', $editingStudent?->email) }}" required placeholder="bagas@smaharapan.co.id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIS (Opsional)</label>
                        <input type="text" name="registration_number" value="{{ old('registration_number', $editingStudent?->registration_number) }}" placeholder="NIS-2026-010" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NISN (Opsional)</label>
                        <input type="text" name="nisn" value="{{ old('nisn', $editingStudent?->userprofile?->EMIS_number) }}" placeholder="0081234567" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kelas *</label>
                        <select name="standard_link_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" {{ (int) old('standard_link_id', $editStuClassId) === (int) $cls->id ? 'selected' : '' }}>{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $editingStudent ? 'Password Baru (Opsional)' : 'Password (Default: password123)' }}</label>
                        <input type="password" name="password" placeholder="{{ $editingStudent ? 'Kosongkan jika tidak diganti' : 'Kosongkan untuk password123' }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 text-xs font-extrabold uppercase tracking-wider text-slate-400">Biodata & Kontak</div>
                <div class="grid sm:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="gender" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                            <option value="">-- Pilih --</option>
                            <option value="male" {{ old('gender', $editingStudent?->userprofile?->gender) === 'male' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="female" {{ old('gender', $editingStudent?->userprofile?->gender) === 'female' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                        <input type="text" name="birth_place" value="{{ old('birth_place', $editingStudent?->userprofile?->birth_place) }}" placeholder="Kediri" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $editingStudent?->userprofile?->date_of_birth?->format('Y-m-d')) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">No. HP Siswa</label>
                        <input type="text" name="mobile_no" value="{{ old('mobile_no', $editingStudent?->mobile_no) }}" placeholder="081234567890" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Orang Tua / Wali</label>
                        <input type="text" name="parent_name" value="{{ old('parent_name', $editingStudent?->userprofile?->parent_name) }}" placeholder="Contoh: Bpk. Hendra" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">No. HP Orang Tua / Wali</label>
                        <input type="text" name="parent_phone" value="{{ old('parent_phone', $editingStudent?->userprofile?->alternate_no) }}" placeholder="081298765432" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                        <textarea name="address" rows="2" placeholder="Jl. Dhoho No. 10, Kediri" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('address', $editingStudent?->userprofile?->address) }}</textarea>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    @if($editingStudent)
                        <a href="{{ route('lms.admin.master', ['tab' => 'students']) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
                    @else
                        <button type="button" onclick="closeModal('modal-student')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ $editingStudent ? 'Simpan Perubahan Siswa' : 'Simpan Siswa' }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Import CSV Siswa -->
    <div id="modal-import-csv" class="{{ $openImportModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">📥 Import Massal Siswa (CSV)</h3>
                <button type="button" onclick="closeModal('modal-import-csv')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.admin.master.students.import_csv') }}" enctype="multipart/form-data" class="p-6 space-y-4 text-sm">
                @csrf
                <div class="rounded-xl bg-blue-50 border border-blue-100 p-3 text-xs text-slate-600 space-y-1">
                    <p>Format CSV mendukung biodata lengkap (Nama, Email, NIS, NISN, Gender, Tgl Lahir, No. HP, Nama Ortu, HP Ortu, Alamat, Password).</p>
                    <a href="{{ route('lms.admin.master.students.template_csv') }}" class="inline-block font-bold text-brand hover:underline">⬇ Download Template CSV</a>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Masukkan ke Kelas *</label>
                    <select name="standard_link_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">File CSV *</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-2">
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal('modal-import-csv')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 text-white font-bold text-xs">Upload &amp; Import</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Naik / Pindah Kelas Massal -->
    <div id="modal-promote-class" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">🎓 Pindah / Naik Kelas Massal</h3>
                <button type="button" onclick="closeModal('modal-promote-class')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.admin.master.students.promote_class') }}" onsubmit="return confirm('Pindahkan semua siswa aktif dari kelas asal ke kelas tujuan?')" class="p-6 space-y-4 text-sm">
                @csrf
                <p class="text-xs text-slate-500">Memindahkan seluruh siswa aktif dari satu kelas ke kelas baru (cocok untuk kenaikan kelas di tahun ajaran baru).</p>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas Asal *</label>
                    <select name="source_class_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas Asal --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->standard?->name }} {{ $cls->section?->name }} ({{ $classStudentCounts[$cls->id] ?? 0 }} siswa)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas Tujuan *</label>
                    <select name="target_class_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal('modal-promote-class')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">Pindahkan Semua Siswa</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ==================== TAB 3: KELAS ==================== --}}
@if($tab === 'classes')
    @php $openClassModal = $editingClass || $hasFormErrors; @endphp

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="classes">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari tingkat, nama kelas, atau jurusan..." class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $filterStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $filterStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">Filter</button>
                @if($search !== '' || $filterStatus !== '')
                    <a href="{{ route('lms.admin.master', ['tab' => 'classes']) }}" class="text-xs font-semibold text-slate-500 hover:underline px-1">Reset</a>
                @endif
            </form>
            <button type="button" onclick="openModal('modal-class')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Tambah Kelas
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Nama Kelas</th>
                        <th class="px-5 py-3.5">Jurusan</th>
                        <th class="px-5 py-3.5">Wali Kelas</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Siswa</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($classesList as $cls)
                        <tr class="hover:bg-slate-50 {{ !$cls->status ? 'opacity-60' : '' }}">
                            <td class="px-5 py-3.5 font-bold text-slate-900">{{ $cls->standard?->name }} {{ $cls->section?->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $cls->stream ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ trim(($cls->teacher?->userprofile?->firstname ?? $cls->teacher?->name ?? '-').' '.($cls->teacher?->userprofile?->lastname ?? '')) }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <a href="{{ route('lms.admin.master', ['tab' => 'students', 'class_id' => $cls->id]) }}" class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand hover:underline">
                                    {{ $classStudentCounts[$cls->id] ?? 0 }} siswa
                                </a>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $cls->status ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $cls->status ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2.5">
                                    <a href="{{ route('lms.admin.master', ['tab' => 'classes', 'edit_id' => $cls->id]) }}" class="text-xs font-semibold text-brand hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('lms.admin.master.classes.toggle_status', $cls->id) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold {{ $cls->status ? 'text-slate-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $cls->status ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.admin.master.classes.destroy', $cls->id) }}" onsubmit="return confirm('Hapus kelas ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada data kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div>Menampilkan {{ $classesList->firstItem() ?? 0 }}–{{ $classesList->lastItem() ?? 0 }} dari {{ $classesList->total() }} kelas</div>
            @if($classesList->hasPages())
                <div>{{ $classesList->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah/Edit Kelas -->
    <div id="modal-class" class="{{ $openClassModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ $editingClass ? '✏️ Edit Kelas' : '➕ Tambah Kelas Baru' }}</h3>
                @if($editingClass)
                    <a href="{{ route('lms.admin.master', ['tab' => 'classes']) }}" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</a>
                @else
                    <button type="button" onclick="closeModal('modal-class')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                @endif
            </div>
            <form method="POST" action="{{ $editingClass ? route('lms.admin.master.classes.update', $editingClass->id) : route('lms.admin.master.classes.store') }}" class="p-6 space-y-3.5 text-sm">
                @csrf
                @if($editingClass) @method('PUT') @endif
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tingkat *</label>
                    <input type="text" name="standard_name" value="{{ old('standard_name', $editingClass?->standard?->name) }}" required placeholder="Contoh: X, XI, atau XII" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kelas *</label>
                    <input type="text" name="section_name" value="{{ old('section_name', $editingClass?->section?->name) }}" required placeholder="Contoh: IPA 2, IPS 1, RPL 1" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jurusan (Opsional)</label>
                    <input type="text" name="stream" value="{{ old('stream', $editingClass?->stream) }}" placeholder="Contoh: MIPA / IPS / TKJ" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Wali Kelas *</label>
                    <select name="class_teacher_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Wali Kelas --</option>
                        @foreach($teacherOptions as $t)
                            <option value="{{ $t->id }}" {{ (int) old('class_teacher_id', $editingClass?->class_teacher_id) === (int) $t->id ? 'selected' : '' }}>{{ trim(($t->userprofile?->firstname ?? $t->name).' '.($t->userprofile?->lastname ?? '')) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    @if($editingClass)
                        <a href="{{ route('lms.admin.master', ['tab' => 'classes']) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
                    @else
                        <button type="button" onclick="closeModal('modal-class')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ $editingClass ? 'Simpan Perubahan' : 'Simpan Kelas' }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ==================== TAB 4: MATA PELAJARAN ==================== --}}
@if($tab === 'subjects')
    @php
        $openSubjectModal = $editingSubject || $hasFormErrors;
        $editSubClassId = $editingSubject ? $classes->first(fn($c) => $c->standard_id == $editingSubject->standard_id && $c->section_id == $editingSubject->section_id)?->id : null;
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="subjects">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau kode mapel..." class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-xs">
                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $filterClassId === $cls->id ? 'selected' : '' }}>{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $filterStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $filterStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <select name="per_page" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                    @foreach([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">Filter</button>
                @if($search !== '' || $filterClassId || $filterStatus !== '')
                    <a href="{{ route('lms.admin.master', ['tab' => 'subjects']) }}" class="text-xs font-semibold text-slate-500 hover:underline px-1">Reset</a>
                @endif
            </form>
            <button type="button" onclick="openModal('modal-subject')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Tambah Mapel
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($subjectsList as $sub)
                        <tr class="hover:bg-slate-50 {{ !$sub->status ? 'opacity-60' : '' }}">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $sub->name }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $sub->code ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $sub->standard?->name }} {{ $sub->section?->name }}</td>
                            <td class="px-5 py-3.5 text-xs uppercase text-slate-500">{{ $sub->type }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $sub->status ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $sub->status ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2.5">
                                    <a href="{{ route('lms.admin.master', ['tab' => 'subjects', 'edit_id' => $sub->id]) }}" class="text-xs font-semibold text-brand hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('lms.admin.master.subjects.toggle_status', $sub->id) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold {{ $sub->status ? 'text-slate-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $sub->status ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.admin.master.subjects.destroy', $sub->id) }}" onsubmit="return confirm('Hapus mata pelajaran ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada mata pelajaran yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div>Menampilkan {{ $subjectsList->firstItem() ?? 0 }}–{{ $subjectsList->lastItem() ?? 0 }} dari {{ $subjectsList->total() }} mapel</div>
            @if($subjectsList->hasPages())
                <div>{{ $subjectsList->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah/Edit Mapel -->
    <div id="modal-subject" class="{{ $openSubjectModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden my-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ $editingSubject ? '✏️ Edit Mata Pelajaran' : '➕ Tambah Mata Pelajaran' }}</h3>
                @if($editingSubject)
                    <a href="{{ route('lms.admin.master', ['tab' => 'subjects']) }}" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</a>
                @else
                    <button type="button" onclick="closeModal('modal-subject')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                @endif
            </div>
            <form method="POST" action="{{ $editingSubject ? route('lms.admin.master.subjects.update', $editingSubject->id) : route('lms.admin.master.subjects.store') }}" class="p-6 space-y-3.5 text-sm">
                @csrf
                @if($editingSubject) @method('PUT') @endif
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Mata Pelajaran *</label>
                        <input type="text" name="name" value="{{ old('name', $editingSubject?->name) }}" required placeholder="Contoh: Matematika Wajib" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode Mapel (Opsional)</label>
                        <input type="text" name="code" value="{{ old('code', $editingSubject?->code) }}" placeholder="Contoh: MTK-X" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                </div>
                <div>
                    @if($editingSubject)
                        <label class="block font-semibold text-slate-700 mb-1">Kelas *</label>
                        <select name="standard_link_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}" {{ (int) old('standard_link_id', $editSubClassId) === (int) $cls->id ? 'selected' : '' }}>{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block font-semibold text-slate-700">Pilih Kelas (Bisa Lebih dari 1) *</label>
                            <div class="flex items-center gap-2 text-[11px]">
                                <button type="button" onclick="document.querySelectorAll('.sub-class-cb').forEach(c => c.checked = true)" class="font-bold text-brand hover:underline">Pilih Semua</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" onclick="document.querySelectorAll('.sub-class-cb').forEach(c => c.checked = false)" class="font-semibold text-slate-500 hover:underline">Reset</button>
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-300 bg-slate-50/70 p-2.5 max-h-44 overflow-y-auto grid sm:grid-cols-2 gap-1.5">
                            @forelse($classes as $cls)
                                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 cursor-pointer text-xs font-semibold text-slate-700">
                                    <input type="checkbox" name="standard_link_ids[]" value="{{ $cls->id }}" class="sub-class-cb rounded text-blue-600"
                                           {{ in_array($cls->id, (array) old('standard_link_ids', [])) ? 'checked' : '' }}>
                                    <span>{{ $cls->standard?->name }} {{ $cls->section?->name }}</span>
                                    @if($cls->stream)
                                        <span class="ml-auto text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">{{ $cls->stream }}</span>
                                    @endif
                                </label>
                            @empty
                                <p class="text-xs text-slate-400 p-1 sm:col-span-2">Belum ada kelas. Buat kelas terlebih dahulu di tab Kelas.</p>
                            @endforelse
                        </div>
                    @endif
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Mapel *</label>
                        <select name="type" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                            <option value="core" {{ old('type', $editingSubject?->type) === 'core' ? 'selected' : '' }}>Wajib (Core)</option>
                            <option value="elective" {{ old('type', $editingSubject?->type) === 'elective' ? 'selected' : '' }}>Peminatan (Elective)</option>
                            <option value="exam" {{ old('type', $editingSubject?->type) === 'exam' ? 'selected' : '' }}>Ujian (Exam)</option>
                        </select>
                    </div>
                    @if(!$editingSubject)
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Guru Pengampu (Opsional)</label>
                            <select name="teacher_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                                <option value="">-- Pilih Guru --</option>
                                @foreach($teacherOptions as $t)
                                    <option value="{{ $t->id }}">{{ trim(($t->userprofile?->firstname ?? $t->name).' '.($t->userprofile?->lastname ?? '')) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    @if($editingSubject)
                        <a href="{{ route('lms.admin.master', ['tab' => 'subjects']) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
                    @else
                        <button type="button" onclick="closeModal('modal-subject')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ $editingSubject ? 'Simpan Perubahan' : 'Simpan Mapel' }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ==================== TAB 5: PENUGASAN GURU ==================== --}}
@if($tab === 'assignments')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="assignments">
                <select name="teacher_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Guru</option>
                    @foreach($teacherOptions as $t)
                        <option value="{{ $t->id }}" {{ $filterTeacherId === $t->id ? 'selected' : '' }}>{{ trim(($t->userprofile?->firstname ?? $t->name).' '.($t->userprofile?->lastname ?? '')) }}</option>
                    @endforeach
                </select>
                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $filterClassId === $cls->id ? 'selected' : '' }}>{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                    @endforeach
                </select>
                @if($filterTeacherId || $filterClassId)
                    <a href="{{ route('lms.admin.master', ['tab' => 'assignments']) }}" class="text-xs font-semibold text-slate-500 hover:underline px-1">Reset</a>
                @endif
            </form>
            <button type="button" onclick="openModal('modal-assignment')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Tugaskan Guru
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Guru</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($assignments as $asg)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ trim(($asg->teacher?->userprofile?->firstname ?? $asg->teacher?->name ?? '-').' '.($asg->teacher?->userprofile?->lastname ?? '')) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $asg->standardLink?->standard?->name }} {{ $asg->standardLink?->section?->name }}</td>
                            <td class="px-5 py-3.5 font-semibold text-brand">{{ $asg->subject?->name }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <form method="POST" action="{{ route('lms.admin.master.assignments.destroy', $asg->id) }}" onsubmit="return confirm('Hapus penugasan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada penugasan guru.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div>Menampilkan {{ $assignments->firstItem() ?? 0 }}–{{ $assignments->lastItem() ?? 0 }} dari {{ $assignments->total() }} penugasan</div>
            @if($assignments->hasPages())
                <div>{{ $assignments->links('pagination::tailwind') }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Penugasan Guru -->
    <div id="modal-assignment" class="{{ $hasFormErrors ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">📌 Tugaskan Guru ke Mapel & Kelas</h3>
                <button type="button" onclick="closeModal('modal-assignment')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('lms.admin.master.assignments.store') }}" class="p-6 space-y-3.5 text-sm">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Guru *</label>
                    <select name="teacher_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($teacherOptions as $t)
                            <option value="{{ $t->id }}">{{ trim(($t->userprofile?->firstname ?? $t->name).' '.($t->userprofile?->lastname ?? '')) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Kelas *</label>
                    <select id="asg-class-select" name="standard_link_id" required onchange="filterAssignmentSubjects()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" data-std="{{ $cls->standard_id }}" data-sec="{{ $cls->section_id }}">{{ $cls->standard?->name }} {{ $cls->section?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih Mata Pelajaran *</label>
                    <select id="asg-subject-select" name="subject_id" required disabled class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-slate-50">
                        <option value="">-- Pilih Kelas terlebih dahulu --</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" data-std="{{ $sub->standard_id }}" data-sec="{{ $sub->section_id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal('modal-assignment')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">Simpan Penugasan</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
    (function() {
        const classEl = document.getElementById('asg-class-select');
        const subEl = document.getElementById('asg-subject-select');
        if (!classEl || !subEl) return;

        const allOptions = Array.from(subEl.querySelectorAll('option[data-std]')).map(opt => ({
            value: opt.value,
            text: opt.textContent,
            std: opt.dataset.std,
            sec: opt.dataset.sec
        }));

        window.filterAssignmentSubjects = function() {
            const selected = classEl.options[classEl.selectedIndex];
            const std = selected ? selected.dataset.std : '';
            const sec = selected ? selected.dataset.sec : '';

            subEl.innerHTML = '';
            if (!std || !sec) {
                subEl.disabled = true;
                subEl.classList.add('bg-slate-50');
                subEl.classList.remove('bg-white');
                subEl.innerHTML = '<option value="">-- Pilih Kelas terlebih dahulu --</option>';
                return;
            }

            const matched = allOptions.filter(o => o.std === std && o.sec === sec);
            if (matched.length === 0) {
                subEl.disabled = true;
                subEl.classList.add('bg-slate-50');
                subEl.classList.remove('bg-white');
                subEl.innerHTML = '<option value="">(Belum ada mapel untuk kelas ini)</option>';
                return;
            }

            subEl.disabled = false;
            subEl.classList.remove('bg-slate-50');
            subEl.classList.add('bg-white');
            subEl.innerHTML = '<option value="">-- Pilih Mata Pelajaran --</option>';
            matched.forEach(o => {
                const opt = document.createElement('option');
                opt.value = o.value;
                opt.textContent = o.text;
                subEl.appendChild(opt);
            });
        };

        filterAssignmentSubjects();
    })();
    </script>
    @endpush
@endif

{{-- ==================== TAB 6: TAHUN AJARAN ==================== --}}
@if($tab === 'academic_years')
    @php $openAyModal = $editingAcademicYear || $hasFormErrors; @endphp

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between gap-3">
            <div class="text-xs text-slate-500">Hanya 1 Tahun Ajaran yang aktif pada satu waktu. Semua kelas, penugasan guru, dan pendaftaran siswa baru mengikuti Tahun Ajaran aktif.</div>
            <button type="button" onclick="openModal('modal-ay')" class="px-4 py-2 rounded-xl btn-brand text-xs font-bold shadow-sm whitespace-nowrap">
                + Tambah Tahun Ajaran
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Tahun Ajaran</th>
                        <th class="px-5 py-3.5">Periode</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($academicYears as $ay)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-bold text-slate-900">{{ $ay->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ substr((string) $ay->start_date, 0, 10) }} s/d {{ substr((string) $ay->end_date, 0, 10) }}</td>
                            <td class="px-5 py-3.5">
                                @if($ay->status)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">Arsip</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2.5">
                                    <a href="{{ route('lms.admin.master', ['tab' => 'academic_years', 'edit_id' => $ay->id]) }}" class="text-xs font-semibold text-brand hover:underline">Edit</a>
                                    @if(!$ay->status)
                                        <form method="POST" action="{{ route('lms.admin.master.academic_years.activate', $ay->id) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="text-xs font-semibold text-emerald-600 hover:underline">Aktifkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('lms.admin.master.academic_years.destroy', $ay->id) }}" onsubmit="return confirm('Hapus tahun ajaran ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($academicYears->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $academicYears->links('pagination::tailwind') }}</div>
        @endif
    </div>

    <!-- Modal Tambah/Edit Tahun Ajaran -->
    <div id="modal-ay" class="{{ $openAyModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-extrabold text-base text-slate-900">{{ $editingAcademicYear ? '✏️ Edit Tahun Ajaran' : '➕ Tambah Tahun Ajaran' }}</h3>
                @if($editingAcademicYear)
                    <a href="{{ route('lms.admin.master', ['tab' => 'academic_years']) }}" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</a>
                @else
                    <button type="button" onclick="closeModal('modal-ay')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                @endif
            </div>
            <form method="POST" action="{{ $editingAcademicYear ? route('lms.admin.master.academic_years.update', $editingAcademicYear->id) : route('lms.admin.master.academic_years.store') }}" class="p-6 space-y-3.5 text-sm">
                @csrf
                @if($editingAcademicYear) @method('PUT') @endif
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Tahun Ajaran *</label>
                    <input type="text" name="name" value="{{ old('name', $editingAcademicYear?->name) }}" required placeholder="Contoh: 2027/2028" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Mulai *</label>
                        <input type="date" name="start_date" value="{{ old('start_date', $editingAcademicYear ? substr((string) $editingAcademicYear->start_date, 0, 10) : '') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Selesai *</label>
                        <input type="date" name="end_date" value="{{ old('end_date', $editingAcademicYear ? substr((string) $editingAcademicYear->end_date, 0, 10) : '') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="set_active" value="1" {{ old('set_active', $editingAcademicYear?->status) ? 'checked' : '' }} class="rounded">
                    <span>Jadikan Tahun Ajaran Aktif (menonaktifkan lainnya)</span>
                </label>
                <div class="pt-2 flex items-center justify-end gap-2">
                    @if($editingAcademicYear)
                        <a href="{{ route('lms.admin.master', ['tab' => 'academic_years']) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
                    @else
                        <button type="button" onclick="closeModal('modal-ay')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</button>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-xl btn-brand font-bold text-xs shadow">{{ $editingAcademicYear ? 'Simpan Perubahan' : 'Simpan' }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function closeModal(id) {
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
