<x-teacher-layout>
    <x-slot name="header">
        <h2 class="admin-page-title">Edit PDF Exam</h2>
    </x-slot>

    <form method="POST" action="{{ route('teacher.exams.update', $exam) }}" enctype="multipart/form-data" class="admin-page max-w-4xl space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="admin-card p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Medium *</label>
                <select name="medium" required class="w-full rounded-xl border-slate-200">
                    <option value="">Select Medium</option>
                    <option value="english" @selected(old('medium', $exam->medium) === 'english')>English</option>
                    <option value="gujarati" @selected(old('medium', $exam->medium) === 'gujarati')>Gujarati</option>
                </select>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Standard *</label>
                    <select name="standard" id="pdf-standard" required class="w-full rounded-xl border-slate-200">
                        <option value="">Select Standard</option>
                        @foreach ($pdfStandards as $standard)
                            <option value="{{ $standard->slug }}" data-standard-id="{{ $standard->id }}" @selected(old('standard', $exam->standard) === $standard->slug)>{{ $standard->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Subject *</label>
                    <select name="subject_id" id="pdf-subject" required class="w-full rounded-xl border-slate-200">
                        <option value="">Select Subject</option>
                        @foreach ($pdfSubjects as $subject)
                            <option value="{{ $subject->id }}" data-standard="{{ $subject->standard_id }}" @selected((string) old('subject_id', $exam->subject_id) === (string) $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Title *</label>
                <input type="text" name="title" value="{{ old('title', $exam->title) }}" required class="w-full rounded-xl border-slate-200">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Total marks *</label>
                <input type="number" name="total_marks" value="{{ old('total_marks', $exam->total_marks) }}" min="1" max="500" required class="w-full rounded-xl border-slate-200">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Current PDF</label>
                <p class="text-sm text-slate-700">{{ $exam->paper_name ?: 'exam-paper.pdf' }}</p>
                <a href="{{ route('teacher.exams.paper', $exam) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-brand-green hover:underline">Open PDF</a>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Replace PDF</label>
                <input type="file" name="paper" accept="application/pdf,.pdf" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Leave empty to keep the current PDF.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border-slate-200">{{ old('description', $exam->description) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Additional Exam Instructions</label>
                <textarea name="instructions" rows="3" placeholder="One instruction per line (optional)" class="w-full rounded-xl border-slate-200">{{ old('instructions', $exam->instructions) }}</textarea>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Duration (minutes)</label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $exam->duration_minutes) }}" min="1" class="w-full rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Starts At</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $exam->localStart()?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Ends At</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $exam->ends_at?->copy()->timezone(\App\Models\Exam::SCHOOL_TIMEZONE)->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-slate-200">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status *</label>
                <select name="status" required class="w-full rounded-xl border-slate-200">
                    <option value="draft" @selected(old('status', $exam->status) === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $exam->status) === 'published')>Published (notify students)</option>
                </select>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-xl bg-brand-green text-white px-6 py-2.5 text-sm font-semibold hover:bg-brand-green-dark transition">Save</button>
            <a href="{{ route('teacher.exams.show', $exam) }}" class="rounded-xl border border-slate-200 px-6 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            var standard = document.getElementById('pdf-standard');
            var subject = document.getElementById('pdf-subject');
            if (!standard || !subject) return;
            function filterSubjects(keep) {
                var selected = standard.options[standard.selectedIndex];
                var standardId = selected ? selected.getAttribute('data-standard-id') : '';
                Array.prototype.forEach.call(subject.options, function (option) {
                    if (!option.value) return;
                    var showOption = standardId !== '' && option.getAttribute('data-standard') === standardId;
                    option.hidden = !showOption;
                    option.disabled = !showOption;
                });
                if (!keep) subject.value = '';
            }
            standard.addEventListener('change', function () { filterSubjects(false); });
            filterSubjects(true);
        })();
    </script>
</x-teacher-layout>
