<?php

namespace App\Http\Controllers\Student;

use App\Models\Exam;
use App\Models\ExamPaperUpload;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                    ->with(['subject:id,name', 'teacher:id,name'])
                    ->withCount('questions')
                    ->latest()
                    ->get();
            } else {
                $teacherExams = Exam::query()
                    ->where('status', 'published')
                    ->when($user->standard, fn ($q) => $q->where('standard', $user->standard))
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
                ->with('standard:id,name,medium')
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
        $user = auth()->user();
        abort_unless($user->isPaidStudent(), 403);

        $standard = $examPaper->standard;
        $medium = Material::normalizeMedium($user->medium);
        $paperMedium = Material::normalizeMedium($examPaper->medium) ?: Material::normalizeMedium($standard?->medium);
        abort_unless(
            $standard
            && $standard->slug === (string) $user->standard
            && $medium
            && $paperMedium === $medium
            && Storage::disk('local')->exists($examPaper->paper_path),
            404
        );

        return Storage::disk('local')->response($examPaper->paper_path, $examPaper->paper_name ?: 'exam-paper.pdf');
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
