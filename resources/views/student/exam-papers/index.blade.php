<x-student-layout>
    <x-slot name="header">
        <div>
            <span class="admin-section-label">Student</span>
            <h2 class="admin-page-title">Exam Paper</h2>
            <p class="admin-page-subtitle">Papers for {{ $standardName ?? 'your standard' }}</p>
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
                            <th>Date</th>
                            <th>Time</th>
                            <th>Exam</th>
                            <th>Subject</th>
                            <th>Marks</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($papers as $exam)
                            <tr>
                                <td class="whitespace-nowrap">{{ $exam->localStart()?->format('d M Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($exam->localStart())
                                        {{ $exam->localStart()->format('h:i A') }}
                                        @if ($exam->localEnd())
                                            – {{ $exam->localEnd()->format('h:i A') }}
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="font-semibold text-slate-900">{{ $exam->title }}</td>
                                <td>{{ $exam->subject?->name ?? '—' }}</td>
                                <td>{{ $exam->total_marks ?: '—' }}</td>
                                <td>
                                    <a href="{{ route('student.exams.show', $exam) }}" class="text-xs font-semibold text-brand-green hover:underline">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-10">No exam paper for this standard yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-student-layout>
