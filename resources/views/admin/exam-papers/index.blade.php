<x-app-layout>
    <x-slot name="header">
        <x-admin.partials.page-header title="Exam papers" subtitle="Upload a PDF for one medium, standard, and subject. Paid students of that class open it from Exam Paper." />
    </x-slot>

    <div class="admin-page space-y-6">
        @include('admin.partials.alert')

        <form method="POST" action="{{ route('admin.exam-papers.store') }}" enctype="multipart/form-data" class="admin-card max-w-4xl space-y-4 p-5 sm:p-6" data-exam-picker data-require-medium="1">
            @csrf
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="admin-label" for="upload-medium">Medium</label>
                    <select id="upload-medium" name="medium" data-medium-select required class="admin-select w-full">
                        <option value="">Select medium</option>
                        <option value="english" @selected(old('medium') === 'english')>English</option>
                        <option value="gujarati" @selected(old('medium') === 'gujarati')>Gujarati</option>
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="upload-standard">Standard</label>
                    <select id="upload-standard" name="standard_id" data-standard-select required class="admin-select w-full">
                        <option value="">Select standard</option>
                        @foreach ($standards as $standard)
                            <option value="{{ $standard['id'] }}" data-medium="{{ $standard['medium'] }}" @selected((string) old('standard_id') === (string) $standard['id'])>{{ $standard['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="upload-subject">Subject</label>
                    <select id="upload-subject" name="subject_id" data-subject-select required class="admin-select w-full">
                        <option value="">Select subject</option>
                        @foreach ($standards as $standard)
                            @foreach ($standard['subjects'] as $subject)
                                <option value="{{ $subject['id'] }}" data-standard="{{ $standard['id'] }}" data-medium="{{ $standard['medium'] }}" @selected((string) old('subject_id') === (string) $subject['id'])>{{ $subject['name'] }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="admin-label" for="title">Title</label>
                    <input id="title" name="title" value="{{ old('title') }}" required class="admin-input" placeholder="Unit test, final exam">
                </div>
                <div>
                    <label class="admin-label" for="paper">PDF</label>
                    <input id="paper" type="file" name="paper" accept="application/pdf,.pdf" required class="admin-input">
                    <p class="mt-1 text-xs text-slate-500">PDF only, up to 20 MB.</p>
                </div>
            </div>
            <button type="submit" class="admin-btn-primary">Upload PDF</button>
        </form>

        <div class="admin-card">
            <div class="admin-card-top"></div>
            <div class="admin-card-body space-y-4">
                <form method="GET" class="grid gap-4 sm:grid-cols-4" data-exam-picker>
                    <div>
                        <label class="admin-label">Medium</label>
                        <select name="medium" data-medium-select class="admin-select w-full">
                            <option value="">All mediums</option>
                            <option value="english" @selected(($filters['medium'] ?? '') === 'english')>English</option>
                            <option value="gujarati" @selected(($filters['medium'] ?? '') === 'gujarati')>Gujarati</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">Standard</label>
                        <select name="standard_id" data-standard-select class="admin-select w-full">
                            <option value="">All standards</option>
                            @foreach ($standards as $standard)
                                <option value="{{ $standard['id'] }}" data-medium="{{ $standard['medium'] }}" @selected((string) ($filters['standard_id'] ?? '') === (string) $standard['id'])>{{ $standard['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">Subject</label>
                        <select name="subject" data-subject-select class="admin-select w-full">
                            <option value="">All subjects</option>
                            @foreach ($standards as $standard)
                                @foreach ($standard['subjects'] as $subject)
                                    <option value="{{ $subject['name'] }}" data-standard="{{ $standard['id'] }}" data-medium="{{ $standard['medium'] }}" @selected(($filters['subject'] ?? '') === $subject['name'])>{{ $subject['name'] }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="admin-btn-primary">Show</button>
                        <a href="{{ route('admin.exam-papers.index') }}" class="admin-btn-secondary">Clear</a>
                    </div>
                </form>

                <div class="admin-table-wrap">
                    <table class="admin-table w-full">
                        <thead>
                            <tr>
                                <th>Medium</th>
                                <th>Standard</th>
                                <th>Subject</th>
                                <th>Title</th>
                                <th>File</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($papers as $paper)
                                <tr>
                                    <td>{{ \App\Models\Standard::MEDIUMS[$paper->medium] ?? $paper->standard?->mediumLabel() ?? '—' }}</td>
                                    <td>{{ $paper->standard?->name ?? '—' }}</td>
                                    <td>{{ $paper->subject_name }}</td>
                                    <td class="font-semibold text-slate-900">{{ $paper->title }}</td>
                                    <td>{{ $paper->paper_name ?: 'PDF' }}</td>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('admin.exam-papers.file', $paper) }}" target="_blank" class="text-xs font-semibold text-brand-green hover:underline">Open</a>
                                        <form method="POST" action="{{ route('admin.exam-papers.destroy', $paper) }}" class="inline" onsubmit="return confirm('Delete this exam paper PDF?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ml-3 text-xs font-semibold text-red-600 hover:underline">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-500">No exam paper PDF for this medium, standard, and subject yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($papers->hasPages())
                    <div>{{ $papers->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-exam-picker]').forEach(function (form) {
            var mediumSelect = form.querySelector('[data-medium-select]');
            var standardSelect = form.querySelector('[data-standard-select]');
            var subjectSelect = form.querySelector('[data-subject-select]');
            var requireMedium = form.getAttribute('data-require-medium') === '1';
            if (!mediumSelect || !standardSelect || !subjectSelect) {
                return;
            }
            function apply(resetChildren) {
                var medium = mediumSelect.value;
                var keepStandard = !resetChildren;
                Array.prototype.forEach.call(standardSelect.options, function (option, index) {
                    if (index === 0) return;
                    var show = medium === '' ? !requireMedium : true;
                    option.hidden = !show;
                    option.disabled = !show;
                    if (show && option.value === standardSelect.value) keepStandard = true;
                });
                if (!keepStandard) standardSelect.value = '';
                var standardId = standardSelect.value;
                var keepSubject = !resetChildren;
                Array.prototype.forEach.call(subjectSelect.options, function (option, index) {
                    if (index === 0) return;
                    var show = standardId !== '' && option.getAttribute('data-standard') === standardId;
                    option.hidden = !show;
                    option.disabled = !show;
                    if (show && option.value === subjectSelect.value) keepSubject = true;
                });
                if (!keepSubject) subjectSelect.value = '';
            }
            mediumSelect.addEventListener('change', function () { apply(true); });
            standardSelect.addEventListener('change', function () { apply(true); });
            apply(false);
        });
    </script>
</x-app-layout>
