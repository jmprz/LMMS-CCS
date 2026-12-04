<?php

namespace Tests\Feature;

use App\Models\{LabSession, LearningRecommendation, LearningResource, LearningTopic, Quiz, QuizAttempt, StudentRiskPrediction, User};
use App\Services\{LearningRecommendationService, LearningSupportSummaryService, LocalRiskPythonRunner, RiskPredictionService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class LocalLearningSupportTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $professor;
    private LabSession $class;
    private LearningTopic $topic;
    private Quiz $quiz;
    private int $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->app->detectEnvironment(fn () => 'local');
        $this->student = User::factory()->create();
        $this->professor = User::factory()->create(['role' => 'professor']);
        $this->class = LabSession::create(['class_code' => 'SUPPORT-TEST', 'subject_name' => 'Programming',
            'program' => 'BSIT', 'faculty_id' => $this->professor->id, 'is_active' => true]);
        DB::table('class_student')->insert(['user_id' => $this->student->id, 'lab_session_id' => $this->class->id, 'joined_at' => now()->subWeek()]);
        $this->topic = LearningTopic::create(['name' => 'Loops', 'slug' => 'support-loops']);
        $this->quiz = Quiz::create(['title' => 'Mapped pretest', 'subject_id' => $this->class->id, 'time_limit' => 10,
            'learning_topic_id' => $this->topic->id, 'created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2)]);
        $this->quiz->forceFill(['created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2)])->save();
        $experiment = DB::table('research_experiments')->insertGetId(['title' => 'Software fixture', 'status' => 'active',
            'weak_topic_threshold' => 75, 'intervention_starts_at' => now()->subDay(), 'intervention_ends_at' => now()->addDay()]);
        $this->group = DB::table('research_groups')->insertGetId(['research_experiment_id' => $experiment,
            'lab_session_id' => $this->class->id, 'group_type' => 'experimental', 'recommendations_enabled' => true]);
        DB::table('research_participants')->insert(['research_group_id' => $this->group, 'user_id' => $this->student->id, 'consent_status' => 'consented']);
        DB::table('research_assessments')->insert(['research_experiment_id' => $experiment, 'quiz_id' => $this->quiz->id, 'assessment_type' => 'pretest']);
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $engine = Mockery::mock(RiskPredictionService::class);
        $engine->shouldReceive('indicators')->andReturn(['predictors' => [], 'topics' => [], 'task_topics' => []]);
        $engine->shouldNotReceive('evaluate');
        $this->app->instance(RiskPredictionService::class, $engine);
    }

    private function attempt(float $score = 40): QuizAttempt
    {
        $attempt = QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $this->quiz->id, 'score' => $score,
            'total_points' => 100, 'total_questions' => 1, 'is_simulated' => false,
            'created_at' => now()->subHour(), 'updated_at' => now()->subHour()]);
        $attempt->forceFill(['created_at' => now()->subHour(), 'updated_at' => now()->subHour()])->save();
        return $attempt;
    }

    private function resource(string $status = 'approved', string $subject = 'PROGRAMMING', ?string $program = null): LearningResource
    {
        $resource = LearningResource::create(['title' => 'Approved Loops Guide', 'type' => 'url', 'content' => 'https://example.test/loops',
            'subject_key' => $subject, 'program' => $program, 'status' => $status]);
        $resource->learningTopics()->attach($this->topic->id);
        return $resource;
    }

    private function risk(string $status = 'at_risk'): void
    {
        StudentRiskPrediction::create(['user_id' => $this->student->id, 'lab_session_id' => $this->class->id,
            'risk_status' => $status, 'model_version' => RiskPredictionService::VERSION, 'evaluated_at' => now(), 'evaluation_source' => 'manual']);
    }

    private function summary(): array
    {
        return app(LearningSupportSummaryService::class)->summary($this->student, $this->class);
    }

    private function own(): string
    {
        return '/local-research-ml/classes/'.$this->class->id.'/my-status';
    }

    private function existingSupport(): void
    {
        $this->resource();
        $this->assertSame(1, app(LearningRecommendationService::class)->generateFromQuizAttempt($this->attempt(74)));
        // The read-only integration must never call the generator.
        $reader = Mockery::mock(LearningRecommendationService::class)->makePartial();
        $reader->shouldNotReceive('generateFromQuizAttempt');
        $this->app->instance(LearningRecommendationService::class, $reader);
    }

    public function test_at_risk_with_existing_matched_recommendation_has_prominent_support(): void
    {
        $this->existingSupport(); $this->risk();
        $before = LearningRecommendation::first()->getAttributes();
        $summary = $this->summary();
        $this->assertSame('resources_available', $summary['state']);
        $this->assertSame(['Loops'], $summary['weak_topics']);
        $this->actingAs($this->student)->get($this->own())->assertOk()->assertSee('Academic Support Recommended')
            ->assertSee('View My Learning Roadmap')->assertSee('topics that may need further review');
        $this->get('/student/dashboard?risk_class='.$this->class->id)->assertOk()->assertSee('Academic Support Recommended');
        $this->assertSame($before, LearningRecommendation::first()->getAttributes());
    }

    public function test_weak_pretest_without_approved_matches_reports_no_resources(): void
    {
        $this->attempt(74); $this->risk();
        $this->resource('draft');
        $this->resource('approved', 'OTHER_SUBJECT');
        $this->resource('approved', 'PROGRAMMING', 'BSCS');
        $this->assertSame('no_resources', $this->summary()['state']);
        $this->assertSame(['Loops'], $this->summary()['weak_topics']);
        $this->assertDatabaseCount('learning_recommendations', 0);
        $this->actingAs($this->professor)->get('/local-research-ml/classes/'.$this->class->id)->assertOk()
            ->assertSee('View Indicators')->assertDontSee('Weak Topic(s)');
        $this->get('/local-research-ml/classes/'.$this->class->id.'/students/'.$this->student->id)
            ->assertOk()->assertSee('No Approved Resources')->assertSee('Loops');
    }

    public function test_at_risk_without_weak_topic_does_not_fabricate_recommendations(): void
    {
        $this->attempt(90); $this->resource(); $this->risk();
        $this->assertSame('no_weak_topic', $this->summary()['state']);
        $this->actingAs($this->student)->get($this->own())->assertOk()
            ->assertSee('No specific weak topic has been identified from your available assessments yet')
            ->assertDontSee('Academic Support Recommended');
        $this->assertDatabaseCount('learning_recommendations', 0);
    }

    public function test_not_at_risk_does_not_hide_existing_topic_recommendations(): void
    {
        $this->existingSupport(); $this->risk('not_at_risk');
        $this->assertSame('resources_available', $this->summary()['state']);
        $this->actingAs($this->student)->get($this->own())->assertOk()->assertSee('Not At-Risk')
            ->assertSee('View My Learning Roadmap')->assertDontSee('Academic Support Recommended');
        $this->get(route('student.roadmap.index'))->assertOk()->assertSee('Approved Loops Guide');
    }

    public function test_insufficient_risk_data_creates_nothing_and_keeps_normal_roadmap_link(): void
    {
        $this->existingSupport(); $this->risk('insufficient_data');
        $before = LearningRecommendation::first()->getAttributes();
        $this->actingAs($this->student)->get($this->own())->assertOk()
            ->assertSee('More learning activity or assessment evidence is needed')->assertSee('View My Learning Roadmap')
            ->assertDontSee('Academic Support Recommended');
        $this->assertDatabaseCount('learning_recommendations', 1);
        $this->assertSame($before, LearningRecommendation::first()->getAttributes());
    }

    public function test_control_and_withdrawn_consent_never_gain_support_from_risk_status(): void
    {
        $this->existingSupport(); $this->risk();
        DB::table('research_groups')->where('id', $this->group)->update(['group_type' => 'control', 'recommendations_enabled' => false]);
        $this->assertSame('restricted', $this->summary()['state']);
        $this->assertSame([], $this->summary()['recommendations']);
        $this->actingAs($this->student)->get($this->own())->assertOk()->assertDontSee('Academic Support Recommended');
        $this->get(route('student.roadmap.index'))->assertOk()->assertDontSee('Approved Loops Guide');
        DB::table('research_groups')->where('id', $this->group)->update(['group_type' => 'experimental', 'recommendations_enabled' => true]);
        DB::table('research_participants')->where('user_id', $this->student->id)->update(['consent_status' => 'withdrawn']);
        $this->assertSame('restricted', $this->summary()['state']);
    }

    public function test_student_and_professor_authorization_boundaries_remain_intact(): void
    {
        $this->existingSupport(); $this->risk();
        $other = User::factory()->create();
        $this->actingAs($other)->get($this->own())->assertNotFound();
        $recommendation = LearningRecommendation::first();
        $this->get(route('student.roadmap.open', $recommendation))->assertForbidden();
        $staffPath = '/local-research-ml/classes/'.$this->class->id.'/students/'.$this->student->id;
        $this->actingAs(User::factory()->create(['role' => 'professor']))->get($staffPath)->assertForbidden();
        $this->actingAs($this->professor)->get($staffPath)->assertOk()->assertSee('Learning Support')->assertSee('Approved Loops Guide');
        $this->get('/local-research-ml/classes/'.$this->class->id)->assertOk()->assertSee('View Indicators')->assertDontSee('Weak Topic(s)');
    }

    public function test_new_resource_or_historical_retag_never_regenerates_old_records(): void
    {
        $this->attempt(40); $this->resource(); $this->risk();
        $this->assertSame('not_on_roadmap', $this->summary()['state']);
        $this->assertDatabaseCount('learning_recommendations', 0);
        $this->quiz->forceFill(['updated_at' => now()])->save();
        $this->assertSame('insufficient_evidence', $this->summary()['state']);
        $this->assertDatabaseCount('learning_recommendations', 0);
    }

    public function test_existing_topic_evidence_and_frozen_artifacts_are_unchanged_by_summary(): void
    {
        $this->existingSupport(); $this->risk();
        $original = LearningRecommendation::first()->getAttributes();
        $this->quiz->forceFill(['learning_topic_id' => LearningTopic::create(['name' => 'Arrays', 'slug' => 'support-arrays'])->id, 'updated_at' => now()])->save();
        $files = ['ml/results/oop-temporal-final-candidate-v1/manifest.json', 'ml/results/oop-temporal-final-candidate-v1/final-model.joblib',
            'config/risk_features.php', 'config/risk_target.php', 'docs/research-freeze-v5.md'];
        $before = array_map(fn ($p) => hash_file('sha256', base_path($p)), $files);
        $assignments = DB::table('research_participants')->get()->toJson();
        $this->assertSame(['Loops'], $this->summary()['weak_topics']);
        $this->assertSame($original, LearningRecommendation::first()->getAttributes());
        $this->assertSame($assignments, DB::table('research_participants')->get()->toJson());
        $this->assertSame($before, array_map(fn ($p) => hash_file('sha256', base_path($p)), $files));
    }
}
