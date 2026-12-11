<x-app-layout>
    <x-slot name="header">
        <x-admin.partials.page-header title="Exam papers" subtitle="Upload a PDF for one medium, standard, and subject. Paid students of that class open it from Exam Paper." />
    </x-slot>

    <div class="admin-page space-y-6">
        @include('admin.partials.alert')

        <form method="POST" action="{{ route('admin.exam-papers.store') }}" enctype="multipart/form-data" class="admin-card max-w-4xl space-y-4 p-5 sm:p-6"
              x-data="examPaperPicker(@js($standards), @js(['medium' => old('medium', ''), 'standard_id' => old('standard_id', ''), 'subject_value' => old('subject_id', ''), 'by_name' => false]))">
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
                    <select id="upload-medium" name="medium" x-model="medium" @change="pickMedium()" required class="admin-select w-full">
                        <option value="">Select medium</option>
                        <option value="english">English</option>
                        <option value="gujarati">Gujarati</option>
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="upload-standard">Standard</label>
                    <select id="upload-standard" name="standard_id" x-model="standardId" @change="pickStandard()" required class="admin-select w-full">
                        <option value="">Select standard</option>
                        <template x-for="row in standardOptions()" :key="row.id">
                            <option :value="row.id" x-text="row.name"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="upload-subject">Subject</label>
                    <select id="upload-subject" name="subject_id" x-model="subjectValue" required class="admin-select w-full">
                        <option value="">Select subject</option>
                        <template x-for="subject in subjectOptions()" :key="subject.id">
                            <option :value="optionValue(subject)" x-text="subject.name"></option>
                        </template>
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
                <form method="GET" class="grid gap-4 sm:grid-cols-4"
                      x-data="examPaperPicker(@js($standards), @js(['medium' => $filters['medium'], 'standard_id' => $filters['standard_id'], 'subject_value' => $filters['subject'], 'by_name' => true]))">
                    <div>
                        <label class="admin-label">Medium</label>
                        <select name="medium" x-model="medium" @change="pickMedium()" class="admin-select w-full">
                            <option value="">All mediums</option>
                            <option value="english">English</option>
                            <option value="gujarati">Gujarati</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">Standard</label>
                        <select name="standard_id" x-model="standardId" @change="pickStandard()" class="admin-select w-full">
                            <option value="">All standards</option>
                            <template x-for="row in standardOptions()" :key="'f'+row.id">
                                <option :value="row.id" x-text="row.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">Subject</label>
                        <select name="subject" x-model="subjectValue" class="admin-select w-full">
                            <option value="">All subjects</option>
                            <template x-for="subject in subjectOptions()" :key="'f'+subject.id">
                                <option :value="optionValue(subject)" x-text="subject.name"></option>
                            </template>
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
                                    <td>{{ $paper->standard?->mediumLabel() ?? '—' }}</td>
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
        window.examPaperPicker = function (standards, selected) {
            return {
                standards: standards || [],
                medium: selected.medium || '',
                standardId: selected.standard_id ? String(selected.standard_id) : '',
                subjectValue: selected.subject_value ? String(selected.subject_value) : '',
                byName: !!selected.by_name,
                standardOptions() {
                    if (!this.medium) {
                        return this.byName ? this.standards : [];
                    }
                    return this.standards.filter((row) => row.medium === this.medium);
                },
                subjectOptions() {
                    const row = this.standards.find((item) => String(item.id) === String(this.standardId));
                    return row ? row.subjects : [];
                },
                optionValue(subject) {
                    return this.byName ? subject.name : String(subject.id);
                },
                pickMedium() {
                    this.standardId = '';
                    this.subjectValue = '';
                },
                pickStandard() {
                    this.subjectValue = '';
                },
            };
        };
    </script>
</x-app-layout>
