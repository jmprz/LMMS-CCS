<?php

namespace Tests\Feature;

use App\Models\LabSession;
use App\Models\StudentRiskPrediction;
use App\Models\User;
use App\Services\LocalRiskMonitoringService;
use App\Services\LocalRiskPythonRunner;
use App\Services\OperationalRiskEvidence;
use App\Services\RiskPredictionService;
use App\Services\StudentRiskFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class OperationalRiskEvidenceTest extends TestCase
{
    use RefreshDatabase;

    private function emptyPredictors(): array
    {
        $values = array_fill_keys(RiskPredictionService::FEATURES, 0);
        foreach (['quiz_avg', 'task_avg', 'submission_rate', 'reading_avg_seconds'] as $key) {
            $values[$key] = null;
        }
        return $values;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->app->detectEnvironment(fn () => 'local');
        config(['research_ml.local_inference' => true]);
        $this->withSession(['_token' => 'operational-evidence-test'])->withHeader('X-CSRF-TOKEN', 'operational-evidence-test');
    }

    public function test_empty_and_zero_submission_vectors_abstain_without_python(): void
    {
        $runner = Mockery::mock(LocalRiskPythonRunner::class);
        $runner->shouldNotReceive('run');
        $engine = new RiskPredictionService(app(StudentRiskFeatureService::class), $runner);
        foreach ([null, 0, 0.0, '0.00'] as $rate) {
            $values = $this->emptyPredictors();
            $values['submission_rate'] = $rate;
            $this->assertSame('insufficient_data', $engine->evaluate(['predictors' => $values])['status']);
            $this->assertSame($rate, $values['submission_rate']);
        }
    }

    public function test_zero_scores_and_partial_evidence_reach_python_with_zeros_and_nulls_preserved(): void
    {
        foreach (['quiz_avg' => 0, 'task_avg' => 0, 'reading_avg_seconds' => 0,
            'quiz_attempt_count' => 1, 'submission_rate' => 100, 'late_submission_count' => 1,
            'material_session_count' => 1, 'materials_accessed' => 1, 'reading_total_seconds' => 1, 'activity_count' => 1] as $name => $value) {
            $values = $this->emptyPredictors();
            $values[$name] = $value;
            $runner = Mockery::mock(LocalRiskPythonRunner::class);
            $runner->shouldReceive('run')->once()->withArgs(function ($payload) use ($name, $value) {
                $this->assertSame(['model_version', 'predictors'], array_keys($payload));
                $this->assertEquals($value, $payload['predictors'][$name]);
                $this->assertSame($name === 'task_avg' ? 0.0 : null, $payload['predictors']['task_avg']);
                return true;
            })->andReturn(json_encode(['status' => 'insufficient_data', 'model_version' => RiskPredictionService::VERSION]));
            $engine = new RiskPredictionService(app(StudentRiskFeatureService::class), $runner);
            $this->assertSame('insufficient_data', $engine->evaluate(['predictors' => $values])['status']);
        }
    }

    private function fixture(): array
    {
        $professor = User::factory()->create(['role' => 'professor']);
        $student = User::factory()->create();
        $class = LabSession::create(['class_code' => 'AUTOMATA_4A', 'subject_name' => 'Automata fixture', 'is_active' => true, 'faculty_id' => $professor->id]);
        DB::table('class_student')->insert(['user_id' => $student->id, 'lab_session_id' => $class->id, 'joined_at' => now()->subDay()]);
        $row = StudentRiskPrediction::create(['user_id' => $student->id, 'lab_session_id' => $class->id,
            'model_version' => RiskPredictionService::VERSION, 'risk_status' => 'at_risk', 'evaluated_at' => now()->subDay(), 'evaluation_source' => 'bulk']);
        $values = $this->emptyPredictors();
        $values['submission_rate'] = 0;
        $features = Mockery::mock(StudentRiskFeatureService::class);
        $features->shouldReceive('build')->andReturn(['additional_features' => []]);
        $features->shouldReceive('modelInput')->andReturn($values);
        $this->app->instance(StudentRiskFeatureService::class, $features);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        return [$professor, $student, $class, $row];
    }

    public function test_get_shows_saved_status_current_insufficiency_scope_and_legacy_context_without_writes(): void
    {
        [$professor, $student, $class, $row] = $this->fixture();
        $this->actingAs($professor)->get('/local-research-ml/classes/'.$class->id)
            ->assertOk()->assertSee('At-Risk')->assertSee('Current evidence: Insufficient Data')
            ->assertSee('Review required')->assertSee('Experimental, unvalidated non-OOP prediction');
        $this->get('/local-research-ml/classes/'.$class->id.'/students/'.$student->id)
            ->assertOk()->assertSee('Saved risk status')->assertSee('Not recorded (legacy evaluation)')
            ->assertSee('They are not the saved evaluation inputs.')->assertSee($row->evaluated_at->format('Y-m-d H:i:s'));
        $this->actingAs($student)->get('/student/dashboard?risk_class='.$class->id)->assertOk()
            ->assertSee('Experimental, unvalidated non-OOP prediction')->assertSee('Current evidence: Insufficient Data');
        $this->assertSame('at_risk', $row->fresh()->risk_status);
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
        $this->assertDatabaseCount('student_risk_predictions', 1);
    }

    public function test_explicit_authorized_re_evaluation_archives_previous_status_and_records_context(): void
    {
        [$professor, $student, $class, $row] = $this->fixture();
        $before = $row->refresh()->getRawOriginal();
        $this->actingAs($professor)->post('/local-research-ml/classes/'.$class->id.'/students/'.$student->id)
            ->assertOk()->assertSee('Insufficient Data')->assertSee('Evaluation saved.');
        $this->assertSame('insufficient_data', $row->fresh()->risk_status);
        $this->assertSame(OperationalRiskEvidence::VERSION, $row->fresh()->evidence_policy_version);
        $this->assertNotNull($row->fresh()->feature_cutoff_at);
        $this->assertDatabaseHas('student_risk_prediction_revisions', [
            'student_risk_prediction_id' => $row->id, 'risk_status' => 'at_risk',
            'evaluated_at' => $before['evaluated_at'], 'evaluation_source' => 'bulk',
            'feature_cutoff_at' => null, 'evidence_policy_version' => null,
            'original_created_at' => $before['created_at'], 'original_updated_at' => $before['updated_at'],
        ]);
        $this->assertDatabaseCount('student_risk_predictions', 1);
        $this->assertDatabaseCount('student_risk_prediction_revisions', 1);
        $this->assertDatabaseCount('risk_predictions', 0);
        $this->assertDatabaseCount('student_feature_snapshots', 0);
    }

    public function test_audit_failure_retains_previous_result_and_authorization_is_unchanged(): void
    {
        [$professor, $student, $class, $row] = $this->fixture();
        $before = $row->refresh()->getRawOriginal();
        $outsider = User::factory()->create(['role' => 'professor']);
        $this->actingAs($outsider)->post('/local-research-ml/classes/'.$class->id.'/students/'.$student->id)->assertForbidden();
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
        Schema::drop('student_risk_prediction_revisions');
        $result = app(LocalRiskMonitoringService::class)->evaluateStudent($professor, $class, $student);
        $this->assertSame('unavailable', $result['status']);
        $this->assertSame($before, $row->fresh()->getRawOriginal());
    }

    public function test_studied_context_is_limited_to_original_classes(): void
    {
        $this->assertTrue(OperationalRiskEvidence::studiedContext('OOPRG_2A'));
        $this->assertTrue(OperationalRiskEvidence::studiedContext('OOPRG_2B'));
        $this->assertFalse(OperationalRiskEvidence::studiedContext('AUTOMATA_4A'));
        $this->assertFalse(OperationalRiskEvidence::studiedContext('OOPRG_3A'));
    }

    public function test_replacement_failure_rolls_back_the_archive_too(): void
    {
        [$professor, $student, $class, $row] = $this->fixture();
        $before = $row->refresh()->getRawOriginal();
        DB::unprepared("CREATE TRIGGER reject_risk_update BEFORE UPDATE ON student_risk_predictions BEGIN SELECT RAISE(ABORT, 'test replacement failure'); END");
        $result = app(LocalRiskMonitoringService::class)->evaluateStudent($professor, $class, $student);
        $this->assertSame('unavailable', $result['status']);
        $this->assertSame($before, $row->fresh()->getRawOriginal());
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
    }

    public function test_process_failure_never_becomes_risk_or_replaces_saved_status(): void
    {
        [$professor, $student, $class, $row] = $this->fixture();
        $before = $row->refresh()->getRawOriginal();
        $values = $this->emptyPredictors();
        $values['quiz_avg'] = 0;
        $runner = Mockery::mock(LocalRiskPythonRunner::class);
        $runner->shouldReceive('run')->once()->andThrow(new \RuntimeException('Fixture process failed'));
        $engine = Mockery::mock(RiskPredictionService::class, [app(StudentRiskFeatureService::class), $runner])->makePartial();
        $engine->shouldReceive('indicators')->andReturn(['predictors' => $values, 'cutoff' => now()->toIso8601String()]);
        $result = (new LocalRiskMonitoringService($engine))->evaluateStudent($professor, $class, $student);
        $this->assertSame('unavailable', $result['status']);
        $this->assertSame($before, $row->fresh()->getRawOriginal());
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
    }

    public function test_migration_can_resume_after_context_columns_were_added(): void
    {
        [, , , $row] = $this->fixture();
        $before = $row->refresh()->getRawOriginal();
        Schema::drop('student_risk_prediction_revisions');
        $migration = require database_path('migrations/2026_11_06_000001_add_local_risk_evaluation_audit.php');
        $migration->up();
        $this->assertTrue(Schema::hasTable('student_risk_prediction_revisions'));
        $this->assertSame($before, $row->fresh()->getRawOriginal());
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
    }
}
