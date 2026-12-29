@extends('portal.layouts.app')

@section('title', $blueprint->title)
@section('header', __('portal.blueprints'))

@section('content')
<div class="mb-4">
    <a href="{{ route('lms.blueprints.index') }}" class="text-sm font-semibold text-brand hover:underline">← {{ __('portal.back') }}</a>
</div>

<div class="bg-white rounded-3xl border border-slate-200 p-6 lg:p-8 shadow-sm mb-6">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-brand">{{ $blueprint->subject?->name }}</span>
        <span class="px-3 py-1 rounded-full text-xs uppercase font-bold bg-amber-100 text-amber-800">
            {{ str_replace('_', ' ', $blueprint->exam_category) }}
        </span>
        <span class="text-xs text-slate-500">
            {{ $blueprint->standardLink?->standard?->name }} {{ $blueprint->standardLink?->section?->name }}
        </span>
    </div>

    <h1 class="text-2xl font-extrabold text-slate-900 mb-2">{{ $blueprint->title }}</h1>
    @if($blueprint->description)
        <p class="text-sm text-slate-600 mb-6">{{ $blueprint->description }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-slate-200">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">{{ __('portal.competency') }}</th>
                    <th class="px-4 py-3">{{ __('portal.indicator') }}</th>
                    <th class="px-4 py-3">{{ __('portal.cognitive_level') }}</th>
                    <th class="px-4 py-3">{{ __('portal.question_form') }}</th>
                    <th class="px-4 py-3">{{ __('portal.question_numbers') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($blueprint->indicators ?? [] as $idx => $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-500">{{ $idx + 1 }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $item['competency'] ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $item['indicator'] ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-xs font-bold">{{ $item['level'] ?? 'L1' }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $item['form'] ?? 'Pilihan Ganda' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item['numbers'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-400">{{ __('portal.no_data') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($blueprint->exams->count() > 0)
        <div class="mt-6 pt-6 border-t border-slate-200">
            <h3 class="font-bold text-sm text-slate-800 mb-3">📝 Latihan Ujian Terkait Kisi-Kisi Ini</h3>
            <div class="flex flex-wrap gap-3">
                @foreach($blueprint->exams as $ex)
                    <a href="{{ route('lms.exams.show', $ex->id) }}" class="px-4 py-2.5 rounded-xl btn-brand text-xs font-bold shadow-sm">
                        {{ $ex->title }} →
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
