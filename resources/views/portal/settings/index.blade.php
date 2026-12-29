@extends('portal.layouts.app')

@section('title', $canManageBranding ? __('portal.branding') : __('portal.account_settings'))
@section('header', $canManageBranding ? __('portal.branding').' & '.__('portal.settings') : __('portal.account_settings'))

@section('content')
@if(isset($user) && (int) $user->usergroup_id === \App\Models\User::STUDENT_USERGROUP_ID)
    @php $p = $user->userprofile; @endphp
    <div class="bg-white rounded-2xl border border-slate-200 p-6 mb-6 max-w-2xl">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Profil &amp; Biodata Siswa</h3>
                <p class="text-xs text-slate-500">Hubungi Admin Sekolah jika terdapat data biodata yang perlu diperbaiki.</p>
            </div>
            @if($studentClass)
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">
                    Kelas {{ $studentClass->standard?->name }} {{ $studentClass->section?->name }}
                </span>
            @endif
        </div>
        <div class="grid sm:grid-cols-2 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">Nama Lengkap</span>
                <strong class="text-slate-900 text-sm">{{ trim(($p?->firstname ?? $user->name).' '.($p?->lastname ?? '')) }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">Email</span>
                <strong class="text-slate-900">{{ $user->email }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">NIS / NISN</span>
                <strong class="text-slate-900 font-mono">{{ $user->registration_number ?: '-' }} / {{ $p?->EMIS_number ?: '-' }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">Wali Kelas</span>
                <strong class="text-slate-900">{{ $studentClass?->teacher ? trim(($studentClass->teacher->userprofile?->firstname ?? $studentClass->teacher->name).' '.($studentClass->teacher->userprofile?->lastname ?? '')) : '-' }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">Jenis Kelamin &amp; TTL</span>
                <strong class="text-slate-900">
                    {{ $p?->gender === 'male' ? 'Laki-laki' : ($p?->gender === 'female' ? 'Perempuan' : '-') }}
                    @if($p?->date_of_birth)
                        · {{ $p->birth_place ? $p->birth_place.', ' : '' }}{{ $p->date_of_birth->format('d M Y') }}
                    @endif
                </strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">No. HP Siswa</span>
                <strong class="text-slate-900">{{ $user->mobile_no ?: '-' }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">Orang Tua / Wali</span>
                <strong class="text-slate-900">{{ $p?->parent_name ?: '-' }} {{ $p?->alternate_no ? '('.$p->alternate_no.')' : '' }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-400 block">Alamat</span>
                <strong class="text-slate-900">{{ $p?->address ?: '-' }}</strong>
            </div>
        </div>
    </div>
@endif

<div class="grid {{ $canManageBranding ? 'lg:grid-cols-12' : 'max-w-2xl' }} gap-6">
    <!-- Kolom Kiri: Bahasa + Ganti Password (untuk semua role) -->
    <div class="{{ $canManageBranding ? 'lg:col-span-5' : '' }} space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h3 class="font-extrabold text-base text-slate-900 mb-2">🌐 {{ __('portal.language') }}</h3>
            <p class="text-xs text-slate-500 mb-4">Pilih bahasa tampilan portal Anda (Bahasa Indonesia utama / English).</p>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('portal.locale', 'id') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold border {{ app()->getLocale() === 'id' ? 'bg-brand text-white border-brand' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                        🇮🇩 {{ __('portal.indonesian') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('portal.locale', 'en') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold border {{ app()->getLocale() === 'en' ? 'bg-brand text-white border-brand' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                        🇬🇧 {{ __('portal.english') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h3 class="font-extrabold text-base text-slate-900 mb-1">🔒 Ganti Kata Sandi</h3>
            <p class="text-xs text-slate-500 mb-4">Disarankan mengganti kata sandi default agar akun Anda lebih aman.</p>
            <form method="POST" action="{{ route('lms.settings.password.update') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                    <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl btn-brand font-bold text-xs shadow">Simpan Kata Sandi Baru</button>
            </form>
        </div>
    </div>

    <!-- Kolom Kanan: White-Label Branding Sekolah (HANYA Admin Sekolah & Super Admin) -->
    @if($canManageBranding)
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 h-fit">
            <h3 class="font-extrabold text-base text-slate-900 mb-1">🎨 {{ __('portal.branding') }} — {{ config('app.school_name') ?: $school?->name }}</h3>
            <p class="text-xs text-slate-500 mb-5">Kustomisasi logo, nama portal, warna tema, pesan sambutan, dan bahasa default sekolah.</p>

            <form method="POST" action="{{ route('lms.settings.branding.update') }}" enctype="multipart/form-data" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Logo Sekolah (PNG/JPG/WEBP, maks. 2MB)</label>
                    @if($branding->school_logo)
                        <img src="{{ route('portal.branding.logo') }}" alt="Logo Sekolah" class="h-14 mb-2 rounded-xl border border-slate-200 p-1 bg-white">
                    @endif
                    <input type="file" name="school_logo" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-slate-600">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Judul Portal</label>
                        <input type="text" name="portal_title" value="{{ old('portal_title', $branding->portal_title) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Bahasa Default Sekolah</label>
                        <select name="locale" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 bg-white">
                            <option value="id" {{ $schoolLocale === 'id' ? 'selected' : '' }}>Bahasa Indonesia (Utama)</option>
                            <option value="en" {{ $schoolLocale === 'en' ? 'selected' : '' }}>English</option>
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Warna Utama (Primary Hex)</label>
                        <input type="color" name="primary_color" value="{{ old('primary_color', $branding->safePrimaryColor()) }}" class="w-full h-11 rounded-xl border border-slate-300 p-1">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Warna Sidebar (Secondary Hex)</label>
                        <input type="color" name="secondary_color" value="{{ old('secondary_color', $branding->safeSecondaryColor()) }}" class="w-full h-11 rounded-xl border border-slate-300 p-1">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pesan Selamat Datang</label>
                    <input type="text" name="welcome_message" value="{{ old('welcome_message', $branding->welcome_message) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Deskripsi Sekolah</label>
                    <textarea name="description" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">{{ old('description', $branding->description) }}</textarea>
                </div>

                <button type="submit" class="px-6 py-2.5 rounded-xl btn-brand font-bold text-xs shadow">
                    {{ __('portal.save_changes') }}
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
