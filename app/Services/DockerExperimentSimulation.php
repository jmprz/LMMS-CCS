<?php

namespace App\Services;

use App\Http\Controllers\QuizController;
use App\Http\Controllers\Student\LearningRoadmapController;
use App\Models\{LabSession, LearningRecommendation, LearningResource, LearningTopic, Quiz, QuizAttempt, ResearchAssessment, ResearchExperiment, ResearchGroup, ResearchParticipant, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Artisan, Auth, DB, Schema};
use RuntimeException;

/** Dedicated simulation graph only; no frozen research services or inference calls. */
class DockerExperimentSimulation
{
    public const TABLE = 'research_simulation_runs';
    public const SCORES = [25, 34, 35, 36, 45];

    public function __construct(private SimulationDatabaseGuard $guard, private DockerExamImporter $importer) {}

    public function initialize(bool $dryRun): array
    {
        $database = $this->guard->check(true, $dryRun);
        if ($dryRun) return ['action' => 'initialize', 'dry_run' => true, 'origin' => 'simulation'];
        if (Schema::hasTable(self::TABLE)) { $this->assertEnvironment(); return ['status' => 'already_initialized', 'origin' => 'simulation']; }
        $existing = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        if ($existing && ! ($database === ':memory:' && app()->environment('testing'))) {
            throw new RuntimeException('Initialization requires an empty simulation database; existing application data rejected.');
        }
        if (! $existing && Artisan::call('migrate', ['--database' => config('database.default'), '--force' => true]) !== 0) {
            throw new RuntimeException('Simulation schema initialization failed; inspect this isolated database only.');
        }
        Schema::create(self::TABLE, function (Blueprint $table) {
            $table->string('run_id', 40)->primary(); $table->string('state', 24);
            $table->json('payload'); $table->timestamps();
        });
        DB::table(self::TABLE)->insert(['run_id' => '__environment__', 'state' => 'simulation-only',
            'payload' => json_encode(['version' => 1, 'database_sha256' => hash('sha256', $database)], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now()]);
        return ['status' => 'initialized', 'origin' => 'simulation'];
    }

    public function upgrade(bool $dry): array
    {
        $this->assertEnvironment();
        $path = 'database/migrations/2026_11_19_000001_add_optional_question_personalization.php';
        $code = Artisan::call('migrate', ['--path' => $path, '--force' => true, '--pretend' => $dry]);
        if ($code !== 0) throw new RuntimeException('Isolated simulation upgrade failed.');
        return ['data_origin' => 'simulation', 'dry_run' => $dry, 'migration_output' => Artisan::output()];
    }

    public function assertEnvironment(): void
    {
        $database = $this->guard->check();
        if (! Schema::hasTable(self::TABLE)) throw new RuntimeException('Run the simulation init action first.');
        $marker = DB::table(self::TABLE)->where('run_id', '__environment__')->first();
        $payload = $marker ? json_decode($marker->payload, true, 512, JSON_THROW_ON_ERROR) : [];
        if (($marker->state ?? null) !== 'simulation-only' || ($payload['database_sha256'] ?? '') !== hash('sha256', $database)) {
            throw new RuntimeException('Missing or mismatched simulation environment marker.');
        }
    }

    public function configuration(array $input, string $run): array
    {
        if (! preg_match('/\A[a-z0-9][a-z0-9-]{2,31}\z/', $run)) throw new RuntimeException('Run identifier must be 3–32 lowercase letters, digits or hyphens.');
        if (! in_array($input['topic_mode'] ?? '', ['quiz-level-composite', 'question-level'], true)) throw new RuntimeException('Explicit topic_mode=quiz-level-composite required; choose quiz-level-composite or question-level.');
        if (isset($input['year_level']) && (!is_int($input['year_level']) || $input['year_level'] < 1 || $input['year_level'] > 6)) throw new RuntimeException('year_level must be an integer 1?6.');
        $threshold = $input['recommendation_threshold'] ?? 70;
        if (! is_numeric($threshold) || $threshold < 0 || $threshold > 100) throw new RuntimeException('Threshold must be 0–100.');
        if (($input['topic_mode'] ?? '') === 'question-level' && empty($input['web_spec'])) app(DockerPhaseTwoSimulation::class)->validateConfiguration($input);
        $prefix = 'SIM-'.strtoupper($run).'-';
        $classes = $input['class_codes'] ?? ['experimental' => $prefix.'EXP', 'control' => $prefix.'CTRL'];
        if (array_keys($classes) !== ['experimental', 'control'] || count(array_unique($classes)) !== 2) throw new RuntimeException('Two distinct experimental/control class codes required.');
        foreach ($classes as $code) {
            if (! is_string($code) || ! str_starts_with($code, $prefix) || strlen($code) > 80) throw new RuntimeException('Class codes must use this run-specific SIM prefix. Existing real class IDs are not accepted.');
        }
        $pre = Carbon::parse($input['pretest_opens_at'] ?? now()->addDays(7));
        $preClose = Carbon::parse($input['pretest_closes_at'] ?? $pre->copy()->addHour());
        $post = Carbon::parse($input['posttest_opens_at'] ?? $preClose->copy()->addHour());
        $postClose = Carbon::parse($input['posttest_closes_at'] ?? $post->copy()->addHour());
        if (! ($pre->gt(now()) && $preClose->gt($pre->copy()->addMinutes(5)) && $post->gt($preClose) && $postClose->gt($post->copy()->addMinutes(5)))) {
            throw new RuntimeException('Future ordered pre/post windows with at least five minutes are required.');
        }
        $resources = $input['resources'] ?? [];
        $timeLimit = $input['time_limit'] ?? 60;
        if (! is_int($timeLimit) || $timeLimit < 1 || $timeLimit > 240) throw new RuntimeException('time_limit must be an integer 1–240 minutes.');
        foreach (['subject_name', 'quiz_topic', 'program'] as $field) {
            if (isset($input[$field]) && (! is_string($input[$field]) || trim($input[$field]) === '' || mb_strlen($input[$field]) > 180)) throw new RuntimeException('Invalid simulation text configuration.');
        }
        if (! is_array($resources) || count($resources) < (!empty($input['web_spec']) ? 0 : 1) || count($resources) > 10) throw new RuntimeException('Supply 1–10 explicitly approved simulation resource mappings.');
        foreach ($resources as $resource) {
            if(isset($resource['allowed_groups'])&&(!is_array($resource['allowed_groups'])||!count($resource['allowed_groups'])||array_diff($resource['allowed_groups'],['experimental','control'])))throw new RuntimeException('Resource class scope must name approved simulation groups.');
            $type=$resource['type']??'url';$content=$resource['content']??$resource['url']??'';
            if (($resource['approved_for_simulation']??false)!==true||empty($resource['title'])||!is_string($content)||$content===''||!in_array($type,['url','youtube','pdf','pptx'],true))throw new RuntimeException('Explicit approved resource title, supported type and content are required.');
            if(in_array($type,['url','youtube'],true)&&(!filter_var($content,FILTER_VALIDATE_URL)||!in_array(parse_url($content,PHP_URL_SCHEME),['http','https'],true)))throw new RuntimeException('Approved URL/video resources require HTTP(S) URLs.');
            if(empty($input['web_spec'])&&$type!=='url')throw new RuntimeException('Legacy CLI resources must use approved HTTP(S) URLs.');
        }
        return ['web_spec' => (bool)($input['web_spec'] ?? false), 'purpose' => $input['purpose'] ?? 'both', 'experiment_title' => $input['experiment_title'] ?? 'Docker Pre/Post Simulation', 'experiment_description' => $input['experiment_description'] ?? '', 'pretest_title' => $input['pretest_title'] ?? 'pretest', 'posttest_title' => $input['posttest_title'] ?? 'posttest', 'topic_mode' => $input['topic_mode'], 'seed' => (int) ($input['seed'] ?? 42), 'profiles' => $input['profiles'] ?? [], 'students_per_group' => $input['students_per_group'] ?? 10, 'year_level' => (int) ($input['year_level'] ?? 3), 'topic_ranges' => $input['topic_ranges'] ?? DockerExamImporter::TOPIC_RANGES, 'topic_threshold' => (float) ($input['topic_threshold'] ?? 70), 'recommendation_threshold' => (float) $threshold, 'class_codes' => $classes,
            'subject_name' => $input['subject_name'] ?? 'Systems Administration and Maintenance',
            'quiz_topic' => $input['quiz_topic'] ?? 'Docker Comprehensive Assessment', 'program' => $input['program'] ?? 'BSIT',
            'time_limit' => $timeLimit, 'resources' => $resources,
            'pretest_opens_at' => $pre->toIso8601String(), 'pretest_closes_at' => $preClose->toIso8601String(),
            'posttest_opens_at' => $post->toIso8601String(), 'posttest_closes_at' => $postClose->toIso8601String()];
    }

    public function setup(string $run, array $exam, array $configuration, bool $dryRun): array
    {
        $this->assertEnvironment();
        $cfg = $this->configuration($configuration, $run);
        if (DB::table(self::TABLE)->where('run_id', $run)->exists()) throw new RuntimeException('Run already exists; no duplicate import or replacement allowed.');
        foreach ($cfg['class_codes'] as $code) if (LabSession::where('class_code', $code)->exists()) throw new RuntimeException('Class code already exists; refusing to reuse records.');
        if ($dryRun) return ['origin' => 'simulation', 'dry_run' => true, 'run_id' => $run, 'assessments' => $cfg['purpose']==='both'?4:2,
            'questions_per_assessment' => $exam['question_count'], 'choices_per_assessment' => $exam['choice_count'], 'correct_per_assessment' => $exam['correct_count']];
        return DB::transaction(function () use ($run, $exam, $cfg) {
            DB::table(self::TABLE)->insert(['run_id' => $run, 'state' => 'creating', 'payload' => '{}', 'created_at' => now(), 'updated_at' => now()]);
            $prefix = '[SIM '.$run.'] ';
            $ids = ['users' => [], 'classes' => [], 'resources' => [], 'quizzes' => [], 'students' => []];
            $professor = $this->account($run, 'professor', $cfg['program'], $cfg['year_level']); $ids['users'][] = $professor->id;
            $topic = LearningTopic::create(['name' => $prefix.$cfg['quiz_topic'], 'slug' => 'sim-'.$run.'-docker', 'created_by' => $professor->id]);
            $ids['topic'] = $topic->id;
            $topicMap = []; $ids['topics'] = [$topic->id]; $topicIds = [];
            if ($cfg['topic_mode'] === 'question-level') {
                foreach ($cfg['topic_ranges'] as $range => $name) {
                    if (isset($topicIds[$name])) { [$first,$last]=array_map('intval',explode('-',$range));for($n=$first;$n<=$last;$n++)$topicMap[$n]=$topicIds[$name];continue; }
                    $t = LearningTopic::create(['name' => $name, 'slug' => 'sim-'.$run.'-topic-'.count($topicIds), 'created_by' => $professor->id,
                        'subject_key' => strtoupper(\Illuminate\Support\Str::slug($cfg['subject_name'], '_'))]);
                    $ids['topics'][] = $t->id; $topicIds[$name] = $t->id;
                    [$first, $last] = array_map('intval', explode('-', $range));
                    for ($n = $first; $n <= $last; $n++) $topicMap[$n] = $t->id;
                }
            }
            $experiment = ResearchExperiment::create(['title' => $prefix.$cfg['experiment_title'], 'description' => 'SYNTHETIC SOFTWARE TEST ONLY; not genuine consent, activity or research outcomes. '.$cfg['experiment_description'],
                ...($cfg['topic_mode'] === 'question-level' ? ['personalization_policy' => ['version' => QuestionTopicPersonalizationService::VERSION, 'topic_threshold' => $cfg['topic_threshold']]] : []),
                'weak_topic_threshold' => $cfg['recommendation_threshold'], 'status' => 'draft', 'created_by' => $professor->id,
                'intervention_starts_at' => $cfg['pretest_opens_at'], 'intervention_ends_at' => $cfg['posttest_closes_at']]);
            $ids['experiment'] = $experiment->id;
            foreach ($cfg['resources'] as $definition) {
                $resource = LearningResource::create(['title' => $prefix.$definition['title'], 'type' => $definition['type']??'url', 'content' => $definition['content']??$definition['url'],
                    'subject_key' => isset($definition['allowed_groups'])&&count($definition['allowed_groups'])===1 ? $cfg['class_codes'][$definition['allowed_groups'][0]] : strtoupper(\Illuminate\Support\Str::slug($cfg['subject_name'], '_')), 'program' => $cfg['program'],
                    'status' => 'approved', 'uploaded_by' => $professor->id, 'approved_by' => $professor->id, 'approved_at' => now()]);
                $resource->learningTopics()->attach($topicIds[$definition['topic'] ?? ''] ?? $topic->id); $ids['resources'][] = $resource->id;
            }
            foreach (['experimental', 'control'] as $groupType) {
                $class = LabSession::create(['class_code' => $cfg['class_codes'][$groupType], 'subject_name' => $cfg['subject_name'],
                    'faculty_id' => $professor->id, 'program' => $cfg['program'], 'year_level' => $cfg['year_level'], 'section' => $groupType === 'experimental' ? 'E' : 'C', 'is_active' => true]);
                $ids['classes'][$groupType] = $class->id;
                $group = ResearchGroup::create(['research_experiment_id' => $experiment->id, 'lab_session_id' => $class->id,
                    'group_type' => $groupType, 'recommendations_enabled' => $groupType === 'experimental']);
                foreach ((($cfg['topic_mode'] === 'question-level' || $cfg['web_spec']) ? range(0, (is_array($cfg['students_per_group']) ? $cfg['students_per_group'][$groupType] : $cfg['students_per_group']) - 1) : self::SCORES) as $correct) {
                    $student = $this->account($run, $groupType.'-'.$correct, $cfg['program'], $cfg['year_level']);
                    $ids['users'][] = $student->id; $ids['students'][$groupType][(string) $correct] = $student->id;
                    DB::table('class_student')->insert(['user_id' => $student->id, 'lab_session_id' => $class->id, 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                    ResearchParticipant::create(['research_group_id' => $group->id, 'user_id' => $student->id, 'consent_status' => 'consented', 'consented_at' => now()]);
                }
                foreach (($cfg['purpose'] === 'both' ? ['pretest','posttest'] : [$cfg['purpose']]) as $stage) {
                    $quiz = $this->importer->import($exam, ['title' => $prefix.ucfirst($groupType).' '.$cfg[$stage.'_title'],
                        'subject_id' => $class->id, 'topic' => $topic->name, 'learning_topic_id' => $topic->id, 'time_limit' => $cfg['time_limit'],
                        'published_at' => $cfg[$stage.'_opens_at'], 'expires_at' => $cfg[$stage.'_closes_at']], $topicMap);
                    $ids['quizzes'][$groupType][$stage] = $quiz->id;
                    ResearchAssessment::create(['research_experiment_id' => $experiment->id, 'quiz_id' => $quiz->id,
                        'assessment_type' => $stage, 'assessment_version' => 'SIM-'.$run]);
                }
            }
            if ($cfg['topic_mode'] === 'question-level') { $admin = $this->account($run, 'admin', $cfg['program'], $cfg['year_level']); $ids['users'][] = $admin->id; }
            $payload = ['run_id' => $run, 'origin' => 'simulation', 'exam' => $exam, 'configuration' => $cfg, 'ids' => $ids, 'report' => null];
            $payload['ownership'] = $this->ownership($payload);
            DB::table(self::TABLE)->where('run_id', $run)->update(['state' => 'prepared', 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            return ['run_id' => $run, 'origin' => 'simulation', 'status' => 'prepared', 'assessments' => count($this->quizIds($payload)), 'questions' => count($this->quizIds($payload))*$exam['question_count'], 'choices' => count($this->quizIds($payload))*$exam['choice_count'],
                'correct_mappings' => count($this->quizIds($payload))*$exam['correct_count'], 'synthetic_students' => ($cfg['topic_mode'] === 'question-level' || $cfg['web_spec']) ? (is_array($cfg['students_per_group']) ? array_sum($cfg['students_per_group']) : 2 * $cfg['students_per_group']) : 10, 'availability' => 'future scheduled; experiment draft', 'source_sha256' => $exam['source_sha256'],
                'topic_scope' => $cfg['topic_mode']];
        });
    }

    private function account(string $run, string $suffix, string $program, int $year = 3): User
    {
        $user = User::create(['first_name' => 'SIM', 'last_name' => $run.' '.$suffix, 'name' => 'SIM '.$run.' '.$suffix,
            'school_id' => 'SIM-'.$run.'-'.$suffix, 'email' => 'sim-'.$run.'-'.$suffix.'@example.invalid',
            'password' => config('research_simulation.password') ?: bin2hex(random_bytes(24)), 'role' => in_array($suffix, ['professor', 'admin'], true) ? $suffix : 'student',
            'program' => $program, 'year_level' => $year, 'section' => 'SIM', 'status' => 'enrolled']);
        $user->forceFill(['is_activated' => true, 'email_verified_at' => now()])->save();
        return $user;
    }

    private function load(string $run, bool $lock = false): object
    {
        $this->assertEnvironment();
        if (! preg_match('/\A[a-z0-9][a-z0-9-]{2,31}\z/', $run)) throw new RuntimeException('Invalid run identifier.');
        $query = DB::table(self::TABLE)->where('run_id', $run);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        if (! $row) throw new RuntimeException('Simulation run not found.');
        return $row;
    }

    public function simulate(string $run, bool $dryRun): array
    {
        $row = $this->load($run);
        if ($row->state !== 'prepared') throw new RuntimeException('Only a prepared run may simulate; duplicate execution is rejected.');
        $payload = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
        if ($dryRun) {
            if ($payload['configuration']['topic_mode'] === 'question-level') {
                $profiles = $payload['configuration']['profiles'] ?: DockerPhaseTwoSimulation::PROFILES; $count = 0;
                foreach ($payload['ids']['students'] as $students) foreach ($students as $index => $id) foreach (['pre','post'] as $phase) if ($profiles[((int)$index)%count($profiles)][$phase] !== null) $count++;
                return ['run_id'=>$run, 'data_origin'=>'simulation', 'dry_run'=>true, 'student_attempts'=>$count, 'topic_mode'=>'question-level'];
            }
            return ['run_id'=>$run, 'origin'=>'simulation', 'dry_run'=>true, 'pretest_cases'=>self::SCORES, 'student_attempts'=>20];
        }
        if ($payload['configuration']['topic_mode'] === 'question-level' || !empty($payload['configuration']['web_spec'])) return app(DockerPhaseTwoSimulation::class)->run($payload, fn ($p) => $this->verifyOwnership($p), fn ($p) => $this->ownership($p));
        $previousClock = Carbon::getTestNow(); $previousUser = Auth::user();
        try {
            return DB::transaction(function () use ($run) {
                $row = $this->load($run, true);
                if ($row->state !== 'prepared') throw new RuntimeException('Run state changed; no simulation repeated.');
                $p = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
                $this->verifyOwnership($p);
                foreach ($p['ids']['quizzes'] as $quizzes) foreach ($quizzes as $id) $this->importer->verify(Quiz::findOrFail($id), $p['exam']);
                if (QuizAttempt::whereIn('quiz_id', $this->quizIds($p))->exists()) throw new RuntimeException('Existing attempts found; refusing to overwrite evidence.');
                ResearchExperiment::findOrFail($p['ids']['experiment'])->update(['status' => 'active']);
                $cases = [];
                foreach (['experimental', 'control'] as $group) foreach (self::SCORES as $correct) {
                    $student = User::findOrFail($p['ids']['students'][$group][(string) $correct]);
                    Auth::setUser($student);
                    Carbon::setTestNow(Carbon::parse($p['configuration']['pretest_opens_at'])->addMinutes(2));
                    $pre = $this->submit($p['ids']['quizzes'][$group]['pretest'], $student, $correct);
                    $percentage = 100 * $pre->score / $pre->total_points;
                    $eligible = $group === 'experimental' && round($percentage, 2) < $p['configuration']['recommendation_threshold'];
                    $expected = $eligible ? count($p['ids']['resources']) : 0;
                    $recommendations = LearningRecommendation::where('quiz_attempt_id', $pre->id)->get();
                    if ($recommendations->count() !== $expected) throw new RuntimeException('Recommendation eligibility/group-isolation check failed; run rolled back.');
                    $request = $this->request($student);
                    $roadmap = app(LearningRoadmapController::class);
                    $view = $roadmap->index($request);
                    if ($view->getData()['recommendations']->count() !== $expected || $view->getData()['accessAllowed'] !== ($group === 'experimental')) throw new RuntimeException('Roadmap access or display mismatch.');
                    $html = $view->render();
                    if (! str_contains($html, 'Learning Roadmap')) throw new RuntimeException('Roadmap view did not render.');
                    foreach ($recommendations as $recommendation) {
                        $response = $roadmap->engagementStart($request, $recommendation)->getData(true);
                        $engagement = \App\Models\RecommendationEngagement::findOrFail($response['engagement_id']);
                        Carbon::setTestNow(now()->addSeconds(30));
                        $roadmap->engagementHeartbeat($this->request($student, ['duration_seconds' => 30]), $engagement);
                        $roadmap->engagementEnd($this->request($student, ['duration_seconds' => 30]), $engagement->fresh());
                        if ($engagement->fresh()->closed_at === null || $engagement->fresh()->duration_seconds !== 30) throw new RuntimeException('Engagement lifecycle mismatch.');
                    }
                    Carbon::setTestNow(Carbon::parse($p['configuration']['posttest_opens_at'])->addMinutes(2));
                    $post = $this->submit($p['ids']['quizzes'][$group]['posttest'], $student, min(50, $correct + 5));
                    if (LearningRecommendation::where('quiz_attempt_id', $post->id)->exists()) throw new RuntimeException('Post-test generated recommendations unexpectedly.');
                    $cases[] = ['data_origin' => 'simulation', 'run_id' => $run, 'case' => $group.'-'.$correct,
                        'group' => $group, 'pre_correct' => $correct, 'pre_points' => (float) $pre->score,
                        'post_points' => (float) $post->score, 'total_points' => (float) $pre->total_points,
                        'pre_percentage' => $percentage, 'post_percentage' => 100 * $post->score / $post->total_points,
                        'recommendation_eligible' => $eligible, 'recommendation_count' => $expected, 'roadmap_checked' => true];
                }
                $p['report'] = ['run_id' => $run, 'data_origin' => 'simulation', 'warning' => 'DETERMINISTIC SOFTWARE SIMULATION — NOT RESEARCH EVIDENCE',
                    'matched_pairs' => count($cases), 'attempts' => 20, 'cases' => $cases, 'summary' => [], 'exam_source_sha256' => $p['exam']['source_sha256'],
                    'topic_scope' => 'quiz-level composite; no per-subtopic weakness diagnosis',
                    'time_mode' => 'in-process clock replay and simulated 30-second engagement; not observed study time',
                    'windows' => array_intersect_key($p['configuration'], array_flip(['pretest_opens_at', 'pretest_closes_at', 'posttest_opens_at', 'posttest_closes_at']))];
                foreach (['experimental', 'control'] as $group) {
                    $rows = collect($cases)->where('group', $group);
                    $p['report']['summary'][$group] = ['matched_pairs' => $rows->count(), 'pre_mean' => $rows->avg('pre_percentage'),
                        'post_mean' => $rows->avg('post_percentage'), 'recommendation_count' => $rows->sum('recommendation_count')];
                }
                $p['ownership'] = $this->ownership($p);
                DB::table(self::TABLE)->where('run_id', $run)->update(['state' => 'simulated', 'payload' => json_encode($p, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), 'updated_at' => now()]);
                return $p['report'];
            });
        } finally {
            Carbon::setTestNow($previousClock);
            if ($previousUser) Auth::setUser($previousUser); else Auth::forgetUser();
        }
    }

    private function request(User $student, array $body = []): Request
    {
        $request = Request::create('/', 'POST', $body); $request->setUserResolver(fn () => $student); return $request;
    }

    private function submit(int $quizId, User $student, int $correct): QuizAttempt
    {
        $quiz = Quiz::with(['questions' => fn ($q) => $q->orderBy('id'), 'questions.options'])->findOrFail($quizId);
        $answers = [];
        foreach ($quiz->questions as $index => $question) $answers[$question->id] = $question->options->firstWhere('is_correct', $index < $correct)->option_text;
        $response = app(QuizController::class)->submit($this->request($student, ['answers' => $answers, 'start_time' => now()->subSeconds(60)->toIso8601String()]), $quizId)->getData(true);
        $attempt = QuizAttempt::where('quiz_id', $quizId)->where('user_id', $student->id)->sole();
        $expected = $correct * (int) $quiz->questions->first()->points;
        if (($response['success'] ?? false) !== true || (float) $attempt->score !== (float) $expected || $attempt->details()->count() !== 50) throw new RuntimeException('Actual quiz scoring mismatch; simulation rolled back.');
        // The existing submit controller has no simulation flag. The outer transaction
        // marks the new attempt before any commit; no unmarked record is exposed.
        $attempt->update(['is_simulated' => true]);
        return $attempt;
    }

    public function results(string $run): array
    {
        $row = $this->load($run); $p = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
        return $p['report'] ?? ['run_id' => $run, 'data_origin' => 'simulation', 'status' => $row->state];
    }

    private function quizIds(array $p): array
    {
        return array_merge(...array_values(array_map('array_values', $p['ids']['quizzes'])));
    }

    private function verifyOwnership(array $p): void
    {
        $prefix = '[SIM '.$p['run_id'].'] ';
        if (($p['origin'] ?? null) !== 'simulation') throw new RuntimeException('Invalid simulation ownership.');
        if (User::whereIn('id', $p['ids']['users'])->count() !== count($p['ids']['users']) || User::whereIn('id', $p['ids']['users'])->where('email', 'not like', 'sim-'.$p['run_id'].'-%@example.invalid')->exists()) throw new RuntimeException('Synthetic account ownership changed.');
        if (Quiz::whereIn('id', $this->quizIds($p))->count() !== count($this->quizIds($p)) || Quiz::whereIn('id', $this->quizIds($p))->where('title', 'not like', $prefix.'%')->exists()) throw new RuntimeException('Quiz ownership changed.');
        if (LabSession::whereIn('id', array_values($p['ids']['classes']))->count() !== 2 || LabSession::whereIn('id', array_values($p['ids']['classes']))->where('class_code', 'not like', 'SIM-'.strtoupper($p['run_id']).'-%')->exists()) throw new RuntimeException('Class ownership changed.');
        if (DB::table('class_student')->whereIn('user_id', $p['ids']['users'])->whereNotIn('lab_session_id', array_values($p['ids']['classes']))->exists()
            || DB::table('class_student')->whereIn('lab_session_id', array_values($p['ids']['classes']))->whereNotIn('user_id', $p['ids']['users'])->exists()) throw new RuntimeException('Cross-run enrollment detected; operation refused.');
        if (Quiz::whereIn('subject_id', array_values($p['ids']['classes']))->whereNotIn('id', $this->quizIds($p))->exists()
            || Quiz::where('learning_topic_id', $p['ids']['topic'])->whereNotIn('id', $this->quizIds($p))->exists()) throw new RuntimeException('Unowned quiz dependency detected.');
        if (QuizAttempt::whereIn('quiz_id', $this->quizIds($p))->where(fn ($q) => $q->where('is_simulated', false)->orWhereNotIn('user_id', $p['ids']['users']))->exists()) throw new RuntimeException('Unmarked or unowned assessment evidence detected; cleanup refused.');
        if (! ResearchExperiment::whereKey($p['ids']['experiment'])->where('title', 'like', $prefix.'%')->exists()
            || ! LearningTopic::whereKey($p['ids']['topic'])->where('slug', 'sim-'.$p['run_id'].'-docker')->exists()) throw new RuntimeException('Experiment/topic ownership changed.');
        if (LearningResource::whereIn('id', $p['ids']['resources'])->count() !== count($p['ids']['resources'])
            || LearningResource::whereIn('id', $p['ids']['resources'])->where('title', 'not like', $prefix.'%')->exists()) throw new RuntimeException('Resource ownership changed.');
        $owned = $p['ownership'];
        foreach (Schema::getTableListing() as $qualifiedTable) {
            $table = str_starts_with($qualifiedTable, 'main.') ? substr($qualifiedTable, 5) : $qualifiedTable;
            $foreignKeys = DB::select('PRAGMA foreign_key_list("'.str_replace('"', '""', $table).'")');
            // Some legacy tables use integer relationship columns without SQL FKs.
            // Include those relationships so cleanup never silently orphans them.
            foreach (['user_id' => 'users', 'faculty_id' => 'users', 'created_by' => 'users', 'uploaded_by' => 'users', 'approved_by' => 'users',
                'lab_session_id' => 'lab_sessions', 'quiz_id' => 'quizzes', 'question_id' => 'questions', 'quiz_attempt_id' => 'quiz_attempts',
                'learning_topic_id' => 'learning_topics', 'learning_resource_id' => 'learning_resources',
                'research_experiment_id' => 'research_experiments', 'research_group_id' => 'research_groups'] as $column => $parent) {
                if (Schema::hasColumn($table, $column)) $foreignKeys[] = (object) ['from' => $column, 'to' => 'id', 'table' => $parent];
            }
            if ($table === 'tasks') $foreignKeys[] = (object) ['from' => 'subject_id', 'to' => 'id', 'table' => 'lab_sessions'];
            $relevant = array_filter($foreignKeys, fn ($key) => $key->to === 'id' && ! empty($owned['ids'][$key->table]));
            if (! $relevant) continue;
            $query = DB::table($table)->where(function ($q) use ($relevant, $owned) {
                foreach ($relevant as $key) $q->orWhereIn($key->from, $owned['ids'][$key->table]);
            });
            if (Schema::hasColumn($table, 'id')) {
                if ($query->whereNotIn('id', $owned['ids'][$table] ?? [])->exists()) throw new RuntimeException('Unowned dependent records in '.$table.'; run-specific operation refused.');
            } else {
                $rows = $query->get()->map(fn ($row) => json_encode($row))->sort()->values()->all();
                if ($rows !== ($owned['pivots'][$table] ?? [])) throw new RuntimeException('Unowned pivot dependency detected; cleanup refused.');
            }
        }
    }

    /** Explicit graph allowlist; unknown/cross-run dependents block deletion. */
    private function ownership(array $p): array
    {
        $ids = ['users' => $p['ids']['users'], 'lab_sessions' => array_values($p['ids']['classes']),
            'learning_topics' => $p['ids']['topics'] ?? [$p['ids']['topic']], 'learning_resources' => $p['ids']['resources'],
            'quizzes' => $this->quizIds($p), 'research_experiments' => [$p['ids']['experiment']]];
        foreach ([['questions', 'quiz_id', 'quizzes'], ['options', 'question_id', 'questions'],
            ['quiz_attempts', 'quiz_id', 'quizzes'], ['quiz_topic_results', 'quiz_attempt_id', 'quiz_attempts'], ['quiz_attempt_details', 'quiz_attempt_id', 'quiz_attempts'],
            ['research_groups', 'research_experiment_id', 'research_experiments'], ['research_assessments', 'research_experiment_id', 'research_experiments'],
            ['research_participants', 'research_group_id', 'research_groups'], ['learning_recommendations', 'research_experiment_id', 'research_experiments'],
            ['recommendation_engagements', 'learning_recommendation_id', 'learning_recommendations'], ['activity_logs', 'user_id', 'users']] as [$table, $key, $parent]) {
            if (! Schema::hasTable($table)) continue;
            $ids[$table] = DB::table($table)->whereIn($key, $ids[$parent])->pluck('id')->all();
        }
        $pivots = [];
        foreach (['class_student', 'learning_resource_topic'] as $table) {
            $keys = DB::select('PRAGMA foreign_key_list("'.$table.'")');
            $q = DB::table($table)->where(function ($q) use ($keys, $ids) {
                foreach ($keys as $key) if (! empty($ids[$key->table])) $q->orWhereIn($key->from, $ids[$key->table]);
            });
            if (Schema::hasColumn($table, 'id')) $ids[$table] = $q->pluck('id')->all();
            else $pivots[$table] = $q->get()->map(fn ($row) => json_encode($row))->sort()->values()->all();
        }
        return ['ids' => $ids, 'pivots' => $pivots];
    }

    public function cleanup(string $run, bool $dryRun): array
    {
        return DB::transaction(function () use ($run, $dryRun) {
            $row = $this->load($run, true); $p = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR); $this->verifyOwnership($p);
            $summary = ['run_id' => $run, 'data_origin' => 'simulation', 'dry_run' => $dryRun, 'quizzes' => count($this->quizIds($p)), 'synthetic_accounts' => count($p['ids']['users']),
                'attempts' => QuizAttempt::whereIn('quiz_id', $this->quizIds($p))->count()];
            if ($dryRun) return $summary;
            LearningRecommendation::where('research_experiment_id', $p['ids']['experiment'])->delete();
            ResearchExperiment::whereKey($p['ids']['experiment'])->delete();
            QuizAttempt::whereIn('quiz_id', $this->quizIds($p))->delete();
            Quiz::whereIn('id', $this->quizIds($p))->delete();
            LearningResource::whereIn('id', $p['ids']['resources'])->delete();
            LearningTopic::whereIn('id', $p['ids']['topics'] ?? [$p['ids']['topic']])->delete();
            DB::table('activity_logs')->whereIn('id', $p['ownership']['ids']['activity_logs'])->delete();
            DB::table('class_student')->whereIn('lab_session_id', array_values($p['ids']['classes']))->whereIn('user_id', $p['ids']['users'])->delete();
            LabSession::whereIn('id', array_values($p['ids']['classes']))->delete();
            User::whereIn('id', $p['ids']['users'])->delete();
            DB::table(self::TABLE)->where('run_id', $run)->delete();
            return $summary + ['status' => 'cleaned'];
        });
    }
}
