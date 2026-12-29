@extends('portal.layouts.app')

@section('title', $material->title)
@section('header', __('portal.materials'))

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.materials.index') }}" class="text-sm font-semibold text-brand hover:underline">← {{ __('portal.back') }}</a>
</div>

<article class="bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $material->subject?->name }}</span>
        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
            {{ $material->standardLink?->standard?->name }} {{ $material->standardLink?->section?->name }}
        </span>
        <span class="text-xs text-slate-400">
            {{ __('portal.teacher') }}: {{ trim(($material->teacher?->userprofile?->firstname ?? $material->teacher?->name).' '.($material->teacher?->userprofile?->lastname ?? '')) }}
        </span>
    </div>

    <h1 class="text-2xl lg:text-3xl font-extrabold text-slate-900 mb-3">{{ $material->title }}</h1>

    @if($material->summary)
        <p class="text-sm text-slate-600 bg-slate-50 border border-slate-200 rounded-2xl p-4 mb-6">{{ $material->summary }}</p>
    @endif

    @if($material->youtubeEmbedUrl())
        <div class="mb-6">
            <h2 class="text-sm font-bold text-slate-700 mb-2">▶ {{ __('portal.video_lesson') }}</h2>
            <div class="aspect-video rounded-2xl overflow-hidden bg-slate-900 shadow">
                <iframe class="w-full h-full" src="{{ $material->youtubeEmbedUrl() }}" title="{{ $material->title }}" frameborder="0" allowfullscreen></iframe>
            </div>
        </div>
    @endif

    <div class="prose max-w-none text-slate-700 leading-relaxed whitespace-pre-line text-sm lg:text-base">
        {{ $material->content }}
    </div>

    @if($material->attachments->count() > 0)
        <div class="mt-8 pt-6 border-t border-slate-200">
            <h3 class="font-bold text-sm text-slate-800 mb-3">📎 Lampiran Materi</h3>
            <div class="space-y-2">
                @foreach($material->attachments as $att)
                    <a href="{{ route('lms.materials.attachment.download', [$material->id, $att->id]) }}"
                       class="flex items-center justify-between p-3.5 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 transition">
                        <span class="text-sm font-semibold text-slate-800">{{ $att->original_name }}</span>
                        <span class="text-xs font-bold text-brand">{{ __('portal.download_attachment') }} ↓</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</article>
@endsection
