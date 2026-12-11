<?php

namespace App\Http\Controllers\Student;

use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

        try {
            $papers = Exam::query()
                ->where('status', 'published')
                ->where(function ($query) {
                    $query->where('is_self_exam', 0)->orWhereNull('is_self_exam');
                })
                ->when($user->standard, fn ($query) => $query->where('standard', $user->standard))
                ->with(['subject:id,name', 'teacher:id,name'])
                ->withCount('questions')
                ->latest()
                ->get();
        } catch (\Throwable $e) {
            report($e);

            try {
                $papers = Exam::query()
                    ->where('status', 'published')
                    ->when($user->standard, fn ($query) => $query->where('standard', $user->standard))
                    ->with(['subject:id,name', 'teacher:id,name'])
                    ->withCount('questions')
                    ->latest()
                    ->get();
            } catch (\Throwable $inner) {
                report($inner);
            }
        }

        return view('student.exam-papers.index', [
            'user' => $user,
            'standardName' => $this->standardName($user->standard),
            'papers' => $papers,
        ]);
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
