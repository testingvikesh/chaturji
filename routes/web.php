<?php

use App\Http\Controllers\Admin\SyllabusDashboardController;
use App\Http\Controllers\Admin\ChangePasswordController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\DataUploadController;
use App\Http\Controllers\Admin\PaperGenerateController;
use App\Http\Controllers\Admin\PaperStyleController;
use App\Http\Controllers\Admin\PromptController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StandardController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\PaymentStudentController;
use App\Http\Controllers\Admin\ExamPaperController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\MaterialBrowserController;
use App\Http\Controllers\Admin\SchoolPeriodController;
use App\Http\Controllers\Admin\PrincipalController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeacherTimetableController;
use App\Http\Controllers\Principal\AuthController as PrincipalAuthController;
use App\Http\Controllers\Principal\BookController as PrincipalBookController;
use App\Http\Controllers\Principal\DashboardController as PrincipalDashboardController;
use App\Http\Controllers\Principal\ReportController as PrincipalReportController;
use App\Http\Controllers\Principal\MentorController as PrincipalMentorController;
use App\Http\Controllers\Principal\StudentController as PrincipalStudentController;
use App\Http\Controllers\Principal\ExamController as PrincipalExamController;
use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\ChapterOriginalPdfController;
use App\Http\Controllers\MindmapImageController;
use App\Http\Controllers\MaterialPdfController;
use App\Http\Controllers\Front\AuthController;
use App\Http\Controllers\Front\JoinController;
use App\Http\Controllers\Front\ForgotPasswordController;
use App\Http\Controllers\Front\ResetPasswordController;
use App\Http\Controllers\Front\PwaController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\SelfExamPageController as StudentSelfExamPageController;
use App\Http\Controllers\Student\HomeworkController as StudentHomeworkController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\SelfPracticeController as StudentSelfPracticeController;
use App\Http\Controllers\Student\MaterialTopicController as StudentMaterialTopicController;
use App\Http\Controllers\Student\SubjectController as StudentSubjectController;
use App\Http\Controllers\Student\TopicController as StudentTopicController;
use App\Http\Controllers\Student\WorkAttemptController as StudentWorkAttemptController;
use App\Http\Controllers\Teacher\CurriculumController as TeacherCurriculumController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ExamController as TeacherExamController;
use App\Http\Controllers\Teacher\ExamPaperUploadController as TeacherExamPaperUploadController;
use App\Http\Controllers\Teacher\HomeworkController as TeacherHomeworkController;
use App\Http\Controllers\Teacher\SubjectController as TeacherSubjectController;
use App\Http\Controllers\Teacher\TopicController as TeacherTopicController;
use App\Http\Controllers\Teacher\TodaysExamController;
use App\Http\Controllers\Teacher\DailySyllabusController;
use App\Http\Controllers\Teacher\LogoutReportController;
use App\Http\Controllers\Teacher\TodaysTeachingController;
use App\Http\Controllers\Teacher\SettingController as TeacherSettingController;
use App\Http\Controllers\Teacher\BookController as TeacherBookController;
use App\Http\Controllers\Teacher\ClickReportController as TeacherClickReportController;
use App\Http\Controllers\Teacher\NotificationController as TeacherNotificationController;
use App\Http\Controllers\Teacher\ProfileController as TeacherProfileController;
use App\Http\Controllers\UserTicketController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\SanskritExplainController;
use App\Http\Controllers\Cron\TeacherOtpCronController;
use Illuminate\Support\Facades\Route;

Route::get('/media/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show');

// Direct login is the only public front page
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'loginHub'])->name('home');
    Route::get('/login', [AuthController::class, 'loginHub'])->name('login');
    Route::get('/register', [AuthController::class, 'registerHub'])->name('register');

    Route::get('/student/login', [AuthController::class, 'studentLoginForm'])->name('student.login');
    Route::post('/student/login', [AuthController::class, 'studentLoginStore']);
    Route::get('/student/register', [AuthController::class, 'studentRegisterForm'])->name('student.register');
    Route::post('/student/register', [AuthController::class, 'studentRegisterStore']);
    Route::get('/student/register/success', fn () => app(AuthController::class)->registerSuccess('student'))->name('student.register.success');

    Route::get('/teacher/login', [AuthController::class, 'teacherLoginForm'])->name('teacher.login');
    Route::post('/teacher/login', [AuthController::class, 'teacherLoginStore']);
    Route::get('/teacher/register', [AuthController::class, 'teacherRegisterForm'])->name('teacher.register');
    Route::post('/teacher/register', [AuthController::class, 'teacherRegisterStore']);
    Route::get('/teacher/register/success', fn () => app(AuthController::class)->registerSuccess('teacher'))->name('teacher.register.success');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
});

// Old marketing pages removed — send everyone to login
Route::redirect('/about-us', '/')->name('about');
Route::redirect('/student', '/')->name('student');
Route::redirect('/teacher', '/')->name('teacher');
Route::redirect('/contact-us', '/')->name('contact');
Route::post('/contact-us', fn () => redirect()->route('home'))->name('contact.store');

Route::get('/cron/teacher-otp/{token}', TeacherOtpCronController::class)->name('cron.teacher-otp');

