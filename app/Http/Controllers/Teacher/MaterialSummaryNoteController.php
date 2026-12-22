<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialTopic;
use App\Models\Subject;
use App\Models\TeacherSubject;
use App\Support\MaterialSummaryNote;
use App\Support\MaterialSummaryNoteEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialSummaryNoteController extends Controller
{
    public function edit(Request $request, Subject $subject, MaterialTopic $materialTopic, string $page): View
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);
        $note = MaterialSummaryNote::forMaterial($material);
        $pageNote = MaterialSummaryNoteEditor::page($note, $page);
        abort_unless($pageNote, 404);

        $medium = Material::normalizeMedium($request->query('medium', $material->medium)) ?: $material->medium;
        $topics = old('topics');
        if (! is_array($topics)) {
            $topics = [];
            foreach ($pageNote['topics'] as $topic) {
                $topics[] = [
                    'emoji' => $topic['emoji'] ?? '',
                    'name' => $topic['name'] ?? '',
                    'points_text' => MaterialSummaryNoteEditor::pointsToText(is_array($topic['points'] ?? null) ? $topic['points'] : []),
                    'remember' => $topic['remember'] ?? '',
                ];
            }
            $topics[] = ['emoji' => '', 'name' => '', 'points_text' => '', 'remember' => ''];
        }

        return view('teacher.books.summary-note-edit', [
            'subject' => $subject,
            'material' => $material,
            'materialTopic' => $materialTopic,
            'pageKey' => $page,
            'pageNote' => $pageNote,
            'labels' => $note['labels'],
            'topics' => $topics,
            'medium' => $medium,
            'backUrl' => route('teacher.books.topics.show', [
                'subject' => $subject,
                'materialTopic' => $materialTopic,
                'medium' => $medium,
                'study' => 'note',
            ]),
        ]);
    }

    public function update(Request $request, Subject $subject, MaterialTopic $materialTopic, string $page): RedirectResponse
    {
        $material = $this->authorizeTopic($request, $subject, $materialTopic);

        $validated = $request->validate([
            'topics' => ['required', 'array', 'min:1'],
            'topics.*.emoji' => ['nullable', 'string', 'max:16'],
            'topics.*.name' => ['nullable', 'string'],
            'topics.*.points_text' => ['nullable', 'string'],
            'topics.*.remember' => ['nullable', 'string'],
            'exam_words_text' => ['nullable', 'string'],
            'glance_text' => ['nullable', 'string'],
            'memory_trick' => ['nullable', 'string'],
            'trick_note' => ['nullable', 'string'],
        ]);

        MaterialSummaryNoteEditor::update(auth()->user(), $material->fresh(), $materialTopic, $page, $validated);

        $medium = Material::normalizeMedium($request->input('medium', $material->medium)) ?: $material->medium;

        return redirect()
            ->route('teacher.books.topics.show', [
                'subject' => $subject,
                'materialTopic' => $materialTopic,
                'medium' => $medium,
                'study' => 'note',
            ])
            ->with('success', 'Summary note page updated.');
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
        $medium = strtolower(trim((string) (Material::normalizeMedium($medium) ?: $medium)));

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
}
