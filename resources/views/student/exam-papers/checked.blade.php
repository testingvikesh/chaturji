<x-student-layout>
    <x-slot name="header">
        <div>
            <span class="admin-section-label">Student</span>
            <h2 class="admin-page-title">Checked sheet</h2>
            <p class="admin-page-subtitle">{{ $paper->title }} · {{ $paper->subject_name }}</p>
        </div>
    </x-slot>

    <div class="admin-page" style="display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;flex-wrap:wrap;gap:12px;">
            <a href="{{ route('student.exam-papers.index') }}" class="text-sm font-semibold text-brand-green hover:underline">Back to exam papers</a>
            <button type="button" onclick="window.print()" class="text-sm font-semibold text-slate-600 underline">Print</button>
        </div>
        @include('teacher.exam-papers.partials.checked-sheet', [
            'paper' => $paper,
            'sheet' => $sheet,
            'questions' => $sheet->ai_result['questions'] ?? [],
        ])
        @if (filled($sheet->remarks))
            <p style="margin:0;padding:12px 14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:14px;color:#1e293b;">{{ $sheet->remarks }}</p>
        @endif
    </div>
</x-student-layout>
