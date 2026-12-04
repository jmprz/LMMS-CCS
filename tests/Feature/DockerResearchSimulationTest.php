<?php

namespace Tests\Feature;

use App\Models\{LabSession, LearningRecommendation, Material, Quiz, QuizAttempt, User};
use App\Services\{DockerExamImporter, DockerExperimentSimulation, LocalRiskPythonRunner, SimulationDatabaseGuard};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class DockerResearchSimulationTest extends TestCase
{
    use RefreshDatabase;
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['research_simulation.enabled' => true]);
        $this->travelTo(now()->setDate(2026, 11, 19)->setTime(10, 0));
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $path) if (is_file($path)) unlink($path);
        parent::tearDown();
    }

    private function fixture(?string $text = null): string
    {
        if ($text === null) {
            $text = '';
            for ($i = 1; $i <= 50; $i++) $text .= "$i. Fixture — question $i?\r\n\r\nA. Choice A $i\r\nB. Choice B $i\r\nC. Choice C $i\r\nD. Choice D $i\r\n\r\n";
            $text .= "| No. | Answer | No. | Answer |\r\n| --- | --- | --- | --- |\r\n";
            for ($i = 1; $i <= 25; $i++) $text .= '| '.$i.' | '.['A', 'B', 'C', 'D'][($i - 1) % 4].' | '.($i + 25).' | '.['A', 'B', 'C', 'D'][($i + 24) % 4]." |\r\n";
        }
        $path = tempnam(sys_get_temp_dir(), 'lmms-docker-test-');
        file_put_contents($path, $text); $this->files[] = $path; return $path;
    }

    private function configInput(): array
    {
        return json_decode(file_get_contents(base_path('docs/simulation/docker-example.json')), true, 32, JSON_THROW_ON_ERROR);
    }

    private function setupRun(string $run = 'test-docker', int $points = 1): array
    {
        $service = app(DockerExperimentSimulation::class);
        if (! Schema::hasTable(DockerExperimentSimulation::TABLE)) $service->initialize(false);
        return $service->setup($run, app(DockerExamImporter::class)->parse($this->fixture(), $points), $this->configInput(), false);
    }

    public function test_parser_preserves_utf8_crlf_choices_key_pairs_and_configured_points_without_database_queries(): void
    {
        DB::enableQueryLog(); DB::flushQueryLog();
        $exam = app(DockerExamImporter::class)->parse($this->fixture(), 2);
        $this->assertSame([], DB::getQueryLog()); DB::disableQueryLog();
        $this->assertSame([50, 200, 50, 100], [$exam['question_count'], $exam['choice_count'], $exam['correct_count'], $exam['total_points']]);
        $this->assertSame('Fixture — question 1?', $exam['questions'][0]['text']);
        $this->assertSame('Choice B 50', $exam['questions'][49]['options']['B']);
        $this->assertSame('B', $exam['questions'][49]['answer']);
        $this->artisan('research:docker-simulation', ['action' => 'validate', '--file' => $this->fixture(), '--dry-run' => true])->expectsOutputToContain('"question_count": 50')->assertSuccessful();
    }

    public function test_invalid_missing_duplicate_keys_choices_utf8_and_points_fail_closed(): void
    {
        $valid = file_get_contents($this->fixture());
        foreach ([str_replace('D. Choice D 1', 'DUP. Choice D 1', $valid), str_replace('| 1 | A | 26 | B |', '| 1 | E | 26 | B |', $valid),
            $valid."| 1 | A |\r\n", str_replace('50. Fixture', '49. Fixture', $valid), "\xff".$valid] as $bad) {
            try { app(DockerExamImporter::class)->parse($this->fixture($bad)); $this->fail('Invalid source accepted'); }
            catch (\InvalidArgumentException $e) { $this->assertNotEmpty($e->getMessage()); }
        }
        $this->expectException(\InvalidArgumentException::class);
        app(DockerExamImporter::class)->parse($this->fixture(), 0);
    }

    public function test_original_docker_source_when_present_has_exact_50_200_50_and_stays_unchanged(): void
    {
        $path = storage_path('app/research/sysadm-docker/System-Ad-test.txt');
        if (! is_file($path)) $this->markTestSkipped('Private original examination not supplied in this checkout.');
        $before = hash_file('sha256', $path); $exam = app(DockerExamImporter::class)->parse($path);
        $raw = file_get_contents($path);
        preg_match_all('/^\s*(\d+)\. (.+)$/m', $raw, $questions, PREG_SET_ORDER);
        $this->assertCount(50, $questions);
        foreach ($questions as $i => $row) $this->assertSame(rtrim($row[2], "\r"), $exam['questions'][$i]['text']);
        preg_match_all('/^([A-D])\. (.+)$/m', $raw, $options, PREG_SET_ORDER);
        $this->assertCount(200, $options);
        foreach ($options as $i => $row) $this->assertSame(rtrim($row[2], "\r"), $exam['questions'][intdiv($i, 4)]['options'][$row[1]]);
        preg_match_all('/\|\s*(\d+)\s*\|\s*([A-D])\s*(?=\|)/', $raw, $keys, PREG_SET_ORDER);
        $this->assertCount(50, $keys);
        foreach ($keys as $row) $this->assertSame($row[2], $exam['questions'][(int) $row[1] - 1]['answer']);
        $service = app(DockerExperimentSimulation::class); $service->initialize(false);
        $service->setup('real-source-check', $exam, $this->configInput(), false);
        foreach (Quiz::all() as $quiz) app(DockerExamImporter::class)->verify($quiz, $exam);
        $report = $service->simulate('real-source-check', false);
        $this->assertSame(10, $report['matched_pairs']);
        $this->assertSame(2, $report['summary']['experimental']['recommendation_count']);
        $this->assertSame(0, $report['summary']['control']['recommendation_count']);
        $this->assertSame($before, hash_file('sha256', $path));
    }

    public function test_guard_rejects_production_network_research_url_aliases_and_disabled_mode_before_connecting(): void
    {
        $base = config('database.connections.sqlite');
        foreach ([['environment' => 'production'], ['enabled' => false], ['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'lmms_ccs_db_prod_1018'],
            ['driver' => 'mysql', 'host' => 'example.invalid', 'database' => 'lmms_ccs_synthetic'], ['database' => storage_path('app/real.sqlite')],
            ['url' => 'sqlite:///other.sqlite'], ['read' => ['database' => ':memory:']]] as $scenario) {
            config(['research_simulation.enabled' => $scenario['enabled'] ?? true, 'database.connections.sqlite' => array_merge($base, array_diff_key($scenario, ['environment' => true, 'enabled' => true]))]);
            $this->app->detectEnvironment(fn () => $scenario['environment'] ?? 'testing');
            DB::enableQueryLog(); DB::flushQueryLog();
            try { app(SimulationDatabaseGuard::class)->check(); $this->fail('Unsafe target accepted'); }
            catch (\RuntimeException $e) { $this->assertSame([], DB::getQueryLog()); }
            finally { DB::disableQueryLog(); }
        }
        config(['database.connections.sqlite' => $base]);
    }

    public function test_init_and_setup_dry_runs_are_read_only_and_four_draft_assessments_are_identical(): void
    {
        $service = app(DockerExperimentSimulation::class);
        $service->initialize(true); $this->assertFalse(Schema::hasTable(DockerExperimentSimulation::TABLE));
        $service->initialize(false);
        $exam = app(DockerExamImporter::class)->parse($this->fixture());
        $service->setup('test-docker', $exam, $this->configInput(), true);
        $this->assertDatabaseCount('quizzes', 0); $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount(DockerExperimentSimulation::TABLE, 1);
        $service->setup('test-docker', $exam, $this->configInput(), false);
        $this->assertDatabaseCount('quizzes', 4); $this->assertDatabaseCount('questions', 200); $this->assertDatabaseCount('options', 800);
        $this->assertSame(200, DB::table('options')->where('is_correct', true)->count());
        $this->assertDatabaseCount('research_assessments', 4); $this->assertDatabaseCount('research_participants', 10);
        $this->assertSame('draft', DB::table('research_experiments')->value('status'));
        foreach (Quiz::all() as $quiz) { $serviceExam = app(DockerExamImporter::class); $serviceExam->verify($quiz, $exam); $this->assertTrue(now()->lt($quiz->published_at)); }
        try { $service->setup('test-docker', $exam, $this->configInput(), false); $this->fail('Duplicate run accepted'); }
        catch (\RuntimeException $e) { $this->assertDatabaseCount('quizzes', 4); }
    }

    public function test_import_and_experiment_creation_roll_back_together_on_invalid_content(): void
    {
        $service = app(DockerExperimentSimulation::class); $service->initialize(false);
        $exam = app(DockerExamImporter::class)->parse($this->fixture());
        $exam['questions'][49]['text'] = null;
        try { $service->setup('broken-import', $exam, $this->configInput(), false); $this->fail('Invalid import accepted'); }
        catch (\Throwable $e) { $this->assertDatabaseCount('users', 0); $this->assertDatabaseCount('quizzes', 0); $this->assertDatabaseCount(DockerExperimentSimulation::TABLE, 1); }
    }

    public function test_deterministic_real_scoring_threshold_group_roadmap_engagement_posttests_and_analytics(): void
    {
        $this->setupRun(); $service = app(DockerExperimentSimulation::class); $clock = now()->toIso8601String();
        $this->assertSame(20, $service->simulate('test-docker', true)['student_attempts']);
        $this->assertDatabaseCount('quiz_attempts', 0);
        $report = $service->simulate('test-docker', false);
        $this->assertSame($clock, now()->toIso8601String());
        $this->assertSame(10, $report['matched_pairs']); $this->assertDatabaseCount('quiz_attempts', 20);
        $this->assertSame(20, QuizAttempt::where('is_simulated', true)->count());
        $this->assertDatabaseCount('quiz_attempt_details', 1000); $this->assertDatabaseCount('learning_recommendations', 2);
        $this->assertDatabaseCount('recommendation_engagements', 2);
        $this->assertSame(2, DB::table('recommendation_engagements')->whereNotNull('closed_at')->where('duration_seconds', 30)->count());
        foreach ($report['cases'] as $case) {
            $this->assertSame((float) $case['pre_correct'], $case['pre_points']);
            $this->assertSame($case['group'] === 'experimental' && $case['pre_correct'] < 35, $case['recommendation_eligible']);
            $this->assertTrue($case['roadmap_checked']);
        }
        $this->assertSame(5, $report['summary']['control']['matched_pairs']);
        $this->assertSame(0, $report['summary']['control']['recommendation_count']);
        $this->assertDatabaseCount('subject_grades', 0); $this->assertDatabaseCount('risk_predictions', 0); $this->assertDatabaseCount('student_feature_snapshots', 0);
        $before = DB::table(DockerExperimentSimulation::TABLE)->get()->toJson();
        $this->assertSame($report, $service->results('test-docker'));
        $this->assertSame($before, DB::table(DockerExperimentSimulation::TABLE)->get()->toJson());
        try { $service->simulate('test-docker', false); $this->fail('Simulation repeated'); }
        catch (\RuntimeException $e) { $this->assertDatabaseCount('quiz_attempts', 20); }
    }

    public function test_configurable_points_and_threshold_do_not_change_global_recommendation_or_target_settings(): void
    {
        $service = app(DockerExperimentSimulation::class); $service->initialize(false);
        $cfg = $this->configInput(); $cfg['recommendation_threshold'] = 72;
        $service->setup('points-test', app(DockerExamImporter::class)->parse($this->fixture(), 2), $cfg, false);
        $report = $service->simulate('points-test', false);
        $case = collect($report['cases'])->firstWhere('case', 'experimental-35');
        $this->assertSame(70.0, $case['pre_points']); $this->assertSame(100.0, $case['total_points']);
        $this->assertTrue($case['recommendation_eligible']);
        $this->assertSame(3, $report['summary']['experimental']['recommendation_count']);
    }

    public function test_cleanup_dry_run_and_commit_preserve_other_runs_and_reject_unowned_dependents(): void
    {
        $this->setupRun('first-run'); $this->setupRun('other-run');
        $service = app(DockerExperimentSimulation::class); $service->simulate('first-run', false);
        $dry = $service->cleanup('first-run', true); $this->assertTrue($dry['dry_run']); $this->assertDatabaseCount('quizzes', 8);
        $class = LabSession::where('class_code', 'SIM-FIRST-RUN-EXP')->firstOrFail();
        $extra = Material::create(['lab_session_id' => $class->id, 'title' => 'Unowned', 'type' => 'pdf', 'content' => 'unowned.pdf']);
        try { $service->cleanup('first-run', false); $this->fail('Unowned dependency was deleted'); }
        catch (\RuntimeException $e) { $this->assertDatabaseCount('quizzes', 8); $this->assertDatabaseHas('materials', ['id' => $extra->id]); }
        $extra->delete();
        $otherBefore = DB::table(DockerExperimentSimulation::TABLE)->where('run_id', 'other-run')->value('payload');
        $this->assertSame('cleaned', $service->cleanup('first-run', false)['status']);
        $this->assertSame($otherBefore, DB::table(DockerExperimentSimulation::TABLE)->where('run_id', 'other-run')->value('payload'));
        $this->assertDatabaseCount('quizzes', 4); $this->assertDatabaseCount('users', 11); $this->assertDatabaseCount('quiz_attempts', 0);
        $this->assertDatabaseCount('learning_recommendations', 0); $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_results_export_is_simulation_labeled_and_does_not_overwrite(): void
    {
        $run = 'export-'.bin2hex(random_bytes(4)); $this->setupRun($run); app(DockerExperimentSimulation::class)->simulate($run, false);
        $dir = storage_path('app/simulation-reports/'.$run);
        try {
            $this->artisan('research:docker-simulation', ['action' => 'results', '--run' => $run, '--export' => true])->assertSuccessful();
            $rows = array_map('str_getcsv', file($dir.'/SIMULATION-matched-prepost.csv'));
            $this->assertCount(11, $rows); $this->assertSame('data_origin', $rows[0][0]);
            foreach (array_slice($rows, 1) as $row) $this->assertSame('simulation', $row[0]);
            $this->assertNotContains('academic_risk_status', $rows[0]); $this->assertNotContains('user_id', $rows[0]);
            $before = hash_file('sha256', $dir.'/SIMULATION-matched-prepost.csv');
            $this->artisan('research:docker-simulation', ['action' => 'results', '--run' => $run, '--export' => true])->assertFailed();
            $this->assertSame($before, hash_file('sha256', $dir.'/SIMULATION-matched-prepost.csv'));
        } finally {
            foreach (['SIMULATION-matched-prepost.csv', 'SIMULATION-results.json'] as $name) if (is_file($dir.'/'.$name)) unlink($dir.'/'.$name);
            if (is_dir($dir)) rmdir($dir);
        }
    }

    public function test_existing_research_export_commands_are_blocked_in_simulation_before_execution(): void
    {
        // Laravel disables Symfony console-event rerouting under PHPUnit.
        // Enable the same event path used by real Artisan invocations.
        app(\Illuminate\Contracts\Console\Kernel::class)->rerouteSymfonyCommandEvents();
        $filename = 'SIMULATION-blocked-export-'.bin2hex(random_bytes(4)).'.csv';
        $path = storage_path('app/risk-datasets/'.$filename); $this->files[] = $path;
        DB::enableQueryLog(); DB::flushQueryLog();
        $blocked = false;
        try { \Illuminate\Support\Facades\Artisan::call('risk:export-all-classes', ['--cutoff' => now()->toDateTimeString(), '--output' => $filename]); }
        catch (\RuntimeException $error) { $blocked = str_contains($error->getMessage(), 'blocked in simulation'); }
        $this->assertTrue($blocked); $this->assertSame([], DB::getQueryLog()); $this->assertFileDoesNotExist($path); DB::disableQueryLog();
    }

    public function test_consent_conflict_rolls_back_the_entire_simulation_and_restores_clock(): void
    {
        $this->setupRun(); $service = app(DockerExperimentSimulation::class); $clock = now()->toIso8601String();
        $student = User::where('email', 'sim-test-docker-experimental-25@example.invalid')->sole();
        DB::table('research_participants')->where('user_id', $student->id)->update(['consent_status' => 'withdrawn']);
        $failed = false;
        try { $service->simulate('test-docker', false); }
        catch (\RuntimeException $error) { $failed = true; }
        $this->assertTrue($failed); $this->assertSame($clock, now()->toIso8601String());
        $this->assertDatabaseCount('quiz_attempts', 0); $this->assertDatabaseCount('activity_logs', 0);
        $this->assertDatabaseCount('learning_recommendations', 0);
        $this->assertSame('draft', DB::table('research_experiments')->value('status'));
        $this->assertSame('prepared', DB::table(DockerExperimentSimulation::TABLE)->where('run_id', 'test-docker')->value('state'));
    }

    public function test_question_level_mode_invalid_schedules_resources_and_time_limits_are_not_silently_changed(): void
    {
        $service = app(DockerExperimentSimulation::class); $service->initialize(false);
        $exam = app(DockerExamImporter::class)->parse($this->fixture());
        foreach ([['topic_mode' => 'question-level'], ['time_limit' => 0], ['pretest_opens_at' => now()->subDay()->toIso8601String()],
            ['resources' => [['title' => 'Unapproved', 'url' => 'https://example.invalid/', 'approved_for_simulation' => false]]]] as $override) {
            $failed = false;
            try { $service->setup('invalid-config', $exam, array_merge($this->configInput(), $override), false); }
            catch (\RuntimeException $error) { $failed = true; }
            $this->assertTrue($failed); $this->assertDatabaseCount('quizzes', 0); $this->assertDatabaseCount('users', 0);
        }
    }

    public function test_cleanup_refuses_unmarked_attempts_and_preserves_them(): void
    {
        $this->setupRun(); $quiz = Quiz::first();
        $student = User::where('role', 'student')->first();
        $attempt = QuizAttempt::create(['user_id' => $student->id, 'quiz_id' => $quiz->id, 'score' => 0,
            'total_points' => 50, 'total_questions' => 50, 'is_simulated' => false]);
        $failed = false;
        try { app(DockerExperimentSimulation::class)->cleanup('test-docker', false); }
        catch (\RuntimeException $error) { $failed = true; }
        $this->assertTrue($failed); $this->assertDatabaseHas('quiz_attempts', ['id' => $attempt->id, 'is_simulated' => false]);
        $this->assertDatabaseCount('quizzes', 4);
    }
}
