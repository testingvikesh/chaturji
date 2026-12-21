<x-teacher-layout>
    <x-slot name="header">
        <h2 class="admin-page-title">Create Exam</h2>
    </x-slot>

    @php $paperMode = old('paper_mode', 'generate'); @endphp
    <div class="admin-page max-w-4xl" style="padding-bottom:0;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
            <button type="button" data-paper-mode="generate" style="border-radius:12px;padding:10px 16px;font-size:14px;font-weight:700;border:1px solid #1a367c;background:{{ $paperMode === 'pdf' ? '#fff' : '#1a367c' }};color:{{ $paperMode === 'pdf' ? '#1a367c' : '#fff' }};">Paper generate</button>
            <button type="button" data-paper-mode="pdf" style="border-radius:12px;padding:10px 16px;font-size:14px;font-weight:700;border:1px solid #1a367c;background:{{ $paperMode === 'pdf' ? '#1a367c' : '#fff' }};color:{{ $paperMode === 'pdf' ? '#fff' : '#1a367c' }};">Direct paper PDF upload</button>
        </div>
    </div>

    <form method="POST" action="{{ route('teacher.exams.preview') }}" class="admin-page max-w-4xl space-y-6" data-paper-form="generate" @if ($paperMode === 'pdf') style="display:none;" @endif>
        @csrf
        <input type="hidden" name="paper_mode" value="generate">
        @include('teacher.partials.paper-builder-alpine-open', ['standards' => $standards])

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
            @include('teacher.partials.paper-curriculum-fields', ['standards' => $standards, 'withMedium' => true, 'selectedMedium' => old('medium')])

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" required class="w-full rounded-xl border-slate-200">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border-slate-200">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Additional Exam Instructions</label>
                @if (filled(\App\Models\Setting::get('exam_default_instructions')))
                    <div class="mb-2 rounded-xl border border-amber-100 bg-amber-50/70 px-3 py-2.5 text-xs text-slate-600">
                        <p class="font-semibold text-slate-700 mb-1">Admin default (shown on every paper)</p>
                        <p class="whitespace-pre-line">{{ \App\Models\Setting::get('exam_default_instructions') }}</p>
                    </div>
                @endif
                <textarea name="instructions" rows="3" placeholder="One instruction per line (optional)" class="w-full rounded-xl border-slate-200">{{ old('instructions') }}</textarea>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Duration (minutes)</label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes') }}" min="1" class="w-full rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Starts At</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="w-full rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Ends At</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="w-full rounded-xl border-slate-200">
                </div>
                <p class="sm:col-span-3 text-xs text-slate-500">Students see this date, time, exam and subject on their timetable. The paper opens only between Starts At and Ends At. Before that, the paper stays hidden and the other menus stay available. During the exam, only this paper is shown.</p>
            </div>
        </div>

        <div class="admin-card p-6">
            @include('teacher.partials.paper-type-builder', ['paperTypes' => $paperTypes, 'showMarks' => true])
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-xl bg-brand-green text-white px-6 py-2.5 text-sm font-semibold hover:bg-brand-green-dark transition">Preview Paper</button>
            <a href="{{ route('teacher.exams.index') }}" class="rounded-xl border border-slate-200 px-6 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">Cancel</a>
        </div>
        @include('teacher.partials.paper-builder-alpine-close')
    </form>

    <form method="POST" action="{{ route('teacher.exams.pdf') }}" enctype="multipart/form-data" class="admin-page max-w-4xl space-y-6" data-paper-form="pdf" @if ($paperMode !== 'pdf') style="display:none;" @endif>
        @csrf
        <input type="hidden" name="paper_mode" value="pdf">

        @if ($errors->any() && $paperMode === 'pdf')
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
                    <option value="english" @selected(old('medium') === 'english')>English</option>
                    <option value="gujarati" @selected(old('medium') === 'gujarati')>Gujarati</option>
                </select>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Standard *</label>
                    <select name="standard" id="pdf-standard" required class="w-full rounded-xl border-slate-200">
                        <option value="">Select Standard</option>
                        @foreach ($pdfStandards as $standard)
                            <option value="{{ $standard->slug }}" data-standard-id="{{ $standard->id }}" @selected(old('standard') === $standard->slug)>{{ $standard->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Subject *</label>
                    <select name="subject_id" id="pdf-subject" required class="w-full rounded-xl border-slate-200">
                        <option value="">Select Subject</option>
                        @foreach ($pdfSubjects as $subject)
                            <option value="{{ $subject->id }}" data-standard="{{ $subject->standard_id }}" @selected((string) old('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" required class="w-full rounded-xl border-slate-200">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Total marks *</label>
                <input type="number" name="total_marks" value="{{ old('total_marks') }}" min="1" max="500" required class="w-full rounded-xl border-slate-200">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Paper PDF *</label>
                <input type="file" name="paper" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border-slate-200">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Additional Exam Instructions</label>
                <textarea name="instructions" rows="3" placeholder="One instruction per line (optional)" class="w-full rounded-xl border-slate-200">{{ old('instructions') }}</textarea>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Duration (minutes)</label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes') }}" min="1" class="w-full rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Starts At</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="w-full rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Ends At</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="w-full rounded-xl border-slate-200">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status *</label>
                <select name="status" required class="w-full rounded-xl border-slate-200">
                    <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected(old('status') === 'published')>Published (notify students)</option>
                </select>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-xl bg-brand-green text-white px-6 py-2.5 text-sm font-semibold hover:bg-brand-green-dark transition">Save PDF exam</button>
            <a href="{{ route('teacher.exams.index') }}" class="rounded-xl border border-slate-200 px-6 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            var buttons = document.querySelectorAll('[data-paper-mode]');
            var forms = document.querySelectorAll('[data-paper-form]');
            function show(mode) {
                forms.forEach(function (form) {
                    form.style.display = form.getAttribute('data-paper-form') === mode ? '' : 'none';
                });
                buttons.forEach(function (button) {
                    var on = button.getAttribute('data-paper-mode') === mode;
                    button.style.background = on ? '#1a367c' : '#fff';
                    button.style.color = on ? '#fff' : '#1a367c';
                });
            }
            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    show(button.getAttribute('data-paper-mode'));
                });
            });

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
