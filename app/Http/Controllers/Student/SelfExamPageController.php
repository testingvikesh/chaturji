<?php

namespace App\Http\Controllers\Student;

use App\Models\Exam;
use App\Models\ExamAnswerSheet;
use App\Models\ExamPaperUpload;
use App\Models\Material;
use App\Services\UploadedPaperAiChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Isolated list page for Self Exam — keeps /student/exams opening even if
 * create/generate services are missing on the server.
 */
class SelfExamPageController extends BaseStudentController
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user->isPaidStudent()) {
            return redirect()->route('student.exam-papers.index');
        }
        $selfExams = collect();
        $teacherExams = collect();
        $selfExamDbReady = false;

        try {
            $selfExamDbReady = $this->selfExamColumnsExist();
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            if ($selfExamDbReady) {
                $selfExams = Exam::query()
                    ->where('is_self_exam', 1)
                    ->where('student_id', $user->id)
                    ->with(['subject:id,name'])
                    ->withCount('questions')
                    ->latest()
                    ->get();

                $teacherExams = Exam::query()
                    ->where('status', 'published')
                    ->where(function ($q) {
                        $q->where('is_self_exam', 0)->orWhereNull('is_self_exam');
                    })
                    ->when($user->standard, fn ($q) => $q->where('standard', $user->standard))
                    ->forStudentMedium($user->medium)
                    ->with(['subject:id,name', 'teacher:id,name'])
                    ->withCount('questions')
                    ->latest()
                    ->get();
            } else {
                $teacherExams = Exam::query()
                    ->where('status', 'published')
                    ->when($user->standard, fn ($q) => $q->where('standard', $user->standard))
                    ->forStudentMedium($user->medium)
                    ->with(['subject:id,name', 'teacher:id,name'])
                    ->withCount('questions')
                    ->latest()
                    ->get();
            }
        } catch (\Throwable $e) {
            report($e);

            try {
                $teacherExams = Exam::query()
                    ->where('status', 'published')
                    ->when($user->standard, fn ($q) => $q->where('standard', $user->standard))
                    ->forStudentMedium($user->medium)
                    ->with(['subject:id,name', 'teacher:id,name'])
                    ->withCount('questions')
                    ->latest()
                    ->get();
            } catch (\Throwable $inner) {
                report($inner);
            }
        }

        return view('student.exams.index', [
            'user' => $user,
            'standardName' => $this->standardName($user->standard),
            'selfExams' => $selfExams,
            'teacherExams' => $teacherExams,
            'markOptions' => \App\Services\SelfExamGeneratorService::MARK_OPTIONS,
            'selfExamDbReady' => $selfExamDbReady,
            'createUrl' => url('/student/exams/create'),
        ]);
    }

    public function examPapers(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user->isPaidStudent()) {
            return redirect()->route('student.exams.index');
        }

        $papers = collect();
        $medium = Material::normalizeMedium($user->medium);

        try {
            $papers = ExamPaperUpload::query()
                ->whereHas('standard', fn ($query) => $query->where('slug', $user->standard))
                ->when($medium && Schema::hasColumn('exam_paper_uploads', 'medium'), function ($query) use ($medium) {
                    $query->where(function ($inner) use ($medium) {
                        $inner->where('medium', $medium)
                            ->orWhere(function ($legacy) use ($medium) {
                                $legacy->whereNull('medium')->whereHas('standard', function ($standard) use ($medium) {
                                    $standard->where('medium', $medium)
                                        ->orWhereRaw('LOWER(medium) = ?', [$medium]);
                                });
                            });
                    });
                })
                ->with([
                    'standard:id,name,medium',
                    'sheets' => fn ($query) => $query->where('student_id', $user->id),
                ])
                ->orderBy('subject_name')
                ->latest()
                ->get();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('student.exam-papers.index', [
            'user' => $user,
            'standardName' => $this->standardName($user->standard),
            'papers' => $papers,
        ]);
    }

    public function examPaperFile(ExamPaperUpload $examPaper): StreamedResponse
    {
        $paper = $this->paperForStudent($examPaper);
        abort_unless(Storage::disk('local')->exists($paper->paper_path), 404);

        return Storage::disk('local')->response($paper->paper_path, $paper->paper_name ?: 'exam-paper.pdf');
    }

    public function storeSheet(Request $request, ExamPaperUpload $examPaper): RedirectResponse
    {
        $paper = $this->paperForStudent($examPaper);
        $request->validate([
            'sheet' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
        ]);

        $user = $request->user();
        $existing = ExamAnswerSheet::query()
            ->where('exam_paper_upload_id', $paper->id)
            ->where('student_id', $user->id)
            ->first();

        $path = $request->file('sheet')->store('exam-papers/'.$paper->id.'/sheets', 'local');

        if ($existing) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $sheet = ExamAnswerSheet::query()->updateOrCreate(
            [
                'exam_paper_upload_id' => $paper->id,
                'student_id' => $user->id,
            ],
            [
                'file_path' => $path,
                'file_name' => $request->file('sheet')->getClientOriginalName(),
                'marks_obtained' => null,
                'remarks' => null,
                'ai_result' => null,
                'ai_error' => null,
                'checked_at' => null,
            ]
        );

        return $this->finishCheck($paper, $sheet, 'Answer sheet uploaded.');
    }

    public function recheckSheet(ExamPaperUpload $examPaper): RedirectResponse
    {
        $paper = $this->paperForStudent($examPaper);
        $sheet = $this->ownSheet($paper);

        return $this->finishCheck($paper, $sheet, 'Checking this answer sheet again.');
    }

    public function checkedSheet(ExamPaperUpload $examPaper): View
    {
        $paper = $this->paperForStudent($examPaper);
        $sheet = $this->ownSheet($paper);
        abort_unless(is_array($sheet->ai_result) && ($sheet->ai_result['questions'] ?? []) !== [], 404);
        $sheet->load('student:id,name');
        $paper->load('standard:id,name,medium');

        return view('student.exam-papers.checked', [
            'paper' => $paper,
            'sheet' => $sheet,
        ]);
    }

    public function sheetFile(ExamPaperUpload $examPaper): StreamedResponse
    {
        $paper = $this->paperForStudent($examPaper);
        $sheet = $this->ownSheet($paper);
        abort_unless(Storage::disk('local')->exists($sheet->file_path), 404);

        return Storage::disk('local')->response($sheet->file_path, $sheet->file_name ?: 'answer-sheet');
    }

    private function paperForStudent(ExamPaperUpload $examPaper): ExamPaperUpload
    {
        $user = auth()->user();
        abort_unless($user->isPaidStudent(), 403);

        $standard = $examPaper->standard;
        $medium = Material::normalizeMedium($user->medium);
        $paperMedium = Material::normalizeMedium($examPaper->medium) ?: Material::normalizeMedium($standard?->medium);
        abort_unless(
            $standard
            && $standard->slug === (string) $user->standard
            && $medium
            && $paperMedium === $medium,
            404
        );

        return $examPaper;
    }

    private function ownSheet(ExamPaperUpload $paper): ExamAnswerSheet
    {
        return ExamAnswerSheet::query()
            ->where('exam_paper_upload_id', $paper->id)
            ->where('student_id', auth()->id())
            ->firstOrFail();
    }

    private function finishCheck(ExamPaperUpload $paper, ExamAnswerSheet $sheet, string $message): RedirectResponse
    {
        set_time_limit(240);

        try {
            $result = app(UploadedPaperAiChecker::class)->check($paper, $sheet);
            $sheet->update([
                'marks_obtained' => $result['total_awarded'],
                'remarks' => $result['remarks'],
                'ai_result' => $result,
                'ai_error' => null,
                'checked_at' => now(),
            ]);

            $total = $result['total_marks'] > 0 ? $result['total_marks'] : $paper->total_marks;

            return back()->with('success', $message.' Checked '.$result['total_awarded'].'/'.$total.' · Grade '.$result['grade'].'.');
        } catch (Throwable $exception) {
            $sheet->update([
                'ai_error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);

            return back()
                ->with('success', $message)
                ->with('warning', 'The paper check could not finish. '.$exception->getMessage());
        }
    }

    private function selfExamColumnsExist(): bool
    {
        try {
            $rows = DB::select("SHOW COLUMNS FROM `exams` LIKE 'is_self_exam'");
            $rows2 = DB::select("SHOW COLUMNS FROM `exams` LIKE 'student_id'");

            return count($rows) > 0 && count($rows2) > 0;
        } catch (\Throwable) {
            return false;
        }
    }
}
