@extends('portal.layouts.app')

@section('title', 'Tugas / PR')
@section('header', 'Tugas / PR')

@section('content')
<form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 flex flex-wrap items-center gap-3">
    <select name="subject_id" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
        <option value="">{{ __('portal.all_subjects') }}</option>
        @foreach($subjects as $sub)
            <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-4 py-2 rounded-xl btn-brand text-sm font-semibold">{{ __('portal.filter') }}</button>
</form>

<div class="grid md:grid-cols-2 gap-5">
    @forelse($assignments as $item)
        @php
            $mySub = $item->submissions->first();
            $isPast = $item->isPastDue();
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between hover:shadow-md transition">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $item->subject?->name }}</span>
                    @if($mySub && $mySub->score !== null)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Dinilai: {{ $mySub->score }}</span>
                    @elseif($mySub)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $mySub->is_late ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-700' }}">
                            {{ $mySub->is_late ? 'Dikumpulkan (Terlambat)' : 'Sudah Dikumpulkan' }}
                        </span>
                    @elseif($isPast)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700">Melewati Batas Waktu</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700">Belum Dikumpulkan</span>
                    @endif
                </div>
                <h3 class="font-extrabold text-lg text-slate-900 mb-1.5">{{ $item->title }}</h3>
                @if($item->description)
                    <p class="text-xs text-slate-500 line-clamp-2 mb-3">{{ $item->description }}</p>
                @endif
                <p class="text-xs text-slate-500 mb-4">
                    Guru: <strong>{{ trim(($item->teacher?->userprofile?->firstname ?? $item->teacher?->name ?? '-').' '.($item->teacher?->userprofile?->lastname ?? '')) }}</strong>
                    @if($item->due_at)
                        · Batas: <strong class="{{ $isPast && !$mySub ? 'text-rose-600' : 'text-slate-700' }}">{{ $item->due_at->format('d M Y H:i') }}</strong>
                    @endif
                </p>
            </div>
            <a href="{{ route('lms.assignments.show', $item->id) }}" class="w-full text-center py-2.5 rounded-xl btn-brand text-xs font-bold">
                {{ $mySub ? 'Lihat Pengumpulan & Nilai' : 'Buka & Kumpulkan Tugas →' }}
            </a>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
            Belum ada tugas / PR untuk kelas Anda saat ini.
        </div>
    @endforelse
</div>

@if($assignments->hasPages())
    <div class="mt-6">{{ $assignments->links('pagination::tailwind') }}</div>
@endif
@endsection
