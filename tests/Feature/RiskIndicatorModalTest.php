<?php

namespace Tests\Feature;

use App\Models\LabSession;
use App\Models\StudentRiskPrediction;
use App\Models\User;
use App\Services\LocalRiskPythonRunner;
use App\Services\RiskIndicatorEvidenceService;
use App\Services\RiskPredictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RiskIndicatorModalTest extends TestCase
{
    use RefreshDatabase;

    private User $professor;
    private User $student;
    private LabSession $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->app->detectEnvironment(fn () => 'local');
        $this->professor = User::factory()->create(['role' => 'professor']);
        $this->student = User::factory()->create();
        $this->class = LabSession::create(['class_code' => 'AUTOMATA_4A', 'subject_name' => 'Automata fixture', 'is_active' => true, 'faculty_id' => $this->professor->id]);
        DB::table('class_student')->insert(['user_id' => $this->student->id, 'lab_session_id' => $this->class->id, 'joined_at' => now()->subDay()]);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
    }

    private function path(): string
    {
        return '/local-research-ml/classes/'.$this->class->id.'/students/'.$this->student->id.'/indicators';
    }

    private function insert(string $table, array $data): int
    {
        return DB::table($table)->insertGetId(['created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2), ...$data]);
    }

    private function task(array $extra = []): int
    {
        return $this->insert('tasks', ['subject_id' => $this->class->id, 'title' => 'Fixture task', 'description' => 'Fixture', 'deadline' => now()->subHour(), 'points' => 100, ...$extra]);
    }

    private function submission(int $task, array $extra = []): int
    {
        return $this->insert('submissions', ['task_id' => $task, 'user_id' => $this->student->id, 'file_path' => 'fixture.txt', 'original_filename' => 'fixture.txt', 'grade' => null, ...$extra]);
    }

    public function test_compact_table_and_paginated_rows_use_one_lazy_modal_with_navigation_fallback(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $student = User::factory()->create();
            DB::table('class_student')->insert(['user_id' => $student->id, 'lab_session_id' => $this->class->id, 'joined_at' => now()->subDay()]);
        }
        $page = $this->actingAs($this->professor)->get('/local-research-ml/classes/'.$this->class->id)->assertOk();
        $page->assertDontSee('Weak Topic(s)')->assertDontSee('>Learning Support</th>', false)
            ->assertSee('Evaluate All Students')->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('data-indicators-url=', false)->assertSee('role="dialog"', false)
            ->assertSee('x-on:keydown.escape.window=', false)->assertSee('x-on:keydown.tab.prevent=', false)
            ->assertSee('risk-indicator-modal.js')->assertDontSee('data-predictor=', false)
            ->assertSee('Experimental, unvalidated non-OOP prediction');
        $this->assertSame(10, substr_count($page->getContent(), 'data-risk-indicators '));
        $second = $this->get('/local-research-ml/classes/'.$this->class->id.'?page=2')->assertOk();
        $this->assertSame(2, substr_count($second->getContent(), 'data-risk-indicators '));
    }

    public function test_modal_returns_correct_student_ten_values_zero_and_missing_without_writes(): void
    {
        $this->submission($this->task(), ['grade' => 0]);
        $saved = StudentRiskPrediction::create(['user_id' => $this->student->id, 'lab_session_id' => $this->class->id,
            'risk_status' => 'at_risk', 'model_version' => RiskPredictionService::VERSION, 'evaluated_at' => now()->subDay()]);
        $before = $saved->refresh()->getRawOriginal();
        $response = $this->actingAs($this->professor)->get($this->path())->assertOk()
            ->assertSee($this->student->first_name)->assertSee('AUTOMATA_4A')->assertSee('At-Risk')
            ->assertSee('Limited Assessment Evidence')->assertSee('1 recorded assessment')
            ->assertSee('Experimental, unvalidated non-OOP prediction')->assertSee('Not Available')->assertSee('0.00%')
            ->assertSee('0.00 s')->assertSee('Saved evaluation timestamp:')->assertSee('They are not the saved evaluation inputs.')
            ->assertSee('View Learning Support');
        foreach (RiskPredictionService::FEATURES as $key) $response->assertSee('data-predictor="'.$key.'"', false);
        $this->assertSame(10, substr_count($response->getContent(), 'data-predictor='));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame($before, $saved->fresh()->getRawOriginal());
        $this->assertDatabaseCount('student_risk_prediction_revisions', 0);
        $this->assertDatabaseCount('student_feature_snapshots', 0);
        $this->assertDatabaseCount('learning_recommendations', 0);
        $this->get(str_replace('/indicators', '', $this->path()))->assertOk()->assertSee('Student Learning Indicators');
    }

    public function test_engagement_only_and_empty_cases_have_distinct_nonblocking_notices(): void
    {
        $this->task();
        $this->actingAs($this->professor)->get($this->path())->assertOk()->assertSee('Insufficient Data')->assertDontSee('engagement evidence only');
        $this->insert('activity_logs', ['user_id' => $this->student->id, 'lab_session_id' => $this->class->id, 'log_type' => 'navigation', 'content' => 'Fixture classroom navigation']);
        $this->get($this->path())->assertOk()->assertSee('engagement evidence only')->assertSee('Eligible for inference (not a new prediction)');
        $this->assertDatabaseCount('student_risk_predictions', 0);
    }

    public function test_endpoint_preserves_local_manager_and_membership_boundaries(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'professor']))->get($this->path())->assertForbidden();
        $this->actingAs($this->student)->get($this->path())->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($this->path())->assertOk();
        $outsider = User::factory()->create();
        $this->get(str_replace('/students/'.$this->student->id.'/', '/students/'.$outsider->id.'/', $this->path()))->assertNotFound();
        DB::table('class_student')->update(['joined_at' => now()->addDay()]);
        $this->get($this->path())->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get($this->path())->assertNotFound();
    }

    public function test_evidence_counts_distinct_assessments_and_real_submissions_at_one_cutoff(): void
    {
        $cutoff = now();
        $quiz = $this->insert('quizzes', ['title' => 'Fixture quiz', 'subject_id' => $this->class->id, 'time_limit' => 10]);
        foreach ([false, false, true] as $simulated) $this->insert('quiz_attempts', ['user_id' => $this->student->id, 'quiz_id' => $quiz,
            'score' => 0, 'total_points' => 100, 'total_questions' => 1, 'is_simulated' => $simulated]);
        $futureQuiz = $this->insert('quizzes', ['title' => 'Future quiz', 'subject_id' => $this->class->id, 'time_limit' => 10, 'created_at' => now()->addDay()]);
        $this->insert('quiz_attempts', ['user_id' => $this->student->id, 'quiz_id' => $futureQuiz, 'score' => 100, 'total_points' => 100, 'total_questions' => 1, 'is_simulated' => false]);
        $task = $this->task();
        $this->submission($task, ['grade' => 50]);
        $this->submission($task, ['grade' => null]); // latest is submitted but ungraded
        $this->submission($this->task(), ['grade' => 0]); // genuine scored zero
        $this->submission($this->task(['deadline' => now()->addDay()]), ['grade' => 100]);
        $summary = app(RiskIndicatorEvidenceService::class)->summary($this->student->id, $this->class->id, $cutoff);
        $this->assertSame(['quiz_opportunities' => 1, 'elapsed_tasks' => 2, 'scored_quizzes' => 1,
            'task_submissions' => 2, 'scored_tasks' => 1, 'observed_assessments' => 3], $summary);
    }

    public function test_failed_indicator_reconstruction_returns_safe_error_and_never_evaluates(): void
    {
        $this->mock(RiskPredictionService::class, function ($mock) {
            $mock->shouldReceive('indicators')->once()->andThrow(new \RuntimeException('Private fixture error'));
            $mock->shouldNotReceive('evaluate');
        });
        $this->actingAs($this->professor)->get($this->path())->assertStatus(503)->assertDontSee('Private fixture error');
        $this->assertDatabaseCount('student_risk_predictions', 0);
    }
}