Route::get('/join', [JoinController::class, 'create'])->name('join.create');
Route::post('/join', [JoinController::class, 'store'])->name('join.store');
Route::get('/join/qr.svg', [JoinController::class, 'qr'])->name('join.qr');
Route::match(['get', 'post'], '/join/ccavenue/response', [JoinController::class, 'response'])->name('join.response');
Route::get('/join/ready/{enrollment}', [JoinController::class, 'ready'])->middleware('signed')->name('join.ready');

Route::get('/install', [PwaController::class, 'install'])->name('pwa.install');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('principal')->name('principal.')->group(function () {
    Route::get('/', function () {
        return auth()->check() && auth()->user()->role === 'principal'
            ? redirect()->route('principal.dashboard')
            : redirect()->route('principal.login');
    })->name('index');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [PrincipalAuthController::class, 'create'])->name('login');
        Route::post('/login', [PrincipalAuthController::class, 'store']);
    });

    Route::middleware(['auth', 'principal'])->group(function () {
        Route::get('/dashboard', [PrincipalDashboardController::class, 'index'])->name('dashboard');
        Route::get('/books', [PrincipalBookController::class, 'index'])->name('books.index');
        Route::get('/books/{subject}', [PrincipalBookController::class, 'show'])->name('books.show');
        Route::get('/books/{subject}/materials/{material}/swadhyay', [\App\Http\Controllers\MaterialSwadhyayController::class, 'principal'])->name('books.materials.swadhyay');
        Route::get('/books/{subject}/materials/{material}', [PrincipalBookController::class, 'material'])->name('books.materials.show');
        Route::get('/books/{subject}/topics/{materialTopic}', [PrincipalBookController::class, 'topic'])->name('books.topics.show');
        Route::get('/reports', [PrincipalReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/allotted-teachers', [PrincipalReportController::class, 'allottedTeachers'])->name('reports.allotted-teachers');
        Route::get('/reports/allotted-students', [PrincipalReportController::class, 'allottedStudents'])->name('reports.allotted-students');
        Route::post('/reports/allotted-students/send-credentials', [PrincipalReportController::class, 'sendStudentCredentials'])->name('reports.send-student-credentials');
        Route::get('/reports/student-logins', [PrincipalReportController::class, 'studentLogins'])->name('reports.student-logins');
        Route::get('/reports/teacher-logins', [PrincipalReportController::class, 'teacherLogins'])->name('reports.teacher-logins');
        Route::get('/reports/sessions', [PrincipalReportController::class, 'sessions'])->name('reports.sessions');
        Route::get('/reports/logout-reports', [PrincipalReportController::class, 'logoutReports'])->name('reports.logout-reports');
        Route::get('/reports/logout-reports/{teacherLogoutReport}', [PrincipalReportController::class, 'logoutReportShow'])->name('reports.logout-reports.show');
        Route::get('/reports/student-work', [PrincipalReportController::class, 'studentWork'])->name('reports.student-work');
        Route::get('/reports/syllabus-progress', [PrincipalReportController::class, 'syllabusProgress'])->name('reports.syllabus-progress');
        Route::get('/reports/topic-clicks', [PrincipalReportController::class, 'topicClicks'])->name('reports.topic-clicks');
        Route::get('/students/create', [PrincipalStudentController::class, 'create'])->name('students.create');
        Route::post('/students', [PrincipalStudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [PrincipalStudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [PrincipalStudentController::class, 'update'])->name('students.update');
        Route::get('/exams', [PrincipalExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/{exam}/preview', [PrincipalExamController::class, 'preview'])->name('exams.preview');
        Route::get('/exams/{exam}/print', [PrincipalExamController::class, 'printPaper'])->name('exams.print');
        Route::get('/exams/{exam}/edit', [PrincipalExamController::class, 'edit'])->name('exams.edit');
        Route::put('/exams/{exam}', [PrincipalExamController::class, 'update'])->name('exams.update');
        Route::post('/exams/{exam}/regenerate', [PrincipalExamController::class, 'regenerate'])->name('exams.regenerate');
        Route::delete('/exams/{exam}', [PrincipalExamController::class, 'destroy'])->name('exams.destroy');
        Route::get('/mentors', [PrincipalMentorController::class, 'index'])->name('mentors.index');
        Route::get('/mentors/{teacher}', [PrincipalMentorController::class, 'show'])->name('mentors.show');
        Route::put('/mentors/{teacher}', [PrincipalMentorController::class, 'update'])->name('mentors.update');
        Route::post('/logout', [PrincipalAuthController::class, 'destroy'])->name('logout');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::get('/chapter-content/{chapterContent}/original-pdf', [ChapterOriginalPdfController::class, 'show'])
        ->name('chapter-content.original-pdf');
    Route::get('/materials/{material}/textbook', [MaterialPdfController::class, 'viewer'])
        ->name('materials.textbook');
    Route::get('/materials/{material}/textbook-pdf', [MaterialPdfController::class, 'show'])
        ->name('materials.textbook-pdf');
    Route::get('/materials/{material}/textbook-page/{page}', [MaterialPdfController::class, 'page'])
        ->where('page', '[A-Za-z0-9._-]+')
        ->name('materials.textbook-page');
    Route::get('/materials/{material}/mindmap-images/{page}', [MindmapImageController::class, 'show'])
        ->where('page', '[A-Za-z0-9._-]+')
        ->name('mindmap-images.show');
    Route::post('/materials/{material}/mindmap-images', [MindmapImageController::class, 'store'])
        ->name('mindmap-images.store');
    Route::delete('/materials/{material}/mindmap-images/{page}', [MindmapImageController::class, 'destroy'])
        ->where('page', '[A-Za-z0-9._-]+')
        ->name('mindmap-images.destroy');
    Route::post('/sanskrit-explain', SanskritExplainController::class)->name('sanskrit-explain');
});

Route::middleware(['auth', 'student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::get('/subjects', [StudentSubjectController::class, 'index'])->name('subjects.index');
    Route::get('/subjects/{subject}', [StudentSubjectController::class, 'show'])->name('subjects.show');
    Route::get('/subjects/{subject}/materials/{material}/swadhyay', [\App\Http\Controllers\MaterialSwadhyayController::class, 'student'])->name('materials.swadhyay');
    Route::get('/subjects/{subject}/materials/{material}', [StudentMaterialTopicController::class, 'material'])->name('materials.show');
    Route::get('/subjects/{subject}/material-topics/{materialTopic}', [StudentMaterialTopicController::class, 'show'])->name('material-topics.show');
    Route::get('/subjects/{subject}/topics/{topic}', [StudentTopicController::class, 'show'])->name('topics.show');
    Route::get('/subjects/{subject}/chapters/{chapter}', [StudentTopicController::class, 'chapter'])->name('chapters.show');
    Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
    Route::get('/change-password', [StudentProfileController::class, 'editPassword'])->name('change-password');
    Route::put('/change-password', [StudentProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/exam-papers', [StudentSelfExamPageController::class, 'examPapers'])->name('exam-papers.index');
    Route::post('/exam-papers/{examPaper}/sheet', [StudentSelfExamPageController::class, 'storeSheet'])->name('exam-papers.sheet');
    Route::post('/exam-papers/{examPaper}/recheck', [StudentSelfExamPageController::class, 'recheckSheet'])->name('exam-papers.recheck');
    Route::get('/exam-papers/{examPaper}/checked', [StudentSelfExamPageController::class, 'checkedSheet'])->name('exam-papers.checked');
    Route::get('/exam-papers/{examPaper}/sheet-file', [StudentSelfExamPageController::class, 'sheetFile'])->name('exam-papers.sheet-file');
    Route::get('/exam-papers/{examPaper}/file', [StudentSelfExamPageController::class, 'examPaperFile'])->name('exam-papers.file');
    Route::get('/exams', [StudentSelfExamPageController::class, 'index'])->name('exams.index');
    Route::get('/exams/create', [StudentExamController::class, 'create'])->name('exams.create');
    Route::post('/exams', [StudentExamController::class, 'store'])->name('exams.store');
    Route::get('/exams/question-counts', [StudentExamController::class, 'questionCounts'])->name('exams.question-counts');
    Route::post('/exams/paper-preview', [StudentExamController::class, 'paperPreview'])->name('exams.paper-preview');
    Route::get('/exams/{exam}/preview', [StudentExamController::class, 'preview'])->name('exams.preview');
    Route::get('/exams/{exam}/print', [StudentExamController::class, 'printPaper'])->name('exams.print');
    Route::get('/exams/{exam}/paper', [StudentExamController::class, 'paperFile'])->name('exams.paper');
    Route::get('/exams/{exam}', [StudentExamController::class, 'show'])->name('exams.show');
    Route::post('/exams/{exam}/submit-answer-pdf', [StudentExamController::class, 'submitAnswerPdf'])->name('exams.submit-answer-pdf');
    Route::post('/work-attempts/objective', [StudentWorkAttemptController::class, 'storeObjective'])->name('work-attempts.objective');

    Route::get('/homework', [StudentHomeworkController::class, 'index'])->name('homework.index');
    Route::get('/homework/create', [StudentHomeworkController::class, 'create'])->name('homework.create');
    Route::post('/homework', [StudentHomeworkController::class, 'store'])->name('homework.store');
    Route::get('/homework/question-counts', [StudentHomeworkController::class, 'questionCounts'])->name('homework.question-counts');
    Route::post('/homework/paper-preview', [StudentHomeworkController::class, 'paperPreview'])->name('homework.paper-preview');
    Route::get('/homework/{homework}/preview', [StudentHomeworkController::class, 'preview'])->name('homework.preview');
    Route::get('/homework/{homework}/print', [StudentHomeworkController::class, 'printPaper'])->name('homework.print');
    Route::get('/homework/{homework}', [StudentHomeworkController::class, 'show'])->name('homework.show');
    Route::post('/homework/{homework}/submit-answer-pdf', [StudentHomeworkController::class, 'submitAnswerPdf'])->name('homework.submit-answer-pdf');

    Route::get('/self-practice', [StudentSelfPracticeController::class, 'index'])->name('self-practice.index');
    Route::get('/self-practice/subjects/{subject}', [StudentSelfPracticeController::class, 'subject'])->name('self-practice.subject');
    Route::get('/self-practice/subjects/{subject}/materials/{material}/swadhyay', [\App\Http\Controllers\MaterialSwadhyayController::class, 'practice'])->name('self-practice.materials.swadhyay');
    Route::get('/self-practice/subjects/{subject}/materials/{material}', [StudentSelfPracticeController::class, 'material'])->name('self-practice.materials.show');
    Route::get('/self-practice/subjects/{subject}/material-topics/{materialTopic}', [StudentSelfPracticeController::class, 'materialTopic'])->name('self-practice.material-topics.show');
    Route::get('/self-practice/subjects/{subject}/chapters/{chapter}', [StudentSelfPracticeController::class, 'chapter'])->name('self-practice.chapter');

    Route::get('/notifications', [StudentNotificationController::class, 'index'])->name('notifications.index');
    Route::match(['get', 'post'], '/notifications/{id}/read', [StudentNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [StudentNotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/tickets', [UserTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [UserTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [UserTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/options/subjects', [UserTicketController::class, 'subjects'])->name('tickets.subjects');
    Route::get('/tickets/options/chapters', [UserTicketController::class, 'chapters'])->name('tickets.chapters');
    Route::get('/tickets/{ticket}', [UserTicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/attachments/{attachment}', [UserTicketController::class, 'downloadAttachment'])->name('tickets.attachments.download');
    Route::post('/tickets/{ticket}/reply', [UserTicketController::class, 'reply'])->name('tickets.reply');
});

Route::middleware(['auth', 'teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
    Route::get('/books', [TeacherBookController::class, 'index'])->name('books.index');
    Route::get('/books/{subject}', [TeacherBookController::class, 'show'])->name('books.show');
    Route::get('/books/{subject}/materials/{material}/swadhyay', [\App\Http\Controllers\MaterialSwadhyayController::class, 'teacher'])->name('books.materials.swadhyay');
    Route::get('/books/{subject}/materials/{material}', [TeacherBookController::class, 'material'])->name('books.materials.show');
    Route::get('/books/{subject}/topics/{materialTopic}', [TeacherBookController::class, 'topic'])->name('books.topics.show');
    Route::post('/books/{subject}/topics/{materialTopic}/clicks', [TeacherBookController::class, 'recordClick'])->name('books.topics.clicks');
    Route::get('/click-report', [TeacherClickReportController::class, 'index'])->name('click-report');
    Route::get('/books/{subject}/topics/{materialTopic}/questions/create', [\App\Http\Controllers\Teacher\MaterialQuestionController::class, 'create'])->name('books.questions.create');
    Route::post('/books/{subject}/topics/{materialTopic}/questions', [\App\Http\Controllers\Teacher\MaterialQuestionController::class, 'store'])->name('books.questions.store');
    Route::get('/books/{subject}/topics/{materialTopic}/questions/{questionKey}/edit', [\App\Http\Controllers\Teacher\MaterialQuestionController::class, 'edit'])->name('books.questions.edit');
    Route::put('/books/{subject}/topics/{materialTopic}/questions/{questionKey}', [\App\Http\Controllers\Teacher\MaterialQuestionController::class, 'update'])->name('books.questions.update');
    Route::delete('/books/{subject}/topics/{materialTopic}/questions/{questionKey}', [\App\Http\Controllers\Teacher\MaterialQuestionController::class, 'destroy'])->name('books.questions.destroy');
    Route::post('/books/{subject}/topics/{materialTopic}/questions/{questionKey}/important', [\App\Http\Controllers\Teacher\MaterialQuestionController::class, 'important'])->name('books.questions.important');
    Route::get('/books/{subject}/topics/{materialTopic}/examples/{exampleKey}/edit', [\App\Http\Controllers\Teacher\MaterialExampleController::class, 'edit'])
        ->where('exampleKey', '[a-f0-9]{64}')
        ->name('books.examples.edit');
    Route::put('/books/{subject}/topics/{materialTopic}/examples/{exampleKey}', [\App\Http\Controllers\Teacher\MaterialExampleController::class, 'update'])
        ->where('exampleKey', '[a-f0-9]{64}')
        ->name('books.examples.update');
    Route::get('/books/{subject}/topics/{materialTopic}/summary-note/{page}/edit', [\App\Http\Controllers\Teacher\MaterialSummaryNoteController::class, 'edit'])
        ->where('page', '[A-Za-z0-9._-]+')
        ->name('books.summary-note.edit');
    Route::put('/books/{subject}/topics/{materialTopic}/summary-note/{page}', [\App\Http\Controllers\Teacher\MaterialSummaryNoteController::class, 'update'])
        ->where('page', '[A-Za-z0-9._-]+')
        ->name('books.summary-note.update');
    Route::get('/logout-report', [LogoutReportController::class, 'create'])->name('logout-report.create');
    Route::get('/logout-report/chapters', [LogoutReportController::class, 'chapters'])->name('logout-report.chapters');
    Route::get('/logout-report/topics', [LogoutReportController::class, 'topics'])->name('logout-report.topics');
    Route::post('/logout-report', [LogoutReportController::class, 'store'])->name('logout-report.store');
    Route::get('/settings', [TeacherSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [TeacherSettingController::class, 'update'])->name('settings.update');
    Route::delete('/settings/subjects/{teacherSubject}', [TeacherSettingController::class, 'destroySubject'])->name('settings.subjects.destroy');
    Route::delete('/settings/groups', [TeacherSettingController::class, 'destroyGroup'])->name('settings.groups.destroy');
    Route::get('/profile', [TeacherProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [TeacherProfileController::class, 'update'])->name('profile.update');
    Route::get('/change-password', [TeacherProfileController::class, 'editPassword'])->name('change-password');
    Route::put('/change-password', [TeacherProfileController::class, 'updatePassword'])->name('password.update');
    Route::get('/subjects/{subject}', [TeacherSubjectController::class, 'show'])->name('subjects.show');
    Route::get('/subjects/{subject}/topics/{topic}', [TeacherTopicController::class, 'show'])->name('subjects.topics.show');
    Route::get('/subjects/{subject}/chapters/{chapter}', [TeacherTopicController::class, 'chapter'])->name('subjects.chapters.show');

    Route::get('exam-papers', [TeacherExamPaperUploadController::class, 'index'])->name('exam-papers.index');
    Route::get('exam-papers/create', [TeacherExamPaperUploadController::class, 'create'])->name('exam-papers.create');
    Route::post('exam-papers', [TeacherExamPaperUploadController::class, 'store'])->name('exam-papers.store');
    Route::get('exam-papers/{examPaper}/file', [TeacherExamPaperUploadController::class, 'paperFile'])->name('exam-papers.file');
    Route::post('exam-papers/{examPaper}/sheets', [TeacherExamPaperUploadController::class, 'storeSheet'])->name('exam-papers.sheets.store');
    Route::post('exam-papers/{examPaper}/sheets/{sheet}/check', [TeacherExamPaperUploadController::class, 'check'])->name('exam-papers.sheets.check');
    Route::post('exam-papers/{examPaper}/sheets/{sheet}/ai', [TeacherExamPaperUploadController::class, 'recheck'])->name('exam-papers.sheets.ai');
    Route::get('exam-papers/{examPaper}/sheets/{sheet}/file', [TeacherExamPaperUploadController::class, 'sheetFile'])->name('exam-papers.sheets.file');
    Route::get('exam-papers/{examPaper}/sheets/{sheet}/checked', [TeacherExamPaperUploadController::class, 'checkedSheet'])->name('exam-papers.sheets.checked');
    Route::get('exam-papers/{examPaper}', [TeacherExamPaperUploadController::class, 'show'])->name('exam-papers.show');
    Route::delete('exam-papers/{examPaper}', [TeacherExamPaperUploadController::class, 'destroy'])->name('exam-papers.destroy');

    Route::post('exams/preview', [TeacherExamController::class, 'preview'])->name('exams.preview');
    Route::post('exams/pdf', [TeacherExamController::class, 'storePdf'])->name('exams.pdf');
    Route::get('exams/{exam}/paper', [TeacherExamController::class, 'paperFile'])->name('exams.paper');
    Route::get('exams/{exam}/print', [TeacherExamController::class, 'printPaper'])->name('exams.print');
    Route::post('exams/{exam}/regenerate', [TeacherExamController::class, 'regenerate'])->name('exams.regenerate');
    Route::get('exams/{exam}/questions/{question}/edit', [TeacherExamController::class, 'editQuestion'])->name('exams.questions.edit');
    Route::put('exams/{exam}/questions/{question}', [TeacherExamController::class, 'updateQuestion'])->name('exams.questions.update');
    Route::post('homework/preview', [TeacherHomeworkController::class, 'preview'])->name('homework.preview');

    Route::resource('exams', TeacherExamController::class);
    Route::resource('homework', TeacherHomeworkController::class);

    Route::get('/todays-teaching', [TodaysTeachingController::class, 'index'])->name('todays-teaching.index');
    Route::get('/todays-teaching/create', [TodaysTeachingController::class, 'create'])->name('todays-teaching.create');
    Route::post('/todays-teaching', [TodaysTeachingController::class, 'store'])->name('todays-teaching.store');
    Route::get('/todays-teaching/homework-preview', [TodaysTeachingController::class, 'showHomeworkPreview'])->name('todays-teaching.homework-preview');
    Route::post('/todays-teaching/homework-preview', [TodaysTeachingController::class, 'buildHomeworkPreview'])->name('todays-teaching.homework-preview.build');
    Route::post('/todays-teaching/homework-confirm', [TodaysTeachingController::class, 'confirmHomework'])->name('todays-teaching.homework-confirm');
    Route::patch('/todays-teaching/{teachingLog}/status', [TodaysTeachingController::class, 'updateStatus'])->name('todays-teaching.status');
    Route::post('/todays-teaching/generate-homework', [TodaysTeachingController::class, 'generateHomework'])->name('todays-teaching.generate-homework');
    Route::delete('/todays-teaching/{teachingLog}', [TodaysTeachingController::class, 'destroy'])->name('todays-teaching.destroy');

    Route::get('/daily-syllabus', [DailySyllabusController::class, 'index'])->name('daily-syllabus.index');
    Route::get('/daily-syllabus/create', [DailySyllabusController::class, 'create'])->name('daily-syllabus.create');
    Route::post('/daily-syllabus', [DailySyllabusController::class, 'store'])->name('daily-syllabus.store');
    Route::get('/daily-syllabus/pending', [DailySyllabusController::class, 'pending'])->name('daily-syllabus.pending');
    Route::get('/daily-syllabus/progress', [DailySyllabusController::class, 'progress'])->name('daily-syllabus.progress');

    Route::get('/todays-exam', [TodaysExamController::class, 'index'])->name('todays-exam.index');
    Route::get('/todays-exam/create', [TodaysExamController::class, 'create'])->name('todays-exam.create');
    Route::post('/todays-exam', [TodaysExamController::class, 'store'])->name('todays-exam.store');
    Route::get('/todays-exam/exam-preview', [TodaysExamController::class, 'showExamPreview'])->name('todays-exam.exam-preview');
    Route::post('/todays-exam/exam-preview', [TodaysExamController::class, 'buildExamPreview'])->name('todays-exam.exam-preview.build');
    Route::post('/todays-exam/exam-confirm', [TodaysExamController::class, 'confirmExam'])->name('todays-exam.exam-confirm');
    Route::patch('/todays-exam/{examLog}/status', [TodaysExamController::class, 'updateStatus'])->name('todays-exam.status');
    Route::post('/todays-exam/generate-exam', [TodaysExamController::class, 'generateExam'])->name('todays-exam.generate-exam');
    Route::delete('/todays-exam/{examLog}', [TodaysExamController::class, 'destroy'])->name('todays-exam.destroy');

    Route::get('/curriculum/subjects', [TeacherCurriculumController::class, 'subjects'])->name('curriculum.subjects');
    Route::get('/curriculum/chapters', [TeacherCurriculumController::class, 'chapters'])->name('curriculum.chapters');
    Route::get('/curriculum/topics', [TeacherCurriculumController::class, 'topics'])->name('curriculum.topics');
    Route::get('/curriculum/question-counts', [TeacherCurriculumController::class, 'questionCounts'])->name('curriculum.question-counts');

    Route::get('/tickets', [UserTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [UserTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [UserTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/options/subjects', [UserTicketController::class, 'subjects'])->name('tickets.subjects');
    Route::get('/tickets/options/chapters', [UserTicketController::class, 'chapters'])->name('tickets.chapters');
    Route::get('/tickets/{ticket}', [UserTicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/attachments/{attachment}', [UserTicketController::class, 'downloadAttachment'])->name('tickets.attachments.download');
    Route::post('/tickets/{ticket}/reply', [UserTicketController::class, 'reply'])->name('tickets.reply');

    Route::get('/notifications', [TeacherNotificationController::class, 'index'])->name('notifications.index');
    Route::match(['get', 'post'], '/notifications/{id}/read', [TeacherNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [TeacherNotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return auth()->check()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    })->name('index');

    Route::middleware(['auth', 'verified', 'admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/reporting', function () {
            return redirect()->route('admin.dashboard');
        })->name('dashboard.reporting');
        Route::get('/dashboard/materials', [DashboardController::class, 'materials'])->name('dashboard.materials');
        Route::get('/dashboard/syllabus', [SyllabusDashboardController::class, 'index'])->name('dashboard.syllabus');

        Route::get('/materials', [MaterialBrowserController::class, 'index'])->name('materials.index');
        Route::get('/materials/{medium}', [MaterialBrowserController::class, 'medium'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.medium');
        Route::get('/materials/{medium}/standards/{standard}', [MaterialBrowserController::class, 'standard'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.standard');
        Route::get('/materials/{medium}/subjects/{subject}', [MaterialBrowserController::class, 'subject'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.subject');
        Route::get('/materials/{medium}/subjects/{subject}/topics/{materialTopic}', [MaterialBrowserController::class, 'topic'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.topics.show');
        Route::get('/materials/{medium}/subjects/{subject}/materials/{material}/swadhyay', [\App\Http\Controllers\MaterialSwadhyayController::class, 'admin'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.swadhyay');
        Route::get('/materials/{medium}/subjects/{subject}/materials/{material}', [MaterialBrowserController::class, 'material'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.materials.show');
        Route::delete('/materials/{medium}/subjects/{subject}/materials/{material}', [MaterialBrowserController::class, 'destroyChapter'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.chapters.destroy');
        Route::put('/materials/{medium}/subjects/{subject}/materials/{material}/chapter-no', [MaterialBrowserController::class, 'updateChapterNo'])
            ->where('medium', 'english|gujarati|hindi')
            ->name('materials.chapters.chapter-no');

        Route::get('/change-password', [ChangePasswordController::class, 'edit'])->name('change-password');
        Route::get('/prompts', [PromptController::class, 'index'])->name('prompts.index');
        Route::get('/prompts/{prompt}', [PromptController::class, 'edit'])->name('prompts.edit');
        Route::put('/prompts/{prompt}', [PromptController::class, 'update'])->name('prompts.update');
        Route::post('/prompts/{prompt}/reset', [PromptController::class, 'reset'])->name('prompts.reset');
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-mail', [SettingController::class, 'sendTestMail'])->name('settings.test-mail');

        Route::get('/exam-papers', [ExamPaperController::class, 'index'])->name('exam-papers.index');
        Route::post('/exam-papers', [ExamPaperController::class, 'store'])->name('exam-papers.store');
        Route::get('/exam-papers/{examPaper}/file', [ExamPaperController::class, 'file'])->name('exam-papers.file');
        Route::delete('/exam-papers/{examPaper}', [ExamPaperController::class, 'destroy'])->name('exam-papers.destroy');

        Route::get('/payment-students', [PaymentStudentController::class, 'index'])->name('payment-students.index');
        Route::get('/payment-students/{enrollment}/edit', [PaymentStudentController::class, 'edit'])->name('payment-students.edit');
        Route::put('/payment-students/{enrollment}', [PaymentStudentController::class, 'update'])->name('payment-students.update');
        Route::post('/payment-students/{enrollment}/activate', [PaymentStudentController::class, 'activate'])->name('payment-students.activate');
        Route::get('/payment-students/excel', [PaymentStudentController::class, 'excel'])->name('payment-students.excel');
        Route::get('/payment-students/pdf', [PaymentStudentController::class, 'pdf'])->name('payment-students.pdf');

        Route::get('/students/report', [StudentController::class, 'report'])->name('students.report');
        Route::get('/students/upload', [StudentController::class, 'uploadForm'])->name('students.upload');
        Route::get('/students/upload/template', [StudentController::class, 'uploadTemplate'])->name('students.upload.template');
        Route::post('/students/upload', [StudentController::class, 'uploadStore'])->name('students.upload.store');
        Route::post('/students/store-one', [StudentController::class, 'storeOne'])->name('students.store-one');
        Route::post('/students/send-credentials', [StudentController::class, 'sendCredentials'])->name('students.send-credentials');
        Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');
        Route::post('/students/remove-duplicates', [StudentController::class, 'removeDuplicates'])->name('students.remove-duplicates');
        Route::post('/students/{student}/approve', [StudentController::class, 'approve'])->name('students.approve');
        Route::post('/students/{student}/pending', [StudentController::class, 'pending'])->name('students.pending');
        Route::resource('students', StudentController::class)->except(['create', 'store']);

        Route::get('/teachers/report', [TeacherController::class, 'report'])->name('teachers.report');
        Route::post('/teachers/generate-otp', [TeacherController::class, 'generateOtp'])->name('teachers.generate-otp');
        Route::post('/teachers/{teacher}/approve', [TeacherController::class, 'approve'])->name('teachers.approve');
        Route::post('/teachers/{teacher}/pending', [TeacherController::class, 'pending'])->name('teachers.pending');
        Route::resource('teachers', TeacherController::class)->except(['create', 'store']);

        Route::post('/principals/send-credentials', [PrincipalController::class, 'sendCredentials'])->name('principals.send-credentials');
        Route::post('/principals/{principal}/approve', [PrincipalController::class, 'approve'])->name('principals.approve');
        Route::post('/principals/{principal}/pending', [PrincipalController::class, 'pending'])->name('principals.pending');
        Route::resource('principals', PrincipalController::class)->except(['create']);

        Route::get('/timetable', [TeacherTimetableController::class, 'index'])->name('timetable.index');
        Route::get('/timetable/periods', [SchoolPeriodController::class, 'index'])->name('timetable.periods');
        Route::post('/timetable/periods', [SchoolPeriodController::class, 'store'])->name('timetable.periods.store');
        Route::put('/timetable/periods/{period}', [SchoolPeriodController::class, 'update'])->name('timetable.periods.update');
        Route::delete('/timetable/periods/{period}', [SchoolPeriodController::class, 'destroy'])->name('timetable.periods.destroy');
        Route::get('/timetable/subjects', [TeacherTimetableController::class, 'subjects'])->name('timetable.subjects');
        Route::get('/timetable/teachers/{teacher}', [TeacherTimetableController::class, 'edit'])->name('timetable.edit');
        Route::post('/timetable/teachers/{teacher}', [TeacherTimetableController::class, 'store'])->name('timetable.store');
        Route::delete('/timetable/teachers/{teacher}/{timetable}', [TeacherTimetableController::class, 'destroy'])->name('timetable.destroy');

        Route::resource('standards', StandardController::class)->except(['show']);
        Route::resource('paper-styles', PaperStyleController::class)->except(['show']);
        Route::get('/paper-generate', [PaperGenerateController::class, 'index'])->name('paper-generate.index');
        Route::get('/paper-generate/create', [PaperGenerateController::class, 'create'])->name('paper-generate.create');
        Route::get('/paper-generate/chapters', [PaperGenerateController::class, 'chapters'])->name('paper-generate.chapters');
        Route::get('/paper-generate/available', [PaperGenerateController::class, 'available'])->name('paper-generate.available');
        Route::post('/paper-generate', [PaperGenerateController::class, 'store'])->name('paper-generate.store');
        Route::get('/paper-generate/{generatedPaper}/print', [PaperGenerateController::class, 'print'])->name('paper-generate.print');
        Route::get('/paper-generate/{generatedPaper}', [PaperGenerateController::class, 'show'])->name('paper-generate.show');
        Route::delete('/paper-generate/{generatedPaper}', [PaperGenerateController::class, 'destroy'])->name('paper-generate.destroy');
        Route::get('/subjects', [SubjectController::class, 'manage'])->name('subjects.manage');
        Route::get('/standards/{standard}/subjects', [SubjectController::class, 'index'])->name('standards.subjects.index');
        Route::put('/standards/{standard}/subjects', [SubjectController::class, 'bulkUpdate'])->name('standards.subjects.bulk');
        Route::get('/standards/{standard}/subjects/create', [SubjectController::class, 'create'])->name('standards.subjects.create');
        Route::post('/standards/{standard}/subjects', [SubjectController::class, 'store'])->name('standards.subjects.store');
        Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
        Route::get('/subjects/{subject}/chapters', [ChapterController::class, 'index'])->name('subjects.chapters.index');
        Route::get('/subjects/{subject}/chapters/create', [ChapterController::class, 'create'])->name('subjects.chapters.create');
        Route::post('/subjects/{subject}/chapters', [ChapterController::class, 'store'])->name('subjects.chapters.store');
        Route::get('/chapters/{chapter}/edit', [ChapterController::class, 'edit'])->name('chapters.edit');
        Route::put('/chapters/{chapter}', [ChapterController::class, 'update'])->name('chapters.update');
        Route::delete('/chapters/{chapter}', [ChapterController::class, 'destroy'])->name('chapters.destroy');
        Route::get('/chapters/{chapter}/topics', [TopicController::class, 'index'])->name('chapters.topics.index');
        Route::get('/chapters/{chapter}/topics/create', [TopicController::class, 'create'])->name('chapters.topics.create');
        Route::post('/chapters/{chapter}/topics', [TopicController::class, 'store'])->name('chapters.topics.store');
        Route::get('/topics/{topic}/edit', [TopicController::class, 'edit'])->name('topics.edit');
        Route::put('/topics/{topic}', [TopicController::class, 'update'])->name('topics.update');
        Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy');

        Route::get('/upload-data/subjects', [DataUploadController::class, 'subjects'])->name('upload-data.subjects');
        Route::get('/upload-data/chapters', [DataUploadController::class, 'chapters'])->name('upload-data.chapters');
        Route::get('/upload-data', [DataUploadController::class, 'index'])->name('upload-data.index');
        Route::get('/upload-data/create', [DataUploadController::class, 'create'])->name('upload-data.create');
        Route::post('/upload-data', [DataUploadController::class, 'store'])->name('upload-data.store');
        Route::get('/upload-data/{chapterContent}/edit', [DataUploadController::class, 'edit'])->name('upload-data.edit');
        Route::put('/upload-data/{chapterContent}', [DataUploadController::class, 'update'])->name('upload-data.update');
        Route::get('/upload-data/{chapterContent}/questions/{question}/edit', [DataUploadController::class, 'editQuestion'])->name('upload-data.questions.edit');
        Route::put('/upload-data/{chapterContent}/questions/{question}', [DataUploadController::class, 'updateQuestion'])->name('upload-data.questions.update');
        Route::delete('/upload-data/{chapterContent}/questions/{question}', [DataUploadController::class, 'destroyQuestion'])->name('upload-data.questions.destroy');
        Route::get('/upload-data/{chapterContent}/sections/{section}/edit', [DataUploadController::class, 'editSection'])->name('upload-data.sections.edit');
        Route::put('/upload-data/{chapterContent}/sections/{section}', [DataUploadController::class, 'updateSection'])->name('upload-data.sections.update');
        Route::delete('/upload-data/{chapterContent}/sections/{section}', [DataUploadController::class, 'destroySection'])->name('upload-data.sections.destroy');
        Route::get('/upload-data/{chapterContent}', [DataUploadController::class, 'show'])->name('upload-data.show');
        Route::delete('/upload-data/{chapterContent}', [DataUploadController::class, 'destroy'])->name('upload-data.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/logins', [ReportController::class, 'logins'])->name('reports.logins');
        Route::get('/reports/student-logins', [ReportController::class, 'studentLogins'])->name('reports.student-logins');
        Route::get('/reports/teacher-logins', [ReportController::class, 'teacherLogins'])->name('reports.teacher-logins');
        Route::get('/reports/student-work', [ReportController::class, 'studentWork'])->name('reports.student-work');
        Route::get('/reports/sessions', [ReportController::class, 'sessions'])->name('reports.sessions');
        Route::get('/reports/teacher-subjects', [ReportController::class, 'teacherSubjects'])->name('reports.teacher-subjects');
        Route::get('/reports/chapter-list', [ReportController::class, 'chapterList'])->name('reports.chapter-list');
        Route::get('/reports/logout-reports', [ReportController::class, 'logoutReports'])->name('reports.logout-reports');
        Route::get('/reports/logout-reports/{teacherLogoutReport}', [ReportController::class, 'logoutReportShow'])->name('reports.logout-reports.show');
        Route::get('/reports/topic-clicks', [ReportController::class, 'topicClicks'])->name('reports.topic-clicks');
        Route::get('/reports/activity', [ReportController::class, 'activity'])->name('reports.activity');
        Route::get('/reports/activity/{activityLog}', [ReportController::class, 'activityShow'])->name('reports.activity.show');
        Route::get('/email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');
        Route::get('/email-logs/{emailLog}', [EmailLogController::class, 'show'])->name('email-logs.show');
        Route::get('/material-question-logs', [\App\Http\Controllers\Admin\MaterialQuestionEditLogController::class, 'index'])->name('material-question-logs.index');
        Route::get('/material-question-logs/{materialQuestionEditLog}', [\App\Http\Controllers\Admin\MaterialQuestionEditLogController::class, 'show'])->name('material-question-logs.show');
        Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
        Route::get('/tickets/{ticket}/attachments/{attachment}', [AdminTicketController::class, 'downloadAttachment'])->name('tickets.attachments.download');
        Route::post('/tickets/{ticket}/reply', [AdminTicketController::class, 'reply'])->name('tickets.reply');
        Route::patch('/tickets/{ticket}/status', [AdminTicketController::class, 'updateStatus'])->name('tickets.status');
    });
});

require __DIR__.'/auth.php';
