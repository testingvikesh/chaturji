@if ($type === 'knowledge_ladder')
    @include('partials.knowledge-ladder-grid', [
        'questions' => $questions,
        'label' => $label,
        'toggleAnswer' => $toggleAnswer ?? false,
        'sectionId' => 'questions-'.$type,
        'blockClass' => $blockClass ?? '',
        'questionEditUrlBuilder' => $questionEditUrlBuilder ?? null,
        'questionImportantUrlBuilder' => $questionImportantUrlBuilder ?? null,
    ])
@else
    <section id="questions-{{ $type }}" class="material-question-group admin-card mb-6 {{ $blockClass ?? '' }}">
        <div class="admin-card-top"></div>
        <header class="material-question-group-header">
            <div class="flex items-center gap-2">
                <span class="text-lg">{{ \App\Models\ChapterQuestion::iconForType($type) }}</span>
                <h3 class="font-bold text-slate-900 text-lg">{{ $label }}</h3>
            </div>
            <div class="flex items-center gap-2">
                <span class="admin-badge-green">{{ $questions->count() }}</span>
                @if (! empty($questionAddUrl))
                    <a href="{{ $questionAddUrl }}"
                       class="inline-flex h-9 items-center rounded-full px-3 text-xs font-bold"
                       style="background:#1a367c;color:#fff;text-decoration:none;">+ Add</a>
                @endif
            </div>
        </header>
        <div class="divide-y divide-slate-100">
            @if ($questions->isEmpty())
                <p class="px-5 py-4 text-sm text-slate-500">No questions in this type yet.</p>
            @endif
            @foreach ($questions as $question)
                @include('student.partials.question-card', [
                    'question' => $question,
                    'number' => $loop->iteration,
                    'showAnswer' => ! ($toggleAnswer ?? false),
                    'toggleAnswer' => $toggleAnswer ?? false,
                    'questionOnly' => true,
                    'sectionType' => $type,
                    'questionEditUrl' => is_callable($questionEditUrlBuilder ?? null)
                        ? ($questionEditUrlBuilder)($question)
                        : ($questionEditUrl ?? null),
                    'questionImportantUrl' => is_callable($questionImportantUrlBuilder ?? null)
                        ? ($questionImportantUrlBuilder)($question)
                        : null,
                    'questionDeleteUrl' => ! empty($question->is_added) && is_callable($questionDeleteUrlBuilder ?? null)
                        ? ($questionDeleteUrlBuilder)($question)
                        : null,
                ])
            @endforeach
        </div>
    </section>
@endif
