<?php

namespace Tests\Feature;

use App\Models\LabSession;
use App\Models\User;
use App\Services\FrozenResearchAnalyticsService;
use App\Services\LocalRiskPythonRunner;
use App\Services\RiskPredictionService;
use App\Services\StudentRiskFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class LocalResearchMlTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $professor;
    private LabSession $class;
    private array $predictors;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->app->detectEnvironment(fn () => 'local');
        // Local-mode requests keep CSRF protection active, unlike Laravel's testing mode.
        $this->withSession(['_token' => 'local-ml-software-test'])->withHeader('X-CSRF-TOKEN', 'local-ml-software-test');
        config(['research_ml.local_inference' => true]);
        $this->student = User::factory()->create();
        $this->professor = User::factory()->create(['role' => 'professor']);
        $this->class = LabSession::create(['class_code' => 'DEMO-TEST', 'subject_name' => 'Software fixture', 'faculty_id' => $this->professor->id, 'is_active' => true]);
        DB::table('class_student')->insert(['user_id' => $this->student->id, 'lab_session_id' => $this->class->id, 'joined_at' => now()->subDay()]);
        $this->predictors = array_fill_keys(RiskPredictionService::FEATURES, 0);
        foreach (array_diff(RiskPredictionService::FEATURES, RiskPredictionService::COUNT_FEATURES) as $name) {
            $this->predictors[$name] = 0.0;
        }
        $this->predictors['quiz_avg'] = 50.0;
        $this->predictors['quiz_attempt_count'] = 1;
        $this->predictors['task_avg'] = null;
        $features = Mockery::mock(StudentRiskFeatureService::class);
        $features->shouldReceive('build')->andReturn(['additional_features' => ['topic_quiz_performance' => [], 'topic_task_performance' => []]]);
        $features->shouldReceive('modelInput')->andReturn($this->predictors);
        $this->app->instance(StudentRiskFeatureService::class, $features);
    }

    private function own(): string
    {
        return '/local-research-ml/classes/'.$this->class->id.'/my-status';
    }

    private function response(string $label = 'at_risk'): string
    {
        return json_encode(['status' => 'success', 'prediction' => $label, 'model_version' => RiskPredictionService::VERSION,
            'evaluated_at' => now()->toIso8601String(), 'predictors_used' => $this->predictors], JSON_THROW_ON_ERROR);
    }

    public function test_disabled_inference_and_get_requests_never_execute_python(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->actingAs($this->student)->get($this->own())->assertOk()->assertSee('Not Yet Evaluated');
        config(['research_ml.local_inference' => false]);
        $this->post($this->own())->assertOk()->assertSee('Local evaluation is disabled.');
        $this->assertDatabaseCount('student_feature_snapshots', 0);
        $this->assertDatabaseCount('risk_predictions', 0);
    }

    public function test_student_result_is_supportive_and_persists_only_operational_status(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldReceive('run')->once()->withArgs(function ($payload) {
            return array_keys($payload) === ['model_version', 'predictors'] && $payload['predictors'] === $this->predictors;
        })->andReturn($this->response());
        $this->actingAs($this->student)->post($this->own())->assertOk()->assertSee('At-Risk')->assertSee('additional review may be helpful')
            ->assertSee('My Learning Roadmap')->assertSee('Last evaluated:')->assertDontSee('SMOTE')->assertDontSee('ROC-AUC')->assertDontSee('probability');
        $this->assertDatabaseCount('student_feature_snapshots', 0);
        $this->assertDatabaseCount('risk_predictions', 0);
        $this->assertDatabaseCount('student_risk_predictions', 1);
        $this->get($this->own())->assertOk()->assertSee('At-Risk')->assertSee('Re-evaluate');
    }

    public function test_not_at_risk_and_insufficient_states(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldReceive('run')->twice()->andReturn($this->response('not_at_risk'),
            json_encode(['status' => 'insufficient_data', 'model_version' => RiskPredictionService::VERSION, 'message' => 'No evidence']));
        $this->actingAs($this->student)->post($this->own())->assertOk()->assertSee('Not At-Risk');
        $this->post($this->own())->assertOk()->assertSee('Insufficient Data');
    }

    public function test_malformed_response_unavailable_files_and_timeout_are_safely_handled(): void
    {
        $service = app(RiskPredictionService::class);
        $indicators = ['predictors' => $this->predictors];
        foreach (['not JSON', '{}', str_replace(RiskPredictionService::VERSION, 'other-version', $this->response()),
            str_replace('"success"', '"bad-status"', $this->response()),
            substr($this->response(), 0, -1).',"probability":0.99}'] as $raw) {
            $runner = Mockery::mock(LocalRiskPythonRunner::class);
            $runner->shouldReceive('run')->once()->andReturn($raw);
            $service = new RiskPredictionService(app(StudentRiskFeatureService::class), $runner);
            $result = $service->evaluate($indicators);
            $this->assertSame('unavailable', $result['status']);
            $this->assertStringNotContainsString('Traceback', $result['message']);
        }
        foreach (['Python missing', 'model missing', 'process timeout'] as $error) {
            $runner = Mockery::mock(LocalRiskPythonRunner::class);
            $runner->shouldReceive('run')->once()->andThrow(new \RuntimeException($error));
            $this->assertSame('unavailable', (new RiskPredictionService(app(StudentRiskFeatureService::class), $runner))->evaluate($indicators)['status']);
        }
        config(['research_ml.model_version' => 'wrong']);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->assertSame('unavailable', app(RiskPredictionService::class)->evaluate($indicators)['status']);
    }

    public function test_student_cannot_access_other_students_or_staff_analytics(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $other = User::factory()->create();
        $otherClass = LabSession::create(['class_code' => 'OTHER', 'subject_name' => 'Other', 'faculty_id' => $this->professor->id, 'is_active' => true]);
        $this->actingAs($this->student)->get('/local-research-ml/classes/'.$this->class->id.'/students/'.$other->id)->assertForbidden();
        $this->post('/local-research-ml/classes/'.$this->class->id.'/students/'.$other->id)->assertForbidden();
        $this->get('/local-research-ml/classes/'.$otherClass->id.'/my-status')->assertNotFound();
        $this->get('/local-research-ml/analytics')->assertForbidden();
        $this->get('/local-research-ml/classes/'.$this->class->id)->assertForbidden();
    }

    public function test_professor_class_boundaries_and_admin_system_monitoring(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $otherProf = User::factory()->create(['role' => 'professor']);
        $outsider = User::factory()->create();
        $path = '/local-research-ml/classes/'.$this->class->id;
        $this->actingAs($otherProf)->get($path)->assertForbidden();
        $this->post($path.'/students/'.$this->student->id)->assertForbidden();
        $this->actingAs($this->professor)->get($path)->assertOk()->assertSee('Academic Risk Monitoring')->assertDontSee('Weak Topic(s)')->assertSee('View Indicators')->assertDontSee('Quiz Average');
        $this->get($path.'/students/'.$outsider->id)->assertNotFound();
        $this->get($path.'/students/'.$this->student->id)->assertOk()->assertSee('Student Learning Indicators')->assertSee('Existing review topics');
        $this->get('/local-research-ml/analytics')->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get($path)->assertOk();
        $this->get('/local-research-ml')->assertOk()->assertSee('DEMO-TEST');
    }

    public function test_admin_analytics_are_frozen_and_do_not_call_python_or_features(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $admin = User::factory()->create(['role' => 'admin']);
        $before = app(FrozenResearchAnalyticsService::class)->report();
        $this->assertSame(RiskPredictionService::FEATURES, $before['predictors']);
        User::factory()->count(3)->create();
        $this->assertSame($before, app(FrozenResearchAnalyticsService::class)->report());
        $this->assertSame(['rows' => 108, 'at_risk' => 37, 'not_at_risk' => 71, 'train' => 86, 'test' => 22], $before['cohort']);
        $this->actingAs($admin)->get('/local-research-ml/analytics')->assertOk()->assertSee('ML Analytics')->assertSee('72.73%')
            ->assertSee('TN = 12')->assertSee('TP = 4')->assertSee('Recorded research evaluation results')->assertSee('later nonparticipation');
    }

    public function test_remote_and_production_environment_are_blocked_even_when_enabled(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->actingAs($this->student)->withServerVariables(['REMOTE_ADDR' => '203.0.113.2'])->get($this->own())->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->get($this->own())->assertNotFound();
        $this->assertSame('disabled', app(RiskPredictionService::class)->evaluate(['predictors' => $this->predictors])['status']);
    }

    public function test_actual_local_python_process_returns_json_without_database_or_model_fit(): void
    {
        $response = (new LocalRiskPythonRunner)->run(['model_version' => RiskPredictionService::VERSION,
            'predictors' => array_fill_keys(RiskPredictionService::FEATURES, null)]);
        $this->assertSame('insufficient_data', json_decode($response, true, flags: JSON_THROW_ON_ERROR)['status']);
        config(['research_ml.python' => 'missing-python-for-test']);
        $this->expectException(\RuntimeException::class);
        (new LocalRiskPythonRunner)->run(['model_version' => RiskPredictionService::VERSION, 'predictors' => $this->predictors]);
    }

    public function test_projection_reuses_v5_builder_and_passes_only_the_frozen_ten_inputs(): void
    {
        $built = ['additional_features' => ['topic_quiz_performance' => [], 'topic_task_performance' => []]];
        $features = Mockery::mock(StudentRiskFeatureService::class);
        $features->shouldReceive('build')->once()->withArgs(fn ($id, $class, $cutoff) => $id === $this->student->id && $class === $this->class->id && $cutoff instanceof \Carbon\CarbonInterface)->andReturn($built);
        $features->shouldReceive('modelInput')->once()->with($built)->andReturn([...$this->predictors, 'attendance_rate' => 100, 'activity_duration_seconds' => 999, 'topic_quiz_performance_json' => '{}']);
        $features->shouldNotReceive('snapshot');
        $service = new RiskPredictionService($features, Mockery::mock(LocalRiskPythonRunner::class));
        $result = $service->indicators($this->student->id, $this->class->id);
        $this->assertSame($this->predictors, $result['predictors']);
        $this->assertNotEmpty($result['cutoff']);
    }

    public function test_authorized_professor_evaluation_and_csrf_protection(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldReceive('run')->once()->andReturn($this->response('not_at_risk'));
        $path = '/local-research-ml/classes/'.$this->class->id.'/students/'.$this->student->id;
        $this->actingAs($this->professor)->post($path)->assertOk()->assertSee('Not At-Risk')->assertSee('Student Learning Indicators');
        $this->withHeader('X-CSRF-TOKEN', 'invalid')->post($path)->assertStatus(419);
    }

    public function test_missing_recorded_results_render_safe_admin_error(): void
    {
        $this->mock(FrozenResearchAnalyticsService::class)->shouldReceive('report')->once()->andThrow(new \RuntimeException('PRIVATE PATH AND STACK'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/local-research-ml/analytics')
            ->assertStatus(503)->assertSee('Verified recorded research artifacts are unavailable')->assertDontSee('PRIVATE PATH AND STACK');
    }

    public function test_mysql_numeric_strings_are_normalized_in_projection_and_payload(): void
    {
        $raw = array_map(fn ($value) => $value === null ? null : (string) $value, $this->predictors);
        $raw['quiz_avg'] = '50.00';
        $features = Mockery::mock(StudentRiskFeatureService::class);
        $features->shouldReceive('build')->once()->andReturn(['additional_features' => []]);
        $features->shouldReceive('modelInput')->once()->andReturn($raw);
        $features->shouldNotReceive('snapshot');
        $runner = Mockery::mock(LocalRiskPythonRunner::class);
        $runner->shouldReceive('run')->once()->withArgs(function ($payload) {
            $this->assertSame(['model_version', 'predictors'], array_keys($payload));
            $this->assertSame($this->predictors, $payload['predictors']);
            foreach ($payload['predictors'] as $name => $value) {
                if ($value === null) {
                    continue;
                }
                $this->assertSame(in_array($name, RiskPredictionService::COUNT_FEATURES) ? 'integer' : 'double', gettype($value));
            }
            $json = json_encode($payload, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
            $this->assertStringContainsString('"quiz_avg":50.0', $json);
            $this->assertStringContainsString('"task_avg":null', $json);
            $this->assertStringContainsString('"quiz_attempt_count":1', $json);
            return true;
        })->andReturn($this->response());
        $service = new RiskPredictionService($features, $runner);
        $this->assertSame($this->predictors, $service->indicators($this->student->id, $this->class->id)['predictors']);
        $this->assertSame('success', $service->evaluate(['predictors' => $raw])['status']);
    }

    public function test_fractional_counts_and_invalid_values_are_not_silently_coerced(): void
    {
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        foreach (['1.5', true, 'not-a-number'] as $bad) {
            $values = $this->predictors;
            $values['quiz_attempt_count'] = $bad;
            $this->assertSame('unavailable', app(RiskPredictionService::class)->evaluate(['predictors' => $values])['status']);
        }
    }

    public function test_absolute_and_relative_paths_both_deliver_json_via_stdin(): void
    {
        $python = PHP_OS_FAMILY === 'Windows' ? 'ml/.venv/Scripts/python.exe' : 'ml/.venv/bin/python';
        $model = 'ml/results/oop-temporal-final-candidate-v1/final-model.joblib';
        foreach ([false, true] as $absolute) {
            config(['research_ml.python' => $absolute ? base_path($python) : $python,
                'research_ml.model_path' => $absolute ? base_path($model) : $model]);
            $response = (new LocalRiskPythonRunner)->run(['model_version' => RiskPredictionService::VERSION,
                'predictors' => array_fill_keys(RiskPredictionService::FEATURES, null)]);
            $this->assertSame('insufficient_data', json_decode($response, true, flags: JSON_THROW_ON_ERROR)['status']);
        }
    }

    public function test_failed_process_diagnostics_redact_predictors_and_keep_exit_code_and_paths(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        $values = $this->predictors;
        $values['quiz_avg'] = 'PRIVATE-IDENTIFIER-MARKER';
        try {
            (new LocalRiskPythonRunner)->run(['model_version' => RiskPredictionService::VERSION, 'predictors' => $values]);
            $this->fail('Strict Python validator must reject the fixture string.');
        } catch (\Symfony\Component\Process\Exception\ProcessFailedException $exception) {
            $this->assertSame(2, $exception->getProcess()->getExitCode());
            $this->assertSame('invalid_predictors', json_decode($exception->getProcess()->getOutput(), true)['code']);
        }
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->with('Local ML Python process failed', Mockery::on(function ($context) {
            $this->assertSame(2, $context['exit_code']);
            $this->assertSame('invalid_predictors', $context['stdout']['code']);
            $this->assertSame('', $context['stderr']);
            $this->assertSame(realpath(base_path()), $context['working_directory']);
            $this->assertFileExists($context['python_executable']);
            $this->assertSame(realpath(base_path('ml/results/oop-temporal-final-candidate-v1/final-model.joblib')), $context['model_path']);
            $this->assertStringNotContainsString('PRIVATE-IDENTIFIER-MARKER', json_encode($context));
            $this->assertArrayNotHasKey('predictors_used', $context['stdout']);
            return true;
        }));
        $method = new \ReflectionMethod(LocalRiskPythonRunner::class, 'safeStderr');
        $redacted = $method->invoke(new LocalRiskPythonRunner, 'ValueError: PRIVATE-IDENTIFIER-MARKER');
        $this->assertStringContainsString('ValueError', $redacted);
        $this->assertStringNotContainsString('PRIVATE-IDENTIFIER-MARKER', $redacted);
    }

    public function test_real_laravel_process_successfully_predicts_with_numeric_string_fixture(): void
    {
        $values = array_map(fn ($value) => $value === null ? null : (string) $value, $this->predictors);
        $service = new RiskPredictionService(app(StudentRiskFeatureService::class), new LocalRiskPythonRunner);
        $result = $service->evaluate(['predictors' => $values]);
        $this->assertSame('success', $result['status']);
        $this->assertContains($result['prediction'], ['at_risk', 'not_at_risk']);
        $this->assertDatabaseCount('risk_predictions', 0);
    }

    public function test_windows_web_server_environment_keeps_system_root_for_model_loading(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Windows-specific process environment regression.');
        }
        $server = $_SERVER;
        $environment = $_ENV;
        try {
            // Reproduce artisan serve's web context: getenv has OS variables but
            // $_SERVER lacks them. Symfony retains the intersection, dropping
            // SystemRoot unless the runner explicitly passes it to the child.
            $_SERVER = ['PATH' => getenv('PATH')];
            $_ENV = [];
            $service = new RiskPredictionService(app(StudentRiskFeatureService::class), new LocalRiskPythonRunner);
            $result = $service->evaluate(['predictors' => $this->predictors]);
            $this->assertSame('success', $result['status']);
            $this->assertContains($result['prediction'], ['at_risk', 'not_at_risk']);
        } finally {
            $_SERVER = $server;
            $_ENV = $environment;
        }
    }
}
