<x-student-layout>
    <x-slot name="header">
        <div>
            <span class="admin-section-label">Student</span>
            <h2 class="admin-page-title">Exam Paper</h2>
            <p class="admin-page-subtitle">PDFs for {{ $standardName ?? 'your standard' }}</p>
        </div>
    </x-slot>

    <div class="admin-page">
        <div class="admin-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="font-bold text-slate-900">Exam papers</h3>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table w-full">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Title</th>
                            <th>File</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($papers as $paper)
                            <tr>
                                <td>{{ $paper->subject_name }}</td>
                                <td class="font-semibold text-slate-900">{{ $paper->title }}</td>
                                <td>{{ $paper->paper_name ?: 'PDF' }}</td>
                                <td>
                                    <a href="{{ route('student.exam-papers.file', $paper) }}" target="_blank" class="text-xs font-semibold text-brand-green hover:underline">Open PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-slate-500 py-10">No exam paper for this standard yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-student-layout>
