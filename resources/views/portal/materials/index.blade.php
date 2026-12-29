@extends('portal.layouts.app')

@section('title', __('portal.materials'))
@section('header', __('portal.materials'))

@section('content')
<form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 flex flex-wrap items-center gap-3">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul materi..."
           class="flex-1 min-w-[200px] rounded-xl border border-slate-300 px-4 py-2 text-sm">
    <select name="subject_id" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
        <option value="">{{ __('portal.all_subjects') }}</option>
        @foreach($subjects as $sub)
            <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-4 py-2 rounded-xl btn-brand text-sm font-semibold">{{ __('portal.filter') }}</button>
</form>

<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($materials as $material)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between hover:shadow-md transition">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">
                        {{ $material->subject?->name }}
                    </span>
                    <span class="text-xs text-slate-400">
                        {{ $material->standardLink?->standard?->name }} {{ $material->standardLink?->section?->name }}
                    </span>
                </div>
                <h3 class="font-extrabold text-base text-slate-900 leading-snug mb-2">{{ $material->title }}</h3>
                @if($material->summary)
                    <p class="text-xs text-slate-600 leading-relaxed line-clamp-3 mb-4">{{ $material->summary }}</p>
                @endif
            </div>

            <div>
                <div class="flex items-center gap-2 text-[11px] text-slate-500 mb-3">
                    @if($material->youtube_url)
                        <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">▶ Video</span>
                    @endif
                    @if($material->attachments->count() > 0)
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">📎 {{ $material->attachments->count() }} file</span>
                    @endif
                </div>
                <a href="{{ route('lms.materials.show', $material->id) }}"
                   class="block text-center w-full py-2.5 rounded-xl btn-brand text-xs font-bold">
                    {{ __('portal.read_material') }}
                </a>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
            {{ __('portal.no_data') }}
        </div>
    @endforelse
</div>
@if($materials->hasPages())
    <div class="mt-6">{{ $materials->links('pagination::tailwind') }}</div>
@endif
@endsection
