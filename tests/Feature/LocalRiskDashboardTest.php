<?php

namespace Tests\Feature;

use App\Models\LabSession;
use App\Models\StudentRiskPrediction;
use App\Models\User;
use App\Services\LocalRiskDashboardService;
use App\Services\LocalRiskPythonRunner;
use App\Services\RiskPredictionService;
use App\Services\StudentRiskFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocalRiskDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->app->detectEnvironment(fn () => 'local');
        $this->travelTo(now()->setDate(2026, 11, 8)->setTime(12, 0));
        config(['research_ml.model_version' => RiskPredictionService::VERSION]);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->mock(RiskPredictionService::class)->shouldNotReceive('indicators')->shouldNotReceive('evaluate');
        $this->mock(StudentRiskFeatureService::class)->shouldNotReceive('build');
    }

    private function classroom(string $code = 'OOPRG_2A', bool $active = true, ?User $owner = null): LabSession
    {
        return LabSession::create(['class_code' => $code, 'subject_name' => 'Fixture subject',
            'faculty_id' => ($owner ?? User::factory()->create(['role' => 'professor']))->id, 'is_active' => $active]);
    }

    private function enroll(LabSession $class, ?User $student = null, bool $future = false): User
    {
        $student ??= User::factory()->create(['role' => 'student']);
        DB::table('class_student')->insert(['lab_session_id' => $class->id, 'user_id' => $student->id,
            'joined_at' => $future ? now()->addDay() : now()->subDay()]);
        return $student;
    }

    private function save(User $student, LabSession $class, string $status, ?string $version = null): void
    {
        StudentRiskPrediction::create(['user_id' => $student->id, 'lab_session_id' => $class->id,
            'risk_status' => $status, 'model_version' => $version ?? RiskPredictionService::VERSION,
            'evaluated_at' => now()->subHour(), 'evaluation_source' => 'manual']);
    }

    public function test_admin_counts_percentages_charts_and_ranking_use_only_eligible_current_model_saved_results(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $oop = $this->classroom();
        $other = $this->classroom('AUTOMATA_4A');
        $students = [];
        foreach (['at_risk', 'not_at_risk', 'insufficient_data', null] as $status) {
            $student = $this->enroll($oop);
            $students[] = $student;
            if ($status) $this->save($student, $oop, $status);
        }
        $this->enroll($other, $students[0]);
        $this->save($students[0], $other, 'at_risk');
        $this->save($students[3], $oop, 'at_risk', 'old-model');
        $future = $this->enroll($oop, future: true);
        $this->save($future, $oop, 'at_risk');
        $staff = $this->enroll($oop, User::factory()->create(['role' => 'professor']));
        $this->save($staff, $oop, 'at_risk');
        $outsider = User::factory()->create();
        $this->save($outsider, $oop, 'at_risk');
        $inactive = $this->classroom('INACTIVE', false);
        $this->enroll($inactive, $outsider);
        $this->save($outsider, $inactive, 'at_risk');
        // A duplicated legacy membership cannot multiply saved counts.
        $this->enroll($oop, $students[0]);

        $response = $this->actingAs($admin)->get('/local-research-ml')->assertOk()
            ->assertSee('Class Comparison')->assertSee('Non-OOP classes are experimental/unvalidated.')
            ->assertSee('risk-status-chart')->assertSee('risk-coverage-chart')->assertDontSee('INACTIVE');
        $data = $response->viewData('dashboard');
        $this->assertSame(5, $data['totals']['total_students']);
        $this->assertSame(4, $data['totals']['unique_students']);
        $this->assertSame(2, $data['totals']['total_classes']);
        $this->assertSame(4, $data['totals']['evaluated_count']);
        $this->assertSame(2, $data['totals']['at_risk_count']);
        $this->assertSame(1, $data['totals']['not_at_risk_count']);
        $this->assertSame(1, $data['totals']['insufficient_data_count']);
        $this->assertEquals(80, $data['totals']['coverage_pct']);
        $row = $data['classes']->firstWhere('class.id', $oop->id);
        foreach (['at_risk_pct', 'not_at_risk_pct', 'insufficient_data_pct', 'not_evaluated_pct'] as $field) {
            $this->assertEquals(25, $row[$field]);
        }
        $this->assertEquals(75, $row['coverage_pct']);
        $this->assertSame(now()->subHour()->toDateTimeString(), $row['latest_evaluated_at']);
        $this->assertSame('AUTOMATA_4A', $data['priority']->first()['class']->class_code);
        $this->assertSame(['AUTOMATA_4A', 'OOPRG_2A'], $data['charts']['labels']);
        $this->assertSame([100.0, 75.0], $data['charts']['coverage']);
        $this->assertTrue($row['studied_context']);
        $this->assertFalse($data['priority']->first()['studied_context']);
    }

    public function test_empty_classes_no_predictions_and_unknown_status_are_neutral(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/local-research-ml')->assertOk()->assertSee('No currently eligible classes')
            ->assertDontSee('id="risk-status-chart"', false);
        $empty = $this->classroom('EMPTY');
        $class = $this->classroom();
        $student = $this->enroll($class);
        $this->save($student, $class, 'unavailable');
        $data = $this->get('/local-research-ml')->assertOk()->assertSee('Not Yet Evaluated')->viewData('dashboard');
        $this->assertSame(0, $data['totals']['evaluated_count']);
        $this->assertSame(1, $data['totals']['not_evaluated_count']);
        $this->assertNull($data['totals']['latest_evaluated_at']);
        $this->assertEquals(0, $data['classes']->firstWhere('class.id', $empty->id)['coverage_pct']);
        $this->assertSame([], $data['priority']->all());
    }

    public function test_get_is_read_only_has_constant_query_count_and_never_builds_features_or_runs_python(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $class = $this->classroom();
        $student = $this->enroll($class);
        $this->save($student, $class, 'at_risk');
        $before = DB::table('student_risk_predictions')->get()->toJson();
        DB::enableQueryLog();
        $this->actingAs($admin)->get('/local-research-ml')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $queries = collect(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertTrue($queries->every(fn ($q) => str_starts_with(strtolower(ltrim($q['query'])), 'select')));
        $this->assertSame($before, DB::table('student_risk_predictions')->get()->toJson());
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
        $this->assertDatabaseCount('student_feature_snapshots', 0);
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(LocalRiskDashboardService::class)->dashboard($admin);
        $this->assertCount(3, DB::getQueryLog());
        DB::disableQueryLog();
        foreach (range(1, 5) as $index) $this->classroom('EXTRA-'.$index);
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(LocalRiskDashboardService::class)->dashboard($admin);
        $this->assertCount(3, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_dashboard_is_admin_only_and_existing_local_and_role_scopes_remain(): void
    {
        $this->get('/local-research-ml')->assertRedirect();
        $professor = User::factory()->create(['role' => 'professor']);
        $owned = $this->classroom('OWNED', owner: $professor);
        $this->classroom('OTHER-CLASS');
        $student = $this->enroll($owned);
        $this->actingAs($professor)->get('/local-research-ml')->assertOk()->assertSee('OWNED')->assertDontSee('OTHER-CLASS')->assertDontSee('Class Comparison');
        $this->actingAs($student)->get('/local-research-ml')->assertOk()->assertSee('OWNED')->assertDontSee('Class Comparison');
        try {
            app(LocalRiskDashboardService::class)->dashboard($professor);
            $this->fail('Non-admin service access must fail');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/local-research-ml')->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/local-research-ml')->assertNotFound();
    }
}
