<x-teacher-layout>
    <x-slot name="header">
        <div>
            <span class="admin-section-label">Books</span>
            <h2 class="admin-page-title">Edit Summary Note</h2>
            <p class="admin-page-subtitle">{{ $material->displayChapterName() }} · PAGE NO. {{ $pageKey }}</p>
        </div>
    </x-slot>

    <div class="admin-page max-w-3xl">
        @include('admin.partials.alert')
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="mb-4">
            <a href="{{ $backUrl }}" class="text-sm text-brand-green hover:underline font-medium">&larr; Back to summary note</a>
        </div>

        <form method="POST"
              action="{{ route('teacher.books.summary-note.update', [$subject, $materialTopic, $pageKey]) }}"
              class="admin-form-card">
            <div class="admin-card-top"></div>
            <div class="admin-card-body space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="medium" value="{{ $medium }}">

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                    Edit this page of the chapter summary note. One main point per line. Students see the saved page.
                </div>

                @foreach ($topics as $index => $topic)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-3">
                        <p class="text-sm font-bold text-slate-800">Topic {{ $index + 1 }}@if ($index === count($topics) - 1 && trim((string) ($topic['name'] ?? '')) === '') <span class="font-medium text-slate-400">(optional new topic)</span>@endif</p>
                        <div class="grid gap-3 sm:grid-cols-[88px_1fr]">
                            <div>
                                <label class="admin-label">Emoji</label>
                                <input type="text" name="topics[{{ $index }}][emoji]" value="{{ $topic['emoji'] ?? '' }}" class="admin-input" maxlength="16">
                            </div>
                            <div>
                                <label class="admin-label">Topic name</label>
                                <input type="text" name="topics[{{ $index }}][name]" value="{{ $topic['name'] ?? '' }}" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">
                            </div>
                        </div>
                        <div>
                            <label class="admin-label">{{ $labels['main'] ?? 'Main points' }}</label>
                            <textarea name="topics[{{ $index }}][points_text]" rows="6" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">{{ $topic['points_text'] ?? '' }}</textarea>
                        </div>
                        <div>
                            <label class="admin-label">{{ $labels['remember'] ?? 'Remember' }}</label>
                            <textarea name="topics[{{ $index }}][remember]" rows="2" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">{{ $topic['remember'] ?? '' }}</textarea>
                        </div>
                    </div>
                @endforeach
                @error('topics')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

                <div>
                    <label class="admin-label">{{ $labels['exam'] ?? 'Exam words' }} <span class="font-normal text-slate-400">(one per line)</span></label>
                    <textarea name="exam_words_text" rows="4" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">{{ old('exam_words_text', \App\Support\MaterialSummaryNoteEditor::pointsToText($pageNote['exam_words'] ?? [])) }}</textarea>
                </div>

                <div>
                    <label class="admin-label">{{ $labels['glance'] ?? 'Glance' }} <span class="font-normal text-slate-400">(one per line)</span></label>
                    <textarea name="glance_text" rows="4" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">{{ old('glance_text', \App\Support\MaterialSummaryNoteEditor::pointsToText($pageNote['glance'] ?? [])) }}</textarea>
                </div>

                <div>
                    <label class="admin-label">{{ $labels['trick'] ?? 'Memory trick' }}</label>
                    <textarea name="memory_trick" rows="3" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">{{ old('memory_trick', $pageNote['memory_trick'] ?? '') }}</textarea>
                </div>

                <div>
                    <label class="admin-label">Memory trick note</label>
                    <textarea name="trick_note" rows="2" class="admin-input" style="font-family:'Nirmala UI','Noto Sans Gujarati',sans-serif;">{{ old('trick_note', $pageNote['trick_note'] ?? '') }}</textarea>
                </div>

                <div class="flex flex-wrap gap-3 pt-1">
                    <button type="submit" class="admin-btn-primary">Save summary page</button>
                    <a href="{{ $backUrl }}" class="admin-btn-ghost">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</x-teacher-layout>
