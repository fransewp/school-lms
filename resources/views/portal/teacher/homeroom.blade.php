@extends('portal.layouts.app')

@section('title', 'Rekap Wali Kelas')
@section('header', '🎓 Rekap Nilai Lintas Mata Pelajaran (Wali Kelas)')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Monitoring Wali Kelas (Read-Only Lintas Mapel)</p>
        <p class="text-sm text-slate-600 mt-1">Pantau nilai seluruh siswa kelas perwalian Anda di semua mata pelajaran. Nilai merah menandakan di bawah KKM (&lt; 75).</p>
    </div>

    @if($homeroomClasses->count() > 1)
        <form method="GET" class="flex items-center gap-2">
            <select name="class_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-semibold bg-white">
                @foreach($homeroomClasses as $cls)
                    <option value="{{ $cls->id }}" {{ $selectedClass && $selectedClass->id === $cls->id ? 'selected' : '' }}>
                        {{ $cls->standard?->name }} {{ $cls->section?->name }}
                    </option>
                @endforeach
            </select>
        </form>
    @elseif($selectedClass)
        <span class="px-4 py-2 rounded-xl bg-blue-50 text-brand font-extrabold text-sm">
            Kelas {{ $selectedClass->standard?->name }} {{ $selectedClass->section?->name }}
        </span>
    @endif
</div>

@if($selectedClass)
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead class="bg-slate-100 border-b border-slate-200 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3.5 border-r border-slate-200 w-10 text-center">#</th>
                        <th class="px-4 py-3.5 border-r border-slate-200 min-w-[200px]">Siswa</th>
                        @foreach($subjects as $sub)
                            <th class="px-3 py-3.5 border-r border-slate-200 text-center min-w-[110px]">{{ $sub->name }}</th>
                        @endforeach
                        <th class="px-4 py-3.5 border-r border-slate-200 text-center bg-blue-50/70 text-brand">Rata-Rata</th>
                        <th class="px-4 py-3.5 text-center">Status KKM</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($students as $idx => $stu)
                        @php
                            $scores = [];
                            $belowKkm = 0;
                            foreach ($subjects as $sub) {
                                $val = $matrix[$stu->id][$sub->id] ?? null;
                                if ($val !== null) {
                                    $scores[] = $val;
                                    if ($val < 75) {
                                        $belowKkm++;
                                    }
                                }
                            }
                            $overallAvg = count($scores) > 0 ? round(array_sum($scores) / count($scores), 1) : null;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 border-r border-slate-200 text-center text-xs text-slate-400">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 border-r border-slate-200">
                                <p class="font-semibold text-slate-900">{{ trim(($stu->userprofile?->firstname ?? $stu->name).' '.($stu->userprofile?->lastname ?? '')) }}</p>
                                <p class="text-[11px] font-mono text-slate-400">{{ $stu->registration_number }}</p>
                            </td>
                            @foreach($subjects as $sub)
                                @php $val = $matrix[$stu->id][$sub->id] ?? null; @endphp
                                <td class="px-3 py-3 border-r border-slate-200 text-center font-bold {{ $val === null ? 'text-slate-300' : ($val >= 75 ? 'text-emerald-600' : 'text-rose-600 bg-rose-50/50') }}">
                                    {{ $val !== null ? $val : '-' }}
                                </td>
                            @endforeach
                            <td class="px-4 py-3 border-r border-slate-200 text-center bg-blue-50/30 font-extrabold {{ $overallAvg === null ? 'text-slate-400' : ($overallAvg >= 75 ? 'text-emerald-700' : 'text-rose-600') }}">
                                {{ $overallAvg !== null ? $overallAvg : '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($overallAvg === null)
                                    <span class="text-xs text-slate-400">Belum ada nilai</span>
                                @elseif($belowKkm === 0)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Tuntas Semua</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700">{{ $belowKkm }} Mapel Remedial</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $subjects->count() + 4 }}" class="px-5 py-8 text-center text-slate-400">Belum ada siswa pada kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
