<x-teacher-layout>
    <x-slot name="header">
        <div>
            <span class="admin-section-label">Books</span>
            <h2 class="admin-page-title">Add {{ $typeLabel }}</h2>
            <p class="admin-page-subtitle">{{ $materialTopic->displayName() }} · {{ $material->displayChapterName() }}</p>
        </div>
    </x-slot>

    <div class="admin-page max-w-3xl">
        @include('admin.partials.alert')
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="mb-4">
            <a href="{{ $backUrl }}" class="text-sm text-brand-green hover:underline font-medium">&larr; Back to material</a>
        </div>

        <form method="POST"
              action="{{ route('teacher.books.questions.store', [$subject, $materialTopic]) }}"
              class="admin-form-card">
            <div class="admin-card-top"></div>
            <div class="admin-card-body space-y-4">
                @csrf
                <input type="hidden" name="medium" value="{{ $medium }}">
                <input type="hidden" name="question_type" value="{{ $type }}">

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                    Add a new {{ $typeLabel }} question on this topic. Use Copy and Paste on each box. Students see it with the other questions.
                </div>

                <div>
                    <label class="admin-label">Question type</label>
                    <input type="text" class="admin-input bg-slate-50" value="{{ $typeLabel }}" disabled>
                </div>

                <div>
                    <label class="admin-label">Question <span class="text-red-500">*</span></label>
                    <x-math-editor name="question_text" :rows="4" :value="old('question_text')" placeholder="Question text" />
                    @error('question_text')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                @if ($type === 'mcq')
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $field)
                            <div>
                                <label class="admin-label">Option {{ $letter }}</label>
                                <x-math-editor :name="$field" :rows="2" :value="old($field)" :placeholder="'Option '.$letter" />
                            </div>
                        @endforeach
                    </div>
                @elseif ($type === 'match')
                    <div>
                        <label class="admin-label">Column A <span class="font-normal text-slate-400">(one per line)</span></label>
                        <x-math-editor name="column_a_text" :rows="5" :value="old('column_a_text')" placeholder="One item per line" />
                    </div>
                    <div>
                        <label class="admin-label">Column B <span class="font-normal text-slate-400">(one per line)</span></label>
                        <x-math-editor name="column_b_text" :rows="5" :value="old('column_b_text')" placeholder="One item per line" />
                    </div>
                @elseif ($type === 'fill_blank')
                    <div>
                        <label class="admin-label">Options <span class="font-normal text-slate-400">(optional, one per line)</span></label>
                        <x-math-editor name="options_text" :rows="4" :value="old('options_text')" placeholder="One option per line" />
                    </div>
                @endif

                <div>
                    <label class="admin-label">Answer <span class="text-red-500">*</span></label>
                    @if ($type === 'true_false')
                        <select name="answer" class="admin-input">
                            <option value="True" @selected(old('answer', 'True') === 'True')>True</option>
                            <option value="False" @selected(old('answer') === 'False')>False</option>
                        </select>
                    @else
                        <x-math-editor name="answer" :rows="3" :value="old('answer')" placeholder="Correct answer" />
                    @endif
                    @error('answer')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap gap-3 pt-1">
                    <button type="submit" class="admin-btn-primary">Add question</button>
                    <a href="{{ $backUrl }}" class="admin-btn-ghost">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</x-teacher-layout>
