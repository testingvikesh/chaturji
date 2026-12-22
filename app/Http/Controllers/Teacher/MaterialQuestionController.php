<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialTopic;
use App\Models\Subject;
use App\Models\TeacherSubject;
use App\Support\MaterialQuestionEditor;
use App\Support\MaterialTopicReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialQuestionController extends Controller
{
    public function create(Request $request, Subject $subject, MaterialTopic $materialTopic): View
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);
        $type = (string) $request->query('type', 'mcq');
        abort_unless(in_array($type, MaterialQuestionEditor::ADDABLE_TYPES, true), 404);

        $medium = Material::normalizeMedium($request->query('medium', $material->medium)) ?: $material->medium;

        return view('teacher.books.question-add', [
            'subject' => $subject,
            'material' => $material,
            'materialTopic' => $materialTopic,
            'type' => $type,
            'typeLabel' => MaterialQuestionEditor::addableTypes()[$type],
            'medium' => $medium,
            'backUrl' => $this->topicUrl($subject, $materialTopic, $medium, $type),
        ]);
    }

    public function store(Request $request, Subject $subject, MaterialTopic $materialTopic): RedirectResponse
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);
        $validated = $request->validate([
            'question_type' => ['required', 'in:'.implode(',', MaterialQuestionEditor::ADDABLE_TYPES)],
            'question_text' => ['required', 'string'],
            'answer' => ['required', 'string'],
            'options_text' => ['nullable', 'string'],
            'option_a' => ['nullable', 'string'],
            'option_b' => ['nullable', 'string'],
            'option_c' => ['nullable', 'string'],
            'option_d' => ['nullable', 'string'],
            'column_a_text' => ['nullable', 'string'],
            'column_b_text' => ['nullable', 'string'],
        ]);

        $type = (string) $validated['question_type'];
        $options = $this->optionsFromRequest($validated, $type);
        if ($type === 'mcq' && (! is_array($options) || count($options) < 2)) {
            return back()->withErrors(['option_a' => 'Add at least two MCQ options.'])->withInput();
        }
        if ($type === 'match' && (! is_array($options) || ($options['column_a'] ?? []) === [] || ($options['column_b'] ?? []) === [])) {
            return back()->withErrors(['column_a_text' => 'Add items in both match columns.'])->withInput();
        }

        MaterialQuestionEditor::storeAdded(auth()->user(), $materialTopic->fresh(), $type, [
            'question_text' => $validated['question_text'],
            'answer' => $validated['answer'],
            'options' => $options,
        ]);

        $medium = Material::normalizeMedium($request->input('medium', $material->medium)) ?: $material->medium;

        return redirect()
            ->to($this->topicUrl($subject, $materialTopic, $medium, $type))
            ->with('success', 'Question added.');
    }

    public function edit(Request $request, Subject $subject, MaterialTopic $materialTopic, string $questionKey): View
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);
        $question = $this->findQuestion($materialTopic, $questionKey);
        abort_unless($question, 404);

        $options = $question->options;
        if (is_string($options)) {
            $decoded = json_decode($options, true);
            $options = is_array($decoded) ? $decoded : null;
        }

        $isMatch = is_array($options) && (isset($options['column_a']) || isset($options['column_b']));
        $optionsText = '';
        if (is_array($options) && ! $isMatch) {
            $optionsText = \App\Support\QuestionFormHelper::optionsToText($options);
        }

        $medium = Material::normalizeMedium($request->query('medium', $material->medium)) ?: $material->medium;

        return view('teacher.books.question-edit', [
            'subject' => $subject,
            'material' => $material,
            'materialTopic' => $materialTopic,
            'question' => $question,
            'questionKey' => $questionKey,
            'optionsText' => $optionsText,
            'isMatch' => $isMatch || (string) $question->question_type === 'match',
            'columnAText' => $isMatch ? implode("\n", $options['column_a'] ?? []) : '',
            'columnBText' => $isMatch ? implode("\n", $options['column_b'] ?? []) : '',
            'isAdded' => MaterialQuestionEditor::isAddedKey($questionKey),
            'medium' => $medium,
            'backUrl' => $this->topicUrl($subject, $materialTopic, $medium, (string) $question->question_type),
        ]);
    }

    public function update(Request $request, Subject $subject, MaterialTopic $materialTopic, string $questionKey): RedirectResponse
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);

        $question = $this->findQuestion($materialTopic, $questionKey);
        abort_unless($question, 404);

        $validated = $request->validate([
            'question_text' => ['required', 'string'],
            'answer' => ['nullable', 'string'],
            'options_text' => ['nullable', 'string'],
            'column_a_text' => ['nullable', 'string'],
            'column_b_text' => ['nullable', 'string'],
        ]);

        $type = (string) $question->question_type;
        MaterialQuestionEditor::update(auth()->user(), $materialTopic->fresh(), $questionKey, [
            'question_text' => $validated['question_text'],
            'answer' => $validated['answer'] ?? null,
            'options' => $this->optionsFromRequest($validated, $type),
        ]);

        $medium = Material::normalizeMedium($request->input('medium', $material->medium)) ?: $material->medium;

        return redirect()
            ->to($this->topicUrl($subject, $materialTopic, $medium, $type))
            ->with('success', 'Question updated. Admin log saved.');
    }

    public function destroy(Request $request, Subject $subject, MaterialTopic $materialTopic, string $questionKey): RedirectResponse
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);
        $question = $this->findQuestion($materialTopic, $questionKey);
        abort_unless($question && MaterialQuestionEditor::isAddedKey($questionKey), 404);

        MaterialQuestionEditor::deleteAdded(auth()->user(), $materialTopic->fresh(), $questionKey);

        $medium = Material::normalizeMedium($request->input('medium', $material->medium)) ?: $material->medium;

        return redirect()
            ->to($this->topicUrl($subject, $materialTopic, $medium, (string) $question->question_type))
            ->with('success', 'Added question deleted.');
    }

    public function important(Request $request, Subject $subject, MaterialTopic $materialTopic, string $questionKey): JsonResponse
    {
        $this->authorizeTopic($request, $subject, $materialTopic);

        $validated = $request->validate([
            'important' => ['required', 'boolean'],
        ]);

        $important = MaterialQuestionEditor::setImportant(
            auth()->user(),
            $materialTopic,
            $questionKey,
            (bool) $validated['important']
        );

        return response()->json(['important' => $important]);
    }

    private function authorizeTopic(Request $request, Subject $subject, MaterialTopic $materialTopic): Material
    {
        abort_unless($subject->is_active, 404);

        $materialTopic->loadMissing('material');
        $material = $materialTopic->material;
        abort_unless($material, 404);

        $teacher = auth()->user();
        $medium = Material::normalizeMedium($request->input('medium', $request->query('medium', $material->medium)))
            ?: $material->medium;
        $medium = Material::normalizeMedium($medium) ?: $medium;

        $medium = strtolower(trim((string) $medium));

        $assigned = TeacherSubject::query()
            ->where('teacher_id', $teacher->id)
            ->where('subject_id', $subject->id)
            ->where('standard_id', $subject->standard_id)
            ->whereRaw('LOWER(TRIM(medium)) = ?', [$medium])
            ->exists();

        abort_unless($assigned, 403);
        abort_unless($material->matchesStudentSubject($subject), 404);

        return $material;
    }

    private function findQuestion(MaterialTopic $materialTopic, string $questionKey): ?\App\Models\ChapterQuestion
    {
        $edits = is_array($materialTopic->question_edits) ? $materialTopic->question_edits : [];
        if (MaterialQuestionEditor::isAddedKey($questionKey)) {
            $row = MaterialQuestionEditor::findAdded($edits, $questionKey);
            if (! is_array($row)) {
                return null;
            }

            $question = new \App\Models\ChapterQuestion([
                'question_type' => $row['question_type'] ?? 'short_answer',
                'question_text' => $row['question_text'] ?? '',
                'options' => $row['options'] ?? null,
                'answer' => $row['answer'] ?? null,
            ]);
            $question->setAttribute('edit_key', $questionKey);

            return $question;
        }

        $raw = MaterialTopicReader::rawUniqueQuestions($materialTopic);
        $question = $raw->first(function ($item) use ($questionKey) {
            return MaterialQuestionEditor::questionKey((string) $item->question_type, (string) $item->question_text) === $questionKey;
        });
        if (! $question) {
            return null;
        }

        if (isset($edits[$questionKey]) && is_array($edits[$questionKey])) {
            $edit = $edits[$questionKey];
            $question->question_text = $edit['question_text'] ?? $question->question_text;
            $question->answer = $edit['answer'] ?? $question->answer;
            $question->options = $edit['options'] ?? $question->options;
        }

        return $question;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int|string, mixed>|null
     */
    private function optionsFromRequest(array $validated, string $type): ?array
    {
        if ($type === 'match') {
            return MaterialQuestionEditor::sanitizeOptions([
                'column_a' => $this->lines((string) ($validated['column_a_text'] ?? '')),
                'column_b' => $this->lines((string) ($validated['column_b_text'] ?? '')),
            ]);
        }

        if ($type === 'mcq') {
            $options = [];
            foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $field) {
                $text = trim((string) ($validated[$field] ?? ''));
                if ($text !== '') {
                    $options[$letter] = $text;
                }
            }
            if ($options !== []) {
                return $options;
            }
        }

        if ($type === 'true_false') {
            return ['A' => 'True', 'B' => 'False'];
        }

        $lines = $this->lines((string) ($validated['options_text'] ?? ''));

        return $lines !== [] ? $lines : null;
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: [])));
    }

    private function topicUrl(Subject $subject, MaterialTopic $materialTopic, mixed $medium, string $type): string
    {
        return route('teacher.books.topics.show', [
            'subject' => $subject,
            'materialTopic' => $materialTopic,
            'medium' => $medium,
            'open' => 'questions-'.$type,
        ]);
    }
}
