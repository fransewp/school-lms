@extends('portal.layouts.app')

@section('title', __('portal.blueprints'))
@section('header', __('portal.blueprints'))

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
    @forelse($blueprints as $bp)
        <div class="bg-white rounded-2xl border border-slate-200 p-6 hover:shadow-md transition flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $bp->subject?->name }}</span>
                    <span class="px-2.5 py-1 rounded-full text-[11px] uppercase font-bold bg-amber-100 text-amber-800">
                        {{ str_replace('_', ' ', $bp->exam_category) }}
                    </span>
                </div>
                <h3 class="font-extrabold text-lg text-slate-900 mb-2">{{ $bp->title }}</h3>
                @if($bp->description)
                    <p class="text-sm text-slate-600 mb-4">{{ $bp->description }}</p>
                @endif
                <p class="text-xs text-slate-500 mb-4">
                    {{ count($bp->indicators ?? []) }} indikator kisi-kisi · {{ $bp->standardLink?->standard?->name }} {{ $bp->standardLink?->section?->name }}
                </p>
            </div>
            <a href="{{ route('lms.blueprints.show', $bp->id) }}" class="block text-center py-2.5 rounded-xl btn-brand text-xs font-bold">
                {{ __('portal.view_blueprint') }}
            </a>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
            {{ __('portal.no_data') }}
        </div>
    @endforelse
</div>
@if($blueprints->hasPages())
    <div class="mt-6">{{ $blueprints->links('pagination::tailwind') }}</div>
@endif
@endsection
