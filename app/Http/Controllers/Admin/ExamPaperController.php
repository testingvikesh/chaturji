<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamPaperUpload;
use App\Models\Material;
use App\Models\Standard;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamPaperController extends Controller
{
    public function index(Request $request): View
    {
        $medium = in_array($request->query('medium'), ['english', 'gujarati'], true)
            ? $request->query('medium')
            : '';
        $standardId = (int) $request->query('standard_id');
        $subjectName = trim((string) $request->query('subject'));

        $papers = ExamPaperUpload::query()
            ->select('exam_paper_uploads.*')
            ->join('standards', 'standards.id', '=', 'exam_paper_uploads.standard_id')
            ->with('standard:id,name,medium,slug')
            ->when($medium !== '', function ($query) use ($medium) {
                $query->where(function ($inner) use ($medium) {
                    $inner->where('standards.medium', $medium)
                        ->orWhereRaw('LOWER(standards.medium) = ?', [$medium]);
                });
            })
            ->when($standardId > 0, fn ($query) => $query->where('exam_paper_uploads.standard_id', $standardId))
            ->when($subjectName !== '', fn ($query) => $query->where('exam_paper_uploads.subject_name', $subjectName))
            ->orderBy('standards.medium')
            ->orderByRaw(Standard::classNumberOrderSql("CONCAT(standards.name, ' ', standards.slug)"))
            ->orderBy('exam_paper_uploads.subject_name')
            ->orderByDesc('exam_paper_uploads.id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.exam-papers.index', [
            'papers' => $papers,
            'standards' => $this->formStandards(),
            'filters' => [
                'medium' => $medium,
                'standard_id' => $standardId > 0 ? $standardId : '',
                'subject' => $subjectName,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'medium' => ['required', 'in:english,gujarati'],
            'standard_id' => ['required', 'integer', 'exists:standards,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'paper' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $standard = Standard::query()->where('is_active', true)->findOrFail($validated['standard_id']);
        $subject = Subject::query()
            ->where('is_active', true)
            ->where('standard_id', $standard->id)
            ->findOrFail($validated['subject_id']);

        if (Material::normalizeMedium($standard->medium) !== $validated['medium']) {
            return back()->withInput()->withErrors([
                'standard_id' => 'Choose a standard for the selected medium.',
            ]);
        }

        $paper = ExamPaperUpload::query()->create([
            'teacher_id' => $request->user()->id,
            'standard_id' => $standard->id,
            'subject_name' => $subject->name,
            'title' => $validated['title'],
            'total_marks' => 0,
            'paper_path' => '',
            'paper_name' => $request->file('paper')->getClientOriginalName(),
        ]);

        $path = $request->file('paper')->store('exam-papers/'.$paper->id, 'local');
        $paper->update(['paper_path' => $path]);

        return redirect()
            ->route('admin.exam-papers.index', [
                'medium' => $standard->medium,
                'standard_id' => $standard->id,
                'subject' => $subject->name,
            ])
            ->with('success', 'Exam paper PDF uploaded for '.$standard->mediumLabel().' · '.$standard->name.' · '.$subject->name.'.');
    }

    public function file(ExamPaperUpload $examPaper): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($examPaper->paper_path), 404);

        return Storage::disk('local')->response($examPaper->paper_path, $examPaper->paper_name ?: 'exam-paper.pdf');
    }

    public function destroy(ExamPaperUpload $examPaper): RedirectResponse
    {
        Storage::disk('local')->deleteDirectory('exam-papers/'.$examPaper->id);
        $examPaper->delete();

        return redirect()
            ->route('admin.exam-papers.index')
            ->with('success', 'Exam paper deleted.');
    }

    /**
     * @return array<int, array{id: int, name: string, medium: string, subjects: array<int, array{id: int, name: string}>}>
     */
    private function formStandards(): array
    {
        return Standard::query()
            ->where('is_active', true)
            ->orderedByNumber()
            ->with(['activeSubjects:id,standard_id,name,sort_order'])
            ->get(['id', 'name', 'medium'])
            ->map(fn (Standard $standard) => [
                'id' => $standard->id,
                'name' => $standard->name,
                'medium' => Material::normalizeMedium($standard->medium) ?: strtolower((string) $standard->medium),
                'subjects' => $standard->activeSubjects->map(fn (Subject $subject) => [
                    'id' => $subject->id,
                    'name' => $subject->name,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
