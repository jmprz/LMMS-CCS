<?php
namespace Tests\Feature;

use App\Models\{LearningRecommendation, Quiz, QuizAttempt, ResearchExperiment, User};
use App\Services\{DockerExamImporter, DockerExperimentSimulation, ExperimentAnalyticsService, LocalRiskPythonRunner, QuestionTopicPersonalizationService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class DockerPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_class_group_sizes_and_mixed_engagement_preserve_scoring_and_missingness(): void
    {
        $service=app(DockerExperimentSimulation::class); $service->initialize(false);
        $cfg=json_decode(file_get_contents(base_path('docs/simulation/docker-phase3/fullclass.json')),true);
        $exam=app(DockerExamImporter::class)->parse(storage_path('app/research/sysadm-docker/System-Ad-test.txt'));
        $setup=$service->setup('docker-fullclass-test',$exam,$cfg,false);
        $this->assertSame(109,$setup['synthetic_students']);
        $report=$service->simulate('docker-fullclass-test',false);
        $this->assertSame(197,$report['attempts']); $this->assertSame(88,$report['matched_pairs']);
        $this->assertSame(9850,$report['item_rows']); $this->assertSame(985,$report['topic_rows']);
        $a=app(ExperimentAnalyticsService::class)->build(ResearchExperiment::latest('id')->first());
        $this->assertSame([58,51],array_column($a['group_summary'],'assigned'));
        $this->assertSame(98,collect($a['assessment_scores_long'])->where('phase','pretest')->count());
        $this->assertSame(99,collect($a['assessment_scores_long'])->where('phase','posttest')->count());
        $this->assertSame(0,collect($a['participant_scores'])->where('assigned_group','control')->sum('recommendations_generated'));
        $this->assertGreaterThan(0,collect($a['participant_scores'])->where('recommendations_generated','>',0)->where('resources_accessed',0)->count());
        $this->assertGreaterThan(0,collect($a['participant_scores'])->filter(fn($r)=>$r['resources_accessed']>0&&$r['resources_accessed']<$r['recommendations_generated'])->count());
        $this->assertSame([4],\App\Models\LabSession::pluck('year_level')->map(fn($n)=>(int)$n)->unique()->values()->all());
        $this->assertTrue($service->cleanup('docker-fullclass-test',true)['dry_run']);
    }

    public function test_invalid_group_sizes_and_engagement_configuration_fail_before_setup(): void
    {
        $cfg=json_decode(file_get_contents(base_path('docs/simulation/docker-phase3/fullclass.json')),true);
        foreach([['experimental'=>58,'control'=>101],['experimental'=>58],['experimental'=>'58','control'=>51]] as $counts) {
            try {app(DockerExperimentSimulation::class)->configuration([...$cfg,'students_per_group'=>$counts],'bad-fullclass');$this->fail('Bad group count accepted');}
            catch(\RuntimeException $e){$this->assertStringContainsString('simulated students',$e->getMessage());}
        }
        $cfg['profiles'][0]['engagement']='invented';
        $this->expectException(\RuntimeException::class);app(DockerExperimentSimulation::class)->configuration($cfg,'bad-fullclass');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['research_simulation.enabled' => true]);
        $this->travelTo(now()->setDate(2026,11,19)->setTime(10,0));
        $this->mock(LocalRiskPythonRunner::class)->shouldNotReceive('run');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    private function prepare(): ResearchExperiment
    {
        $s = app(DockerExperimentSimulation::class); $s->initialize(false);
        $exam = app(DockerExamImporter::class)->parse(storage_path('app/research/sysadm-docker/System-Ad-test.txt'));
        $s->setup('phase-two-test', $exam, json_decode(file_get_contents(base_path('docs/simulation/docker-phase2/example.json')), true), false);
        return ResearchExperiment::latest('id')->first();
    }

    public function test_full_topic_simulation_scores_thresholds_differential_weakness_missingness_and_exposure_reconcile(): void
    {
        $e = $this->prepare(); $s = app(DockerExperimentSimulation::class); $r = $s->simulate('phase-two-test', false);
        $this->assertSame(16, $r['matched_pairs']); $this->assertSame(36, $r['attempts']);
        $this->assertSame(1800, $r['item_rows']); $this->assertSame(180, $r['topic_rows']);
        $a = app(ExperimentAnalyticsService::class)->build($e);
        foreach ($a['group_summary'] as $g) {
            $this->assertSame(10, $g['consented']); $this->assertSame(8, $g['matched']);
            $this->assertSame(1, $g['missing_pretest']); $this->assertSame(1, $g['missing_posttest']);
            $this->assertSame(8, $g['improved']+$g['unchanged']+$g['decreased']);
            $this->assertGreaterThan(0, $g['decreased']);
        }
        $control = $e->groups()->where('group_type','control')->first();
        $this->assertSame(0, LearningRecommendation::where('lab_session_id',$control->lab_session_id)->count());
        $this->assertSame(20, collect($a['item_responses'])->where('answered','unanswered')->count());
        $this->assertSame(2, collect($a['participant_scores'])->where('pretest_score',0)->whereNotNull('pretest_score')->count());
        $this->assertGreaterThan(0, collect($a['recommendation_engagement'])->where('before_posttest_open',1)->count());
        $this->assertGreaterThan(0, collect($a['recommendation_engagement'])->where('after_individual_posttest_completion',1)->count());
        $this->assertSame(0, DB::table('quiz_topic_results')->where('percentage',70)->where('weak',true)->count());
        $this->assertSame(0, LearningRecommendation::join('quiz_attempts','quiz_attempts.id','=','learning_recommendations.quiz_attempt_id')->whereRaw('100.0 * quiz_attempts.score / quiz_attempts.total_points >= 70')->count());
        $same = QuizAttempt::where('score',30)->whereIn('quiz_id',$e->assessments()->where('assessment_type','pretest')->pluck('quiz_id'))->whereHas('quiz',fn($q)=>$q->where('subject_id','!=',$control->lab_session_id))->get();
        $this->assertCount(3,$same);
        $this->assertNotSame($same[0]->learningRecommendations()->pluck('learning_topic_id')->all(), $same[1]->learningRecommendations()->pluck('learning_topic_id')->all());
        $this->assertGreaterThan(0,DB::table('quiz_topic_results')->where('weak',true)->whereNotIn('learning_topic_id',LearningRecommendation::select('learning_topic_id'))->count());
        foreach ($a['assessment_scores_long'] as $assessment) {
            $items=collect($a['item_responses'])->where('participant_id',$assessment['participant_id'])->where('phase',$assessment['phase']);
            $this->assertEquals($assessment['score'],$items->sum('points_earned')); $this->assertEquals($assessment['maximum'],$items->sum('maximum_points'));
        }
        $this->assertCount(50,collect($a['item_responses'])->pluck('question_key')->unique());
        $this->assertSame(0,DB::table('student_feature_snapshots')->count());
        $this->assertSame(0,DB::table('student_risk_predictions')->count());
        $this->assertSame(36,QuizAttempt::where('is_simulated',true)->count());
        $this->assertTrue($s->cleanup('phase-two-test',true)['dry_run']);
        $this->assertSame('cleaned',$s->cleanup('phase-two-test',false)['status']);
    }

    public function test_export_has_nine_files_stable_pseudonyms_no_pii_no_keys_and_read_only_build(): void
    {
        $e=$this->prepare(); app(DockerExperimentSimulation::class)->simulate('phase-two-test',false);
        $service=app(ExperimentAnalyticsService::class); DB::enableQueryLog(); DB::flushQueryLog();
        $a=$service->build($e); $files=$service->files($a);
        foreach(DB::getQueryLog() as $q) $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|alter|create)\b/i',$q['query']);
        DB::disableQueryLog();
        $this->assertCount(9,$files); $this->assertCount(20,$a['participation_status']);
        $this->assertSame($a['participant_scores'][0]['participant_id'],$service->build($e)['participant_scores'][0]['participant_id']);
        foreach($files as $file) { $this->assertStringNotContainsString('@example.invalid',$file); $this->assertStringNotContainsString('is_correct',$file); $this->assertStringNotContainsString('option_text',$file); $this->assertStringNotContainsString('school_id',$file); }
        $metadata=json_decode($files['metadata.json'],true);
        foreach($metadata['files_sha256'] as $name=>$hash) $this->assertSame($hash,hash('sha256',$files[$name]));
    }

    public function test_admin_and_owner_professor_analytics_exports_students_and_other_professors_denied(): void
    {
        $e=$this->prepare(); app(DockerExperimentSimulation::class)->simulate('phase-two-test',false);
        $prof=User::findOrFail($e->created_by); $admin=User::where('role','admin')->first();
        foreach([$prof,$admin] as $user) {
            $this->actingAs($user)->get(route('experiment-statistics.show',$e))->assertOk()->assertSee('Assessment & Intervention Analytics',false)->assertSee('SIMULATION')->assertSee('Export statistician package');
            $response=$this->get(route('experiment-statistics.export',$e))->assertOk();
            $path=$response->baseResponse->getFile()->getPathname(); $zip=new \ZipArchive; $zip->open($path); $this->assertSame(9,$zip->numFiles); $zip->close(); @unlink($path);
        }
        $this->actingAs(User::where('role','student')->first())->get(route('experiment-statistics.show',$e))->assertForbidden();
        $this->get(route('experiment-statistics.export',$e))->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'professor']))->get(route('experiment-statistics.show',$e))->assertForbidden();
    }

    public function test_simulation_browser_denies_remote_access_and_mutations(): void
    {
        $e=$this->prepare(); $this->actingAs(User::find($e->created_by));
        $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.3'])->get(route('experiment-statistics.show',$e))->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR'=>'127.0.0.1'])->post('/student/log-behavior',[])->assertForbidden();
    }

    public function test_invalid_topic_scope_and_incomplete_ranges_fail_atomically(): void
    {
        $e=$this->prepare(); $quiz=Quiz::first(); $other=\App\Models\LearningTopic::create(['name'=>'wrong','slug'=>'wrong','created_by'=>$e->created_by,'subject_key'=>'WRONG']);
        try {app(QuestionTopicPersonalizationService::class)->assertTopic($other->id,$quiz->labSession); $this->fail('Wrong subject accepted');}
        catch(\Illuminate\Validation\ValidationException $error){$this->assertStringContainsString('subject',$error->getMessage());}
        $this->assertSame(0,QuizAttempt::count());
        $cfg=json_decode(file_get_contents(base_path('docs/simulation/docker-phase2/example.json')),true); unset($cfg['topic_ranges']['41-50']);
        $this->expectException(\RuntimeException::class); app(DockerExperimentSimulation::class)->configuration($cfg,'invalid-test');
    }

    public function test_legacy_answered_is_unknown_and_missing_assessments_stay_empty(): void
    {
        $e=$this->prepare(); app(DockerExperimentSimulation::class)->simulate('phase-two-test',false);
        DB::table('quiz_attempt_details')->update(['answered'=>null]);
        $a=app(ExperimentAnalyticsService::class)->build($e);
        $this->assertSame(1800,collect($a['item_responses'])->where('answered','unknown')->count());
        $this->assertSame(2,collect($a['participant_scores'])->whereNull('pretest_score')->count());
        $this->assertSame(2,collect($a['participant_scores'])->whereNull('posttest_score')->count());
    }

    public function test_incomplete_mapping_rolls_back_simulation_instead_of_creating_misleading_recommendations(): void
    {
        $this->prepare(); \App\Models\Question::first()->update(['learning_topic_id'=>null]);
        try { app(DockerExperimentSimulation::class)->simulate('phase-two-test',false); $this->fail('Incomplete map accepted'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('failed',$e->getMessage()); }
        $this->assertSame(0,QuizAttempt::count()); $this->assertSame(0,LearningRecommendation::count());
        $this->assertSame(0,DB::table('quiz_topic_results')->count());
    }

    public function test_question_editor_and_topic_names_lock_after_attempts_without_weakening_legacy_behavior(): void
    {
        $e=$this->prepare(); app(DockerExperimentSimulation::class)->simulate('phase-two-test',false);
        config(['research_simulation.enabled'=>false]); // Testing-only in-memory DB; exercise normal authorized application writes.
        $quiz=Quiz::with('questions')->first(); $prof=User::find($e->created_by); $topic=$quiz->questions->first()->learning_topic_id;
        $before=$quiz->questions->pluck('learning_topic_id','id')->all();
        $this->actingAs($prof)->putJson(route('professor.quizzes.update',$quiz),['title'=>$quiz->title,'time_limit'=>60,'questions'=>[['text'=>'Changed','type'=>'multiple','points'=>1,'learning_topic_id'=>$topic]]])->assertStatus(422);
        $this->assertSame($before,$quiz->questions()->pluck('learning_topic_id','id')->all());
        $admin=User::where('role','admin')->first(); $old=\App\Models\LearningTopic::find($topic)->name;
        $this->actingAs($admin)->put(route('admin.learning-topics.update',$topic),['name'=>'Rewritten'])->assertSessionHasErrors('name');
        $this->assertSame($old,\App\Models\LearningTopic::find($topic)->name);
    }

    public function test_existing_admin_results_page_uses_portable_shared_analytics_and_no_writes(): void
    {
        $e=$this->prepare(); app(DockerExperimentSimulation::class)->simulate('phase-two-test',false);
        $this->withoutExceptionHandling();
        DB::enableQueryLog(); DB::flushQueryLog();
        $this->actingAs(User::where('role','admin')->first())->get(route('admin.research-experiments.index',['experiment'=>$e->id]))->assertOk()->assertSee('Assessment & Intervention Analytics',false)->assertSee('Export statistician package');
        foreach(DB::getQueryLog() as $q) $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|alter|create)\b/i',$q['query']);
        DB::disableQueryLog();
    }

    public function test_simulation_professor_login_preserves_session_cookie_and_redirects_to_analytics(): void
    {
        config(['research_simulation.password'=>'Dedicated-test-only-password']);
        $e=$this->prepare(); $prof=User::find($e->created_by);
        $this->post('/login',['school_id'=>$prof->school_id,'password'=>'Dedicated-test-only-password'])
            ->assertRedirect(route('experiment-statistics.show',$e))->assertCookie(config('session.cookie'));
        $this->assertAuthenticatedAs($prof);
        $this->get(route('experiment-statistics.show',$e))->assertOk();
    }

    public function test_duplicate_topic_processing_is_idempotent_and_student_views_expose_no_answer_keys(): void
    {
        $e=$this->prepare(); app(DockerExperimentSimulation::class)->simulate('phase-two-test',false);
        $a=QuizAttempt::first(); $before=LearningRecommendation::count(); $topics=DB::table('quiz_topic_results')->count();
        $this->travelTo($a->created_at);
        app(QuestionTopicPersonalizationService::class)->generate($a);
        $this->assertSame($before,LearningRecommendation::count()); $this->assertSame($topics,DB::table('quiz_topic_results')->count());
        $this->actingAs(User::find($a->user_id));
        $response=$this->get(route('student.quizzes.attempt',$a->quiz_id))->assertOk();
        $this->assertStringNotContainsString('is_correct',$response->getContent());
        $this->assertStringNotContainsString('correct_option',$response->getContent());
        $roadmap=$this->get(route('student.roadmap.index'))->assertOk();
        $this->assertStringNotContainsString('option_text',$roadmap->getContent());
    }
}
