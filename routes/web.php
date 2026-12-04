<?php

use App\Models\Task;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\StudentClassController;
use App\Http\Controllers\AttendanceSessionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\RubricController;
use App\Http\Controllers\AllowedSiteController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\Admin\LearningResourceController;
use App\Http\Controllers\Admin\LearningTopicController;
use App\Http\Controllers\Student\LearningRoadmapController;
use App\Http\Controllers\Admin\ResearchExperimentController;
use App\Http\Controllers\Admin\LocalQuizSimulatorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

// All routes inside here require the user to be logged in
Route::middleware(['auth', 'verified'])->group(function () {

    // =========================================================================
    // 1. ACCOUNT ACTIVATION ROUTES (Must be OUTSIDE the 'activated' middleware)
    // =========================================================================
    Route::prefix('activate-account')->name('activation.')->group(function () {
        Route::get('/', [ActivationController::class, 'index'])->name('index');
        Route::post('/send-otp', [ActivationController::class, 'sendOtp'])->name('send_otp');
        Route::get('/verify', [ActivationController::class, 'otpView'])->name('otp_view');
        Route::post('/verify', [ActivationController::class, 'verifyOtp'])->name('verify_otp');
        Route::get('/new-password', [ActivationController::class, 'passwordView'])->name('password_view');
        Route::post('/new-password', [ActivationController::class, 'updatePassword'])->name('update_password');
    });

    // =========================================================================
    // 2. PROTECTED SYSTEM ENVIRONMENT (Must be INSIDE the 'activated' middleware)
    // =========================================================================
    Route::middleware(['activated'])->group(function () {

        // DASHBOARD SWITCHER
        Route::get('/dashboard', function () {
            $role = auth()->user()->role;
            if ($role === 'admin')
                return redirect()->route('admin.dashboard');
            if ($role === 'professor')
                return redirect()->route('professor.dashboard');
            if ($role === 'student')
                return redirect()->route('student.dashboard');
            return redirect('/');
        })->name('dashboard');

        Route::post('student/log-behavior', [StudentClassController::class, 'logBehavior']);
        require __DIR__.'/research_ml.php';
        Route::get('/official-outcomes/{classId}', [\App\Http\Controllers\OfficialOutcomeController::class, 'index'])->name('outcomes.index');
        Route::post('/official-outcomes/{classId}/preview', [\App\Http\Controllers\OfficialOutcomeController::class, 'preview'])->name('outcomes.preview');
        Route::post('/official-outcomes/{classId}/commit/{importId}', [\App\Http\Controllers\OfficialOutcomeController::class, 'commit'])->name('outcomes.commit');

        // =========================================================================
        // STUDENT ROUTES
        // =========================================================================
        Route::middleware(['student'])->prefix('student')->name('student.')->group(function () {
            Route::post('/classroom/{classId}/activity-start', [\App\Http\Controllers\ActivityDurationController::class, 'start'])->name('activity.start');
            Route::post('/classroom/{classId}/activity-heartbeat', [\App\Http\Controllers\ActivityDurationController::class, 'heartbeat'])->name('activity.heartbeat');
            Route::post('/classroom/{classId}/activity-end', [\App\Http\Controllers\ActivityDurationController::class, 'end'])->name('activity.end');
            Route::get('/dashboard', [StudentClassController::class, 'index'])->name('dashboard');
            Route::get('/classroom/{id}', [StudentClassController::class, 'enterClassroom'])->name('subject');
            Route::post('/join', [StudentClassController::class, 'join'])->name('join');
            Route::post('/mark-present/{labSession}', [StudentClassController::class, 'markPresent'])->name('mark-present');
            Route::post('/heartbeat/{labSession}', [StudentClassController::class, 'heartbeat'])->name('heartbeat');
            Route::post('/stop-presenting/{labSession}', [StudentClassController::class, 'stopPresenting'])->name('stop-presenting');
            Route::get('/check-session-status/{id}', [StudentClassController::class, 'checkStatus'])->name('check-session-status');

            Route::get('/classroom/{id}/live-tasks', function ($id) {
                return App\Models\Task::where('subject_id', $id)
                    ->with([
                        'submissions' => function ($query) {
                            $query->where('user_id', auth()->id());
                        }
                    ])
                    ->latest()
                    ->get()
                    ->map(function ($task) {
                        $task->current_user_submission = $task->submissions->first();
                        unset($task->submissions);
                        return $task;
                    });
            })->name('live-tasks');

            Route::post('/tasks/{taskId}/submit', [StudentClassController::class, 'submitTask'])->name('tasks.submit');
            Route::post('/tasks/{taskId}/delete', [StudentClassController::class, 'deleteTask'])->name('tasks.delete');

            Route::get('/classroom/{id}/allowed-sites', [AllowedSiteController::class, 'index'])->name('allowed-sites.index');
            Route::get('/classroom/{id}/browser-home', [StudentClassController::class, 'browserHome'])->name('classroom.browser-home');
            Route::get('/classroom/{id}/search', [StudentClassController::class, 'customSearch'])->name('classroom.search');

            // ✅ NEW: Student views detailed grade feedback for a task
            Route::get('/tasks/{taskId}', [TaskController::class, 'show'])->name('tasks.show');

            Route::get('/graded-tasks', [StudentClassController::class, 'getGradedTasks'])->name('graded-tasks');
            Route::get('/quizzes/{quiz}/attempt', [QuizController::class, 'attempt'])->name('quizzes.attempt');
            Route::post('/quizzes/{quiz}/submit', [QuizController::class, 'submit'])->name('quizzes.submit');
            Route::get('/refresh-statuses', [StudentClassController::class, 'refreshClassStatuses'])->name('refresh-class-statuses');
            Route::post('/browser/check-url', [App\Http\Controllers\BrowserProxyController::class, 'checkUrl'])->name('browser.check');
            Route::post('/materials/{material}/log-start', [MaterialController::class, 'logStart'])->name('materials.log-start');
            Route::post('/materials/{material}/log-end', [MaterialController::class, 'logEnd'])->name('materials.log-end');
            Route::post('/materials/{material}/log-heartbeat', [MaterialController::class, 'logHeartbeat'])->name('materials.log-heartbeat');
            Route::get('/learning-roadmap', [LearningRoadmapController::class, 'index'])
                ->name('roadmap.index');

            Route::get('/learning-roadmap/{recommendation}/open', [LearningRoadmapController::class, 'open'])
                ->name('roadmap.open');

            Route::patch('/learning-roadmap/{recommendation}/complete', [LearningRoadmapController::class, 'complete'])
                ->name('roadmap.complete');

            Route::post(
                '/roadmap/{recommendation}/engagement/start',
                [LearningRoadmapController::class, 'engagementStart']
            )
                ->name('roadmap.engagement.start');

            Route::post(
                '/roadmap/engagement/{engagement}/heartbeat',
                [LearningRoadmapController::class, 'engagementHeartbeat']
            )
                ->name('roadmap.engagement.heartbeat');

            Route::post(
                '/roadmap/engagement/{engagement}/end',
                [LearningRoadmapController::class, 'engagementEnd']
            )
                ->name('roadmap.engagement.end');
        });

        Route::get('/student/classroom/{id}/live-quizzes', function ($id) {
            return App\Models\Quiz::where('subject_id', $id)
                ->where('published_at', '<=', now())
                ->with([
                    'attempts' => function ($query) {
                        $query->where('user_id', auth()->id());
                    }
                ])
                ->latest()
                ->get()
                ->map(function ($quiz) {
                    $attempt = $quiz->attempts->first();
                    return [
                        'id' => $quiz->id,
                        'title' => $quiz->title,
                        'expires_at' => $quiz->expires_at,
                        'questions_count' => $quiz->questions_count,
                        'total_points' => $quiz->total_points ?? $quiz->questions_count,
                        'has_attempt' => (bool) $attempt,
                        'user_score' => $attempt ? $attempt->score : null,
                    ];
                });
        });

        Route::get('/student/classroom/{id}/live-materials', function ($id) {
            $class = \App\Models\LabSession::findOrFail($id);

            return $class->materials()
                ->latest()
                ->get()
                ->map(function ($m) {
                    $url = $m->content;
                    if ($m->type === 'youtube') {
                        $url = \Illuminate\Support\Str::contains($url, 'embed')
                            ? $url
                            : \Illuminate\Support\Str::replace('watch?v=', 'embed/', $url);
                    } else {
                        $url = url('/' . $url);
                    }

                    return [
                        'id' => $m->id,
                        'title' => $m->title,
                        'type' => $m->type,
                        'url' => $url,
                    ];
                });
        });


        // =========================================================================
        // PROFESSOR ROUTES
        // =========================================================================
        Route::middleware(['professor'])->prefix('professor')->name('professor.')->group(function () {
            Route::get('/classroom/{id}/tasks', [ClassroomController::class, 'getTasks'])->name('classroom.tasks');

            // Professor Dashboard
            Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
            Route::get('/classroom/{id}/students-status', [ClassroomController::class, 'getStudentsStatus'])->name('professor.classroom.students-status');

            // Classroom Routes
            Route::get('/classroom', [ClassroomController::class, 'index'])->name('classroom');
            Route::get('/classroom/{id}', [ClassroomController::class, 'show'])->name('classroom.show');
            Route::get('/status-check', [AdminController::class, 'getActiveStatus'])->name('status-check');


            // Fetch student activity logs for the modal
            Route::get('/students/{userId}/activity-logs/{classId}', [ClassroomController::class, 'getStudentLogs']);
            Route::get('/students/{userId}/files/{classId}', [ClassroomController::class, 'getStudentFilesForClass']);

            Route::get('/classroom/{classId}/activity-logs', [ClassroomController::class, 'getClassActivityLogs'])
                ->name('classroom.activity-logs');
            // Live task creation from classroom
            Route::post('/classroom/{id}/live-tasks', function (\Illuminate\Http\Request $request, $id) {
                $request->validate([
                    'title' => 'required|string',
                    'description' => 'required|string',
                    'deadline' => 'required|date',
                    'points' => 'required|integer|min:1',
                ]);

                $task = \App\Models\Task::create([
                    'subject_id' => $id,
                    'title' => $request->title,
                    'description' => $request->description,
                    'deadline' => $request->deadline,
                    'points' => $request->points,
                ]);

                return response()->json(['success' => true, 'task' => $task]);
            });

            // Professor-Specific Academic Actions
            Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::put('/tasks/{id}', [TaskController::class, 'update'])->name('tasks.update');
            Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->name('tasks.destroy');


            Route::post('/tasks/{task}/toggle-ai', [AdminController::class, 'toggleTaskAiGrading'])->name('tasks.toggle-ai');

            Route::post('/grade/{id}', [AdminController::class, 'gradeSubmission'])->name('grade');

            Route::post('/classroom/{id}/materials', [MaterialController::class, 'store'])->name('materials.store');

            // Rubric Management Routes
            Route::get('/tasks/{taskId}/rubric', [RubricController::class, 'show'])->name('tasks.rubric.show');
            Route::get('/tasks/{taskId}/rubric/create', [RubricController::class, 'create'])->name('tasks.rubric.create');
            Route::post('/tasks/{taskId}/rubric', [RubricController::class, 'store'])->name('tasks.rubric.store');
            Route::delete('/tasks/{taskId}/rubric', [RubricController::class, 'destroy'])->name('tasks.rubric.destroy');

            // ✅ NEW: Re-grade a specific submission
            Route::post('/submissions/{submissionId}/regrade', [RubricController::class, 'regrade'])->name('submissions.regrade');

            // Quiz Routes
            Route::get('/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
            Route::post('/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
            Route::get('/quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
            Route::put('/quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
            Route::patch('/quizzes/{quiz}/learning-topic', [QuizController::class, 'updateLearningTopic'])->name('quizzes.learning-topic.update');
            Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
            Route::get('/quizzes/{quiz}/export-scores', [QuizController::class, 'exportScores'])->name('quizzes.export-scores');
            Route::get('/sessions/{id}/quizzes-list', [QuizController::class, 'listPartial'])->name('quizzes.list-partial');

            // Material Routes
            Route::get('/materials/{id}/viewers', [MaterialController::class, 'getViewers'])->name('materials.viewers');
            Route::put('/materials/{id}', [MaterialController::class, 'update'])->name('materials.update');
            Route::delete('/materials/{id}', [MaterialController::class, 'destroy'])->name('materials.destroy');
            Route::put('/materials/{material}/topics', [MaterialController::class, 'updateTopics'])->name('materials.topics.update');


            // Session Controls
            Route::post('/sessions/{id}/toggle', [ClassroomController::class, 'toggleSession'])->name('sessions.toggle');
            Route::get('/classroom/{labSession}/attendance', [AttendanceSessionController::class, 'show'])->name('attendance.show');
            Route::post('/classroom/{labSession}/attendance', [AttendanceSessionController::class, 'start'])->name('attendance.start');
            Route::post('/attendance/{attendanceSession}/finalize', [AttendanceSessionController::class, 'finalize'])->name('attendance.finalize');
            Route::post('/attendance/{attendanceSession}/cancel', [AttendanceSessionController::class, 'cancel'])->name('attendance.cancel');
            Route::patch('/attendance/{attendanceSession}/students/{userId}/excuse', [AttendanceSessionController::class, 'excuse'])->name('attendance.excuse');
            Route::post('/sessions/{id}/broadcast', [ClassroomController::class, 'broadcast'])->name('sessions.broadcast');
            Route::post('/sessions/{id}/end', [AdminController::class, 'endSession'])->name('sessions.end');

            Route::get('/sessions/{sessionId}/tasks-json', function ($sessionId) {
                return App\Models\Task::where('subject_id', $sessionId)
                    ->with([
                        'submissions.user',
                        'submissions.submissionGrade.criterionScores',
                        'rubric',
                        'rubric.criteria'
                    ])
                    ->withCount('submissions')
                    ->latest()
                    ->get();
            })->name('sessions.tasks-json');
            // Allowed Sites
            Route::get('/classroom/{id}/allowed-sites', [App\Http\Controllers\AllowedSiteController::class, 'index'])->name('allowed-sites.index');
            Route::post('/allowed-sites', [App\Http\Controllers\AllowedSiteController::class, 'store'])->name('allowed-sites.store');
            Route::delete('/allowed-sites/{id}', [App\Http\Controllers\AllowedSiteController::class, 'destroy'])->name('allowed-sites.destroy');
            Route::get('/classroom/{id}/blocked-attempts', [App\Http\Controllers\AllowedSiteController::class, 'getBlockedAttempts'])->name('blocked-attempts.index');
            Route::get('/classroom/{id}/blocked-stats', [App\Http\Controllers\AllowedSiteController::class, 'getBlockedStats'])->name('blocked-attempts.stats');
            Route::put('/classroom/{id}/violation-settings', [ClassroomController::class, 'updateViolationSettings'])->name('classroom.violation-settings');
            Route::post('/classroom/{classId}/students/{studentId}/unblock', [ClassroomController::class, 'unblockStudent'])->name('classroom.students.unblock');

            Route::get('/classroom/{id}/active-students', function ($id) {
                $session = \App\Models\LabSession::findOrFail($id);
                $activeStudents = $session->students()
                    ->wherePivot('is_present', true)
                    ->wherePivot('updated_at', '>=', now()->subMinutes(2))
                    ->pluck('user_id')
                    ->toArray();

                return response()->json(['activeStudents' => $activeStudents]);
            })->name('classroom.active-students');

            Route::get('/classroom/{class}/students', [ClassroomController::class, 'getStudents'])->name('classroom.students');
        });

        // =========================================================================
        // ADMIN ROUTES
        // =========================================================================
        Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
            Route::get('/classroom', [ClassroomController::class, 'index'])->name('classroom');
            Route::get('/classroom/{id}', [ClassroomController::class, 'show'])->name('classroom.show');
            Route::put('/classroom/{classroom}/edit', [ClassroomController::class, 'update'])->name('classroom.edit');
            Route::delete('/classroom/{classroom}', [ClassroomController::class, 'destroy'])->name('classroom.destroy');

            Route::get('/students/create', [AdminController::class, 'createStudent'])->name('students.create');
            Route::post('/students/store', [AdminController::class, 'storeStudent'])->name('students.store');
            Route::post('/generate-code', [AdminController::class, 'generateCode'])->name('generate-code');
            Route::post('/classroom/{id}/enroll', [ClassroomController::class, 'enroll'])->name('classroom.enroll');
            Route::delete('/classroom/{session_id}/unenroll/{student_id}', [ClassroomController::class, 'unenroll'])->name('classroom.unenroll');

            Route::get('/users', [AdminController::class, 'userIndex'])->name('users.index');
            Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
            Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
            Route::get('/users/{user}/activity-logs', [AdminController::class, 'getUserLogs']);
            Route::get('/users/{user}/drive-files', [App\Http\Controllers\ClassroomController::class, 'getStudentDriveFiles'])
                ->name('users.drive-files');

            Route::patch('learning-resources/{learning_resource}/status', [LearningResourceController::class, 'updateStatus'])
                ->name('learning-resources.status');
            Route::resource('learning-resources', LearningResourceController::class)
                ->only(['index', 'store', 'update', 'destroy']);

            Route::patch(
                '/quizzes/{id}/learning-topic',
                [QuizController::class, 'updateLearningTopic']
            )->name('quizzes.learning-topic.update');
            Route::get(
                '/learning-topics',
                [LearningTopicController::class, 'index']
            )->name('learning-topics.index');

            Route::post(
                '/learning-topics',
                [LearningTopicController::class, 'store']
            )->name('learning-topics.store');
            Route::put('learning-topics/{learning_topic}', [LearningTopicController::class, 'update'])
                ->name('learning-topics.update');
            Route::delete('learning-topics/{learning_topic}', [LearningTopicController::class, 'destroy'])
                ->name('learning-topics.destroy');
            Route::prefix('research-experiments')->name('research-experiments.')->controller(ResearchExperimentController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{experiment}', 'update')->name('update');
                Route::patch('/{experiment}/status', 'changeStatus')->name('status');
                Route::post('/{experiment}/groups', 'assignGroup')->name('groups.store');
                Route::delete('/{experiment}/groups/{group}', 'removeGroup')->name('groups.destroy');
                Route::post('/{experiment}/assessments', 'assignAssessment')->name('assessments.store');
                Route::delete('/{experiment}/assessments/{assessment}', 'removeAssessment')->name('assessments.destroy');
                Route::post('/{experiment}/groups/{group}/participants', 'enroll')->name('groups.enroll');
                Route::post('/{experiment}/groups/{group}/participants/bulk', 'enrollBulk')->name('groups.enroll-bulk');
                Route::patch('/{experiment}/groups/{group}/participants/consent-bulk', 'consentBulk')->name('groups.consent-bulk');
                Route::patch('/{experiment}/participants/{participant}/consent', 'consent')->name('participants.consent');
                Route::delete('/{experiment}/participants/{participant}', 'removeParticipant')->name('participants.destroy');
            });
            Route::get('/local-quiz-simulator/archives/{archive}', [LocalQuizSimulatorController::class,'archive'])->name('local-quiz-simulator.archive');
            Route::get('/local-quiz-simulator/archives/{archive}/export', [LocalQuizSimulatorController::class,'archiveExport'])->name('local-quiz-simulator.archive-export');
            Route::post('/local-quiz-simulator/import', [LocalQuizSimulatorController::class,'import'])->name('local-quiz-simulator.import');
            Route::post('/local-quiz-simulator/preview', [LocalQuizSimulatorController::class,'preview'])->name('local-quiz-simulator.preview');
            Route::post('/local-quiz-simulator/runs/{run}/restore', [LocalQuizSimulatorController::class,'restore'])->name('local-quiz-simulator.restore');
            Route::get('/local-quiz-simulator/runs/{run}', [LocalQuizSimulatorController::class,'results'])->name('local-quiz-simulator.results');
            Route::get('/local-quiz-simulator/runs/{run}/export', [LocalQuizSimulatorController::class,'export'])->name('local-quiz-simulator.export');
            Route::post('/local-quiz-simulator/runs/{run}/simulate', [LocalQuizSimulatorController::class,'simulate'])->name('local-quiz-simulator.run');
            Route::post('/local-quiz-simulator/runs/{run}/cleanup-preview', [LocalQuizSimulatorController::class,'cleanupPreview'])->name('local-quiz-simulator.cleanup-preview');
            Route::delete('/local-quiz-simulator/runs/{run}', [LocalQuizSimulatorController::class,'cleanup'])->name('local-quiz-simulator.cleanup');
            Route::get('/local-quiz-simulator', [LocalQuizSimulatorController::class, 'index'])
                ->name('local-quiz-simulator.index');
            Route::post('/local-quiz-simulator', [LocalQuizSimulatorController::class, 'store'])
                ->name('local-quiz-simulator.store');
            Route::post('/local-quiz-simulator/simulate', [LocalQuizSimulatorController::class, 'simulate'])
                ->name('local-quiz-simulator.simulate');
            Route::delete('/local-quiz-simulator/reset', [LocalQuizSimulatorController::class, 'reset'])
                ->name('local-quiz-simulator.reset');

        });

        // =========================================================================
        // PROFILE ROUTES
        // =========================================================================
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

});

require __DIR__ . '/auth.php';

// Shared read-only research results; explicit experiment ownership checked in controller.
Route::middleware(['auth', 'verified', 'activated'])->group(function () {
    Route::get('/experiment-statistics/{experiment}', [\App\Http\Controllers\ExperimentStatisticsController::class, 'show'])->name('experiment-statistics.show');
    Route::get('/experiment-statistics/{experiment}/export', [\App\Http\Controllers\ExperimentStatisticsController::class, 'export'])->name('experiment-statistics.export');
});
