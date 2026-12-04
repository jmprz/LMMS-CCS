<?php

namespace Tests\Feature;

use App\Models\LabSession;
use App\Models\StudentRiskPrediction;
use App\Models\User;
use App\Services\FrozenResearchAnalyticsService;
use App\Services\LocalRiskMonitoringService;
use App\Services\LocalRiskPythonRunner;
use App\Services\RiskPredictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class LocalRiskPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private User $professor;
    private User $student;
    private LabSession $class;
    private $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->app->detectEnvironment(fn () => 'local');
        $this->withSession(['_token' => 'local-storage-test'])->withHeader('X-CSRF-TOKEN', 'local-storage-test');
        config(['research_ml.local_inference' => true]);
        $this->professor = User::factory()->create(['role' => 'professor']);
        $this->class = LabSession::create(['class_code' => 'PERSIST-TEST', 'subject_name' => 'Software fixture', 'faculty_id' => $this->professor->id, 'is_active' => true]);
        $this->student = $this->enroll();
        $this->engine = Mockery::mock(RiskPredictionService::class);
        $this->engine->shouldReceive('enabled')->andReturn(true)->byDefault();
        $this->engine->shouldReceive('indicators')->andReturn(['predictors' => array_fill_keys(RiskPredictionService::FEATURES, null), 'topics' => [], 'task_topics' => []])->byDefault();
        $this->app->instance(RiskPredictionService::class, $this->engine);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
    }

    private function enroll(?LabSession $class = null, ?string $joined = null): User
    {
        $student = User::factory()->create();
        DB::table('class_student')->insert(['user_id' => $student->id, 'lab_session_id' => ($class ?? $this->class)->id, 'joined_at' => $joined ?? now()->subDay()]);
        return $student;
    }

    private function path(): string
    {
        return '/local-research-ml/classes/'.$this->class->id;
    }

    private function success(string $label = 'at_risk'): array
    {
        return ['status' => 'success', 'prediction' => $label, 'evaluated_at' => now()->format('Y-m-d H:i:s')];
    }

    private function saved(string $status = 'at_risk', ?string $version = null): StudentRiskPrediction
    {
        return StudentRiskPrediction::create(['user_id' => $this->student->id, 'lab_session_id' => $this->class->id,
            'risk_status' => $status, 'model_version' => $version ?? RiskPredictionService::VERSION,
            'evaluated_at' => now()->subDay(), 'evaluation_source' => 'manual']);
    }

    public function test_manual_evaluation_persists_and_is_shared_after_reload(): void
    {
        $this->engine->shouldReceive('evaluate')->once()->andReturn($this->success());
        $this->actingAs($this->professor)->post($this->path().'/students/'.$this->student->id)->assertOk()->assertSee('At-Risk');
        $this->assertDatabaseHas('student_risk_predictions', ['user_id' => $this->student->id, 'lab_session_id' => $this->class->id,
            'risk_status' => 'at_risk', 'model_version' => RiskPredictionService::VERSION, 'evaluation_source' => 'manual']);
        $this->get($this->path())->assertOk()->assertSee('At-Risk')->assertSee('Re-evaluate');
        $this->actingAs($this->student)->get($this->path().'/my-status')->assertOk()->assertSee('At-Risk')->assertSee('additional review may be helpful');
        $this->assertDatabaseCount('risk_predictions', 0);
        $this->assertDatabaseCount('student_feature_snapshots', 0);
    }

    public function test_insufficient_data_is_persisted_and_distinguished_from_never_evaluated(): void
    {
        $this->actingAs($this->student)->get($this->path().'/my-status')->assertOk()->assertSee('Not Yet Evaluated');
        $this->engine->shouldReceive('evaluate')->once()->andReturn(['status' => 'insufficient_data']);
        $this->post($this->path().'/my-status')->assertOk()->assertSee('Insufficient Data')->assertSee('More learning activity or assessment evidence is needed');
        $this->assertDatabaseHas('student_risk_predictions', ['risk_status' => 'insufficient_data']);
        $this->get($this->path().'/my-status')->assertOk()->assertSee('Insufficient Data')->assertDontSee('Not Yet Evaluated');
        $this->assertNotNull(StudentRiskPrediction::first()->evaluated_at);
    }

    public function test_re_evaluation_updates_one_current_row_and_failure_retains_it(): void
    {
        $row = $this->saved();
        $this->engine->shouldReceive('evaluate')->twice()->andReturn($this->success('not_at_risk'), ['status' => 'unavailable']);
        $this->actingAs($this->professor)->post($this->path().'/students/'.$this->student->id)->assertOk()->assertSee('Not At-Risk');
        $this->assertDatabaseCount('student_risk_predictions', 1);
        $this->assertSame($row->id, StudentRiskPrediction::first()->id);
        $time = $row->fresh()->evaluated_at->toDateTimeString();
        $this->post($this->path().'/students/'.$this->student->id)->assertOk()->assertSee('Not At-Risk')->assertSee('previous saved result has been retained');
        $this->assertSame($time, $row->fresh()->evaluated_at->toDateTimeString());
        $this->assertSame('not_at_risk', $row->fresh()->risk_status);
    }

    public function test_failed_or_disabled_first_evaluation_creates_no_row(): void
    {
        $this->engine->shouldReceive('evaluate')->once()->andReturn(['status' => 'unavailable']);
        $this->actingAs($this->professor)->post($this->path().'/students/'.$this->student->id)->assertOk();
        $this->assertDatabaseCount('student_risk_predictions', 0);
        $this->engine->shouldReceive('enabled')->andReturn(false);
        $this->post($this->path().'/students/'.$this->student->id)->assertOk()->assertSee('Local evaluation is disabled');
        $this->assertDatabaseCount('student_risk_predictions', 0);
    }

    public function test_bulk_processes_whole_roster_beyond_pagination_and_continues_after_failure(): void
    {
        for ($i = 0; $i < 11; $i++) $this->enroll();
        $this->enroll(null, now()->addDay()->toDateTimeString());
        $otherClass = LabSession::create(['class_code' => 'OUTSIDE-TEST', 'subject_name' => 'Outside', 'faculty_id' => $this->professor->id, 'is_active' => true]);
        $this->enroll($otherClass);
        $this->engine->shouldReceive('indicators')->once()->ordered()->andThrow(new \RuntimeException('Fixture failure'));
        $this->engine->shouldReceive('indicators')->times(11)->ordered()->andReturn(['predictors' => []]);
        $responses = [$this->success(), ['status' => 'insufficient_data'], ...array_fill(0, 9, $this->success('not_at_risk'))];
        $this->engine->shouldReceive('evaluate')->times(11)->andReturn(...$responses);
        $previous = $this->saved();
        $this->actingAs($this->professor)->post($this->path().'/evaluate-all')->assertRedirect($this->path())
            ->assertSessionHas('risk_bulk_summary', fn ($s) => $s['attempted'] === 12 && $s['evaluated'] === 11 && $s['failed'] === 1
                && $s['at_risk'] === 1 && $s['insufficient_data'] === 1 && $s['not_at_risk'] === 9);
        $this->assertDatabaseCount('student_risk_predictions', 12); // 11 new successes + retained previous row.
        $this->assertSame('manual', $previous->fresh()->evaluation_source);
        $this->assertSame(11, StudentRiskPrediction::where('evaluation_source', 'bulk')->count());
        $this->get($this->path())->assertOk()->assertSee('Some students could not be evaluated')->assertSee('Evaluation complete');
    }

    public function test_bulk_and_reads_enforce_professor_student_and_admin_boundaries(): void
    {
        $this->saved();
        $this->actingAs(User::factory()->create(['role' => 'professor']))->post($this->path().'/evaluate-all')->assertForbidden();
        $this->actingAs($this->student)->post($this->path().'/evaluate-all')->assertForbidden();
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get($this->path().'/my-status')->assertNotFound();
        $this->actingAs($this->student)->get($this->path().'/students/'.$outsider->id)->assertForbidden();
        $this->engine->shouldReceive('evaluate')->once()->andReturn($this->success('not_at_risk'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post($this->path().'/evaluate-all')->assertRedirect($this->path());
        $this->assertSame('not_at_risk', StudentRiskPrediction::first()->risk_status);
    }

    public function test_current_model_version_is_isolated(): void
    {
        $this->saved('at_risk', 'old-model');
        $monitoring = app(LocalRiskMonitoringService::class);
        $this->assertSame('not_evaluated', $monitoring->saved($this->student->id, $this->class->id)['status']);
        $this->saved('not_at_risk');
        $this->assertSame('not_at_risk', $monitoring->saved($this->student->id, $this->class->id)['prediction']);
        config(['research_ml.model_version' => 'old-model']);
        $this->assertSame('at_risk', $monitoring->saved($this->student->id, $this->class->id)['prediction']);
    }

    public function test_dashboard_uses_selected_own_class_saved_status_without_evaluation(): void
    {
        $this->saved('insufficient_data');
        $this->engine->shouldNotReceive('evaluate');
        $this->actingAs($this->student)->get('/student/dashboard?risk_class='.$this->class->id)->assertOk()
            ->assertSee('Insufficient Data')->assertSee('Last evaluated:')->assertSee('My Learning Roadmap')->assertDontSee('SMOTE');
        $foreign = LabSession::create(['class_code' => 'FOREIGN-TEST', 'subject_name' => 'Foreign', 'faculty_id' => $this->professor->id, 'is_active' => true]);
        $this->get('/student/dashboard?risk_class='.$foreign->id)->assertNotFound();
    }

    public function test_monitoring_writes_do_not_change_frozen_analytics(): void
    {
        $before = app(FrozenResearchAnalyticsService::class)->report();
        $this->saved();
        $this->engine->shouldReceive('evaluate')->once()->andReturn($this->success('not_at_risk'));
        app(LocalRiskMonitoringService::class)->evaluateClass($this->professor, $this->class);
        $this->assertSame($before, app(FrozenResearchAnalyticsService::class)->report());
        $this->assertSame(108, $before['cohort']['rows']);
        $this->assertSame(37, $before['cohort']['at_risk']);
    }
}
