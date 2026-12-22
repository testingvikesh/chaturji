<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialTopic;
use App\Models\Standard;
use App\Models\Subject;
use App\Support\MaterialPaperBank;
use App\Support\MaterialTopicReader;
use App\Support\MaterialWorkedExamples;
use App\Support\ActivityLogger;
use App\Support\MaterialSummaryNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MaterialBrowserController extends Controller
{
    public function index(): View
    {
        $mediums = collect(Standard::MEDIUMS)->map(function (string $label, string $key) {
            $count = Material::query()->forMedium($key)->count();
            $standards = Standard::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->filter(fn (Standard $s) => Material::subjectsForStudent($s, $key)->isNotEmpty())
                ->count();

            return [
                'key' => $key,
                'label' => $label,
                'materials_count' => $count,
                'standards_count' => $standards,
            ];
        })->filter(fn (array $row) => $row['materials_count'] > 0)->values();

        return view('admin.materials.index', [
            'mediums' => $mediums,
            'totalMaterials' => Material::query()->count(),
        ]);
    }

    public function medium(string $medium): View
    {
        $medium = $this->normalizeMediumOrFail($medium);

        $standards = Standard::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Standard $standard) use ($medium) {
                $subjects = Material::subjectsForStudent($standard, $medium);
                if ($subjects->isEmpty()) {
                    return null;
                }
                $standard->setAttribute('subjects_count', $subjects->count());
                $standard->setAttribute('chapters_count', (int) $subjects->sum('chapters_count'));

                return $standard;
            })
            ->filter()
            ->values();

        return view('admin.materials.medium', [
            'medium' => $medium,
            'mediumLabel' => Standard::MEDIUMS[$medium] ?? ucfirst($medium),
            'standards' => $standards,
        ]);
    }

    public function standard(string $medium, Standard $standard): View
    {
        $medium = $this->normalizeMediumOrFail($medium);
        abort_unless($standard->is_active, 404);

        $subjects = Material::subjectsForStudent($standard, $medium);
        abort_unless($subjects->isNotEmpty(), 404);

        return view('admin.materials.standard', [
            'medium' => $medium,
            'mediumLabel' => Standard::MEDIUMS[$medium] ?? ucfirst($medium),
            'standard' => $standard,
            'subjects' => $subjects,
        ]);
    }

    public function subject(string $medium, Subject $subject): View
    {
        $medium = $this->normalizeMediumOrFail($medium);
        abort_unless($subject->is_active, 404);

        $subject->loadMissing('standard');
        $standard = $subject->standard;
        abort_unless($standard && $standard->is_active, 404);

        $materials = Material::forStudentSubject($subject, $medium);
        abort_unless($materials->isNotEmpty(), 404);

        return view('admin.materials.subject', [
            'medium' => $medium,
            'mediumLabel' => Standard::MEDIUMS[$medium] ?? ucfirst($medium),
            'standard' => $standard,
            'subject' => $subject,
            'materials' => $materials,
        ]);
    }

    public function topic(string $medium, Subject $subject, MaterialTopic $materialTopic): View
    {
        $medium = $this->normalizeMediumOrFail($medium);
        abort_unless($subject->is_active, 404);

        $materialTopic->load(['material.chapter.subject.standard']);
        $material = $materialTopic->material;
        $chapter = $material?->chapter;

        abort_unless(
            $material
            && $materialTopic->hasContent()
            && (
                ($chapter && (int) $chapter->subject_id === (int) $subject->id && $chapter->is_active
                    && in_array(trim((string) $material->subject), ['', $subject->name], true))
                || strcasecmp(trim((string) $material->subject), trim($subject->name)) === 0
            )
            && Material::normalizeMedium($material->medium) === $medium,
            404
        );

        $subject->loadMissing('standard');
        $payload = MaterialTopicReader::forTopic($materialTopic);
        $textbookPoints = MaterialTopicReader::textbookPoints($payload['sections']);

        return view('admin.materials.topic', [
            'medium' => $medium,
            'mediumLabel' => Standard::MEDIUMS[$medium] ?? ucfirst($medium),
            'standard' => $subject->standard,
            'subject' => $subject,
            'chapter' => $chapter ?: (object) [
                'id' => 0,
                'name' => $material->displayChapterName(),
            ],
            'material' => $material,
            'materialTopic' => $materialTopic,
            'topic' => (object) [
                'id' => $materialTopic->id,
                'name' => $materialTopic->displayName(),
            ],
            'content' => $payload['content'],
            'sections' => $payload['sections'],
            'questionGroups' => $payload['questionGroups'],
            'questionGroupLabels' => $payload['questionGroupLabels'],
            'textbookPoints' => $textbookPoints,
            'workedExamples' => $payload['workedExamples'] ?? collect(),
            'readerNav' => $this->readerNav($subject->standard, $medium),
            'readerMaterialId' => $material->id,
        ]);
    }

    public function destroyChapter(string $medium, Subject $subject, Material $material): RedirectResponse
    {
        $medium = $this->normalizeMediumOrFail($medium);
        abort_unless($subject->is_active, 404);
        $subject->loadMissing('standard');
        $standard = $subject->standard;
        abort_unless($standard && $standard->is_active, 404);
        abort_unless(
            $material->matchesStudentSubject($subject)
            && Material::normalizeMedium($material->medium) === $medium,
            404
        );

        $chapterName = $material->displayChapterName();
        $materialId = (int) $material->id;
        $summaryFile = MaterialSummaryNote::filename($material);

        DB::transaction(function () use ($material) {
            MaterialTopic::query()->where('material_id', $material->id)->delete();
            $material->delete();
        });

        try {
            Storage::disk('local')->deleteDirectory('mindmaps/'.$materialId);
            Cache::forget('material-textbook-pages-'.$materialId);
            if ($summaryFile) {
                Cache::forget('material-summary-note:v6:'.$materialId.':'.$summaryFile);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        Material::forgetStudentSubjectCache((int) $subject->id);
        Material::forgetStandardSubjectListCache($standard);

        ActivityLogger::log(
            'admin.material.chapter.delete',
            'Deleted chapter '.$chapterName.' from '.$subject->name,
            $subject,
            [
                'material_id' => $materialId,
                'chapter_name' => $chapterName,
                'medium' => $medium,
            ]
        );

        $remaining = Material::forStudentSubject($subject->fresh(), $medium);
        if ($remaining->isEmpty()) {
            return redirect()
                ->route('admin.materials.standard', [$medium, $standard])
                ->with('success', 'Chapter deleted.');
        }

        return redirect()
            ->route('admin.materials.subject', [$medium, $subject])
            ->with('success', 'Chapter deleted.');
    }

    public function material(string $medium, Subject $subject, Material $material): View
    {
        $medium = $this->normalizeMediumOrFail($medium);
        abort_unless($subject->is_active, 404);

        $material->load(['chapter.subject.standard', 'topics' => fn ($q) => $q->orderBy('topic_order')]);

        abort_unless(
            $material->matchesStudentSubject($subject)
            && Material::normalizeMedium($material->medium) === $medium
            && MaterialWorkedExamples::isExampleSubject($subject),
            404
        );

        $examples = MaterialWorkedExamples::fromMaterial($material);
        abort_unless($examples->isNotEmpty(), 404);

        $subject->loadMissing('standard');
        $chapter = $material->chapter;

        return view('admin.materials.material', [
            'medium' => $medium,
            'mediumLabel' => Standard::MEDIUMS[$medium] ?? ucfirst($medium),
            'standard' => $subject->standard,
            'subject' => $subject,
            'chapter' => $chapter ?: (object) [
                'id' => 0,
                'name' => $material->displayChapterName(),
            ],
            'material' => $material,
            'examples' => $examples,
            'readerNav' => $this->readerNav($subject->standard, $medium),
        ]);
    }

    private function normalizeMediumOrFail(string $medium): string
    {
        $normalized = Material::normalizeMedium($medium);
        abort_unless($normalized && isset(Standard::MEDIUMS[$normalized]), 404);

        return $normalized;
    }

    /**
     * @return list<array{id:int,name:string,url:string,chapters:list<array{id:int,name:string,url:string,topics:list<array{id:int,name:string,url:string}>}>}>
     */
    private function readerNav(?Standard $standard, string $medium): array
    {
        try {
            return MaterialPaperBank::readerNavTree(
                $standard,
                $medium,
                'admin.materials.topics.show',
                ['medium' => $medium]
            );
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }
}
