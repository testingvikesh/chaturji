<x-student-layout>
    <x-slot name="header">
        <div>
            <span class="admin-section-label">Student</span>
            <h2 class="admin-page-title">Exam Paper</h2>
            <p class="admin-page-subtitle">PDFs for {{ $standardName ?? 'your standard' }}</p>
        </div>
    </x-slot>

    <div class="admin-page" style="display:flex;flex-direction:column;gap:16px;">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="rounded-xl px-4 py-3 text-sm" style="border:1px solid #f5d48a;background:#fff8e8;color:#8a5a00;">{{ session('warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <p style="margin:0;padding:12px 14px;border-radius:12px;background:#fff8e8;border:1px solid #f5d48a;font-size:13px;color:#7a5b12;">
            Write each answer as <strong>Q.1 (A) ANS.</strong> then upload that page as a PDF or photo. The check returns marks and comments.
        </p>

        <div class="admin-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="font-bold text-slate-900">Exam papers</h3>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table w-full" style="min-width:920px;">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Title</th>
                            <th>File</th>
                            <th>Answer sheet</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($papers as $paper)
                            @php
                                $sheet = $paper->sheets->first();
                                $awarded = $sheet?->ai_result['total_awarded'] ?? $sheet?->marks_obtained;
                                $total = $sheet?->ai_result['total_marks'] ?? $paper->total_marks;
                                $grade = $sheet?->ai_result['grade'] ?? null;
                            @endphp
                            <tr>
                                <td>{{ $paper->subject_name }}</td>
                                <td class="font-semibold text-slate-900">{{ $paper->title }}</td>
                                <td>
                                    <div>{{ $paper->paper_name ?: 'PDF' }}</div>
                                    <a href="{{ route('student.exam-papers.file', $paper) }}" target="_blank" class="text-xs font-semibold text-brand-green hover:underline">Open PDF</a>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('student.exam-papers.sheet', $paper) }}" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                                        @csrf
                                        <input type="file" name="sheet" accept=".pdf,image/jpeg,image/png,image/webp" required style="max-width:180px;font-size:12px;">
                                        <button type="submit" class="rounded-lg bg-brand-green px-3 py-1.5 text-xs font-semibold text-white">{{ $sheet ? 'Replace & check' : 'Upload & check' }}</button>
                                    </form>
                                    @if ($sheet)
                                        <a href="{{ route('student.exam-papers.sheet-file', $paper) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:underline">View uploaded sheet</a>
                                    @endif
                                </td>
                                <td>
                                    @if ($sheet && $sheet->checked_at && $awarded !== null)
                                        <p style="margin:0;font-weight:700;color:#1a367c;">{{ rtrim(rtrim(number_format((float) $awarded, 1, '.', ''), '0'), '.') }}/{{ rtrim(rtrim(number_format((float) $total, 1, '.', ''), '0'), '.') }}@if ($grade) · {{ $grade }}@endif</p>
                                        @if (($sheet->ai_result['questions'] ?? []) !== [])
                                            <a href="{{ route('student.exam-papers.checked', $paper) }}" class="text-xs font-semibold text-brand-green hover:underline">Checked sheet</a>
                                        @endif
                                    @elseif ($sheet?->ai_error)
                                        <p style="margin:0;font-size:12px;color:#b91c1c;">{{ $sheet->ai_error }}</p>
                                        <form method="POST" action="{{ route('student.exam-papers.recheck', $paper) }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-brand-green underline">Check again</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Upload the answer sheet</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-10">No exam paper for this standard yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-student-layout>
